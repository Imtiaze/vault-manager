<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\Credential;
use App\Models\Entry;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DynamicCustomizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_entry_and_credential_types_work_per_space(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->postJson('/spaces', [
            'name' => 'Logistics Hub',
            'color_code' => '#10B981',
            'sort_order' => 1,
            '_custom_types_present' => 1,
            'custom_entry_types' => [
                ['label' => 'Vendor', 'fields' => 'phone, address'],
            ],
            'custom_credential_types' => [
                ['label' => 'Courier'],
            ],
        ])->assertCreated();

        $space = Space::where('slug', 'logistics-hub')->firstOrFail();

        $this->postJson("/spaces/{$space->slug}/entries", [
            'title' => 'Dhaka Packaging',
            'type' => 'vendor',
            'metadata' => ['phone' => '01700000001', 'address' => 'Uttara'],
        ])->assertCreated();

        $this->postJson("/spaces/{$space->slug}/credentials", [
            'label' => 'RedX Portal',
            'credential_type' => 'courier',
            'username' => 'redx_user',
            'password' => 'redx_pass',
        ])->assertCreated();

        $entry = Entry::firstOrFail();
        $cred = Credential::firstOrFail();

        $this->assertSame('Vendor', $entry->typeLabel($space));
        $this->assertSame('Courier', $cred->typeLabel($space));
        $this->assertSame(['phone', 'address'], $space->resolvedFieldTemplates()['vendor']);
    }

    public function test_pinning_entries_and_bank_accounts_shows_them_on_dashboard(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $space = Space::create([
            'name' => 'Stynero',
            'color_code' => '#6366F1',
            'sort_order' => 1,
        ]);

        $entry = Entry::create([
            'space_id' => $space->id,
            'title' => 'Business & Legal Info',
            'type' => 'document',
            'metadata' => ['bin' => '00112233'],
        ]);

        $bank = BankAccount::create([
            'space_id' => $space->id,
            'institution_name' => 'Stynero bKash',
            'account_type' => 'mobile_wallet',
            'account_number' => '01800000000',
        ]);

        $this->patch("/spaces/{$space->slug}/entries/{$entry->id}/toggle-pin")->assertRedirect();
        $this->patch("/spaces/{$space->slug}/bank-accounts/{$bank->id}/toggle-pin")->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('Pinned Quick Access')
            ->assertSee('Business &amp; Legal Info', false)
            ->assertSee('00112233')
            ->assertSee('Stynero bKash')
            ->assertSee('01800000000');
    }

    public function test_subscription_with_credentials_and_work_log_with_links_are_supported(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $space = Space::create([
            'name' => 'Personal',
            'color_code' => '#8B5CF6',
        ]);

        $this->postJson("/spaces/{$space->slug}/entries", [
            'title' => 'ChatGPT Plus',
            'type' => 'subscription',
            'url' => 'https://chatgpt.com',
            'metadata' => [
                'plan' => 'Plus',
                'billing_cycle' => 'Monthly',
                'cost' => '$20',
                'renewal_date' => '2027-01-15',
                'status' => 'Active',
            ],
        ])->assertCreated();

        $subscription = Entry::where('title', 'ChatGPT Plus')->firstOrFail();

        $this->postJson("/spaces/{$space->slug}/credentials", [
            'entry_id' => $subscription->id,
            'label' => 'OpenAI Login',
            'credential_type' => 'social',
            'host_or_url' => 'https://chatgpt.com',
            'username' => 'ahammedimtiaze78@gmail.com',
            'password' => 'openai-pass',
        ])->assertCreated();

        $this->postJson("/spaces/{$space->slug}/entries", [
            'title' => 'ISSL CRM Deployment Log',
            'type' => 'work_log',
            'url' => 'https://github.com/Imtiaze/vault-manager',
            'metadata' => [
                'log_date' => '2026-12-22',
                'project_or_client' => 'ISSL',
                'status' => 'Completed',
                'hours' => '4h',
            ],
            'notes' => 'Deployed Phase 3 updates and ran migrations.',
        ])->assertCreated();

        $this->get("/spaces/{$space->slug}/entries?type=subscription")
            ->assertOk()
            ->assertSee('ChatGPT Plus');

        $this->get("/spaces/{$space->slug}/entries/{$subscription->id}")
            ->assertOk()
            ->assertSee('ChatGPT Plus');

        $this->get("/spaces/{$space->slug}/entries?type=work_log")
            ->assertOk()
            ->assertSee('ISSL CRM Deployment Log')
            ->assertSee('https://github.com/Imtiaze/vault-manager');
    }

    public function test_entry_supports_schemaless_object_sections_with_encrypted_secrets(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $space = Space::create([
            'name' => 'Merits Eye',
            'color_code' => '#06B6D4',
        ]);

        $entry = Entry::create([
            'space_id' => $space->id,
            'title' => 'Client Portal',
            'type' => 'project',
        ]);

        $createRes = $this->postJson("/spaces/{$space->slug}/entries/{$entry->id}/sections", [
            'parent_id' => 'root',
            'title' => 'SMS Gateway',
            'description' => 'Primary SMS provider for OTP.',
            'fields' => [
                ['key' => 'Provider', 'value' => 'SSL Wireless', 'is_secret' => false],
                ['key' => 'API Token', 'value' => 'secret-token-123', 'is_secret' => true],
            ],
        ])->assertCreated();

        $sectionId = $createRes->json('section_id');
        $this->assertNotEmpty($sectionId);

        // Child node chained to SMS Gateway + independent node
        $this->postJson("/spaces/{$space->slug}/entries/{$entry->id}/sections", [
            'parent_id' => $sectionId,
            'title' => 'SMS Sender IDs',
            'description' => 'Approved masking IDs.',
            'fields' => [
                ['key' => 'Sender ID', 'value' => 'MERITS', 'is_secret' => false],
            ],
        ])->assertCreated();

        $this->postJson("/spaces/{$space->slug}/entries/{$entry->id}/sections", [
            'parent_id' => 'none',
            'title' => 'Independent Note',
            'description' => 'Standalone block with no parent chain.',
            'fields' => [
                ['key' => 'Ref', 'value' => 'IND-01', 'is_secret' => false],
            ],
        ])->assertCreated();

        $this->get("/spaces/{$space->slug}/entries/{$entry->id}")
            ->assertOk()
            ->assertSee('Primary SMS provider for OTP.')
            ->assertSee('Independent Objects');

        // Secret must be encrypted in DB and masked in publicSections()
        $fresh = $entry->fresh();
        $rawStored = $fresh->sections[0]['fields'][1]['value'];
        $this->assertNotSame('secret-token-123', $rawStored);
        $this->assertNull($fresh->publicSections()[0]['fields'][1]['value']);

        // Update with blank secret preserves existing encrypted secret
        $this->putJson("/spaces/{$space->slug}/entries/{$entry->id}/sections/{$sectionId}", [
            'title' => 'SMS Gateway Updated',
            'fields' => [
                ['key' => 'Provider', 'value' => 'SSL Wireless', 'is_secret' => false],
                ['key' => 'API Token', 'value' => '', 'is_secret' => true],
            ],
        ])->assertOk();

        // Reveal decrypts and returns the secret
        $this->postJson("/entries/{$entry->id}/sections/{$sectionId}/reveal")
            ->assertOk()
            ->assertJsonPath('fields.1.value', 'secret-token-123');

        // Delete removes the section
        $this->deleteJson("/spaces/{$space->slug}/entries/{$entry->id}/sections/{$sectionId}")
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertCount(2, $entry->fresh()->publicSections());
    }

    public function test_quick_add_section_from_entries_page_adds_custom_entry_type(): void
    {
        $this->actingAs(User::factory()->create());
        $space = Space::create([
            'name' => 'Stynero',
            'slug' => 'stynero',
            'color_code' => '#6366F1',
            'is_active' => true,
        ]);

        $this->postJson("/spaces/{$space->slug}/sections", [
            'label' => 'Marketing',
            'fields' => 'channel, budget',
        ])->assertCreated()->assertJsonPath('slug', 'marketing');

        $options = $space->fresh()->allEntryTypeOptions();
        $this->assertSame('Marketing', $options['marketing'] ?? null);

        $this->putJson("/spaces/{$space->slug}/sections/marketing", [
            'label' => 'Growth & Ads',
        ])->assertOk()->assertJsonPath('label', 'Growth & Ads');

        $this->assertSame('Growth & Ads', $space->fresh()->allEntryTypeOptions()['marketing'] ?? null);

        $this->deleteJson("/spaces/{$space->slug}/sections/marketing")
            ->assertOk()
            ->assertJsonPath('deleted', true);

        $this->assertArrayNotHasKey('marketing', $space->fresh()->allEntryTypeOptions());
    }
}
