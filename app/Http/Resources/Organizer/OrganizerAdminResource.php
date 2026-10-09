<?php

namespace App\Http\Resources\Organizer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizerAdminResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'organizer_id' => $this->organizer_id,

            // Atribut user langsung ditulis di root level
            'user_id' => $this->user?->id,
            'name' => $this->user?->name,
            'email' => $this->user?->email,
            'avatar' => $this->user?->avatar ? asset('storage/'.$this->user->avatar) : null,

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
