<?php

namespace App\Http\Resources\Event;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class EventResource extends JsonResource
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
            'organizer_id' => $this->whenHas('organizer_id'),
            'organizer' => $this->whenLoaded('organizer', fn () => [
                'id' => $this->organizer->id,
                'name' => $this->organizer->name,
                'email' => $this->organizer->email,
            ]),
            'name' => $this->name,
            'slug' => $this->whenHas('slug'),
            'type' => $this->whenHas('type'),
            'start_date' => $this->whenHas('start_date', fn () => $this->start_date?->toIso8601String()),
            'end_date' => $this->whenHas('end_date', fn () => $this->end_date?->toIso8601String()),
            'start_location' => $this->whenHas('start_location'),
            'latitude' => $this->whenHas('latitude'),
            'longitude' => $this->whenHas('longitude'),
            'description' => $this->whenHas('description'),
            'banner_image' => $this->whenHas('banner_image', fn () => $this->banner_image ? Storage::disk('public')->url($this->banner_image) : null),
            'refund_terms' => $this->whenHas('refund_terms', fn () => $this->refund_terms?->toIso8601String()),
            'refund_percentage' => $this->whenHas('refund_percentage'),
            'status' => $this->whenHas('status'),
            'phase' => $this->whenHas('phase'),
            // Hak akses admin yang sedang login pada event ini: LEADER | EDIT | VIEW (SUPERADMIN untuk superadmin).
            'permission' => $this->whenHas('permission'),
            'registration_open_at' => $this->whenHas('registration_open_at', fn () => $this->registration_open_at?->toIso8601String()),
            'registration_close_at' => $this->whenHas('registration_close_at', fn () => $this->registration_close_at?->toIso8601String()),
            'categories' => $this->whenLoaded('categories'),
            'created_at' => $this->whenHas('created_at', fn () => $this->created_at?->toIso8601String()),
            'updated_at' => $this->whenHas('updated_at', fn () => $this->updated_at?->toIso8601String()),
        ];
    }
}
