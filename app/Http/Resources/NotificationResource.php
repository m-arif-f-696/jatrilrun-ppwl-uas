<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'message' => $this->message,
            'type' => $this->type?->value ?? $this->type,
            'related_type' => $this->related_type,
            'related_id' => $this->related_id,
            'read_at' => $this->read_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'from_user' => $this->when($this->relationLoaded('fromUser') && $this->fromUser, [
                'id' => $this->fromUser?->id,
                'name' => $this->fromUser?->name,
                'avatar' => $this->fromUser?->avatar,
            ]),
        ];
    }
}
