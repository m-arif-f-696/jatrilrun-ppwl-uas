<?php

namespace App\Services\Event;

use App\Jobs\SyncRouteGeoJson;
use App\Models\Category;
use App\Models\RouteProfile;
use App\Services\FileUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use phpGPX\phpGPX;

class RouteService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        protected FileUploadService $fileUploadService
    ) {
        //
    }

    public function createRoute(array $routeData, string $categoryId): RouteProfile
    {

        Log::info('RouteService: Creating route', [
            'categoryId' => $categoryId,
        ]);

        $gpxFilePath = null;
        $statistics = [];

        if (isset($routeData['gpx_file']) && ! empty($routeData['gpx_file'])) {
            $temporaryPath = $routeData['gpx_file'];
            $this->fileUploadService->assertTemporaryPath($temporaryPath);
            $statistics = $this->calculateGPXstatistics(
                Storage::disk('public')->path($temporaryPath)
            );

            $gpxFilePath = $this->fileUploadService->moveToPermanent(
                $temporaryPath,
                'routes/gpx'
            );
        }

        $routeProfile = DB::transaction(function () use ($categoryId, $routeData, $gpxFilePath, $statistics): RouteProfile {
            $routeProfile = RouteProfile::create([
                'category_id' => $categoryId,
                'distance_km' => $statistics['distance_km'] ?? $routeData['distance_km'] ?? null,
                'elevation_gain_m' => $statistics['elevation_gain_m'] ?? $routeData['elevation_gain_m'] ?? null,
                'elevation_loss_m' => $statistics['elevation_loss_m'] ?? $routeData['elevation_loss_m'] ?? null,
                'highest_point_m' => $statistics['highest_point_m'] ?? $routeData['highest_point_m'] ?? null,
                'gpx_file' => $gpxFilePath,
            ]);

            if (! empty($routeData['checkpoints'])) {
                $checkpoints = array_is_list($routeData['checkpoints'])
                    ? $routeData['checkpoints']
                    : [$routeData['checkpoints']];

                $this->createCheckpoints($checkpoints, $routeProfile->id);
            }

            return $routeProfile;
        });

        SyncRouteGeoJson::dispatch($routeProfile->id)->afterCommit();

        Log::info('RouteService: Route created successfully', [
            'categoryId' => $categoryId,
            'routeProfileId' => $routeProfile->id,
        ]);

        return $routeProfile;
    }

    public function createCheckpoints(array $checkpointsData, string $routeProfileId): array
    {

        Log::info('RouteService: Creating checkpoints', [
            'data' => $checkpointsData,
            'routeProfileId' => $routeProfileId,
        ]);

        $now = now();

        $checkpointsToInsert = array_map(function ($checkpoint) use ($routeProfileId, $now) {
            return [
                'id' => (string) Str::uuid(),
                'route_profile_id' => $routeProfileId,
                'name' => $checkpoint['name'] ?? null,
                'km_location' => $checkpoint['km_location'] ?? null,
                'type' => $checkpoint['type'] ?? null,
                'cut_off_time' => $checkpoint['cut_off_time'] ?? null,
                'notes' => $checkpoint['notes'] ?? null,
                'elevation_m' => $checkpoint['elevation_m'] ?? null,
                'lat' => $checkpoint['lat'] ?? null,
                'long' => $checkpoint['long'] ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $checkpointsData);

        DB::table('checkpoints')->insert($checkpointsToInsert);

        Log::info('RouteService: Checkpoints created successfully', [
            'data' => $checkpointsData,
            'routeProfileId' => $routeProfileId,
        ]);

        return $checkpointsToInsert;
    }

    public function updateRoute(string $categoryId, array $routeData): RouteProfile
    {
        Log::info('RouteService: Updating route', [
            'categoryId' => $categoryId,
        ]);

        $category = Category::query()->findOrFail($categoryId);
        $routeProfile = $category->routeProfiles()->first();
        $oldGpxPath = $routeProfile?->gpx_file;
        $newGpxPath = $oldGpxPath;
        $statistics = [];

        try {
            if (array_key_exists('gpx_file', $routeData) && ! empty($routeData['gpx_file'])) {
                $temporaryPath = $routeData['gpx_file'];
                $this->fileUploadService->assertTemporaryPath($temporaryPath);
                $statistics = $this->calculateGPXstatistics(
                    Storage::disk('public')->path($temporaryPath)
                );
                $newGpxPath = $this->fileUploadService->moveToPermanent(
                    $temporaryPath,
                    'routes/gpx'
                );
            }

            $routeProfile = DB::transaction(function () use (
                $categoryId,
                $routeData,
                $routeProfile,
                $newGpxPath,
                $statistics
            ): RouteProfile {
                $attributes = [
                    'category_id' => $categoryId,
                    'distance_km' => $statistics['distance_km'] ?? $routeData['distance_km'] ?? $routeProfile?->distance_km,
                    'elevation_gain_m' => $statistics['elevation_gain_m'] ?? $routeData['elevation_gain_m'] ?? $routeProfile?->elevation_gain_m,
                    'elevation_loss_m' => $statistics['elevation_loss_m'] ?? $routeData['elevation_loss_m'] ?? $routeProfile?->elevation_loss_m,
                    'highest_point_m' => $statistics['highest_point_m'] ?? $routeData['highest_point_m'] ?? $routeProfile?->highest_point_m,
                    'gpx_file' => $newGpxPath,
                ];

                if ($routeProfile) {
                    $routeProfile->update($attributes);
                } else {
                    $routeProfile = RouteProfile::query()->create($attributes);
                }

                if (array_key_exists('checkpoints', $routeData)) {
                    $routeProfile->checkpoints()->delete();
                    if (! empty($routeData['checkpoints'])) {
                        $checkpoints = array_is_list($routeData['checkpoints'])
                            ? $routeData['checkpoints']
                            : [$routeData['checkpoints']];

                        $this->createCheckpoints($checkpoints, $routeProfile->id);
                    }
                }

                return $routeProfile;
            });
        } catch (\Throwable $exception) {
            if ($newGpxPath !== $oldGpxPath && $newGpxPath !== null) {
                $this->fileUploadService->deleteFile($newGpxPath);
            }

            throw $exception;
        }

        if ($oldGpxPath !== $newGpxPath && $oldGpxPath !== null) {
            $this->fileUploadService->deleteFile($oldGpxPath);
        }

        SyncRouteGeoJson::dispatch($routeProfile->id)->afterCommit();

        Log::info('RouteService: Route updated successfully', [
            'categoryId' => $categoryId,
            'routeProfileId' => $routeProfile->id,
        ]);

        return $routeProfile->fresh(['checkpoints']);
    }

    public function calculateGPXstatistics(UploadedFile|string $fileSource): array
    {
        phpGPX::$CALCULATE_STATS = true;
        phpGPX::$APPLY_ELEVATION_SMOOTHING = true;
        phpGPX::$ELEVATION_SMOOTHING_THRESHOLD = 3; // meter
        phpGPX::$IGNORE_ELEVATION_0 = true;         // abaikan titik 0 (GPS error)

        // Dapatkan path fisik file (baik dari file upload sementara maupun path lokal)
        $filePath = $fileSource instanceof UploadedFile
            ? $fileSource->getRealPath()
            : $fileSource;

        if (! file_exists($filePath)) {
            throw new \InvalidArgumentException('File GPX tidak ditemukan.');
        }

        $gpx = (new phpGPX)->load($filePath);

        if (empty($gpx->tracks)) {
            throw new \InvalidArgumentException('File GPX tidak berisi track.');
        }

        $distance = $gain = $loss = 0.0;
        $highest = null;

        foreach ($gpx->tracks as $track) {
            $s = $track->stats;
            $distance += $s->distance;              // satuan meter
            $gain += $s->cumulativeElevationGain;
            $loss += $s->cumulativeElevationLoss;
            $highest = max($highest ?? $s->maxAltitude, $s->maxAltitude);
        }

        return [
            'distance_km' => round($distance / 1000, 2),
            'elevation_gain_m' => round($gain),
            'elevation_loss_m' => round($loss),
            'highest_point_m' => round($highest),
        ];
    }
}
