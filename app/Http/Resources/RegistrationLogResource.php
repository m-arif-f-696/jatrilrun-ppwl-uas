<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegistrationLogResource extends JsonResource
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
            'action' => $this->action?->value ?? $this->action,
            'notes' => $this->notes,
            'related_request_id' => $this->related_request_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'runner_name' => $this->registration?->runner?->name,
            'event_name' => $this->registration?->event?->name,
            'from_category' => $this->categoryData($this->fromCategory),
            'to_category' => $this->categoryData($this->toCategory),
            'actor_name' => $this->actor?->name,
        ];
    }

    private function categoryData(?object $category): ?array
    {
        if (! $category?->categoryType) {
            return null;
        }

        return [
            'name' => $category->categoryType->name,
            'color' => $category->categoryType->color,
        ];
    }
}
