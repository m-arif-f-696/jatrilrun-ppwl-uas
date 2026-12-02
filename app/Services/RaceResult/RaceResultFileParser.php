<?php

namespace App\Services\RaceResult;

use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use Throwable;

/**
 * Membaca file hasil lomba (.xlsx / .csv) menjadi baris mentah yang sudah dinormalisasi.
 * Sengaja defensif: header bebas huruf besar/kecil dan spasi, delimiter CSV dideteksi otomatis,
 * BOM UTF-8 dibuang, baris kosong dilewati, dan nilai waktu bisa berupa teks atau pecahan hari Excel.
 */
class RaceResultFileParser
{
    /** @var array<string, list<string>> */
    private const HEADER_ALIASES = [
        'registration_id' => ['registration_id', 'id_registrasi', 'registrasi_id'],
        'bib' => ['bib', 'bib_number', 'nomor_bib', 'no_bib'],
        'status' => ['status'],
        'finish_time' => ['finish_time', 'waktu_finish', 'waktu', 'finish'],
    ];

    /**
     * @return array{rows: list<array{row: int, registration_id: ?string, bib: ?string, status: ?string, finish_time: mixed}>, errors: list<array{row: int, column: string, message: string}>}
     */
    public function read(UploadedFile $file): array
    {
        $data = $this->loadRows($file);

        $headerIndex = null;
        foreach ($data as $index => $cells) {
            if ($this->rowHasValue($cells)) {
                $headerIndex = $index;
                break;
            }
        }

        if ($headerIndex === null) {
            return ['rows' => [], 'errors' => [['row' => 1, 'column' => '-', 'message' => 'File kosong.']]];
        }

        $columns = $this->mapHeader($data[$headerIndex]);
        $errors = [];

        if (! isset($columns['status'])) {
            $errors[] = ['row' => $headerIndex + 1, 'column' => 'status', 'message' => 'Kolom status tidak ditemukan.'];
        }
        if (! isset($columns['finish_time'])) {
            $errors[] = ['row' => $headerIndex + 1, 'column' => 'finish_time', 'message' => 'Kolom finish_time tidak ditemukan.'];
        }
        if (! isset($columns['registration_id']) && ! isset($columns['bib'])) {
            $errors[] = ['row' => $headerIndex + 1, 'column' => 'registration_id', 'message' => 'Kolom registration_id atau bib tidak ditemukan.'];
        }

        if ($errors !== []) {
            return ['rows' => [], 'errors' => $errors];
        }

        $rows = [];
        foreach (array_slice($data, $headerIndex + 1, null, true) as $index => $cells) {
            if (! $this->rowHasValue($cells)) {
                continue;
            }

            $rows[] = [
                'row' => $index + 1,
                'registration_id' => $this->text($cells[$columns['registration_id'] ?? -1] ?? null),
                'bib' => $this->text($cells[$columns['bib'] ?? -1] ?? null),
                'status' => $this->text($cells[$columns['status']] ?? null),
                'finish_time' => $cells[$columns['finish_time']] ?? null,
            ];
        }

        return ['rows' => $rows, 'errors' => []];
    }

    /**
     * Ubah nilai sel waktu menjadi total detik. Menerima "H:MM:SS" (jam boleh lebih dari 24),
     * pecahan detik dibuang, atau angka pecahan hari milik Excel. Kosong menghasilkan null.
     *
     * @throws InvalidArgumentException jika format tidak dikenali atau nilainya nol/negatif
     */
    public function parseFinishTime(mixed $value): ?int
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (is_int($value) || is_float($value) || (is_string($value) && is_numeric(trim($value)))) {
            $seconds = (int) round((float) $value * 86400);
        } elseif (is_string($value) && preg_match('/^(\d{1,3}):([0-5]?\d):([0-5]?\d)(?:[.,]\d+)?$/', trim($value), $matches)) {
            $seconds = ((int) $matches[1]) * 3600 + ((int) $matches[2]) * 60 + (int) $matches[3];
        } else {
            throw new InvalidArgumentException('Format waktu harus HH:MM:SS, contoh 03:42:18.');
        }

        if ($seconds <= 0) {
            throw new InvalidArgumentException('Waktu finish harus lebih dari 00:00:00.');
        }

        return $seconds;
    }

    /**
     * @return list<list<mixed>>
     */
    private function loadRows(UploadedFile $file): array
    {
        $isExcel = strtolower($file->getClientOriginalExtension()) === 'xlsx';
        $reader = $isExcel ? new Xlsx : new Csv;
        $reader->setReadDataOnly(true);

        try {
            $sheet = $reader->load($file->getRealPath())->getActiveSheet();

            return array_values($sheet->toArray(null, false, false, false));
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  list<mixed>  $headerCells
     * @return array<string, int>
     */
    private function mapHeader(array $headerCells): array
    {
        $columns = [];

        foreach ($headerCells as $position => $cell) {
            $name = str_replace([' ', '-'], '_', mb_strtolower(trim(str_replace("\xEF\xBB\xBF", '', (string) $cell))));

            foreach (self::HEADER_ALIASES as $field => $aliases) {
                if (in_array($name, $aliases, true) && ! isset($columns[$field])) {
                    $columns[$field] = $position;
                }
            }
        }

        return $columns;
    }

    /**
     * @param  list<mixed>  $cells
     */
    private function rowHasValue(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== null && trim((string) $cell) !== '') {
                return true;
            }
        }

        return false;
    }

    private function text(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_float($value) && floor($value) === $value) {
            $value = (int) $value;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
