<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class VaultPinTest extends TestCase
{
    use RefreshDatabase;

    public function test_vault_pin_protects_secret_reveals_with_configurable_timeout(): void
    {
        $user = User::factory()->create([
            'password' => 'master-secret-123',
        ]);
        $this->actingAs($user);

        $space = Space::create([
            'name' => 'Stynero',
            'slug' => 'stynero',
            'color_code' => '#6366F1',
            'is_active' => true,
        ]);

        $entry = Entry::create([
            'space_id' => $space->id,
            'title' => 'Server Node',
            'type' => 'project',
            'sections' => [
                [
                    'id' => 'sec_1',
                    'parent_id' => 'root',
                    'title' => 'cPanel',
                    'description' => '',
                    'fields' => [
                        ['key' => 'Password', 'value' => Crypt::encryptString('super-pass-99'), 'is_secret' => true],
                    ],
                ],
            ],
        ]);

        // Set 4-digit PIN with default timeout 0 (Ask Every Time)
        $this->put('/account/vault-pin', [
            'current_password' => 'master-secret-123',
            'vault_pin' => '4829',
            'vault_pin_confirmation' => '4829',
            'vault_pin_timeout' => '0',
        ])->assertRedirect();

        $this->assertTrue($user->fresh()->hasVaultPin());
        $this->assertSame(0, $user->fresh()->vault_pin_timeout);

        // Reveal without PIN -> 423 Locked
        $this->postJson("/entries/{$entry->id}/sections/sec_1/reveal")
            ->assertStatus(423)
            ->assertJsonPath('pin_required', true);

        // Wrong PIN -> 422
        $this->postJson("/entries/{$entry->id}/sections/sec_1/reveal", [], ['X-Vault-Pin' => '0000'])
            ->assertStatus(422)
            ->assertJsonPath('pin_required', true);

        // Correct PIN -> 200 with decrypted value
        $this->postJson("/entries/{$entry->id}/sections/sec_1/reveal", [], ['X-Vault-Pin' => '4829'])
            ->assertOk()
            ->assertJsonPath('fields.0.value', 'super-pass-99');

        // Because timeout is 0 (Ask Every Time), next reveal still requires PIN
        $this->postJson("/entries/{$entry->id}/sections/sec_1/reveal")
            ->assertStatus(423);

        // Change timeout to 5 minutes (keeping existing PIN)
        $this->put('/account/vault-pin', [
            'current_password' => 'master-secret-123',
            'vault_pin_timeout' => '5',
        ])->assertRedirect();

        // First reveal with PIN unlocks for 5 minutes
        $this->postJson("/entries/{$entry->id}/sections/sec_1/reveal", [], ['X-Vault-Pin' => '4829'])
            ->assertOk();

        // Second reveal within 5 minutes succeeds without PIN header
        $this->postJson("/entries/{$entry->id}/sections/sec_1/reveal")
            ->assertOk()
            ->assertJsonPath('fields.0.value', 'super-pass-99');

        // Remove PIN
        $this->delete('/account/vault-pin', [
            'current_password' => 'master-secret-123',
        ])->assertRedirect();

        $this->assertFalse($user->fresh()->hasVaultPin());
    }
}
