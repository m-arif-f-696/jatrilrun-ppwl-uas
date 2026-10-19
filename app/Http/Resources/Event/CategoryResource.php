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
