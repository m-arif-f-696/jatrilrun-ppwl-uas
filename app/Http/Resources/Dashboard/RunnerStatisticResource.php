<?php

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RunnerStatisticResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // $this di sini akan merujuk ke array / object data statistik yang di-pass
        return [
            'total_events' => $this['total_events'] ?? 0,
            'verified_registrations' => $this['verified_registrations'] ?? 0,
            'need_action' => $this['need_action'] ?? 0,
        ];
    }
}
