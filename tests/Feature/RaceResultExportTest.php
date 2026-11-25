<?php

namespace Tests\Feature;

use App\Enums\EventRole;
use App\Enums\RaceResultStatus;
use App\Enums\RegistrationStatus;
use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Organizer;
use App\Models\RaceResult;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class RaceResultExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_event_admin_downloads_template_with_verified_runners_only(): void
    {
        [$admin, $event, $category] = $this->createEventWithAdmin(EventRole::View);

        $verified = $this->createRegistration($event, $category, 'Nadia Putri', '0102', RegistrationStatus::VERIFIED);
        $this->createRegistration($event, $category, 'Dimas Aji', '0103', RegistrationStatus::WAITING_PAYMENT);
        $finished = $this->createRegistration($event, $category, 'Raka', '0101', RegistrationStatus::VERIFIED);
        RaceResult::query()->create([
            'registration_id' => $finished->id,
            'status' => RaceResultStatus::FINISHED->value,
            'finish_time_seconds' => 31 * 3600 + 5 * 60 + 12,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->get("/api/events/{$event->id}/race-results/export");

        $response->assertOk();
        $this->assertStringContainsString('race-results-'.$event->slug.'.xlsx', $response->headers->get('content-disposition'));

        $rows = IOFactory::load($response->baseResponse->getFile()->getPathname())
            ->getActiveSheet()
            ->toArray(null, true, true, false);

        $this->assertSame(['registration_id', 'bib', 'nama', 'kategori', 'status', 'finish_time'], $rows[0]);
        $this->assertCount(3, $rows, 'Header + 2 peserta VERIFIED');
        // Urut BIB natural, BIB berawalan nol tetap berupa teks.
        $this->assertSame([$finished->id, '0101', 'Raka', '10K', 'FINISHED', '31:05:12'], $rows[1]);
        // Sel kosong tersimpan sebagai string kosong karena semua sel dipaksa bertipe teks.
        $this->assertSame([$verified->id, '0102', 'Nadia Putri', '10K', '', ''], $rows[2]);
    }

    public function test_template_is_grouped_by_category_distance_then_bib(): void
    {
        [$admin, $event, $tenK] = $this->createEventWithAdmin(EventRole::View);
        $fiveType = CategoryType::query()->create(['name' => '5K', 'color' => '#00FF00', 'distance_km' => 5]);
        $fiveK = Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $fiveType->id,
            'price' => 50000,
            'max_participant' => 100,
        ]);

        $this->createRegistration($event, $tenK, 'Sepuluh B', '2002', RegistrationStatus::VERIFIED);
        $this->createRegistration($event, $fiveK, 'Lima B', '1010', RegistrationStatus::VERIFIED);
        $this->createRegistration($event, $tenK, 'Sepuluh A', '2001', RegistrationStatus::VERIFIED);
        $this->createRegistration($event, $fiveK, 'Lima A', '1002', RegistrationStatus::VERIFIED);

        $response = $this->actingAs($admin, 'sanctum')->get("/api/events/{$event->id}/race-results/export");

        $rows = IOFactory::load($response->baseResponse->getFile()->getPathname())
            ->getActiveSheet()
            ->toArray(null, true, true, false);

        $this->assertSame(
            [['5K', '1002'], ['5K', '1010'], ['10K', '2001'], ['10K', '2002']],
            array_map(fn (array $row): array => [$row[3], $row[1]], array_slice($rows, 1)),
        );
    }

    public function test_admin_of_another_event_cannot_download_template(): void
    {
        [, $event] = $this->createEventWithAdmin(EventRole::Leader);
        $outsider = User::factory()->create(['role' => 'admin']);

        $this->actingAs($outsider, 'sanctum')
            ->get("/api/events/{$event->id}/race-results/export")
            ->assertForbidden();
    }

    public function test_guest_and_runner_cannot_download_template(): void
    {
        [, $event, $category] = $this->createEventWithAdmin(EventRole::Leader);
        $registration = $this->createRegistration($event, $category, 'Nadia Putri', 'A1', RegistrationStatus::VERIFIED);

        $this->getJson("/api/events/{$event->id}/race-results/export")->assertUnauthorized();

        $this->actingAs($registration->runner, 'sanctum')
            ->get("/api/events/{$event->id}/race-results/export")
            ->assertForbidden();
    }

    public function test_super_admin_can_download_template_of_any_event(): void
    {
        [, $event] = $this->createEventWithAdmin(EventRole::View);
        $superAdmin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($superAdmin, 'sanctum')
            ->get("/api/events/{$event->id}/race-results/export")
            ->assertOk();
    }

    /**
     * @return array{0: User, 1: Event, 2: Category}
     */
    private function createEventWithAdmin(EventRole $role): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Race Result Event',
            'slug' => 'race-result-event-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'status' => 'published',
        ]);
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => $role->value,
        ]);

        $type = CategoryType::query()->create(['name' => '10K', 'color' => '#FF0000', 'distance_km' => 10]);
        $category = Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $type->id,
            'price' => 100000,
            'max_participant' => 100,
        ]);

        return [$admin, $event, $category];
    }

    private function createRegistration(Event $event, Category $category, string $runnerName, string $bib, RegistrationStatus $status): Registration
    {
        $runner = User::factory()->create(['role' => 'runner', 'name' => $runnerName]);

        return Registration::query()->create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'bib_number' => $bib,
            'status' => $status->value,
        ]);
    }
}
