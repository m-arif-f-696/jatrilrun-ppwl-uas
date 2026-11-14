<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Item daftar refund request: semua field detail + atribut datar untuk tabel admin.
 */
class RefundRequestListResource extends RefundRequestResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $registration = $this->registration;
        $percentage = (float) $this->refund_percentage;

        return [
            ...parent::toArray($request),
            'runner_name' => $registration?->runner?->name,
            'runner_email' => $registration?->runner?->email,
            'event_id' => $registration?->event_id,
            'event_name' => $registration?->event?->name,
            'category_name' => $registration?->category?->categoryType?->name,
            // Pembayaran awal: total dana terbayar dari daftar; jika tidak ada, diturunkan dari estimasi refund dan persentase.
            'paid_amount' => isset($this->resource->paid_amount)
                ? round((float) $this->resource->paid_amount, 2)
                : ($percentage > 0 ? round((float) $this->refund_amount * 100 / $percentage, 2) : null),
        ];
    }
}
