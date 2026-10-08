<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\EmergencyContact;
use App\Models\Runner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_get_profile(): void
    {
        $response = $this->getJson('/api/profiles/me');

        $response->assertStatus(401);
    }

    public function test_runner_can_get_profile_successfully(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Runner->value,
            'phone_number' => '08123456789',
            'profile_status' => true,
        ]);

        $runner = Runner::factory()->create([
            'id' => $user->id,
            'gender' => 'male',
            'date_of_birth' => '1995-05-15',
            'id_card' => '3201234567890001',
            'type_id_card' => 'ktp',
            'blood_type' => 'O',
        ]);

        $emergencyContact = EmergencyContact::factory()->create([
            'runner_id' => $runner->id,
            'contact_name' => 'Jane Doe',
            'relationship' => 'Spouse',
            'phone_number' => '08123456789',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/profiles/me');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profile runner berhasil diambil',
                'data' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone_number' => '08123456789',
                    'gender' => 'male',
                    'date_of_birth' => '1995-05-15',
                    'id_card' => '3201234567890001',
                    'type_id_card' => 'ktp',
                    'blood_type' => 'O',
                    'profile_status' => true,
                    'emergency_contacts' => [
                        [
                            'contact_name' => 'Jane Doe',
                            'relationship' => 'Spouse',
                            'phone_number' => '08123456789',
                        ],
                    ],
                ],
            ]);
    }

    public function test_runner_without_profile_returns_not_found(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Runner->value,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/profiles/me');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Runner tidak ditemukan',
            ]);
    }

    public function test_runner_can_create_profile_successfully(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Runner->value,
            'profile_status' => false,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/profiles/me', [
                'phone_number' => '081234567890',
                'gender' => 'male',
                'date_of_birth' => '1995-05-15',
                'id_card' => '3201234567890001',
                'type_id_card' => 'ktp',
                'blood_type' => 'O',
                'emergency_contacts' => [
                    [
                        'contact_name' => 'Jane Doe',
                        'relationship' => 'Spouse',
                        'phone_number' => '08123456789',
                    ],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'message' => 'Profile runner berhasil dibuat',
                'data' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone_number' => '081234567890',
                    'gender' => 'male',
                    'date_of_birth' => '1995-05-15',
                    'id_card' => '3201234567890001',
                    'type_id_card' => 'ktp',
                    'blood_type' => 'O',
                    'profile_status' => true,
                    'emergency_contacts' => [
                        [
                            'contact_name' => 'Jane Doe',
                            'relationship' => 'Spouse',
                            'phone_number' => '08123456789',
                        ],
                    ],
                ],
            ]);
    }

    public function test_runner_can_update_profile_successfully(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Runner->value,
            'phone_number' => '081234567890',
            'profile_status' => true,
        ]);

        $runner = Runner::factory()->create([
            'id' => $user->id,
            'gender' => 'male',
            'date_of_birth' => '1995-05-15',
            'id_card' => '3201234567890001',
            'type_id_card' => 'ktp',
            'blood_type' => 'O',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/profiles/me', [
                'name' => 'Updated Name',
                'blood_type' => 'A',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profile runner berhasil diupdate',
                'data' => [
                    'name' => 'Updated Name',
                    'blood_type' => 'A',
                ],
            ]);
    }

    public function test_admin_can_get_runner_profile_by_id(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin->value,
        ]);

        $user = User::factory()->create([
            'role' => UserRole::Runner->value,
        ]);

        $runner = Runner::factory()->create([
            'id' => $user->id,
            'gender' => 'female',
            'blood_type' => 'B',
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/profiles/{$user->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profile runner berhasil diambil',
                'data' => [
                    'name' => $user->name,
                    'gender' => 'female',
                    'blood_type' => 'B',
                ],
            ]);
    }

    public function test_runner_try_to_get_profile_runner_as_admin_by_id(): void
    {
        $runner1 = User::factory()->create([
            'role' => UserRole::Runner->value,
        ]);

        $user = User::factory()->create([
            'role' => UserRole::Runner->value,
        ]);

        $runner = Runner::factory()->create([
            'id' => $user->id,
            'gender' => 'female',
            'blood_type' => 'B',
        ]);

        $response = $this->actingAs($runner1, 'sanctum')
            ->getJson("/api/profiles/{$user->id}");

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Akses ini diperuntukan untuk Admin dan Super Admin',
            ]);
    }

    public function test_super_admin_can_get_runner_profile_by_id(): void
    {
        $superAdmin = User::factory()->create([
            'role' => UserRole::SuperAdmin->value,
        ]);

        $user = User::factory()->create([
            'role' => UserRole::Runner->value,
        ]);

        $runner = Runner::factory()->create([
            'id' => $user->id,
            'gender' => 'female',
            'blood_type' => 'B',
        ]);

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->getJson("/api/profiles/{$user->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Profile runner berhasil diambil',
                'data' => [
                    'name' => $user->name,
                    'gender' => 'female',
                    'blood_type' => 'B',
                ],
            ]);
    }
}
