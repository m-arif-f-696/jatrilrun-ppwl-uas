<?php

namespace App\Services\RaceResult;

use App\Enums\RaceResultStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\RaceResult;
use App\Models\Registration;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RaceResultImportService
{
    private const MAX_REPORTED_ERRORS = 50;

    private const PREVIEW_ROWS = 10;

    public function __construct(private RaceResultFileParser $parser) {}

    /**
     * Validasi file tanpa menyimpan apa pun (untuk preview).
     *
     * @return array{valid: bool, summary: array<string, int>, errors: list<array{row: int, column: string, message: string}>, error_count: int, preview: list<array<string, mixed>>}
     */
    public function preview(Event $event, UploadedFile $file): array
    {
        $this->assertEventAcceptsResults($event);

        return $this->publicShape($this->analyze($event, $file));
    }

    /**
     * Simpan hasil lomba (menimpa hasil lama), hitung ulang peringkat, lalu tandai event selesai.
     * Semua-atau-tidak-sama-sekali: satu baris salah membatalkan seluruh import.
     *
     * @return array{valid: bool, summary: array<string, int>, errors: list<array{row: int, column: string, message: string}>, error_count: int, preview: list<array<string, mixed>>}
     */
    public function import(Event $event, UploadedFile $file): array
    {
        $this->assertEventAcceptsResults($event);

        $analysis = $this->analyze($event, $file);

        if ($analysis['errors'] !== []) {
            throw new HttpResponseException(response()->json([
                'message' => 'File race result tidak valid. Perbaiki kesalahan lalu unggah ulang.',
                'data' => $this->publicShape($analysis),
            ], 422));
        }

        DB::transaction(function () use ($event, $analysis): void {
            foreach ($analysis['valid_rows'] as $row) {
                RaceResult::query()->updateOrCreate(
                    ['registration_id' => $row['registration_id']],
                    [
                        'status' => $row['status'],
                        'finish_time_seconds' => $row['seconds'],
                        'overall_rank' => null,
                        'category_rank' => null,
                    ],
                );
            }

            $this->recalculateRanks($event);

            $event->update(['status' => 'completed']);
            $event->gallery()->firstOrCreate([]);
        });

        return $this->publicShape($analysis);
    }

    private function assertEventAcceptsResults(Event $event): void
    {
        if (! in_array($event->status, ['published', 'completed'], true)) {
            throw new HttpResponseException(response()->json([
                'message' => 'Race result hanya dapat diunggah untuk event yang sudah dipublish.',
            ], 422));
        }

        if ($event->end_date === null || now()->lte($event->end_date)) {
            throw new HttpResponseException(response()->json([
                'message' => 'Race result baru dapat diunggah setelah event berakhir.',
            ], 422));
        }
    }

    /**
     * @return array{summary: array<string, int>, errors: list<array{row: int, column: string, message: string}>, valid_rows: list<array{registration_id: string, status: string, seconds: ?int, row: int}>, preview: list<array<string, mixed>>}
     */
    private function analyze(Event $event, UploadedFile $file): array
    {
        $parsed = $this->parser->read($file);
        $errors = $parsed['errors'];

        $registrations = Registration::query()
            ->where('event_id', $event->id)
            ->where('status', RegistrationStatus::VERIFIED->value)
            ->with(['runner:id,name', 'category.categoryType:id,name'])
            ->get();

        $byId = $registrations->keyBy('id');
        $byBib = $registrations->filter(fn (Registration $r): bool => $r->bib_number !== null)->keyBy('bib_number');

        $summary = ['total_rows' => count($parsed['rows']), 'valid' => 0, 'skipped' => 0, 'finished' => 0, 'dnf' => 0, 'dns' => 0, 'dsq' => 0];
        $validRows = [];
        $preview = [];
        $seen = [];

        foreach ($parsed['rows'] as $row) {
            $rowErrors = [];
            $registration = $this->resolveRegistration($row, $byId, $byBib, $rowErrors);

            if ($registration !== null) {
                if (isset($seen[$registration->id])) {
                    $rowErrors[] = ['row' => $row['row'], 'column' => 'registration_id', 'message' => "Peserta ini sudah muncul di baris {$seen[$registration->id]}."];
                }
                $seen[$registration->id] ??= $row['row'];
            }

            $status = null;
            $seconds = null;
            $hasTime = $row['finish_time'] !== null && trim((string) $row['finish_time']) !== '';

            if ($row['status'] === null && ! $hasTime) {
                if ($rowErrors === []) {
                    $summary['skipped']++;

                    continue;
                }
            } else {
                $status = $this->resolveStatus($row['status']);

                if ($status === null) {
                    $rowErrors[] = ['row' => $row['row'], 'column' => 'status', 'message' => 'Status harus salah satu dari FINISHED, DNF, DNS, DSQ.'];
                } else {
                    $seconds = $this->resolveSeconds($row, $status, $rowErrors);
                }
            }

            if ($rowErrors !== []) {
                array_push($errors, ...$rowErrors);

                continue;
            }

            $summary['valid']++;
            $summary[strtolower($status->value)]++;
            $validRows[] = ['registration_id' => $registration->id, 'status' => $status->value, 'seconds' => $seconds, 'row' => $row['row']];

            if (count($preview) < self::PREVIEW_ROWS) {
                $preview[] = [
                    'row' => $row['row'],
                    'bib' => $registration->bib_number,
                    'name' => $registration->runner?->name,
                    'category' => $registration->category?->categoryType?->name,
                    'status' => $status->value,
                    'finish_time' => $seconds === null ? null : $this->formatSeconds($seconds),
                ];
            }
        }

        if ($errors === [] && $validRows === []) {
            $errors[] = ['row' => 1, 'column' => 'status', 'message' => 'Belum ada baris yang diisi. Isi kolom status dan finish_time terlebih dahulu.'];
        }

        return ['summary' => $summary, 'errors' => $errors, 'valid_rows' => $validRows, 'preview' => $preview];
    }

    /**
     * @param  array{row: int, registration_id: ?string, bib: ?string}  $row
     * @param  Collection<string, Registration>  $byId
     * @param  Collection<string, Registration>  $byBib
     * @param  list<array{row: int, column: string, message: string}>  $rowErrors
     */
    private function resolveRegistration(array $row, Collection $byId, Collection $byBib, array &$rowErrors): ?Registration
    {
        if ($row['registration_id'] !== null) {
            $registration = $byId->get($row['registration_id']);

            if ($registration === null) {
                $rowErrors[] = ['row' => $row['row'], 'column' => 'registration_id', 'message' => 'Peserta tidak ditemukan di event ini atau belum terverifikasi.'];

                return null;
            }

            if ($row['bib'] !== null && $row['bib'] !== (string) $registration->bib_number) {
                $rowErrors[] = ['row' => $row['row'], 'column' => 'bib', 'message' => "BIB tidak cocok dengan registration_id (seharusnya {$registration->bib_number})."];

                return null;
            }

            return $registration;
        }

        $registration = $row['bib'] !== null ? $byBib->get($row['bib']) : null;

        if ($registration === null) {
            $rowErrors[] = ['row' => $row['row'], 'column' => 'bib', 'message' => 'Peserta dengan BIB ini tidak ditemukan di event ini atau belum terverifikasi.'];
        }

        return $registration;
    }

    private function resolveStatus(?string $value): ?RaceResultStatus
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtoupper(trim($value));
        $normalized = ['FINISH' => 'FINISHED', 'FINISHER' => 'FINISHED'][$normalized] ?? $normalized;

        return RaceResultStatus::tryFrom($normalized);
    }

    /**
     * @param  array{row: int, finish_time: mixed}  $row
     * @param  list<array{row: int, column: string, message: string}>  $rowErrors
     */
    private function resolveSeconds(array $row, RaceResultStatus $status, array &$rowErrors): ?int
    {
        try {
            $seconds = $this->parser->parseFinishTime($row['finish_time']);
        } catch (InvalidArgumentException $exception) {
            $rowErrors[] = ['row' => $row['row'], 'column' => 'finish_time', 'message' => $exception->getMessage()];

            return null;
        }

        if ($status === RaceResultStatus::FINISHED && $seconds === null) {
            $rowErrors[] = ['row' => $row['row'], 'column' => 'finish_time', 'message' => 'Status FINISHED wajib memiliki finish_time.'];
        }

        if ($status !== RaceResultStatus::FINISHED && $seconds !== null) {
            $rowErrors[] = ['row' => $row['row'], 'column' => 'finish_time', 'message' => "Status {$status->value} tidak boleh memiliki finish_time."];

            return null;
        }

        return $seconds;
    }

    /**
     * Peringkat dihitung ulang dari seluruh finisher event (termasuk hasil lama yang tidak ada di file).
     * Waktu yang sama mendapat peringkat yang sama (1, 2, 2, 4).
     */
    private function recalculateRanks(Event $event): void
    {
        $finishers = RaceResult::query()
            ->whereHas('registration', fn ($query) => $query->where('event_id', $event->id))
            ->where('status', RaceResultStatus::FINISHED->value)
            ->whereNotNull('finish_time_seconds')
            ->with('registration:id,category_id')
            ->orderBy('finish_time_seconds')
            ->get();

        $this->assignRanks($finishers, 'overall_rank');

        $finishers->groupBy(fn (RaceResult $result): string => $result->registration->category_id)
            ->each(fn (Collection $group) => $this->assignRanks($group, 'category_rank'));
    }

    /**
     * @param  Collection<int, RaceResult>  $sortedResults  sudah terurut menurut waktu tercepat
     */
    private function assignRanks(Collection $sortedResults, string $column): void
    {
        $rank = 0;
        $previousSeconds = null;

        foreach ($sortedResults->values() as $position => $result) {
            if ($result->finish_time_seconds !== $previousSeconds) {
                $rank = $position + 1;
                $previousSeconds = $result->finish_time_seconds;
            }

            $result->forceFill([$column => $rank])->save();
        }
    }

    private function formatSeconds(int $seconds): string
    {
        return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    /**
     * @param  array{summary: array<string, int>, errors: list<array{row: int, column: string, message: string}>, preview: list<array<string, mixed>>}  $analysis
     * @return array{valid: bool, summary: array<string, int>, errors: list<array{row: int, column: string, message: string}>, error_count: int, preview: list<array<string, mixed>>}
     */
    private function publicShape(array $analysis): array
    {
        return [
            'valid' => $analysis['errors'] === [],
            'summary' => $analysis['summary'],
            'errors' => array_slice($analysis['errors'], 0, self::MAX_REPORTED_ERRORS),
            'error_count' => count($analysis['errors']),
            'preview' => $analysis['preview'],
        ];
    }
}
