<?php

namespace App\Http\Resources;

use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RefundRequestResource extends JsonResource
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
            'category_change_request_id' => $this->category_change_request_id,
            'reason' => $this->reason,
            'refund_terms' => $this->refund_terms,
            'status' => $this->status?->value ?? $this->status,
            'refund_percentage' => $this->refund_percentage,
            'refund_amount' => $this->refund_amount,
            'rejection_reason' => $this->rejection_reason,
            'no_rekening' => $this->no_rekening,
            'provider' => $this->provider,
            'account_holder_name' => $this->account_holder_name,
            'is_event_cancellation' => (bool) $this->is_event_cancellation,
            'requested_at' => $this->requested_at?->toIso8601String(),
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'refunded_at' => $this->refunded_at?->toIso8601String(),
            'proof_path' => $this->proof_path,
            'proof_url' => app(FileUploadService::class)->privateUrl($this->proof_path),
            'registration' => $this->whenLoaded('registration', fn () => [
                'id' => $this->registration->id,
                'runner_id' => $this->registration->runner_id,
                'event_id' => $this->registration->event_id,
                'category_id' => $this->registration->category_id,
                'bib_number' => $this->registration->bib_number,
                'status' => $this->registration->status?->value ?? $this->registration->status,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
