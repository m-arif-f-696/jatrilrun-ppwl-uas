<?php

namespace Tests\Feature;

use App\Enums\EventRole;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\CategoryType;
use App\Models\EmergencyContact;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Runner;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegistrationListTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_event_registrations_with_counts_filters_and_no_ticket_token(): void
    {
        [$admin, $event, $category10k, $category5k] = $this->createEventWithAdmin();

        $verified = $this->createRegistration($event, $category10k, 'Nadia Putri', 'A1024', RegistrationStatus::VERIFIED, checkedIn: true);
        $this->createRegistration($event, $category5k, 'Dimas Aji', 'A1028', RegistrationStatus::WAITING_PAYMENT);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/registrations?event_id={$event->id}");

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('counts.total', 2)
            ->assertJsonPath('counts.verified', 1)
            ->assertJsonPath('counts.waiting_payment', 1);

        $this->assertStringNotContainsString('token-', $response->getContent());

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/registrations?event_id={$event->id}&status=VERIFIED")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $verified->id)
            ->assertJsonPath('data.0.runner_name', 'Nadia Putri')
            ->assertJsonPath('data.0.runner.name', 'Nadia Putri')
            ->assertJsonPath('data.0.bib_number', 'A1024')
            ->assertJsonPath('data.0.category_name', '10K')
            ->assertJsonPath('data.0.checked_in', true)
            // Counts tidak ikut terfilter status.
            ->assertJsonPath('counts.total', 2);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/registrations?event_id={$event->id}&category_id={$category5k->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.checked_in', false);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/registrations?event_id={$event->id}&search=A1028")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.runner_name', 'Dimas Aji');
    }

    public function test_admin_cannot_list_registrations_of_an_event_they_do_not_manage(): void
    {
        [, $event] = $this->createEventWithAdmin();
        $outsider = User::factory()->create(['role' => 'admin']);

        $this->actingAs($outsider, 'sanctum')
            ->getJson("/api/registrations?event_id={$event->id}")
            ->assertForbidden();
    }

    public function test_admin_must_provide_event_id_and_super_admin_can_list_any_event(): void
    {
        [$admin, $event, $category] = $this->createEventWithAdmin();
        $this->createRegistration($event, $category, 'Nadia Putri', 'A1024', RegistrationStatus::VERIFIED);
        $superAdmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/registrations')
            ->assertStatus(422);

        $this->actingAs($superAdmin, 'sanctum')
            ->getJson("/api/registrations?event_id={$event->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_runner_only_sees_their_own_registrations(): void
    {
        [, $event, $category] = $this->createEventWithAdmin();
        $mine = $this->createRegistration($event, $category, 'Saya Runner', 'A1', RegistrationStatus::VERIFIED);
        $this->createRegistration($event, $category, 'Orang Lain', 'A2', RegistrationStatus::VERIFIED);

        $this->actingAs($mine->runner, 'sanctum')
            ->getJson('/api/registrations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id);
    }

    public function test_registration_detail_includes_masked_runner_profile(): void
    {
        [$admin, $event, $category] = $this->createEventWithAdmin();
        $registration = $this->createRegistration($event, $category, 'Nadia Putri', 'A1024', RegistrationStatus::VERIFIED);
        $runnerId = $registration->runner_id;
        Runner::query()->create([
            'id' => $runnerId,
            'gender' => 'female',
            'date_of_birth' => '2000-08-12',
            'id_card' => '3273123412341234',
            'type_id_card' => 'ktp',
            'blood_type' => 'O',
        ]);
        EmergencyContact::query()->create([
            'runner_id' => $runnerId,
            'contact_name' => 'Dewi',
            'relationship' => 'Orang tua',
            'phone_number' => '081312345678',
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/registrations/{$registration->id}");

        $response->assertOk()
            ->assertJsonPath('data.runner_profile.name', 'Nadia Putri')
            ->assertJsonPath('data.runner_profile.gender', 'female')
            ->assertJsonPath('data.runner_profile.blood_type', 'O')
            ->assertJsonPath('data.runner_profile.id_card', '3273••••••••••••')
            ->assertJsonPath('data.runner_profile.emergency_contacts.0.contact_name', 'Dewi')
            ->assertJsonPath('data.runner_profile.emergency_contacts.0.phone_number', '0813••••••••');

        $this->assertStringNotContainsString('3273123412341234', $response->getContent());
        $this->assertStringNotContainsString('081312345678', $response->getContent());
    }

    public function test_registration_detail_tolerates_plain_text_id_card_from_seeded_data(): void
    {
        [$admin, $event, $category] = $this->createEventWithAdmin();
        $registration = $this->createRegistration($event, $category, 'Nadia Putri', 'A1024', RegistrationStatus::VERIFIED);
        // Seeder menyimpan id_card lewat DB::table (tanpa enkripsi).
        DB::table('runners')->insert([
            'id' => $registration->runner_id,
            'gender' => 'male',
            'date_of_birth' => '2000-08-12',
            'id_card' => '3273123412341234',
            'type_id_card' => 'ktp',
            'blood_type' => 'A',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'sanctum')->getJson("/api/registrations/{$registration->id}");

        $response->assertOk()->assertJsonPath('data.runner_profile.id_card', '3273••••••••••••');
        $this->assertStringNotContainsString('3273123412341234', $response->getContent());
    }

    public function test_runner_can_register_to_a_category_of_an_event(): void
    {
        [, $event, $category] = $this->createEventWithAdmin();
        $runner = User::factory()->create(['role' => 'runner']);
        $event->update([
            'status' => 'published',
            'registration_open_at' => now()->subDay(),
            'registration_close_at' => now()->addDays(5),
        ]);

        $this->actingAs($runner, 'sanctum')
            ->postJson('/api/registrations', ['event_id' => $event->id, 'category_id' => $category->id])
            ->assertCreated()
            ->assertJsonPath('data.event_id', $event->id)
            ->assertJsonPath('data.category_id', $category->id)
            ->assertJsonPath('data.status', RegistrationStatus::WAITING_PAYMENT->value);

        $this->assertDatabaseHas('registrations', ['runner_id' => $runner->id, 'event_id' => $event->id]);
    }

    public function test_only_runners_can_register_and_category_must_belong_to_the_event(): void
    {
        [$admin, $event, $category] = $this->createEventWithAdmin();
        [, $otherEvent, $otherCategory] = $this->createEventWithAdmin();
        $runner = User::factory()->create(['role' => 'runner']);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/registrations', ['event_id' => $event->id, 'category_id' => $category->id])
            ->assertForbidden();

        $this->actingAs($runner, 'sanctum')
            ->postJson('/api/registrations', ['event_id' => $event->id, 'category_id' => $otherCategory->id])
            ->assertStatus(422);
    }

    /**
     * @return array{0: User, 1: Event, 2: Category, 3: Category}
     */
    private function createEventWithAdmin(): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Registration Event',
            'slug' => 'registration-event-'.uniqid(),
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

        return [$admin, $event, $this->createCategory($event, '10K', 10), $this->createCategory($event, '5K', 5)];
    }

    private function createCategory(Event $event, string $name, int $distance): Category
    {
        $type = CategoryType::query()->create(['name' => $name, 'color' => '#FF0000', 'distance_km' => $distance]);

        return Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $type->id,
            'price' => 100000,
            'max_participant' => 100,
        ]);
    }

    private function createRegistration(
        Event $event,
        Category $category,
        string $runnerName,
        string $bib,
        RegistrationStatus $status,
        bool $checkedIn = false,
    ): Registration {
        $runner = User::factory()->create(['role' => 'runner', 'name' => $runnerName]);
        $registration = Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'bib_number' => $bib,
            'status' => $status->value,
        ]);
        Ticket::query()->create([
            'registration_id' => $registration->id,
            'token' => 'token-'.uniqid(),
            'checked_in' => $checkedIn ? now() : null,
        ]);

        return $registration;
    }
}
