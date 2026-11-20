<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\CategoryType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_list_category_types_with_resource_fields(): void
    {
        $categoryType = $this->createCategoryType();

        $response = $this->getJson('/api/categories-type');

        $response->assertOk()
            ->assertJsonPath('message', 'List tipe kategori berhasil diambil')
            ->assertJsonPath('data.0.id', $categoryType->id)
            ->assertJsonPath('data.0.name', '10K')
            ->assertJsonPath('data.0.color', '#FF0000')
            ->assertJsonPath('data.0.distance_km', 10);
    }

    public function test_admin_can_create_category_type(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/categories-type', [
                'name' => 'Ultra',
                'color' => '#000000',
                'distance_km' => 50,
            ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Tipe kategori berhasil dibuat')
            ->assertJsonPath('data.name', 'Ultra')
            ->assertJsonPath('data.distance_km', 50);

        $this->assertDatabaseHas('category_types', [
            'name' => 'Ultra',
            'distance_km' => 50,
        ]);
    }

    public function test_non_admin_cannot_create_category_type(): void
    {
        $user = User::factory()->create(['role' => UserRole::Runner->value]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/categories-type', [
                'name' => 'Ultra',
                'distance_km' => 50,
            ]);

        $response->assertForbidden()
            ->assertJsonPath('message', 'Akses ini diperuntukan untuk Super Admin dan Admin');
    }

    public function test_admin_can_update_category_type(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $categoryType = $this->createCategoryType();

        $response = $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/categories-type/{$categoryType->id}", [
                'name' => 'Half Marathon',
                'distance_km' => 21,
            ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Tipe kategori berhasil diupdate')
            ->assertJsonPath('data.name', 'Half Marathon')
            ->assertJsonPath('data.distance_km', 21);

        $this->assertDatabaseHas('category_types', [
            'id' => $categoryType->id,
            'name' => 'Half Marathon',
            'distance_km' => 21,
        ]);
    }

    public function test_only_super_admin_can_delete_category_type(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $categoryType = $this->createCategoryType();

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/categories-type/{$categoryType->id}");

        $response->assertForbidden()
            ->assertJsonPath('message', 'Akses ini diperuntukan untuk Super Admin');
        $this->assertDatabaseHas('category_types', ['id' => $categoryType->id]);
    }

    public function test_super_admin_can_soft_delete_category_type(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $categoryType = $this->createCategoryType();

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->deleteJson("/api/categories-type/{$categoryType->id}");

        $response->assertOk()
            ->assertJsonPath('message', 'Tipe kategori berhasil dihapus');
        $this->assertSoftDeleted('category_types', ['id' => $categoryType->id]);
    }

    public function test_category_type_validation_is_returned_for_invalid_create_payload(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/categories-type', [
                'name' => '',
                'distance_km' => -1,
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'Validasi gagal')
            ->assertJsonStructure(['errors' => ['name', 'distance_km']]);
    }

    private function createCategoryType(): CategoryType
    {
        return CategoryType::query()->create([
            'name' => '10K',
            'color' => '#FF0000',
            'distance_km' => 10,
        ]);
    }
}
