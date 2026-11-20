<?php

namespace Tests\Feature;

use App\Enums\EventRole;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Organizer;
use App\Models\OrganizerAdmin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_get_published_event_list(): void
    {
        $event = $this->createEvent(['status' => 'published']);

        $response = $this->getJson('/api/events');

        $response->assertOk()
            ->assertJsonPath('message', 'List event berhasil diambil')
            ->assertJsonPath('data.0.id', $event->id)
            ->assertJsonPath('data.0.name', $event->name);
    }

    public function test_anyone_can_get_event_detail_by_slug(): void
    {
        $event = $this->createEvent([
            'name' => 'Mountain Run',
            'status' => 'published',
        ]);

        $response = $this->getJson("/api/events/{$event->slug}");

        $response->assertOk()
            ->assertJsonPath('message', 'Detail event berhasil diambil')
            ->assertJsonPath('data.id', $event->id)
            ->assertJsonPath('data.name', 'Mountain Run');
    }

    public function test_admin_events_route_is_not_captured_as_an_event_slug(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent(['status' => 'draft']);
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::View->value,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/events/my-events');

        $response->assertOk()
            ->assertJsonPath('message', 'List event admin berhasil diambil')
            ->assertJsonPath('data.0.id', $event->id);
    }

    public function test_event_schedule_returns_published_events_in_requested_range(): void
    {
        $event = $this->createEvent([
            'status' => 'published',
            'start_date' => '2026-11-10 08:00:00',
            'end_date' => '2026-11-10 17:00:00',
        ]);
        $this->createEvent([
            'status' => 'published',
            'start_date' => '2026-12-10 08:00:00',
            'end_date' => '2026-12-10 17:00:00',
        ]);

        $response = $this->getJson('/api/events/schedule?start_date=2026-11-01&end_date=2026-11-30');

        $response->assertOk()
            ->assertJsonPath('message', 'Jadwal event berhasil diambil')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $event->id);
    }

    public function test_only_an_organizer_admin_can_create_event(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $organizer = Organizer::factory()->create();

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/events', ['organizer_id' => $organizer->id]);

        $response->assertForbidden()
            ->assertJsonPath('message', 'Admin harus terdaftar pada organizer untuk membuat event');
    }

    public function test_organizer_admin_can_create_an_empty_draft_event(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $organizer = Organizer::factory()->create();
        OrganizerAdmin::query()->create([
            'organizer_id' => $organizer->id,
            'admin_id' => $admin->id,
            'position' => 'Event Coordinator',
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/events', ['name' => 'test','organizer_id' => $organizer->id]);

        $response->assertCreated()
            ->assertJsonPath('message', 'Event berhasil dibuat')
            ->assertJsonPath('data.status', 'draft');

        $eventId = $response->json('data.id');

        $this->assertDatabaseHas('events', [
            'id' => $eventId,
            'organizer_id' => $organizer->id,
            'name' => 'test',
            'type' => null,
            'status' => 'draft',
        ]);
        $this->assertDatabaseMissing('event_articles', ['event_id' => $eventId]);
        $this->assertDatabaseMissing('categories', ['event_id' => $eventId]);
    }

    public function test_organizer_admin_can_update_event(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent(['status' => 'draft']);
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Edit->value,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/events/{$event->id}", [
                'name' => 'Updated Event Name',
                'type' => 'run',
            ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Event berhasil diupdate')
            ->assertJsonPath('data.name', 'Updated Event Name');

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'name' => 'Updated Event Name',
            'type' => 'run',
        ]);
    }

    public function test_event_leader_can_update_event(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent(['status' => 'draft']);
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Leader->value,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/events/{$event->id}", ['name' => 'Leader Updated Event']);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Leader Updated Event');
    }

    public function test_event_admin_with_view_permission_cannot_update_event(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent();
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::View->value,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/events/{$event->id}", ['name' => 'Unauthorized Update']);

        $response->assertForbidden()
            ->assertJsonPath('message', 'Admin tidak memiliki izin untuk mengedit event');

        $this->assertDatabaseMissing('events', ['name' => 'Unauthorized Update']);
    }

    public function test_admin_who_is_not_an_event_admin_cannot_update_event(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent();

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/events/{$event->id}", ['name' => 'Unauthorized Update']);

        $response->assertForbidden()
            ->assertJsonPath('message', 'Admin tidak memiliki izin untuk mengedit event');
    }

    public function test_event_update_requires_admin_access(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Runner->value]);
        $event = $this->createEvent();

        $response = $this->actingAs($admin, 'sanctum')
            ->withSession(['is_organizer_admin' => false])
            ->putJson("/api/events/{$event->id}", ['name' => 'Unauthorized Update']);

        $response->assertForbidden()
            ->assertJsonPath('message', 'Admin tidak memiliki izin untuk mengedit event');

        $this->assertDatabaseMissing('events', ['name' => 'Unauthorized Update']);
    }

    public function test_event_update_rejects_end_date_before_start_date(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent();
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Edit->value,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/events/{$event->id}", [
                'start_date' => '2026-12-10 08:00:00',
                'end_date' => '2026-12-09 08:00:00',
            ]);

        $response->assertUnprocessable()
            ->assertJsonPath('message', 'Validasi gagal')
            ->assertJsonStructure(['errors' => ['end_date']]);
    }

    public function test_super_admin_can_manage_event_admins(): void
    {
        $superAdmin = User::factory()->create(['role' => UserRole::SuperAdmin->value]);
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent();

        $addResponse = $this->actingAs($superAdmin, 'sanctum')
            ->postJson("/api/events/{$event->id}/admins", [
                'admin_id' => $admin->id,
                'permission' => EventRole::View->value,
            ]);

        $addResponse->assertCreated()
            ->assertJsonPath('message', 'Admin event berhasil ditambahkan')
            ->assertJsonPath('data.admin_id', $admin->id);

        $eventAdmin = EventAdmin::query()
            ->where('event_id', $event->id)
            ->where('admin_id', $admin->id)
            ->firstOrFail();

        $updateResponse = $this->actingAs($superAdmin, 'sanctum')
            ->patchJson("/api/events/{$event->id}/admins/{$admin->id}", [
                'permission' => EventRole::Edit->value,
            ]);

        $updateResponse->assertOk()
            ->assertJsonPath('data.permission', EventRole::Edit->value);

        $this->assertDatabaseHas('event_admins', [
            'id' => $eventAdmin->id,
            'permission' => EventRole::Edit->value,
        ]);

        $listResponse = $this->actingAs($superAdmin, 'sanctum')
            ->getJson("/api/events/{$event->id}/admins");

        $listResponse->assertOk()
            ->assertJsonPath('data.0.admin_id', $admin->id);

        $deleteResponse = $this->actingAs($superAdmin, 'sanctum')
            ->deleteJson("/api/events/{$event->id}/admins/{$admin->id}");

        $deleteResponse->assertOk()
            ->assertJsonPath('message', 'Admin event berhasil dihapus');

        $this->assertDatabaseMissing('event_admins', ['id' => $eventAdmin->id]);
    }

    public function test_event_admin_routes_require_super_admin(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $event = $this->createEvent();

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/events/{$event->id}/admins");

        $response->assertForbidden()
            ->assertJsonPath('message', 'Akses ini diperuntukan untuk Super Admin');
    }

    private function createEvent(array $attributes = []): Event
    {
        $organizer = Organizer::factory()->create();

        return Event::query()->create(array_merge([
            'organizer_id' => $organizer->id,
            'name' => 'Test Event',
            'type' => 'trail_run',
            'start_date' => '2026-11-10 08:00:00',
            'end_date' => '2026-11-10 17:00:00',
            'start_location' => 'Bandung',
            'latitude' => '6.91746400',
            'longitude' => '107.61912300',
            'description' => 'Test event description',
            'refund_terms' => 'Refund policy',
            'refund_percentage' => '50.00',
            'status' => 'published',
            'registration_open_at' => '2026-09-01 00:00:00',
            'registration_close_at' => '2026-11-01 23:59:59',
        ], $attributes));
    }
}
