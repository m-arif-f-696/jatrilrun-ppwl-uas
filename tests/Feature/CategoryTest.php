<?php

namespace Tests\Feature;

use App\Enums\EventRole;
use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\MandatoryGear;
use App\Models\Organizer;
use App\Models\Registration;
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

    public function test_event_detail_includes_category_mandatory_gears(): void
    {
        $category = $this->createCategory();
        MandatoryGear::query()->create([
            'event_id' => $category->event_id,
            'category_id' => $category->id,
            'gear_name' => 'Headlamp',
            'is_required' => true,
        ]);

        $response = $this->getJson("/api/events/{$category->event->slug}");

        $response->assertOk()
            ->assertJsonPath('data.categories.0.mandatory_gears.0.gear_name', 'Headlamp')
            ->assertJsonPath('data.categories.0.mandatory_gears.0.is_required', true);
    }

    public function test_event_editor_can_create_category_with_mandatory_gears(): void
    {
        [$event, $admin] = $this->createEventAdmin();
        $categoryType = CategoryType::query()->firstOrCreate(
            ['name' => '21K'],
            ['distance_km' => 21]
        );

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/categories', [
                'event_id' => $event->id,
                'category_type_id' => $categoryType->id,
                'price' => 200000,
                'quota' => 50,
                'mandatory_gears' => [
                    ['name' => 'Hydration Vest', 'is_required' => true],
                    ['name' => 'Whistle', 'is_required' => false],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonCount(2, 'data.mandatory_gears');

        $this->assertDatabaseHas('mandatory_gears', [
            'event_id' => $event->id,
            'gear_name' => 'Hydration Vest',
            'is_required' => true,
        ]);
    }

    public function test_event_editor_can_update_and_clear_category_mandatory_gears(): void
    {
        $category = $this->createCategory();
        MandatoryGear::query()->create([
            'event_id' => $category->event_id,
            'category_id' => $category->id,
            'gear_name' => 'Old Gear',
            'is_required' => true,
        ]);
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        EventAdmin::query()->create([
            'event_id' => $category->event_id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Edit->value,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/categories/{$category->id}", [
                'price' => 175000,
                'mandatory_gears' => [
                    ['name' => 'Windbreaker', 'is_required' => false],
                ],
            ])
            ->assertOk()
            ->assertJsonCount(1, 'data.mandatory_gears')
            ->assertJsonPath('data.mandatory_gears.0.gear_name', 'Windbreaker')
            ->assertJsonPath('data.mandatory_gears.0.is_required', false);

        $this->assertDatabaseMissing('mandatory_gears', [
            'category_id' => $category->id,
            'gear_name' => 'Old Gear',
        ]);
        $this->assertDatabaseHas('mandatory_gears', [
            'category_id' => $category->id,
            'gear_name' => 'Windbreaker',
            'is_required' => false,
        ]);

        // Clearing all mandatory gears with an empty array
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/categories/{$category->id}", [
                'mandatory_gears' => [],
            ])
            ->assertOk()
            ->assertJsonCount(0, 'data.mandatory_gears');

        $this->assertDatabaseCount('mandatory_gears', 0);
    }

    public function test_category_quota_stays_dynamic_while_max_participant_remains_static(): void
    {
        [$event, $admin] = $this->createEventAdmin();
        $event->update([
            'status' => 'published',
            'registration_open_at' => now()->subDay(),
            'registration_close_at' => now()->addDays(7),
        ]);

        $categoryType = CategoryType::query()->firstOrCreate(
            ['name' => '10K'],
            ['distance_km' => 10]
        );

        // Create category sending only quota=1 (without max_participant)
        $createResponse = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/categories', [
                'event_id' => $event->id,
                'category_type_id' => $categoryType->id,
                'price' => 100000,
                'quota' => 1,
            ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.max_participant', 1)
            ->assertJsonPath('data.quota', 1);

        $categoryId = $createResponse->json('data.id');

        $runner = User::factory()->create(['role' => UserRole::Runner->value]);

        // Runner registers -> max_participant remains 1, quota dynamically becomes 0
        $registerResponse = $this->actingAs($runner, 'sanctum')
            ->postJson('/api/registrations', [
                'event_id' => $event->id,
                'category_id' => $categoryId,
            ]);

        $registerResponse->assertCreated();
        $registrationId = $registerResponse->json('data.id');

        $this->assertDatabaseHas('categories', [
            'id' => $categoryId,
            'max_participant' => 1,
            'quota' => 0,
        ]);

        // Second runner cannot register because quota is full
        $otherRunner = User::factory()->create(['role' => UserRole::Runner->value]);
        $this->actingAs($otherRunner, 'sanctum')
            ->postJson('/api/registrations', [
                'event_id' => $event->id,
                'category_id' => $categoryId,
            ])
            ->assertStatus(400)
            ->assertJsonPath('message', 'Kuota kategori sudah penuh.');

        // First runner cancels -> quota dynamically returns to 1, max_participant stays 1
        $this->actingAs($runner, 'sanctum')
            ->postJson("/api/registrations/{$registrationId}/cancel")
            ->assertOk();

        $this->assertDatabaseHas('categories', [
            'id' => $categoryId,
            'max_participant' => 1,
            'quota' => 1,
        ]);
    }

    public function test_event_detail_returns_remaining_quota_calculated_by_category_quota_service(): void
    {
        $category = $this->createCategory();
        $category->update(['max_participant' => 10, 'quota' => 10]);

        Registration::query()->create([
            'event_id' => $category->event_id,
            'category_id' => $category->id,
            'runner_id' => User::factory()->create(['role' => UserRole::Runner->value])->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);
        Registration::query()->create([
            'event_id' => $category->event_id,
            'category_id' => $category->id,
            'runner_id' => User::factory()->create(['role' => UserRole::Runner->value])->id,
            'status' => RegistrationStatus::WAITING_PAYMENT->value,
            'slot_reserved_until' => now()->addMinutes(15),
        ]);
        Registration::query()->create([
            'event_id' => $category->event_id,
            'category_id' => $category->id,
            'runner_id' => User::factory()->create(['role' => UserRole::Runner->value])->id,
            'status' => RegistrationStatus::WAITING_PAYMENT->value,
            'slot_reserved_until' => now()->subMinutes(5),
        ]);

        $event = Event::query()->findOrFail($category->event_id);

        $this->getJson("/api/events/{$event->slug}")
            ->assertOk()
            ->assertJsonPath('data.categories.0.max_participant', 10)
            ->assertJsonPath('data.categories.0.quota', 8);
    }

    public function test_updating_category_rejects_max_participant_below_registered_participants(): void
    {
        $category = $this->createCategory();
        $category->update(['max_participant' => 10, 'quota' => 10]);

        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        EventAdmin::query()->create([
            'event_id' => $category->event_id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Edit->value,
        ]);

        for ($i = 0; $i < 3; $i++) {
            Registration::query()->create([
                'event_id' => $category->event_id,
                'category_id' => $category->id,
                'runner_id' => User::factory()->create(['role' => UserRole::Runner->value])->id,
                'status' => RegistrationStatus::VERIFIED->value,
            ]);
        }

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/categories/{$category->id}", [
                'max_participant' => 2,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['max_participant']);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'max_participant' => 10,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/categories/{$category->id}", [
                'max_participant' => 5,
            ])
            ->assertOk()
            ->assertJsonPath('data.max_participant', 5)
            ->assertJsonPath('data.quota', 2);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'max_participant' => 5,
            'quota' => 2,
        ]);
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
