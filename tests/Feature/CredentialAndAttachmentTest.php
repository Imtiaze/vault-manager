<?php

namespace Tests\Feature;

use App\Enums\ActivityAction;
use App\Enums\CredentialType;
use App\Enums\EntryType;
use App\Models\Attachment;
use App\Models\Credential;
use App\Models\Entry;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CredentialAndAttachmentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_credential_masks_list_preserves_blank_password_and_logs_reveal_and_copy(): void
    {
        $this->actingAs($this->user);
        $space = Space::create(['name' => 'Merits Eye', 'color_code' => '#06B6D4']);
        $entry = Entry::create([
            'space_id' => $space->id,
            'title' => 'Web App',
            'type' => EntryType::Project,
        ]);

        $this->postJson("/spaces/{$space->slug}/credentials", [
            'entry_id' => $entry->id,
            'label' => 'Primary DB',
            'credential_type' => CredentialType::Database->value,
            'host_or_url' => '127.0.0.1',
            'database_name' => 'merits_db',
            'username' => 'db_admin',
            'password' => 'S3cr3t!Pass',
            'extra_data' => ['port' => 3306],
        ])->assertCreated();

        $credential = Credential::firstOrFail();

        // List must never expose secrets
        $listResponse = $this->getJson("/spaces/{$space->slug}/credentials");
        $listResponse->assertOk();
        $first = $listResponse->json('credentials.0');
        $this->assertArrayNotHasKey('username', $first);
        $this->assertArrayNotHasKey('password', $first);
        $this->assertArrayNotHasKey('extra_data', $first);

        // Blank password on update preserves existing encrypted password
        $this->putJson("/spaces/{$space->slug}/credentials/{$credential->id}", [
            'label' => 'Primary DB Updated',
            'credential_type' => CredentialType::Database->value,
            'username' => 'db_admin',
            'password' => '',
        ])->assertOk();

        $this->assertSame('S3cr3t!Pass', $credential->fresh()->password);

        // Reveal endpoint
        $this->postJson("/credentials/{$credential->id}/reveal")
            ->assertOk()
            ->assertJson([
                'id' => $credential->id,
                'username' => 'db_admin',
                'password' => 'S3cr3t!Pass',
                'extra_data' => ['port' => 3306],
            ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->user->id,
            'space_id' => $space->id,
            'action' => ActivityAction::ViewedCredential->value,
            'subject_id' => $credential->id,
        ]);

        // Copy endpoint
        $this->postJson("/credentials/{$credential->id}/copy", ['field' => 'password'])
            ->assertOk()
            ->assertJson([
                'id' => $credential->id,
                'field' => 'password',
                'value' => 'S3cr3t!Pass',
            ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->user->id,
            'space_id' => $space->id,
            'action' => ActivityAction::Copied->value,
            'subject_id' => $credential->id,
        ]);
    }

    public function test_polymorphic_private_attachment_upload_download_and_delete(): void
    {
        Storage::fake('local');
        $this->actingAs($this->user);

        $space = Space::create(['name' => 'Cancer Guide BD', 'color_code' => '#EC4899']);
        $file = UploadedFile::fake()->create('certificate.pdf', 256, 'application/pdf');

        $uploadResponse = $this->postJson('/attachments', [
            'attachable_type' => 'space',
            'attachable_id' => $space->id,
            'file' => $file,
            'category' => 'certificate',
        ]);

        $uploadResponse->assertCreated()
            ->assertJsonPath('attachment.disk', 'local')
            ->assertJsonPath('attachment.original_name', 'certificate.pdf');

        $attachment = Attachment::firstOrFail();
        Storage::disk('local')->assertExists($attachment->path);

        // Authenticated download & inline view work
        $this->get("/attachments/{$attachment->id}/view")->assertOk();
        $this->get("/attachments/{$attachment->id}/download")->assertOk();

        // Update attachment name and category
        $this->putJson("/attachments/{$attachment->id}", [
            'original_name' => 'renamed-cert.pdf',
            'category' => 'pdf',
        ])->assertOk()
            ->assertJsonPath('attachment.original_name', 'renamed-cert.pdf')
            ->assertJsonPath('attachment.category', 'pdf');

        // Delete removes file and DB row
        $this->deleteJson("/attachments/{$attachment->id}")
            ->assertOk()
            ->assertJsonPath('deleted', true);

        Storage::disk('local')->assertMissing($attachment->path);
        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
    }
}
