<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_for_vault_routes(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/spaces')->assertRedirect('/login');
        $this->get('/activity-logs')->assertRedirect('/login');
        $this->post('/attachments', [])->assertRedirect('/login');
    }

    public function test_registration_route_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@vault.local',
            'password' => 'secret123',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@vault.local',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'email' => 'admin@vault.local',
            'password' => 'secret123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'admin@vault.local',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => 'admin@vault.local',
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_authenticated_user_can_change_password(): void
    {
        $user = User::factory()->create([
            'email' => 'ahammedimtiaze78@gmail.com',
            'password' => 'old-password-123',
        ]);

        $this->actingAs($user);

        $this->get('/account/password')->assertOk();

        // Wrong current password fails
        $this->put('/account/password', [
            'current_password' => 'wrong-current',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ])->assertSessionHasErrors('current_password');

        // Valid update succeeds
        $this->put('/account/password', [
            'current_password' => 'old-password-123',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ])->assertSessionHasNoErrors();

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'ahammedimtiaze78@gmail.com',
            'password' => 'new-password-456',
        ])->assertRedirect('/');
    }
}
