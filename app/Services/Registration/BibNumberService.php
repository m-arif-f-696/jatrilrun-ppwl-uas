<?php

namespace App\Services\Registration;

use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BibNumberService
{
    private const SEQUENCE_PAD_LENGTH = 3;

    /**
     * Beri nomor BIB dengan format {inisial event}{jarak kategori}-{urutan per kategori}, misal JR5-001.
     * Jika nomor sudah terpakai (misal diisi manual admin), counter kategori dinaikkan sampai menemukan nomor kosong.
     */
    public function assign(Registration $registration, bool $force = false): string
    {
        if (! $force && $registration->bib_number !== null) {
            return $registration->bib_number;
        }

        return DB::transaction(function () use ($registration, $force): string {
            $category = Category::query()
                ->with(['event:id,name', 'categoryType:id,distance_km'])
                ->lockForUpdate()
                ->findOrFail($registration->category_id);

            $registration->refresh();
            if (! $force && $registration->bib_number !== null) {
                return $registration->bib_number;
            }

            $prefix = $this->prefix($category);
            $lastNumber = (int) $category->bib_last_number;

            do {
                $lastNumber++;
                $bibNumber = $prefix.'-'.str_pad((string) $lastNumber, self::SEQUENCE_PAD_LENGTH, '0', STR_PAD_LEFT);
            } while (Registration::query()
                ->where('event_id', $registration->event_id)
                ->where('bib_number', $bibNumber)
                ->exists());

            $category->update(['bib_last_number' => $lastNumber]);
            $registration->update(['bib_number' => $bibNumber]);

            return $bibNumber;
        });
    }

    /**
     * Prefix BIB: inisial nama event + jarak kategori (jika ada).
     */
    public function prefix(Category $category): string
    {
        $distance = $category->categoryType?->distance_km;

        return $this->eventInitials($category->event).($distance !== null ? (string) (float) $distance : '');
    }

    private function eventInitials(?Event $event): string
    {
        $words = preg_split('/[^A-Za-z0-9]+/', Str::ascii((string) $event?->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $initials = count($words) > 1
            ? implode('', array_map(fn (string $word): string => $word[0], $words))
            : substr($words[0] ?? 'EV', 0, 2);

        return strtoupper(substr($initials, 0, 4));
    }
}
