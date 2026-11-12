<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        if (is_array($this->resource)) {
            return $this->resource;
        }

        return [
            'id' => $this->id,
            'registration_id' => $this->registration_id,
            'token' => $this->token,
            'checked_in' => $this->checked_in?->toIso8601String(),
            'checked_by' => $this->checked_by,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
