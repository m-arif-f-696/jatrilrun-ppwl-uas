<?php

namespace App\Services\Event;

use App\Models\RouteProfile;
use App\Services\FileUploadService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use phpGPX\phpGPX;

class RouteGeoJsonService
{
    private const DISK = 'public';

    private const MIN_DISTANCE_M = 10; // penyederhanaan titik

    public function path(RouteProfile $route): string
    {
        return "routes/geojson/{$route->id}.geojson";
    }

    /**
     * GeoJSON rute terbaru: garis dari GPX asli + checkpoint langsung dari database.
     * Dipakai file GeoJSON publik dan ekspor GPX, jadi checkpoint selalu mengikuti editan admin.
     *
     * @return array{type: string, features: list<array<string, mixed>>}
     */
    public function featureCollection(RouteProfile $route): array
    {
        $line = $route->gpx_file ? $this->readLine($route->gpx_file) : null;

        return ['type' => 'FeatureCollection', 'features' => $this->buildFeatures($route, $line)];
    }

    /** Bangun ulang file GeoJSON dari GPX + checkpoint di database. Aman dipanggil berulang. */
    public function sync(RouteProfile $route): void
    {
        $collection = $this->featureCollection($route);
        $features = $collection['features'];

        // tidak ada yang bisa digambar → hapus file lama kalau ada
        if (empty($features)) {
            $this->delete($route);
            $route->forceFill(['geojson_synced_at' => null])->saveQuietly();

            return;
        }

        $payload = json_encode(
            $collection,
            JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );

        Storage::disk(self::DISK)->put(
            $this->path($route),
            $payload
        );

        $route->forceFill(['geojson_synced_at' => now()])->saveQuietly();

        Log::info('RouteGeoJsonService: synced', [
            'routeProfileId' => $route->id,
            'features' => count($features),
        ]);
    }

    public function delete(RouteProfile $route): void
    {
        Storage::disk(self::DISK)->delete($this->path($route));
    }

    private function buildFeatures(RouteProfile $route, ?array $line): array
    {
        $features = [];

        if ($line) {
            $features[] = [
                'type' => 'Feature',
                'properties' => ['kind' => 'route', 'route_id' => $route->id],
                'geometry' => ['type' => 'LineString', 'coordinates' => $line['coords']],
            ];
        }

        $checkpoints = $route->checkpoints()
            ->select([
                'id', 'name', 'type', 'km_location',
                'lat', 'long', 'cut_off_time', 'elevation_m', 'notes',
            ])
            ->orderBy('km_location')
            ->get();

        foreach ($checkpoints as $cp) {
            if ($cp->lat !== null && $cp->long !== null) {
                $coord = [(float) $cp->long, (float) $cp->lat]; // urutan GeoJSON: [lng, lat]
                $source = 'stored';
            } elseif ($line && $cp->km_location !== null) {
                $coord = $this->pointAtKm($line, (float) $cp->km_location);
                $source = 'on_route';
            } else {
                continue; // tidak ada koordinat dan tidak ada garis untuk diinterpolasi
            }

            $features[] = [
                'type' => 'Feature',
                'properties' => [
                    'kind' => 'checkpoint',
                    'id' => $cp->id,
                    'name' => $cp->name,
                    'type' => $cp->type,
                    'km_location' => (float) $cp->km_location,
                    'cut_off_time' => $cp->cut_off_time,
                    'elevation_m' => $cp->elevation_m,
                    'notes' => $cp->notes,
                    'position_source' => $source,
                ],
                'geometry' => ['type' => 'Point', 'coordinates' => $coord],
            ];
        }

        return $features;
    }

    /** Baca GPX → koordinat disederhanakan + jarak kumulatif (meter) tiap titik. */
    private function readLine(string $gpxPath): ?array
    {
        $disk = Storage::disk(self::DISK);

        if (! $disk->exists($gpxPath)) {
            Log::warning('RouteGeoJsonService: GPX file missing', ['path' => $gpxPath]);

            return null;
        }

        phpGPX::$CALCULATE_STATS = false;
        $file = (new phpGPX)->load(app(FileUploadService::class)->localPath($gpxPath, self::DISK));

        $points = [];
        foreach ($file->tracks as $track) {
            foreach ($track->segments as $segment) {
                foreach ($segment->points as $p) {
                    $points[] = $p;
                }
            }
        }
        if (! $points) { // fallback: GPX berisi <rte>
            foreach ($file->routes as $r) {
                foreach ($r->points as $p) {
                    $points[] = $p;
                }
            }
        }
        if (count($points) < 2) {
            throw new \InvalidArgumentException('File GPX tidak berisi track atau rute.');
        }

        $coords = $cum = [];
        $total = 0.0;
        $prev = $last = null;
        $n = count($points);

        foreach ($points as $i => $p) {
            // jarak kumulatif dari SEMUA titik asli, supaya km tetap akurat walau garis disederhanakan
            if ($prev) {
                $total += $this->haversine($prev->latitude, $prev->longitude, $p->latitude, $p->longitude);
            }
            $prev = $p;

            $isEdge = $i === 0 || $i === $n - 1;
            if (! $isEdge && $last
                && $this->haversine($last->latitude, $last->longitude, $p->latitude, $p->longitude) < self::MIN_DISTANCE_M) {
                continue;
            }

            $coord = [round($p->longitude, 6), round($p->latitude, 6)];
            if ($p->elevation !== null) {
                $coord[] = round($p->elevation, 1);
            }

            $coords[] = $coord;
            $cum[] = $total;
            $last = $p;
        }

        return ['coords' => $coords, 'cum' => $cum, 'total_m' => $total];
    }

    /** Titik pada garis rute di kilometer tertentu (interpolasi linear). */
    private function pointAtKm(array $line, float $km): array
    {
        $target = max(0, min($km * 1000, $line['total_m'])); // di luar jangkauan → ujung rute
        $cum = $line['cum'];

        $lo = 0;
        $hi = count($cum) - 1;
        while ($lo < $hi) {
            $mid = intdiv($lo + $hi, 2);
            if ($cum[$mid] < $target) {
                $lo = $mid + 1;
            } else {
                $hi = $mid;
            }
        }

        if ($lo === 0) {
            return $line['coords'][0];
        }

        $a = $line['coords'][$lo - 1];
        $b = $line['coords'][$lo];
        $span = $cum[$lo] - $cum[$lo - 1];
        $t = $span > 0 ? ($target - $cum[$lo - 1]) / $span : 0;

        $out = [
            round($a[0] + ($b[0] - $a[0]) * $t, 6),
            round($a[1] + ($b[1] - $a[1]) * $t, 6),
        ];
        if (isset($a[2], $b[2])) {
            $out[] = round($a[2] + ($b[2] - $a[2]) * $t, 1);
        }

        return $out;
    }

    private function haversine(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $r * asin(sqrt($a));
    }
}
