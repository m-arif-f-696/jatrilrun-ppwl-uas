<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthenticationMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_users_are_redirected_from_login_to_their_role_dashboard(): void
    {
        $roleDashboard = [
            UserRole::SuperAdmin->value => route('admin.overview'),
            UserRole::Admin->value => route('admin.overview'),
            UserRole::Runner->value => route('runner'),
        ];

        foreach ($roleDashboard as $role => $dashboard) {
            $user = User::factory()->create(['role' => $role]);

            $response = $this->actingAs($user)->get(route('login'));

            $response->assertRedirect($dashboard);
            $this->flushSession();
        }
    }

    public function test_guest_users_cannot_access_protected_web_pages(): void
    {
        $this->get(route('runner'))->assertRedirect(route('login'));
        $this->get(route('admin.overview'))->assertRedirect(route('login'));
    }

    public function test_logged_out_users_cannot_access_protected_web_pages(): void
    {
        $user = User::factory()->create(['role' => UserRole::Runner->value]);

        $this->actingAs($user)->get(route('runner'))->assertStatus(200);
        auth()->logout();

        $this->get(route('runner'))->assertRedirect(route('login'));
    }

    public function test_users_cannot_access_a_different_role_dashboard(): void
    {
        $runner = User::factory()->create(['role' => UserRole::Runner->value]);

        $this->actingAs($runner)
            ->get(route('admin.overview'))
            ->assertForbidden();
    }
}
