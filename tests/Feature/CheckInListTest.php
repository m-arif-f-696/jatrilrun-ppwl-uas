<?php

namespace Tests\Feature;

use App\Enums\EventRole;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckInListTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_tickets_with_counts_and_filters(): void
    {
        [$admin, $event, $category] = $this->createEventWithAdmin();

        $checkedIn = $this->createTicket($event, $category, 'Nadia Putri', 'A1024', checkedBy: $admin, checkedInAt: now()->subHour());
        $pending = $this->createTicket($event, $category, 'Dimas Aji', 'A1028');
        // Registrasi yang belum terverifikasi tidak masuk daftar check-in.
        $this->createTicket($event, $category, 'Belum Bayar', 'A1030', status: RegistrationStatus::WAITING_PAYMENT);

        $all = $this->actingAs($admin, 'sanctum')->getJson("/api/events/{$event->id}/check-ins");

        $all->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $checkedIn->id)
            ->assertJsonPath('data.0.status', 'checked_in')
            ->assertJsonPath('data.0.bib_number', 'A1024')
            ->assertJsonPath('data.0.runner_name', 'Nadia Putri')
            ->assertJsonPath('data.0.category_name', '50K')
            ->assertJsonPath('data.0.checked_by_name', $admin->name)
            ->assertJsonPath('data.1.id', $pending->id)
            ->assertJsonPath('data.1.status', 'pending')
            ->assertJsonPath('data.1.checked_in', null)
            ->assertJsonPath('counts.total', 2)
            ->assertJsonPath('counts.checked_in', 1)
            ->assertJsonPath('counts.pending', 1);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/events/{$event->id}/check-ins?status=pending")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pending->id)
            // Counts tidak ikut terfilter status.
            ->assertJsonPath('counts.total', 2);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/events/{$event->id}/check-ins?status=checked_in")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $checkedIn->id);
    }

    public function test_search_matches_runner_name_or_bib_number(): void
    {
        [$admin, $event, $category] = $this->createEventWithAdmin();
        $nadia = $this->createTicket($event, $category, 'Nadia Putri', 'A1024');
        $this->createTicket($event, $category, 'Dimas Aji', 'B2000');

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/events/{$event->id}/check-ins?search=nadia")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $nadia->id)
            ->assertJsonPath('counts.total', 1);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/events/{$event->id}/check-ins?search=B2000")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.bib_number', 'B2000');
    }

    public function test_admin_without_event_permission_is_forbidden(): void
    {
        [, $event] = $this->createEventWithAdmin();
        $outsider = User::factory()->create(['role' => 'admin']);

        $this->actingAs($outsider, 'sanctum')
            ->getJson("/api/events/{$event->id}/check-ins")
            ->assertForbidden();
    }

    public function test_runner_cannot_list_check_ins_and_invalid_filter_is_rejected(): void
    {
        [$admin, $event] = $this->createEventWithAdmin();
        $runner = User::factory()->create(['role' => 'runner']);

        $this->actingAs($runner, 'sanctum')
            ->getJson("/api/events/{$event->id}/check-ins")
            ->assertForbidden();

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/events/{$event->id}/check-ins?status=maybe")
            ->assertStatus(422);
    }

    public function test_registration_id_prefix_requires_at_least_eight_characters(): void
    {
        [$admin, $event, $category] = $this->createEventWithAdmin();
        $ticket = $this->createTicket($event, $category, 'Nadia Putri', 'A1024');
        $prefix = substr($ticket->registration_id, 0, 8);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/events/{$event->id}/check-ins?registration_id={$prefix}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.registration_id', $ticket->registration_id);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/events/{$event->id}/check-ins?registration_id=".substr($prefix, 0, 7))
            ->assertStatus(422);
    }

    public function test_date_filter_only_returns_check_ins_on_that_day(): void
    {
        [$admin, $event, $category] = $this->createEventWithAdmin();
        $today = $this->createTicket($event, $category, 'Hari Ini', 'A1', checkedBy: $admin, checkedInAt: now());
        $this->createTicket($event, $category, 'Kemarin', 'A2', checkedBy: $admin, checkedInAt: now()->subDay());

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/events/{$event->id}/check-ins?status=checked_in&date=".now()->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $today->id)
            ->assertJsonPath('counts.checked_in', 1);
    }

    public function test_manual_check_in_without_token_and_qr_check_in_with_token(): void
    {
        [$admin, $event, $category] = $this->createEventWithAdmin();
        EventAdmin::query()->where('admin_id', $admin->id)->update(['permission' => EventRole::Edit->value]);
        $manual = $this->createTicket($event, $category, 'Manual', 'A1');
        $qr = $this->createTicket($event, $category, 'Scan QR', 'A2');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/registrations/{$manual->registration_id}/check-in")
            ->assertOk();
        $this->assertNotNull($manual->fresh()->checked_in);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/registrations/{$qr->registration_id}/check-in", ['token' => 'salah'])
            ->assertStatus(422);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/registrations/{$qr->registration_id}/check-in", ['token' => $qr->token])
            ->assertOk()
            ->assertJsonPath('data.runner.name', 'Scan QR')
            ->assertJsonPath('data.bib_number', 'A2');
    }

    /**
     * @return array{0: User, 1: Event, 2: Category}
     */
    private function createEventWithAdmin(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Check-in Event',
            'slug' => 'check-in-event-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'status' => 'published',
        ]);
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::View->value,
        ]);

        $categoryType = CategoryType::query()->create(['name' => '50K', 'color' => '#FF0000', 'distance_km' => 50]);
        $category = Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $categoryType->id,
            'price' => 750000,
            'max_participant' => 100,
        ]);

        return [$admin, $event, $category];
    }

    private function createTicket(
        Event $event,
        Category $category,
        string $runnerName,
        string $bib,
        ?User $checkedBy = null,
        mixed $checkedInAt = null,
        RegistrationStatus $status = RegistrationStatus::VERIFIED,
    ): Ticket {
        $runner = User::factory()->create(['role' => 'runner', 'name' => $runnerName]);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'bib_number' => $bib,
            'status' => $status->value,
        ]);

        return Ticket::query()->create([
            'registration_id' => $registration->id,
            'token' => 'token-'.uniqid(),
            'checked_in' => $checkedInAt,
            'checked_by' => $checkedBy?->id,
        ]);
    }
}
