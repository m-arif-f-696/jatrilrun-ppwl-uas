<?php

namespace App\Http\Resources;

use App\Http\Resources\Event\CategoryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryChangeRequestResource extends JsonResource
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
            'type' => $this->type?->value ?? $this->type,
            'from_category_id' => $this->from_category_id,
            'to_category_id' => $this->to_category_id,
            'status' => $this->status?->value ?? $this->status,
            'price_difference' => $this->price_difference,
            'target_slot_reserved_until' => $this->target_slot_reserved_until?->toIso8601String(),
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'reason' => $this->reason,
            'from_category' => new CategoryResource($this->whenLoaded('fromCategory')),
            'to_category' => new CategoryResource($this->whenLoaded('toCategory')),
            'registration' => $this->whenLoaded('registration', fn () => [
                'id' => $this->registration->id,
                'runner_id' => $this->registration->runner_id,
                'runner' => $this->when(
                    $this->registration->relationLoaded('runner'),
                    fn () => [
                        'id' => $this->registration->runner->id,
                        'name' => $this->registration->runner->name,
                        'email' => $this->registration->runner->email,
                        'phone_number' => $this->registration->runner->phone_number,
                        'avatar' => $this->registration->runner->avatar,
                    ]
                ),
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
