<?php

namespace App\Services\Event;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MandatoryGearService
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function createMandatoryGears(array $data, string $eventId, string $categoryId): array
    {
        Log::info('MandatoryGearService: Creating mandatory gear', [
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

        Log::info('MandatoryGearService: Mandatory gear created successfully', [
            'data' => $data,
            'eventId' => $eventId,
            'categoryId' => $categoryId,
        ]);

        return $mandatoryGearsToInsert;
    }

    public function syncMandatoryGears(array $data, string $eventId, string $categoryId): array
    {
        DB::table('mandatory_gears')
            ->where('category_id', $categoryId)
            ->delete();

        if ($data === []) {
            return [];
        }

        return $this->createMandatoryGears($data, $eventId, $categoryId);
    }
}
