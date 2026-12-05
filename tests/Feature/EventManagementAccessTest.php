<?php

namespace Tests\Feature;

use App\Enums\EventRole;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Organizer;
use App\Models\OrganizerAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventManagementAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_any_event_without_being_an_event_admin(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        [, $event, $category] = $this->createEventWithAdmin(status: 'published');

        $this->assertDatabaseMissing('event_admins', ['admin_id' => $superAdmin->id]);

        $this->actingAs($superAdmin, 'sanctum')
            ->putJson("/api/events/{$event->id}", ['name' => 'Diubah Superadmin'])
            ->assertOk();

        $this->actingAs($superAdmin, 'sanctum')
            ->putJson("/api/categories/{$category->id}", ['price' => 250000])
            ->assertOk();

        $this->actingAs($superAdmin, 'sanctum')
            ->putJson("/api/categories/{$category->id}/route", ['distance_km' => 10])
            ->assertOk();

        $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/categories', [
                'event_id' => $event->id,
                'category_type_id' => $category->category_type_id,
                'price' => 100000,
                'quota' => 10,
            ])
            ->assertCreated();

        $this->actingAs($superAdmin, 'sanctum')
            ->patchJson("/api/events/{$event->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->actingAs($superAdmin, 'sanctum')
            ->deleteJson("/api/events/{$event->id}")
            ->assertOk();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'price' => 250000]);
        $this->assertSoftDeleted('events', ['id' => $event->id]);
    }

    public function test_super_admin_can_publish_an_event(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        [, $event] = $this->createEventWithAdmin(status: 'draft');

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->patchJson("/api/events/{$event->id}/publish");

        // Bukan 403: superadmin lolos otorisasi (syarat kelengkapan event tetap dicek oleh service).
        $this->assertNotSame(403, $response->status());
    }

    public function test_super_admin_can_create_event_for_any_organizer(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $organizer = Organizer::factory()->create();

        $response = $this->actingAs($superAdmin, 'sanctum')
            ->postJson('/api/events', [
                'organizer_id' => $organizer->id,
                'name' => 'Event Dibuat Superadmin',
                'type' => 'run',
                'start_date' => now()->addDays(20)->toDateString(),
                'end_date' => now()->addDays(21)->toDateString(),
            ]);

        $response->assertCreated();
        $this->assertDatabaseHas('events', ['name' => 'Event Dibuat Superadmin', 'created_by' => $superAdmin->id]);
        $this->assertDatabaseMissing('event_admins', ['admin_id' => $superAdmin->id]);
    }

    public function test_super_admin_sees_all_events_in_my_events_but_admin_only_sees_own(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        [$admin, $ownEvent] = $this->createEventWithAdmin(status: 'draft');
        [, $otherEvent] = $this->createEventWithAdmin(status: 'draft');

        $superIds = collect($this->actingAs($superAdmin, 'sanctum')->getJson('/api/events/my-events')->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($superIds->contains($ownEvent->id));
        $this->assertTrue($superIds->contains($otherEvent->id));

        $adminIds = collect($this->actingAs($admin, 'sanctum')->getJson('/api/events/my-events')->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($adminIds->contains($ownEvent->id));
        $this->assertFalse($adminIds->contains($otherEvent->id));
    }

    public function test_my_events_and_detail_include_the_admin_permission_per_event(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        [$admin, $leaderEvent] = $this->createEventWithAdmin(status: 'draft');
        [, $viewEvent] = $this->createEventWithAdmin(status: 'draft');
        EventAdmin::query()->create([
            'event_id' => $viewEvent->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::View->value,
        ]);

        $permissions = collect($this->actingAs($admin, 'sanctum')->getJson('/api/events/my-events')->assertOk()->json('data'))
            ->pluck('permission', 'id');

        $this->assertSame(EventRole::Leader->value, $permissions[$leaderEvent->id]);
        $this->assertSame(EventRole::View->value, $permissions[$viewEvent->id]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/events/{$viewEvent->slug}")
            ->assertOk()
            ->assertJsonPath('data.permission', EventRole::View->value);

        $superPermissions = collect($this->actingAs($superAdmin, 'sanctum')->getJson('/api/events/my-events')->assertOk()->json('data'))
            ->pluck('permission')
            ->unique()
            ->all();
        $this->assertSame(['SUPERADMIN'], $superPermissions);
    }

    public function test_event_organizer_can_be_changed_only_to_an_available_organizer(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        [$admin, $event] = $this->createEventWithAdmin(status: 'draft');
        $ownOrganizer = Organizer::factory()->create();
        $foreignOrganizer = Organizer::factory()->create();
        OrganizerAdmin::query()->create(['organizer_id' => $ownOrganizer->id, 'admin_id' => $admin->id, 'position' => 'staff']);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/events/{$event->id}", ['organizer_id' => $foreignOrganizer->id])
            ->assertStatus(422);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/events/{$event->id}", ['organizer_id' => $ownOrganizer->id])
            ->assertOk();
        $this->assertDatabaseHas('events', ['id' => $event->id, 'organizer_id' => $ownOrganizer->id]);

        $this->actingAs($superAdmin, 'sanctum')
            ->putJson("/api/events/{$event->id}", ['organizer_id' => $foreignOrganizer->id])
            ->assertOk();
        $this->assertDatabaseHas('events', ['id' => $event->id, 'organizer_id' => $foreignOrganizer->id]);
    }

    public function test_non_leader_edit_admin_cannot_change_event_organizer(): void
    {
        [, $event] = $this->createEventWithAdmin(status: 'draft');
        $editAdmin = User::factory()->create(['role' => UserRole::Admin->value]);
        $otherOrganizer = Organizer::factory()->create();

        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $editAdmin->id,
            'permission' => EventRole::Edit->value,
        ]);
        OrganizerAdmin::query()->create([
            'organizer_id' => $otherOrganizer->id,
            'admin_id' => $editAdmin->id,
            'position' => 'staff',
        ]);

        $this->actingAs($editAdmin, 'sanctum')
            ->getJson("/api/events/{$event->slug}")
            ->assertOk()
            ->assertJsonPath('data.organizer.id', $event->organizer_id);

        $this->actingAs($editAdmin, 'sanctum')
            ->putJson("/api/events/{$event->id}", ['organizer_id' => $otherOrganizer->id])
            ->assertForbidden();

        $this->assertDatabaseMissing('events', ['id' => $event->id, 'organizer_id' => $otherOrganizer->id]);
    }

    public function test_admin_without_event_permission_still_cannot_manage_event(): void
    {
        $outsider = User::factory()->create(['role' => UserRole::Admin->value]);
        [, $event, $category] = $this->createEventWithAdmin(status: 'draft');

        $this->actingAs($outsider, 'sanctum')
            ->putJson("/api/events/{$event->id}", ['name' => 'Tidak Boleh'])
            ->assertForbidden();

        $this->actingAs($outsider, 'sanctum')
            ->putJson("/api/categories/{$category->id}", ['price' => 1])
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Event, 2: Category}
     */
    private function createEventWithAdmin(string $status): array
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Access Event',
            'slug' => 'access-event-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'status' => $status,
        ]);
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Leader->value,
        ]);

        $categoryType = CategoryType::query()->create(['name' => '10K', 'color' => '#FF0000', 'distance_km' => 10]);
        $category = Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $categoryType->id,
            'price' => 100000,
            'max_participant' => 100,
        ]);

        return [$admin, $event, $category];
    }
}
