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
use App\Models\Transaction;
use App\Models\User;
use App\Services\AuthService;
use App\Services\FileUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HighSeverityRegressionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function closedEventStatuses(): array
    {
        return [
            'draft' => ['draft'],
            'cancelled' => ['cancelled'],
            'completed' => ['completed'],
        ];
    }

    #[DataProvider('closedEventStatuses')]
    public function test_h2_runner_cannot_register_to_event_that_is_not_published(string $status): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent(['status' => $status]);
        $category = $this->createCategory($event);

        $this->actingAs($runner, 'sanctum')
            ->postJson('/api/registrations', ['event_id' => $event->id, 'category_id' => $category->id])
            ->assertStatus(422);

        $this->assertDatabaseCount('registrations', 0);
    }

    public function test_h2_runner_cannot_register_outside_registration_window(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $category = $this->createCategory($notYetOpen = $this->createEvent([
            'registration_open_at' => now()->addDay(),
            'registration_close_at' => now()->addDays(5),
        ]));
        $closedCategory = $this->createCategory($closed = $this->createEvent([
            'registration_open_at' => now()->subDays(5),
            'registration_close_at' => now()->subDay(),
        ]));

        $this->actingAs($runner, 'sanctum')
            ->postJson('/api/registrations', ['event_id' => $notYetOpen->id, 'category_id' => $category->id])
            ->assertStatus(422);
        $this->actingAs($runner, 'sanctum')
            ->postJson('/api/registrations', ['event_id' => $closed->id, 'category_id' => $closedCategory->id])
            ->assertStatus(422);
    }

    public function test_h3_runner_can_register_again_after_registration_expired(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent();
        $category = $this->createCategory($event);
        $expired = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'status' => RegistrationStatus::EXPIRED->value,
            'slot_reserved_until' => now()->subDay(),
        ]);

        $this->actingAs($runner, 'sanctum')
            ->postJson('/api/registrations', ['event_id' => $event->id, 'category_id' => $category->id])
            ->assertCreated();

        $this->assertSame(1, Registration::query()->where('runner_id', $runner->id)->count());
        $this->assertSame(RegistrationStatus::WAITING_PAYMENT, $expired->fresh()->status);
        $this->assertTrue($expired->fresh()->slot_reserved_until->isFuture());
    }

    public function test_h3_runner_can_register_again_after_registration_cancelled(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent();
        $category = $this->createCategory($event);
        $cancelled = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'status' => RegistrationStatus::CANCELLED->value,
        ]);

        $this->actingAs($runner, 'sanctum')
            ->postJson('/api/registrations', [
                'event_id' => $event->id,
                'category_id' => $category->id,
            ])
            ->assertCreated();

        $this->assertSame(1, Registration::query()->where('runner_id', $runner->id)->count());
        $this->assertSame(RegistrationStatus::WAITING_PAYMENT, $cancelled->fresh()->status);
        $this->assertTrue($cancelled->fresh()->slot_reserved_until->isFuture());
    }

    public function test_h3_runner_cannot_register_twice_while_registration_is_active(): void
    {
        $runner = User::factory()->create(['role' => 'runner']);
        $event = $this->createEvent();
        $category = $this->createCategory($event);
        $payload = ['event_id' => $event->id, 'category_id' => $category->id];

        $this->actingAs($runner, 'sanctum')->postJson('/api/registrations', $payload)->assertCreated();
        $this->actingAs($runner, 'sanctum')->postJson('/api/registrations', $payload)->assertStatus(400);
    }

    public function test_h4_each_registration_gets_a_unique_payment_code(): void
    {
        $event = $this->createEvent();
        $category = $this->createCategory($event, price: 100000);
        $amounts = [];

        foreach (range(1, 5) as $ignored) {
            $runner = User::factory()->create(['role' => 'runner']);
            $this->actingAs($runner, 'sanctum')
                ->postJson('/api/registrations', ['event_id' => $event->id, 'category_id' => $category->id])
                ->assertCreated();
        }

        foreach (Transaction::query()->pluck('amount') as $amount) {
            $amounts[] = (int) $amount;
        }

        $this->assertCount(5, array_unique($amounts));
        foreach ($amounts as $amount) {
            $this->assertGreaterThan(100000, $amount);
            $this->assertLessThanOrEqual(100999, $amount);
        }
    }

    public function test_h5_event_update_cannot_change_status(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent(['status' => 'draft'], $admin, EventRole::Leader);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/events/{$event->id}", ['name' => 'Renamed', 'status' => 'published'])
            ->assertOk();

        $this->assertSame('draft', $event->fresh()->status);
    }

    public function test_h5_event_cannot_be_created_as_published(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        $event = $this->createEvent(['status' => 'draft']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/events', [
                'organizer_id' => $event->organizer_id,
                'name' => 'Sneaky',
                'status' => 'published',
            ])
            ->assertStatus(422);
    }

    #[DataProvider('closedEventStatuses')]
    public function test_h5_only_draft_event_can_be_published(string $status): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        $event = $this->createEvent(['status' => $status]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/events/{$event->id}/publish")
            ->assertStatus(400);

        $this->assertSame($status, $event->fresh()->status);
    }

    public function test_h6_event_admin_can_add_category_through_event_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent([], $admin, EventRole::Edit);
        $categoryType = CategoryType::query()->create(['name' => '5K '.uniqid(), 'color' => '#FF0000', 'distance_km' => 5]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/events/{$event->id}/categories", [
                'category_type_id' => $categoryType->id,
                'price' => 100000,
                'max_participant' => 50,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('categories', ['event_id' => $event->id, 'category_type_id' => $categoryType->id]);
    }

    public function test_h6_admin_cannot_add_category_to_other_event_through_event_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ownEvent = $this->createEvent([], $admin, EventRole::Edit);
        $victimEvent = $this->createEvent();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/events/{$victimEvent->id}/categories?event_id={$ownEvent->id}", ['event_id' => $ownEvent->id, 'price' => 1000])
            ->assertForbidden();

        $this->assertDatabaseCount('categories', 0);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function maliciousTempPaths(): array
    {
        return [
            'traversal' => ['temp/../payment-proofs/other.jpg'],
            'nested traversal' => ['temp/photo/../../routes/gpx/other.gpx'],
            'outside temp' => ['routes/gpx/other.gpx'],
            'absolute' => ['/etc/passwd'],
        ];
    }

    #[DataProvider('maliciousTempPaths')]
    public function test_h7_move_to_permanent_rejects_paths_outside_temp(string $path): void
    {
        \Storage::fake('public');
        \Storage::disk('public')->put('payment-proofs/other.jpg', 'secret');
        \Storage::disk('public')->put('routes/gpx/other.gpx', 'secret');

        try {
            app(FileUploadService::class)->moveToPermanent($path, 'events/banner');
            $this->fail('Path berbahaya seharusnya ditolak.');
        } catch (HttpResponseException $exception) {
            $this->assertSame(422, $exception->getResponse()->getStatusCode());
        }

        \Storage::disk('public')->assertExists('payment-proofs/other.jpg');
        \Storage::disk('public')->assertExists('routes/gpx/other.gpx');
    }

    public function test_h7_missing_temp_file_returns_422_not_500(): void
    {
        \Storage::fake('public');

        try {
            app(FileUploadService::class)->moveToPermanent('temp/banner/missing.jpg', 'events/banner');
            $this->fail('File yang tidak ada seharusnya ditolak.');
        } catch (HttpResponseException $exception) {
            $this->assertSame(422, $exception->getResponse()->getStatusCode());
        }
    }

    public function test_h7_route_update_rejects_gpx_path_of_another_event(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent([], $admin, EventRole::Edit);
        $category = $this->createCategory($event);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/categories/{$category->id}/route", ['gpx_file' => 'routes/gpx/other-event.gpx'])
            ->assertStatus(422);
    }

    public function test_h11_admin_login_without_session_does_not_crash(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => Hash::make('password123')]);

        $request = Request::create('/api/auth/signin', 'POST');
        $this->assertFalse($request->hasSession());
        app()->instance('request', $request);

        $user = app(AuthService::class)->login(['email' => $admin->email, 'password' => 'password123']);

        $this->assertSame($admin->id, $user->id);
    }

    public function test_h14_race_result_cannot_be_imported_before_event_ends(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent(['start_date' => now()->addDays(3), 'end_date' => now()->addDays(4)], $admin, EventRole::Edit);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/events/{$event->id}/race-results", [
                'file' => UploadedFile::fake()->create('results.csv', 1, 'text/csv'),
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Race result baru dapat diunggah setelah event berakhir.');

        $this->assertSame('published', $event->fresh()->status);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createEvent(array $attributes = [], ?User $admin = null, ?EventRole $role = null): Event
    {
        $event = Event::query()->create(array_merge([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Event '.uniqid(),
            'slug' => 'event-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'status' => 'published',
            'registration_open_at' => now()->subDay(),
            'registration_close_at' => now()->addDays(5),
        ], $attributes));

        if ($admin && $role) {
            EventAdmin::query()->create([
                'event_id' => $event->id,
                'admin_id' => $admin->id,
                'permission' => $role->value,
            ]);
        }

        return $event;
    }

    private function createCategory(Event $event, int $price = 100000): Category
    {
        $categoryType = CategoryType::query()->create([
            'name' => '5K '.uniqid(),
            'color' => '#FF0000',
            'distance_km' => 5,
        ]);

        return Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $categoryType->id,
            'price' => $price,
            'max_participant' => 100,
        ]);
    }
}
