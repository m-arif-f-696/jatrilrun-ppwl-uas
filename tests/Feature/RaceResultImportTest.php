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
use App\Services\RaceResult\RaceResultFileParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class RaceResultImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_accepts_semicolon_csv_with_bom_and_does_not_save_anything(): void
    {
        [$admin, $event, $tenK] = $this->createEventWithAdmin(EventRole::Edit);
        $a = $this->createRegistration($event, $tenK, 'Ahmad', '0101');
        $b = $this->createRegistration($event, $tenK, 'Nadia', '0102');
        $c = $this->createRegistration($event, $tenK, 'Raka', '0103');
        $this->createRegistration($event, $tenK, 'Belum Diisi', '0104');

        $csv = "\xEF\xBB\xBF".implode("\r\n", [
            'Registration_ID ; BIB ; Nama ; Kategori ; Status ; Finish_Time',
            "{$a->id};0101;Ahmad;10K;finished;03:42:18",
            "{$b->id};0102;Nadia;10K;FINISHED;4:01:32.7",
            "{$c->id};0103;Raka;10K;DNF;",
            ';;;;;',
            ';0104;Belum Diisi;10K;;',
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->post("/api/events/{$event->id}/race-results/preview", ['file' => $this->csvFile($csv)], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.summary.valid', 3)
            ->assertJsonPath('data.summary.finished', 2)
            ->assertJsonPath('data.summary.dnf', 1)
            ->assertJsonPath('data.summary.skipped', 1)
            ->assertJsonPath('data.preview.0.finish_time', '03:42:18');

        $this->assertDatabaseCount('race_results', 0);
        $this->assertSame('published', $event->fresh()->status);
    }

    public function test_preview_reports_every_row_error(): void
    {
        [$admin, $event, $tenK] = $this->createEventWithAdmin(EventRole::Edit);
        $a = $this->createRegistration($event, $tenK, 'Ahmad', '101');
        $b = $this->createRegistration($event, $tenK, 'Nadia', '102');
        $c = $this->createRegistration($event, $tenK, 'Raka', '103');
        $d = $this->createRegistration($event, $tenK, 'Dimas', '104');
        $unpaid = $this->createRegistration($event, $tenK, 'Belum Bayar', '105', RegistrationStatus::WAITING_PAYMENT);

        $csv = implode("\n", [
            'registration_id,bib,status,finish_time',
            "{$a->id},101,FINISHED,",
            "{$b->id},102,FINISHED,abc",
            "{$c->id},103,DNF,01:00:00",
            "{$d->id},999,FINISHED,01:00:00",
            "{$a->id},101,FINISHED,01:00:00",
            "{$unpaid->id},105,FINISHED,01:00:00",
            "{$d->id},104,UNKNOWN,01:00:00",
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->post("/api/events/{$event->id}/race-results/preview", ['file' => $this->csvFile($csv)], ['Accept' => 'application/json']);

        $response->assertOk()
            ->assertJsonPath('data.valid', false)
            ->assertJsonPath('data.error_count', 7);

        $errors = collect($response->json('data.errors'))->mapWithKeys(fn (array $e): array => [$e['row'].':'.$e['column'] => $e['message']]);

        $this->assertStringContainsString('wajib', $errors['2:finish_time']);
        $this->assertStringContainsString('HH:MM:SS', $errors['3:finish_time']);
        $this->assertStringContainsString('tidak boleh', $errors['4:finish_time']);
        $this->assertStringContainsString('tidak cocok', $errors['5:bib']);
        $this->assertStringContainsString('baris 2', $errors['6:registration_id']);
        $this->assertStringContainsString('belum terverifikasi', $errors['7:registration_id']);
        $this->assertStringContainsString('FINISHED, DNF, DNS, DSQ', $errors['8:status']);
        $this->assertDatabaseCount('race_results', 0);
    }

    public function test_file_without_required_columns_is_rejected(): void
    {
        [$admin, $event] = $this->createEventWithAdmin(EventRole::Edit);

        $this->actingAs($admin, 'sanctum')
            ->post("/api/events/{$event->id}/race-results/preview", ['file' => $this->csvFile("nama,catatan\nAhmad,x")], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.valid', false)
            ->assertJsonFragment(['column' => 'status'])
            ->assertJsonFragment(['column' => 'finish_time']);
    }

    public function test_store_saves_results_with_ranks_ties_over_24_hours_and_completes_event(): void
    {
        [$admin, $event, $tenK] = $this->createEventWithAdmin(EventRole::Leader);
        $fiveK = $this->createCategory($event, '5K', 5);

        $fast = $this->createRegistration($event, $fiveK, 'Cepat', '1001');
        $tieA = $this->createRegistration($event, $tenK, 'Seri A', '2001');
        $tieB = $this->createRegistration($event, $tenK, 'Seri B', '2002');
        $ultra = $this->createRegistration($event, $tenK, 'Ultra', '2003');
        $dnf = $this->createRegistration($event, $tenK, 'Mundur', '2004');

        $csv = implode("\n", [
            'registration_id,bib,status,finish_time',
            "{$fast->id},1001,FINISHED,00:30:00",
            "{$tieA->id},2001,FINISHED,01:10:00",
            "{$tieB->id},2002,FINISHED,01:10:00",
            "{$ultra->id},2003,FINISHED,31:05:12",
            "{$dnf->id},2004,DNF,",
        ]);

        $this->actingAs($admin, 'sanctum')
            ->post("/api/events/{$event->id}/race-results", ['file' => $this->csvFile($csv)], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('event_status', 'completed');

        $this->assertSame('completed', $event->fresh()->status);
        $this->assertDatabaseHas('galleries', ['event_id' => $event->id]);

        $this->assertResult($fast, RaceResultStatus::FINISHED, 1800, 1, 1);
        $this->assertResult($tieA, RaceResultStatus::FINISHED, 4200, 2, 1);
        $this->assertResult($tieB, RaceResultStatus::FINISHED, 4200, 2, 1);
        $this->assertResult($ultra, RaceResultStatus::FINISHED, 31 * 3600 + 5 * 60 + 12, 4, 3);
        $this->assertResult($dnf, RaceResultStatus::DNF, null, null, null);
        $this->assertSame('31:05:12', RaceResult::query()->where('registration_id', $ultra->id)->first()->formatted_finish_time);
    }

    public function test_reupload_overwrites_results_and_recalculates_ranks_of_untouched_rows(): void
    {
        [$admin, $event, $tenK] = $this->createEventWithAdmin(EventRole::Edit);
        $a = $this->createRegistration($event, $tenK, 'Ahmad', '1');
        $b = $this->createRegistration($event, $tenK, 'Nadia', '2');

        $this->actingAs($admin, 'sanctum')
            ->post("/api/events/{$event->id}/race-results", ['file' => $this->csvFile("registration_id,status,finish_time\n{$a->id},FINISHED,01:00:00\n{$b->id},FINISHED,02:00:00")], ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertResult($a, RaceResultStatus::FINISHED, 3600, 1, 1);
        $this->assertResult($b, RaceResultStatus::FINISHED, 7200, 2, 2);

        // Upload ulang pada event yang sudah selesai: hanya Ahmad yang diubah, Nadia tidak ada di file.
        $this->actingAs($admin, 'sanctum')
            ->post("/api/events/{$event->id}/race-results", ['file' => $this->csvFile("registration_id,status,finish_time\n{$a->id},FINISHED,03:00:00")], ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertDatabaseCount('race_results', 2);
        $this->assertResult($a, RaceResultStatus::FINISHED, 10800, 2, 2);
        $this->assertResult($b, RaceResultStatus::FINISHED, 7200, 1, 1);
        $this->assertSame('completed', $event->fresh()->status);

        $this->actingAs($admin, 'sanctum')
            ->post("/api/events/{$event->id}/race-results", ['file' => $this->csvFile("registration_id,status,finish_time\n{$a->id},DSQ,")], ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertResult($a, RaceResultStatus::DSQ, null, null, null);
        $this->assertResult($b, RaceResultStatus::FINISHED, 7200, 1, 1);
    }

    public function test_store_with_errors_saves_nothing_and_keeps_event_status(): void
    {
        [$admin, $event, $tenK] = $this->createEventWithAdmin(EventRole::Edit);
        $a = $this->createRegistration($event, $tenK, 'Ahmad', '1');
        $b = $this->createRegistration($event, $tenK, 'Nadia', '2');

        $this->actingAs($admin, 'sanctum')
            ->post("/api/events/{$event->id}/race-results", ['file' => $this->csvFile("registration_id,status,finish_time\n{$a->id},FINISHED,01:00:00\n{$b->id},FINISHED,salah")], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonPath('data.valid', false)
            ->assertJsonPath('data.errors.0.row', 3);

        $this->assertDatabaseCount('race_results', 0);
        $this->assertSame('published', $event->fresh()->status);
    }

    public function test_reads_xlsx_with_text_time_and_excel_fraction_of_day(): void
    {
        [$admin, $event, $tenK] = $this->createEventWithAdmin(EventRole::Edit);
        $a = $this->createRegistration($event, $tenK, 'Ahmad', '0101');
        $b = $this->createRegistration($event, $tenK, 'Nadia', '0102');

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['registration_id', 'bib', 'status', 'finish_time'],
            [$a->id, '0101', 'FINISHED', '03:42:18'],
            [$b->id, '0102', 'FINISHED', 4320 / 86400],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'rr').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $file = new UploadedFile($path, 'hasil.xlsx', null, null, true);

        $this->actingAs($admin, 'sanctum')
            ->post("/api/events/{$event->id}/race-results", ['file' => $file], ['Accept' => 'application/json'])
            ->assertOk();

        $this->assertResult($a, RaceResultStatus::FINISHED, 13338, 2, 2);
        $this->assertResult($b, RaceResultStatus::FINISHED, 4320, 1, 1);
    }

    public function test_view_only_admin_runner_and_other_event_admin_cannot_import(): void
    {
        [$viewer, $event, $tenK] = $this->createEventWithAdmin(EventRole::View);
        $registration = $this->createRegistration($event, $tenK, 'Ahmad', '1');
        $file = fn (): UploadedFile => $this->csvFile("registration_id,status,finish_time\n{$registration->id},FINISHED,01:00:00");
        $outsider = User::factory()->create(['role' => 'admin']);

        foreach (['preview', ''] as $suffix) {
            $url = "/api/events/{$event->id}/race-results".($suffix === '' ? '' : "/{$suffix}");

            $this->actingAs($viewer, 'sanctum')->post($url, ['file' => $file()], ['Accept' => 'application/json'])->assertForbidden();
            $this->actingAs($outsider, 'sanctum')->post($url, ['file' => $file()], ['Accept' => 'application/json'])->assertForbidden();
            $this->actingAs($registration->runner, 'sanctum')->post($url, ['file' => $file()], ['Accept' => 'application/json'])->assertForbidden();
        }

        $this->assertDatabaseCount('race_results', 0);
    }

    public function test_draft_event_cannot_receive_results_and_file_is_required(): void
    {
        [$admin, $event, $tenK] = $this->createEventWithAdmin(EventRole::Edit);
        $registration = $this->createRegistration($event, $tenK, 'Ahmad', '1');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/events/{$event->id}/race-results", [])
            ->assertStatus(422);

        $event->update(['status' => 'draft']);

        $this->actingAs($admin, 'sanctum')
            ->post("/api/events/{$event->id}/race-results", ['file' => $this->csvFile("registration_id,status,finish_time\n{$registration->id},DNS,")], ['Accept' => 'application/json'])
            ->assertStatus(422);

        $this->assertDatabaseCount('race_results', 0);
    }

    public function test_preview_and_store_are_blocked_until_event_end_date_has_passed(): void
    {
        [$admin, $event, $tenK] = $this->createEventWithAdmin(EventRole::Edit);
        $registration = $this->createRegistration($event, $tenK, 'Ahmad', '1');
        $csv = "registration_id,status,finish_time\n{$registration->id},DNS,";

        // Event sudah dimulai tetapi belum berakhir.
        $event->update(['start_date' => now()->subHour(), 'end_date' => now()->addHour()]);

        foreach (['/preview', ''] as $suffix) {
            $this->actingAs($admin, 'sanctum')
                ->post("/api/events/{$event->id}/race-results{$suffix}", ['file' => $this->csvFile($csv)], ['Accept' => 'application/json'])
                ->assertStatus(422);
        }

        $this->assertDatabaseCount('race_results', 0);
        $this->assertSame('published', $event->fresh()->status);

        $event->update(['end_date' => now()->subMinute()]);

        $this->actingAs($admin, 'sanctum')
            ->post("/api/events/{$event->id}/race-results", ['file' => $this->csvFile($csv)], ['Accept' => 'application/json'])
            ->assertOk();
        $this->assertSame('completed', $event->fresh()->status);
    }

    public function test_past_event_without_results_is_not_automatically_completed(): void
    {
        [, $event] = $this->createEventWithAdmin(EventRole::Edit);

        $this->artisan('app:expire-transactions')->assertSuccessful();

        $this->assertSame('published', $event->fresh()->status);
    }

    public function test_finish_time_parser_handles_text_excel_fraction_and_rejects_garbage(): void
    {
        $parser = new RaceResultFileParser;

        $this->assertNull($parser->parseFinishTime(null));
        $this->assertNull($parser->parseFinishTime('  '));
        $this->assertSame(13338, $parser->parseFinishTime('3:42:18'));
        $this->assertSame(13338, $parser->parseFinishTime(' 03:42:18.9 '));
        $this->assertSame(111912, $parser->parseFinishTime('31:05:12'));
        $this->assertSame(3722, $parser->parseFinishTime(3722 / 86400));
        $this->assertSame(111912, $parser->parseFinishTime(111912 / 86400));

        foreach (['abc', '12:99:00', '01:00', '00:00:00', '-1:00:00'] as $invalid) {
            try {
                $parser->parseFinishTime($invalid);
                $this->fail("Nilai '{$invalid}' seharusnya ditolak.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    private function assertResult(Registration $registration, RaceResultStatus $status, ?int $seconds, ?int $overallRank, ?int $categoryRank): void
    {
        $result = RaceResult::query()->where('registration_id', $registration->id)->firstOrFail();

        $this->assertSame($status, $result->status);
        $this->assertSame($seconds, $result->finish_time_seconds);
        $this->assertSame($overallRank, $result->overall_rank);
        $this->assertSame($categoryRank, $result->category_rank);
    }

    private function csvFile(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('race-result.csv', $content);
    }

    /**
     * @return array{0: User, 1: Event, 2: Category}
     */
    private function createEventWithAdmin(EventRole $role): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Race Result Import Event',
            'slug' => 'race-result-import-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->subDays(2),
            'end_date' => now()->subDay(),
            'status' => 'published',
        ]);
        EventAdmin::query()->create([
            'event_id' => $event->id,
            'admin_id' => $admin->id,
            'permission' => $role->value,
        ]);

        return [$admin, $event, $this->createCategory($event, '10K', 10)];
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

    private function createRegistration(Event $event, Category $category, string $runnerName, string $bib, RegistrationStatus $status = RegistrationStatus::VERIFIED): Registration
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
