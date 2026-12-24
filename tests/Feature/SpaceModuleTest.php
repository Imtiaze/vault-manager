<?php

namespace Tests\Feature;

use App\Enums\ActivityAction;
use App\Enums\EntryType;
use App\Models\Entry;
use App\Models\Partner;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpaceModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_space_crud_toggle_and_slug_binding(): void
    {
        $this->actingAs($this->user);

        $createResponse = $this->postJson('/spaces', [
            'name' => 'Alpha Venture',
            'color_code' => '#14B8A6',
            'icon' => 'rocket',
            'description' => 'New business venture',
            'enabled_modules' => ['entries', 'credentials'],
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('space.slug', 'alpha-venture');

        $this->get('/spaces/alpha-venture')
            ->assertOk()
            ->assertSee('spaces/alpha-venture/entries', false)
            ->assertDontSee('spaces/alpha-venture/bank-accounts', false)
            ->assertDontSee('spaces/alpha-venture/partners', false);

        $this->getJson('/spaces/alpha-venture')
            ->assertOk()
            ->assertJsonPath('space.name', 'Alpha Venture');

        $this->patchJson('/spaces/alpha-venture/toggle-active')
            ->assertOk()
            ->assertJsonPath('is_active', false);

        $this->putJson('/spaces/alpha-venture', [
            'name' => 'Alpha Venture Updated',
            'color_code' => '#0EA5E9',
        ])->assertOk()
            ->assertJsonPath('space.name', 'Alpha Venture Updated');

        $this->deleteJson('/spaces/alpha-venture')
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertSoftDeleted('spaces', ['slug' => 'alpha-venture']);
    }

    public function test_partner_crud_preserves_blank_nid_and_logs_reveal_nid(): void
    {
        $this->actingAs($this->user);
        $space = Space::create(['name' => 'Stynero', 'color_code' => '#6366F1']);

        $this->postJson("/spaces/{$space->slug}/partners", [
            'name' => 'Arif Rahman',
            'role' => 'Partner',
            'nid_or_voter_id' => '9876543210',
            'social_links' => ['github' => 'https://github.com/arif'],
        ])->assertCreated();

        $partner = Partner::firstOrFail();

        // Index must not expose nid_or_voter_id
        $indexResponse = $this->getJson("/spaces/{$space->slug}/partners");
        $indexResponse->assertOk();
        $this->assertArrayNotHasKey('nid_or_voter_id', $indexResponse->json('partners.0'));

        // Updating with blank nid_or_voter_id preserves existing encrypted value
        $this->putJson("/spaces/{$space->slug}/partners/{$partner->id}", [
            'name' => 'Arif Rahman',
            'role' => 'Managing Partner',
            'nid_or_voter_id' => '',
        ])->assertOk();

        $this->assertSame('9876543210', $partner->fresh()->nid_or_voter_id);

        // Reveal NID endpoint returns decrypted NID and logs viewed_nid
        $this->postJson("/partners/{$partner->id}/reveal-nid")
            ->assertOk()
            ->assertJsonPath('nid_or_voter_id', '9876543210');

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->user->id,
            'space_id' => $space->id,
            'action' => ActivityAction::ViewedNid->value,
            'subject_id' => $partner->id,
        ]);
    }

    public function test_entries_crud_metadata_filtering_and_scope_binding(): void
    {
        $this->actingAs($this->user);
        $courses = Space::create(['name' => 'Courses', 'color_code' => '#F59E0B']);
        $other = Space::create(['name' => 'ISSL', 'color_code' => '#10B981']);

        $this->postJson("/spaces/{$courses->slug}/entries", [
            'title' => 'Laracasts Architecture',
            'type' => EntryType::Course->value,
            'url' => 'https://laracasts.com',
            'metadata' => ['platform' => 'Laracasts', 'progress' => '45%'],
        ])->assertCreated();

        $this->postJson("/spaces/{$courses->slug}/entries", [
            'title' => 'Design Tokens',
            'type' => EntryType::Note->value,
        ])->assertCreated();

        $filtered = $this->getJson("/spaces/{$courses->slug}/entries?type=course");
        $filtered->assertOk()->assertJsonCount(1, 'entries');
        $this->assertSame('Laracasts', $filtered->json('entries.0.metadata.platform'));

        $entry = Entry::where('space_id', $courses->id)->firstOrFail();

        // Entry details page renders and scopes properly
        $this->get("/spaces/{$courses->slug}/entries/{$entry->id}")
            ->assertOk()
            ->assertSee('Laracasts Architecture');

        // Updating an entry after removing all metadata fields clears metadata
        $this->putJson("/spaces/{$courses->slug}/entries/{$entry->id}", [
            'title' => 'Laracasts Architecture',
            'type' => EntryType::Course->value,
        ])->assertOk();
        $this->assertNull($entry->fresh()->metadata);

        // Attach and detach an existing credential
        $cred = \App\Models\Credential::create([
            'space_id' => $courses->id,
            'label' => 'Laracasts Login',
            'credential_type' => \App\Enums\CredentialType::CourseLogin,
            'username' => 'student',
            'password' => 'pass',
        ]);

        $this->post("/spaces/{$courses->slug}/entries/{$entry->id}/attach-credential", [
            'credential_id' => $cred->id,
        ])->assertRedirect();

        $this->assertSame($entry->id, $cred->fresh()->entry_id);

        $this->delete("/spaces/{$courses->slug}/entries/{$entry->id}/detach-credential/{$cred->id}")
            ->assertRedirect();

        $this->assertNull($cred->fresh()->entry_id);

        // Attach and detach an existing partner/client to the entry
        $client = Partner::create([
            'space_id' => $courses->id,
            'name' => 'Merits Client',
            'role' => 'Owner',
            'phone' => '01711112222',
            'address' => 'Banani, Dhaka',
        ]);

        $this->post("/spaces/{$courses->slug}/entries/{$entry->id}/attach-partner", [
            'partner_id' => $client->id,
        ])->assertRedirect();

        $this->assertSame($entry->id, $client->fresh()->entry_id);

        $this->get("/spaces/{$courses->slug}/entries/{$entry->id}")
            ->assertOk()
            ->assertSee('Merits Client')
            ->assertSee('01711112222')
            ->assertSee('Banani, Dhaka')
            ->assertSee('+ Add Object');

        $this->get("/spaces/{$courses->slug}/partners/{$client->id}")
            ->assertOk()
            ->assertSee('Merits Client')
            ->assertSee('Banani, Dhaka')
            ->assertSee('Laracasts Architecture');

        $this->delete("/spaces/{$courses->slug}/entries/{$entry->id}/detach-partner/{$client->id}")
            ->assertRedirect();

        $this->assertNull($client->fresh()->entry_id);

        $this->get("/spaces/{$other->slug}/entries/{$entry->id}")->assertNotFound();

        // Scope binding must reject mismatched space
        $this->putJson("/spaces/{$other->slug}/entries/{$entry->id}", [
            'title' => 'Hijack',
            'type' => EntryType::Note->value,
        ])->assertNotFound();
    }
}
