<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegistrationStatisticResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'total_registrations' => (int) ($this['total_registrations'] ?? 0),
            'waiting_registrations' => (int) ($this['waiting_registrations'] ?? 0),
            'checked_in_registrations' => (int) ($this['checked_in_registrations'] ?? 0),
        ];
    }
}
