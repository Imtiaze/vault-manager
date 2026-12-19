<?php

namespace Tests\Feature;

use App\Enums\ActivityAction;
use App\Models\BankAccount;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BankAccountModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_bank_account_crud_keeps_quick_info_visible_and_encrypts_secrets(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $space = Space::create(['name' => 'Personal', 'color_code' => '#8B5CF6']);

        $this->postJson("/spaces/{$space->slug}/bank-accounts", [
            'institution_name' => 'Dhaka Bank',
            'account_type' => 'bank',
            'account_holder' => 'Imtiaze Ahammed',
            'account_number' => '2011500012345',
            'branch_name' => 'Uttara',
            'routing_number' => '090264631',
            'swift_code' => 'DHBLBDDH',
            'currency' => 'BDT',
            'ibanking_username' => 'imtiaze_db',
            'ibanking_password' => 'BankPass!99',
            'card_number' => '4111222233334444',
            'card_expiry' => '08/29',
            'pin_or_tpin' => '4321',
        ])->assertCreated();

        $account = BankAccount::firstOrFail();

        // Raw DB columns for secrets are encrypted
        $raw = DB::table('bank_accounts')->where('id', $account->id)->first();
        $this->assertNotSame('BankPass!99', $raw->ibanking_password);
        $this->assertNotSame('4321', $raw->pin_or_tpin);

        // Index shows quick info but hides secrets
        $index = $this->getJson("/spaces/{$space->slug}/bank-accounts");
        $index->assertOk()
            ->assertJsonPath('bank_accounts.0.account_number', '2011500012345')
            ->assertJsonPath('bank_accounts.0.routing_number', '090264631');
        $this->assertArrayNotHasKey('ibanking_password', $index->json('bank_accounts.0'));
        $this->assertArrayNotHasKey('pin_or_tpin', $index->json('bank_accounts.0'));

        // Blank secrets on update preserve existing encrypted values
        $this->putJson("/spaces/{$space->slug}/bank-accounts/{$account->id}", [
            'institution_name' => 'Dhaka Bank PLC',
            'account_type' => 'bank',
            'account_number' => '2011500012345',
            'ibanking_password' => '',
            'pin_or_tpin' => '',
        ])->assertOk();

        $this->assertSame('BankPass!99', $account->fresh()->ibanking_password);
        $this->assertSame('4321', $account->fresh()->pin_or_tpin);

        // Reveal logs viewed_credential and returns decrypted secrets
        $this->postJson("/bank-accounts/{$account->id}/reveal")
            ->assertOk()
            ->assertJson([
                'ibanking_username' => 'imtiaze_db',
                'ibanking_password' => 'BankPass!99',
                'card_number' => '4111222233334444',
                'pin_or_tpin' => '4321',
            ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'space_id' => $space->id,
            'action' => ActivityAction::ViewedCredential->value,
            'subject_id' => $account->id,
        ]);
    }
}
