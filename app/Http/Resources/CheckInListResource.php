<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Item daftar check-in (tiket + data peserta) untuk halaman check-in admin.
 */
class CheckInListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $registration = $this->registration;

        return [
            'id' => $this->id,
            'registration_id' => $this->registration_id,
            'status' => $this->checked_in !== null ? 'checked_in' : 'pending',
            'checked_in' => $this->checked_in?->toIso8601String(),
            'checked_by' => $this->checked_by,
            'checked_by_name' => $this->checkedByAdmin?->name,
            'bib_number' => $registration?->bib_number,
            'runner_id' => $registration?->runner_id,
            'runner_name' => $registration?->runner?->name,
            'event_id' => $registration?->event_id,
            'category_name' => $registration?->category?->categoryType?->name,
        ];
    }
}
