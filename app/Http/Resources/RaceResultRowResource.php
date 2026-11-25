<?php

namespace App\Http\Resources;

use App\Models\RaceResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Satu baris hasil lomba publik. Tidak mengekspos id registrasi, email, atau data pribadi lain.
 *
 * @mixin RaceResult
 */
class RaceResultRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $registration = $this->registration;

        return [
            'id' => $this->id,
            'name' => $registration->runner?->name,
            'bib' => $registration->bib_number,
            'category_id' => $registration->category_id,
            'category' => $registration->category?->categoryType?->name,
            'gender' => $registration->runner?->runner?->gender,
            'status' => $this->status->value,
            'finish_time' => $this->formatted_finish_time,
            'finish_time_seconds' => $this->finish_time_seconds,
            'overall_rank' => $this->overall_rank,
            'category_rank' => $this->category_rank,
        ];
    }
}
