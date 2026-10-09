<?php

namespace App\Http\Resources\Organizer;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class OrganizerAdminCollection extends ResourceCollection
{
    public function toArray(Request $request): array
    {
        return [
            'data' => OrganizerAdminResource::collection($this->collection),
        ];
    }
}
