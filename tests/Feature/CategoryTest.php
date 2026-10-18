<?php

namespace Tests\Feature;

use App\Enums\EventRole;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Organizer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_get_category_detail(): void
    {
        $category = $this->createCategory();

        $response = $this->getJson("/api/categories/{$category->id}");

        $response->assertOk()
            ->assertJsonPath('message', 'Detail kategori berhasil diambil')
            ->assertJsonPath('data.id', $category->id)
            ->assertJsonPath('data.category_type.name', '10K');
    }

    public function test_event_editor_can_create_category(): void
    {
        [$event, $admin] = $this->createEventAdmin();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/categories', [
                'event_id' => $event->id,
                'category_type_id' => CategoryType::query()->firstOrCreate([
                    'name' => '10K',
                ], [
                    'distance_km' => 10,
                ])->id,
                'price' => 100000,
                'max_participant' => 100,
            ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Kategori berhasil dibuat')
            ->assertJsonPath('data.price', '100000.00');

        $this->assertDatabaseHas('categories', [
            'event_id' => $event->id,
            'price' => 100000,
            'max_participant' => 100,
        ]);
    }

    public function test_event_editor_can_update_category(): void
    {
        $category = $this->createCategory();
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        EventAdmin::query()->create([
            'event_id' => $category->event_id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Edit->value,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/categories/{$category->id}", [
                'price' => 150000,
                'quota' => 75,
            ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Kategori berhasil diupdate')
            ->assertJsonPath('data.price', '150000.00');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'price' => 150000,
            'quota' => 75,
        ]);
    }

    public function test_view_permission_cannot_modify_category(): void
    {
        $category = $this->createCategory();
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        EventAdmin::query()->create([
            'event_id' => $category->event_id,
            'admin_id' => $admin->id,
            'permission' => EventRole::View->value,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/categories/{$category->id}", ['price' => 1]);

        $response->assertForbidden()
            ->assertJsonPath('message', 'Admin tidak memiliki izin untuk mengedit event');
    }

    public function test_event_editor_can_delete_category(): void
    {
        $category = $this->createCategory();
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        EventAdmin::query()->create([
            'event_id' => $category->event_id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Leader->value,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/categories/{$category->id}");

        $response->assertOk()
            ->assertJsonPath('message', 'Kategori berhasil dihapus');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    private function createCategory(): Category
    {
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Test Event',
            'status' => 'published',
        ]);
        $categoryType = CategoryType::query()->create([
            'name' => '10K',
            'color' => '#FF0000',
            'distance_km' => 10,
        ]);

        return Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $categoryType->id,
        ]);
    }

    private function createEventAdmin(): array
    {
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Test Event',
            'status' => 'draft',
        ]);
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Leader->value,
        ]);

        return [$event, $admin];
    }
}
