<?php

namespace App\Services\Event;

use App\Models\EventArticle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class EventArticleService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function createEventArticle(array $data, string $eventId): EventArticle
    {
        Log::info('EventArticleService: Creating article', [
            'data' => $data,
            'eventId' => $eventId,
        ]);

        $article = EventArticle::create([
            'event_id' => $eventId,
            'title' => $data['title'] ?? null,
            'rules_regulation' => $data['rules_regulation'] ?? null,
            'schedule_description' => $data['schedule_description'] ?? null,
            'accommodation_info' => $data['accommodation_info'] ?? null,
        ]);

        Log::info('EventArticleService: Article created successfully', [
            'data' => $data,
            'eventId' => $eventId,
        ]);

        return $article;
    }

    public function createMandatoryGears(array $data, string $eventId, string $categoryId): array
    {
        Log::info('EventArticleService: Creating mandatory gear', [
            'data' => $data,
            'eventId' => $eventId,
            'categoryId' => $categoryId,
        ]);

        $now = now();

        $mandatoryGearsToInsert = array_map(function ($mandatoryGear) use ($eventId, $categoryId, $now) {
            return [
                'id' => (string) Str::uuid(),
                'event_id' => $eventId,
                'category_id' => $categoryId,
                'gear_name' => $mandatoryGear['name'] ?? null,
                'is_required' => $mandatoryGear['is_required'] ?? true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $data);

        DB::table('mandatory_gears')->insert($mandatoryGearsToInsert);

        Log::info('EventArticleService: Mandatory gear created successfully', [
            'data' => $data,
            'eventId' => $eventId,
            'categoryId' => $categoryId,
        ]);

        return $mandatoryGearsToInsert;
    }
}
