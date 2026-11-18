<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Item daftar permintaan pergantian kategori: semua field detail + atribut datar untuk tabel admin.
 */
class CategoryChangeRequestListResource extends CategoryChangeRequestResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $registration = $this->registration;

        return [
            ...parent::toArray($request),
            'runner_name' => $registration?->runner?->name,
            'runner_email' => $registration?->runner?->email,
            'runner_phone_number' => $registration?->runner?->phone_number,
            'event_id' => $registration?->event_id,
            'event_name' => $registration?->event?->name,
            'from_category_name' => $this->fromCategory?->categoryType?->name,
            'to_category_name' => $this->toCategory?->categoryType?->name,
            'from_category_price' => $this->fromCategory?->price,
            'to_category_price' => $this->toCategory?->price,
        ];
    }
}
