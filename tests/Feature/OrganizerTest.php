<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Organizer;
use App\Models\OrganizerAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrganizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_get_organizer_list(): void
    {
        $organizer = Organizer::factory()->create([
            'name' => 'Jatril Run Organizer',
        ]);

        $response = $this->getJson('/api/organizers');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'List organizer berhasil diambil',
                'data' => [
                    [
                        'id' => $organizer->id,
                        'name' => 'Jatril Run Organizer',
                        'logo' => null,
                        'description' => $organizer->description,
                        'email' => $organizer->email,
                        'phone_number' => $organizer->phone_number,
                    ],
                ],
            ]);
    }

    public function test_anyone_can_get_organizer_detail(): void
    {
        $organizer = Organizer::factory()->create();

        $response = $this->getJson("/api/organizers/{$organizer->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Detail organizer berhasil diambil',
                'data' => [
                    'id' => $organizer->id,
                    'name' => $organizer->name,
                    'logo' => null,
                    'description' => $organizer->description,
                    'email' => $organizer->email,
                    'phone_number' => $organizer->phone_number,
                ],
            ]);
    }

    public function test_detail_returns_not_found_for_unknown_organizer(): void
    {
        $response = $this->getJson('/api/organizers/00000000-0000-0000-0000-000000000000');

        $response->assertStatus(404)
            ->assertJson([
                'message' => 'Organizer tidak ditemukan',
            ]);
    }

    public function test_super_admin_can_create_organizer(): void
    {
        $superAdmin = User::factory()->create([
            'role' => UserRole::SuperAdmin->value,
        ]);

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/organizers', [
                'name' => 'New Organizer',
                'description' => 'Organizer description',
                'email' => 'organizer@example.com',
                'phone_number' => '081234567890',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Organizer berhasil dibuat',
                'data' => [
                    'name' => 'New Organizer',
                    'description' => 'Organizer description',
                    'email' => 'organizer@example.com',
                    'phone_number' => '081234567890',
                ],
            ]);

        $this->assertDatabaseHas('organizers', [
            'name' => 'New Organizer',
            'email' => 'organizer@example.com',
        ]);
    }

    public function test_super_admin_can_create_organizer_with_logo(): void
    {
        Storage::fake('public');
        $superAdmin = User::factory()->create([
            'role' => UserRole::SuperAdmin->value,
        ]);
        $logo = UploadedFile::fake()->image('organizer-logo.jpg');

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->post('/api/organizers', [
                'name' => 'Organizer With Logo',
                'logo' => $logo,
                'description' => 'Organizer with uploaded logo',
                'email' => 'logo-organizer@example.com',
                'phone_number' => '081234567890',
            ]);

        $organizer = Organizer::query()
            ->where('email', 'logo-organizer@example.com')
            ->firstOrFail();

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Organizer berhasil dibuat',
                'data' => [
                    'id' => $organizer->id,
                    'name' => 'Organizer With Logo',
                    'logo' => Storage::disk('public')->url($organizer->logo),
                ],
            ]);

        $this->assertNotNull($organizer->logo);
        Storage::disk('public')->assertExists($organizer->logo);
    }

    public function test_non_super_admin_cannot_create_organizer(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::Admin->value,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/organizers', []);

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Akses ini diperuntukan untuk Super Admin',
            ]);
    }

    public function test_super_admin_can_update_organizer(): void
    {
        $superAdmin = User::factory()->create([
            'role' => UserRole::SuperAdmin->value,
        ]);
        $organizer = Organizer::factory()->create();

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->patchJson("/api/organizers/{$organizer->id}", [
                'name' => 'Updated Organizer',
                'phone_number' => '081111111111',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Organizer berhasil diupdate',
                'data' => [
                    'id' => $organizer->id,
                    'name' => 'Updated Organizer',
                    'phone_number' => '081111111111',
                ],
            ]);

        $this->assertDatabaseHas('organizers', [
            'id' => $organizer->id,
            'name' => 'Updated Organizer',
            'phone_number' => '081111111111',
        ]);
    }

    public function test_super_admin_can_delete_organizer(): void
    {
        $superAdmin = User::factory()->create([
            'role' => UserRole::SuperAdmin->value,
        ]);
        $organizer = Organizer::factory()->create();

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->deleteJson("/api/organizers/{$organizer->id}");

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Organizer berhasil dihapus',
            ]);

        $this->assertSoftDeleted('organizers', [
            'id' => $organizer->id,
        ]);
    }

    public function test_super_admin_can_manage_organizer_admins(): void
    {
        $superAdmin = User::factory()->create([
            'role' => UserRole::SuperAdmin->value,
        ]);
        $organizer = Organizer::factory()->create();
        $admin = User::factory()->create([
            'role' => UserRole::Admin->value,
            'name' => 'Organizer Admin',
        ]);

        $addResponse = $this->actingAs($superAdmin, 'sanctum')
            ->postJson("/api/organizers/{$organizer->id}/admins", [
                'organizer_id' => $organizer->id,
                'admin_id' => $admin->id,
                'position' => 'Coordinator',
            ]);

        $addResponse->assertStatus(201)
            ->assertJson([
                'message' => 'Admin organizer berhasil ditambahkan',
                'data' => [
                    'organizer_id' => $organizer->id,
                    'user_id' => $admin->id,
                    'name' => 'Organizer Admin',
                    'email' => $admin->email,
                ],
            ]);

        $organizerAdmin = OrganizerAdmin::query()->firstOrFail();

        $listResponse = $this->actingAs($superAdmin, 'sanctum')
            ->getJson("/api/organizers/{$organizer->id}/admins");

        $listResponse->assertStatus(200)
            ->assertJson([
                'message' => 'List admin organizer berhasil diambil',
                'data' => [
                    [
                        'id' => $organizerAdmin->id,
                        'organizer_id' => $organizer->id,
                        'user_id' => $admin->id,
                        'name' => 'Organizer Admin',
                    ],
                ],
            ]);

        $updateResponse = $this->actingAs($superAdmin, 'sanctum')
            ->patchJson("/api/organizers/{$organizer->id}/admins/{$admin->id}", [
                'position' => 'Manager',
            ]);

        $updateResponse->assertStatus(200)
            ->assertJson([
                'message' => 'Admin organizer berhasil diupdate',
            ]);

        $this->assertDatabaseHas('organizer_admins', [
            'id' => $organizerAdmin->id,
            'position' => 'Manager',
        ]);

        $deleteResponse = $this->actingAs($superAdmin, 'sanctum')
            ->deleteJson("/api/organizers/{$organizer->id}/admins/{$admin->id}");

        $deleteResponse->assertStatus(200)
            ->assertJson([
                'message' => 'Admin organizer berhasil dihapus',
            ]);

        $this->assertSoftDeleted('organizer_admins', [
            'id' => $organizerAdmin->id,
        ]);
    }
}
