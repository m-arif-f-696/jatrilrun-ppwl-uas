<?php

namespace App\Http\Resources\Event;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_id' => $this->event_id,
            'category_type_id' => $this->category_type_id,
            'category_type' => new CategoryTypeResource($this->whenLoaded('categoryType')),
            // Ringkasan event induk agar halaman detail kategori cukup satu request.
            'event' => $this->whenLoaded('event', fn () => [
                'id' => $this->event->id,
                'slug' => $this->event->slug,
                'name' => $this->event->name,
                'type' => $this->event->type,
                'status' => $this->event->status,
                'phase' => $this->event->phase,
                'start_date' => $this->event->start_date?->toIso8601String(),
                'end_date' => $this->event->end_date?->toIso8601String(),
                'start_location' => $this->event->start_location,
                'registration_open_at' => $this->event->registration_open_at?->toIso8601String(),
                'registration_close_at' => $this->event->registration_close_at?->toIso8601String(),
            ]),
            'price' => $this->price,
            'max_participant' => $this->max_participant,
            'quota' => $this->quota,
            'route_profiles' => $this->whenLoaded('routeProfiles'),
            'mandatory_gears' => $this->whenLoaded('mandatoryGears'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
