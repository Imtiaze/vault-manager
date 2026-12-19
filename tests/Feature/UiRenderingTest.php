<?php

namespace Tests\Feature;

use App\Models\Space;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiRenderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_authenticated_dark_mode_views_render_with_space_color_and_csrf_meta(): void
    {
        $this->seed();
        $user = User::where('email', 'ahammedimtiaze78@gmail.com')->firstOrFail();
        $space = Space::where('slug', 'stynero')->firstOrFail();

        $this->actingAs($user);

        $this->get('/')
            ->assertOk()
            ->assertSee('csrf-token', false)
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('Mobile Navigation', false)
            ->assertSee('Stynero');

        $this->get('/spaces')->assertOk()->assertSee('Manage Spaces');
        $this->get("/spaces/{$space->slug}")->assertOk()->assertSee('--space-color: #6366F1', false);
        $this->get("/spaces/{$space->slug}/entries")->assertOk()->assertSee('New Entry');
        $this->get("/spaces/{$space->slug}/credentials")->assertOk()->assertSee('Add Credential');
        $this->get("/spaces/{$space->slug}/partners")->assertOk()->assertSee('Add Partner');
        $this->get('/activity-logs')->assertOk()->assertSee('Activity Logs');
    }
}
