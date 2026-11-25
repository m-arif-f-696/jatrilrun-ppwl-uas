<?php

namespace App\Services\RaceResult;

use App\Enums\RaceResultStatus;
use App\Models\Event;
use App\Models\RaceResult;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Collection;

class RaceResultService
{
    /**
     * Hasil lomba publik satu event. Hanya event berstatus `completed` yang sudah dipublikasikan hasilnya.
     * Urutan: finisher menurut peringkat keseluruhan, lalu DNF, DNS, DSQ menurut nama.
     *
     * @return array{event: Event, categories: Collection<int, array{id: string, name: string}>, results: Collection<int, RaceResult>}
     */
    public function getPublicResults(string $slug): array
    {
        $event = Event::query()
            ->where('slug', $slug)
            ->where('status', 'completed')
            ->with('categories.categoryType:id,name,distance_km')
            ->first();

        if ($event === null) {
            throw new HttpResponseException(response()->json([
                'message' => 'Hasil lomba belum tersedia.',
            ], 404));
        }

        $statusOrder = array_flip(array_column(RaceResultStatus::cases(), 'value'));

        $results = RaceResult::query()
            ->whereHas('registration', fn ($query) => $query->where('event_id', $event->id))
            ->with([
                'registration:id,runner_id,category_id,bib_number',
                'registration.runner:id,name',
                'registration.runner.runner:id,gender',
                'registration.category:id,category_type_id',
                'registration.category.categoryType:id,name',
            ])
            ->get()
            ->sort(fn (RaceResult $a, RaceResult $b): int => [
                $a->overall_rank ?? PHP_INT_MAX,
                $statusOrder[$a->status->value],
                (string) $a->registration->runner?->name,
            ] <=> [
                $b->overall_rank ?? PHP_INT_MAX,
                $statusOrder[$b->status->value],
                (string) $b->registration->runner?->name,
            ])
            ->values();

        $categories = $event->categories
            ->filter(fn ($category): bool => $category->categoryType !== null)
            ->sortBy(fn ($category): float => (float) $category->categoryType->distance_km)
            ->map(fn ($category): array => ['id' => $category->id, 'name' => $category->categoryType->name])
            ->values();

        return ['event' => $event, 'categories' => $categories, 'results' => $results];
    }
}
