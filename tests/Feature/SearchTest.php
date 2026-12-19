<?php

namespace Tests\Feature;

use App\Enums\CredentialType;
use App\Enums\EntryType;
use App\Models\BankAccount;
use App\Models\Credential;
use App\Models\Entry;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_global_search(): void
    {
        $this->get('/search?q=tin')->assertRedirect('/login');
    }

    public function test_global_search_finds_metadata_bank_accounts_and_hides_credential_secrets(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $space = Space::create([
            'name' => 'Stynero',
            'color_code' => '#6366F1',
            'enabled_modules' => ['entries', 'credentials', 'bank_accounts', 'partners'],
        ]);

        Entry::create([
            'space_id' => $space->id,
            'title' => 'Warehouse & Office',
            'type' => EntryType::Asset,
            'metadata' => ['postal_code' => '1230', 'city' => 'Dhaka'],
        ]);

        BankAccount::create([
            'space_id' => $space->id,
            'institution_name' => 'Stynero bKash',
            'account_type' => 'mobile_wallet',
            'account_number' => '01700000000',
            'pin_or_tpin' => '9988',
        ]);

        Credential::create([
            'space_id' => $space->id,
            'label' => 'Stynero cPanel',
            'credential_type' => CredentialType::Hosting,
            'host_or_url' => 'https://sg1.exonhost.com:2083',
            'username' => 'stynerob',
            'password' => 'SecretPass!',
        ]);

        $this->getJson('/search?q=1230')
            ->assertOk()
            ->assertJsonPath('entries.0.title', 'Warehouse & Office')
            ->assertJsonPath('entries.0.metadata.postal_code', '1230');

        $bankRes = $this->getJson('/search?q=bKash')->assertOk();
        $bankRes->assertJsonPath('bank_accounts.0.account_number', '01700000000');
        $this->assertArrayNotHasKey('pin_or_tpin', $bankRes->json('bank_accounts.0'));

        $credRes = $this->getJson('/search?q=cPanel')->assertOk();
        $credRes->assertJsonPath('credentials.0.label', 'Stynero cPanel');
        $this->assertArrayNotHasKey('password', $credRes->json('credentials.0'));
        $this->assertArrayNotHasKey('username', $credRes->json('credentials.0'));

        // Multi-word search including Space name + space_id filtering
        $this->getJson('/search?q=stynero+1230')
            ->assertOk()
            ->assertJsonPath('entries.0.title', 'Warehouse & Office');

        $otherSpace = Space::create(['name' => 'Personal', 'color_code' => '#8B5CF6']);
        $this->getJson("/search?q=1230&space_id={$otherSpace->id}")
            ->assertOk()
            ->assertJsonCount(0, 'entries');
    }
}
