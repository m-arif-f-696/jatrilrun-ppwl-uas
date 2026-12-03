<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'runner_name' => $this->registration?->runner?->name,
            'event_name' => $this->registration?->event?->name,
            'category_name' => $this->registration?->category?->categoryType?->name,
            'amount' => $this->amount,
            'payment_method' => $this->payment_method,
            'payment_status' => $this->payment_status?->value ?? $this->payment_status,
            'registration_status' => $this->registration?->status?->value ?? $this->registration?->status,
            'direction' => $this->direction?->value ?? $this->direction,
            'transaction_type' => $this->transaction_type?->value ?? $this->transaction_type,
        ];
    }
}
