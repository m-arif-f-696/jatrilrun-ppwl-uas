<?php

namespace Tests\Feature;

use App\Enums\EventRole;
use App\Enums\RegistrationAction;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\RegistrationLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegistrationLogEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_view_all_logs_and_runner_can_view_only_own_logs(): void
    {
        $superadmin = User::factory()->create(['role' => 'superadmin']);
        $runner = User::factory()->create(['role' => 'runner']);
        $otherRunner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent();
        $category = $this->createCategory($event);
        $ownRegistration = $this->createRegistration($runner, $event, $category);
        $otherRegistration = $this->createRegistration($otherRunner, $event, $category);
        $this->createLog($ownRegistration, RegistrationAction::REGISTERED);
        $this->createLog($otherRegistration, RegistrationAction::REGISTERED);

        $this->actingAs($superadmin, 'sanctum')
            ->getJson('/api/registration-logs')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($runner, 'sanctum')
            ->getJson('/api/registration-logs')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.registration_id', $ownRegistration->id);
    }

    public function test_admin_scope_uses_event_admin_assignments_only(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent();
        $otherEvent = $this->createEvent();
        $category = $this->createCategory($event);
        $otherCategory = $this->createCategory($otherEvent);
        $runner = User::factory()->create(['role' => 'runner']);
        $assignedRegistration = $this->createRegistration($runner, $event, $category);
        $unassignedRegistration = $this->createRegistration(User::factory()->create(['role' => 'runner']), $otherEvent, $otherCategory);
        $this->createLog($assignedRegistration, RegistrationAction::REGISTERED);
        $this->createLog($unassignedRegistration, RegistrationAction::REGISTERED);

        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => EventRole::View->value,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/registration-logs?event_id='.$otherEvent->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/registration-logs')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.event_name', $event->name);
    }

    public function test_admin_without_event_assignment_has_empty_results_even_when_organizer_member(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin);
        $registration = $this->createRegistration(
            User::factory()->create(['role' => 'runner']),
            $event,
            $this->createCategory($event)
        );
        foreach (array_fill(0, 10, RegistrationAction::REGISTERED) as $action) {
            $this->createLog($registration, $action);
        }

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/registration-logs')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_unknown_role_is_forbidden_and_guest_is_unauthenticated(): void
    {
        $this->getJson('/api/registration-logs')->assertUnauthorized();

        $unknownRole = User::factory()->create(['role' => 'runner']);
        $unknownRole->role = 'unknown';
        $this->actingAs($unknownRole, 'sanctum')
            ->getJson('/api/registration-logs')
            ->assertForbidden();
    }

    public function test_filters_validate_action_and_cursor_pagination(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent();
        $category = $this->createCategory($event);
        $registration = $this->createRegistration($runner, $event, $category);
        foreach (array_fill(0, 2, RegistrationAction::REGISTERED) as $action) {
            $this->createLog($registration, $action);
        }

        $firstPage = $this->actingAs($runner, 'sanctum')
            ->getJson('/api/registration-logs?per_page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('has_more', true);

        $cursor = $firstPage->json('next_cursor');
        $this->actingAs($runner, 'sanctum')
            ->getJson('/api/registration-logs?per_page=1&cursor='.urlencode($cursor))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('has_more', false);

        $this->actingAs($runner, 'sanctum')
            ->getJson('/api/registration-logs?action=NOT_A_REAL_ACTION')
            ->assertUnprocessable();
    }

    public function test_deleted_event_and_missing_categories_are_returned_without_error(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent();
        $category = $this->createCategory($event);
        $registration = $this->createRegistration($runner, $event, $category);
        $log = $this->createLog($registration, RegistrationAction::REGISTERED);
        $event->delete();

        $this->actingAs($runner, 'sanctum')
            ->getJson('/api/registration-logs')
            ->assertOk()
            ->assertJsonPath('data.0.event_name', $event->name)
            ->assertJsonPath('data.0.from_category', null)
            ->assertJsonPath('data.0.to_category', null)
            ->assertJsonPath('data.0.id', $log->id);
    }

    public function test_query_count_does_not_increase_with_more_logs(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent();
        $category = $this->createCategory($event);
        $registration = $this->createRegistration($runner, $event, $category);
        foreach (array_fill(0, 10, RegistrationAction::REGISTERED) as $action) {
            $this->createLog($registration, $action);
        }

        DB::enableQueryLog();
        $this->actingAs($runner, 'sanctum')->getJson('/api/registration-logs')->assertOk();
        $oneLogQueryCount = count(DB::getQueryLog());
        DB::flushQueryLog();

        foreach (array_fill(0, 10, RegistrationAction::PAYMENT_VERIFIED) as $action) {
            $this->createLog($registration, $action);
        }
        DB::flushQueryLog();
        $this->actingAs($runner, 'sanctum')->getJson('/api/registration-logs')->assertOk();
        $twoLogQueryCount = count(DB::getQueryLog());

        $this->assertSame($oneLogQueryCount, $twoLogQueryCount);
        DB::disableQueryLog();
    }

    private function createEvent(?User $organizerAdmin = null): Event
    {
        $organizer = Organizer::factory()->create();
        if ($organizerAdmin) {
            $organizer->admins()->create([
                'admin_id' => $organizerAdmin->id,
                'position' => 'Owner',
            ]);
        }

        return Event::query()->create([
            'organizer_id' => $organizer->id,
            'name' => 'Log Event '.uniqid(),
            'slug' => 'log-event-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'status' => 'published',
        ]);
    }

    private function createCategory(Event $event): Category
    {
        $type = CategoryType::query()->create([
            'name' => '10K',
            'color' => '#123456',
            'distance_km' => 10,
        ]);

        return Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $type->id,
            'price' => 100000,
            'quota' => 100,
            'max_participant' => 100,
        ]);
    }

    private function createRegistration(User $runner, Event $event, Category $category): Registration
    {
        return Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'status' => RegistrationStatus::VERIFIED->value,
        ]);
    }

    private function createLog(Registration $registration, RegistrationAction $action, ?User $actor = null, ?string $fromCategoryId = null, ?string $toCategoryId = null): RegistrationLog
    {
        return RegistrationLog::query()->create([
            'registration_id' => $registration->id,
            'action' => $action->value,
            'from_category_id' => $fromCategoryId,
            'to_category_id' => $toCategoryId,
            'actor_by' => $actor?->id,
            'notes' => null,
        ]);
    }
}
