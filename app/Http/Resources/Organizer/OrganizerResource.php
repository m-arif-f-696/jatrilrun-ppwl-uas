<?php

namespace App\Http\Resources\Organizer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class OrganizerResource extends JsonResource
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
            'name' => $this->name,
            'logo' => $this->logo ? Storage::disk('public')->url($this->logo) : null,
            'description' => $this->description,
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            // Hanya muncul jika dimuat (list: withCount; detail superadmin: withCount + with).
            'admins_count' => $this->whenCounted('admins'),
            'events_count' => $this->whenCounted('events'),
            'admins' => $this->whenLoaded('admins', fn () => $this->admins->map(fn ($organizerAdmin) => [
                'id' => $organizerAdmin->admin_id,
                'name' => $organizerAdmin->user?->name,
                'email' => $organizerAdmin->user?->email,
                'position' => $organizerAdmin->position,
            ])->values()),
            'events' => $this->whenLoaded('events', fn () => $this->events->map(fn ($event) => [
                'id' => $event->id,
                'name' => $event->name,
                'slug' => $event->slug,
                'status' => $event->status,
                'start_date' => $event->start_date?->toIso8601String(),
                'end_date' => $event->end_date?->toIso8601String(),
                'start_location' => $event->start_location,
            ])->values()),
        ];
    }
}
