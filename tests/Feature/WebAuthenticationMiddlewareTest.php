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
        $dashboards = [
            UserRole::SuperAdmin->value => 'superadmin.overview',
            UserRole::Admin->value => 'admin.overview',
            UserRole::Runner->value => 'runner',
        ];

        foreach ($dashboards as $role => $expectedRoute) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('login'))
                ->assertRedirect(route($expectedRoute));

            $this->actingAs($user)
                ->get(route('register'))
                ->assertRedirect(route($expectedRoute));
        }
    }

    public function test_guest_users_cannot_access_protected_web_pages(): void
    {
        $this->get(route('runner'))->assertRedirect(route('login'));
        $this->get(route('admin.overview'))->assertRedirect(route('login'));
    }

    public function test_logged_out_users_cannot_access_protected_web_pages(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Runner->value,
            'profile_status' => true,
        ]);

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

    public function test_runner_with_incomplete_profile_is_redirected_from_runner_pages_to_complete_profile(): void
    {
        $runner = User::factory()->create([
            'role' => UserRole::Runner->value,
            'profile_status' => false,
        ]);

        $this->actingAs($runner)->get(route('runner'))->assertRedirect(route('complete-profile'));
        $this->actingAs($runner)->get(route('runner.events'))->assertRedirect(route('complete-profile'));
        $this->actingAs($runner)->get(route('runner.profile'))->assertRedirect(route('complete-profile'));
    }

    public function test_runner_with_incomplete_profile_can_access_complete_profile(): void
    {
        $runner = User::factory()->create([
            'role' => UserRole::Runner->value,
            'profile_status' => false,
        ]);

        $this->actingAs($runner)
            ->get(route('complete-profile'))
            ->assertOk();
    }

    public function test_runner_with_completed_profile_is_redirected_from_complete_profile_to_runner(): void
    {
        $runner = User::factory()->create([
            'role' => UserRole::Runner->value,
            'profile_status' => true,
        ]);

        $this->actingAs($runner)
            ->get(route('complete-profile'))
            ->assertRedirect(route('runner'));
    }

    public function test_guest_cannot_access_complete_profile(): void
    {
        $this->get(route('complete-profile'))
            ->assertRedirect(route('login'));
    }
}
