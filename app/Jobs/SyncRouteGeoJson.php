<?php

namespace App\Jobs;

use App\Models\RouteProfile;
use App\Services\Event\RouteGeoJsonService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class SyncRouteGeoJson implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public function __construct(public string $routeProfileId) {}

    public function uniqueId(): string
    {
        return $this->routeProfileId;
    }

    public function handle(RouteGeoJsonService $service): void
    {
        $route = RouteProfile::find($this->routeProfileId);

        if ($route) {
            $service->sync($route);
        }
    }
}
