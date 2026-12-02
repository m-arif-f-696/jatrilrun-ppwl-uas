<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class AdminDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'user' => (new AdminResource($this->resource))->toArray($request),
            'events' => $this->eventAdmins->map(fn ($eventAdmin) => [
                'id' => $eventAdmin->event?->id,
                'name' => $eventAdmin->event?->name,
                'slug' => $eventAdmin->event?->slug,
                'organizer_id' => $eventAdmin->event?->organizer_id,
                'status' => $eventAdmin->event?->status,
                'start_date' => $eventAdmin->event?->start_date?->toIso8601String(),
                'permission' => $eventAdmin->permission,
            ])->values(),
            'organizers' => $this->organizerAdmins->map(fn ($organizerAdmin) => [
                'id' => $organizerAdmin->organizer?->id,
                'name' => $organizerAdmin->organizer?->name,
                'logo' => $organizerAdmin->organizer?->logo ? Storage::disk('public')->url($organizerAdmin->organizer->logo) : null,
                'position' => $organizerAdmin->position,
            ])->values(),
        ];
    }
}
