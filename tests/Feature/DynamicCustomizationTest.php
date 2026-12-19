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
}
