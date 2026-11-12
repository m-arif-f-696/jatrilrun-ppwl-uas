<?php

namespace App\Http\Resources;

use App\Http\Resources\Event\CategoryResource;
use App\Http\Resources\Event\EventResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegistrationResource extends JsonResource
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
            'runner_id' => $this->runner_id,
            'event_id' => $this->event_id,
            'category_id' => $this->category_id,
            'bib_number' => $this->bib_number,
            'status' => $this->status?->value ?? $this->status,
            'slot_reserved_until' => $this->slot_reserved_until?->toIso8601String(),
            'runner' => $this->whenLoaded('runner', fn () => [
                'id' => $this->runner->id,
                'name' => $this->runner->name,
                'email' => $this->runner->email,
            ]),
            'event' => new EventResource($this->whenLoaded('event')),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'ticket' => new TicketResource($this->whenLoaded('ticket')),
            'category_change_requests' => $this->whenLoaded(
                'categoryChangeRequests',
                fn () => CategoryChangeRequestResource::collection($this->categoryChangeRequests)
            ),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
