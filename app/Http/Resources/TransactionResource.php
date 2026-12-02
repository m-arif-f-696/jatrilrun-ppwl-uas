<?php

namespace App\Http\Resources;

use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'registration_id' => $this->registration_id,
            'refund_request_id' => $this->refund_request_id,
            'category_change_request_id' => $this->category_change_request_id,
            'transaction_type' => $this->transaction_type?->value ?? $this->transaction_type,
            'direction' => $this->direction?->value ?? $this->direction,
            'amount' => $this->amount,
            'payment_method' => $this->payment_method?->value ?? $this->payment_method,
            'payment_status' => $this->payment_status?->value ?? $this->payment_status,
            'expired' => $this->expired?->toIso8601String(),
            'proof_path' => $this->proof_path,
            'proof_url' => app(FileUploadService::class)->privateUrl($this->proof_path),
            'verified_by' => $this->verified_by,
            'verified_at' => $this->verified_at?->toIso8601String(),
            'notes' => $this->notes,
            'registration' => $this->whenLoaded('registration', fn () => [
                'id' => $this->registration->id,
                'runner' => $this->when(
                    $this->registration->relationLoaded('runner'),
                    fn () => $this->registration->runner ? [
                        'name' => $this->registration->runner->name,
                    ] : null
                ),
                'event' => $this->when(
                    $this->registration->relationLoaded('event'),
                    fn () => $this->registration->event ? [
                        'name' => $this->registration->event->name,
                    ] : null
                ),
                'category' => $this->when(
                    $this->registration->relationLoaded('category'),
                    fn () => $this->registration->category?->categoryType ? [
                        'name' => $this->registration->category->categoryType->name,
                    ] : null
                ),
                'bib_number' => $this->registration->bib_number,
                'status' => $this->registration->status?->value ?? $this->registration->status,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
