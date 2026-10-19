<?php

namespace Tests\Feature;

use App\Enums\EventRole;
use App\Enums\UserRole;
use App\Jobs\SyncRouteGeoJson;
use App\Models\Category;
use App\Models\Checkpoint;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\Organizer;
use App\Models\RouteProfile;
use App\Models\User;
use App\Services\Event\RouteGeoJsonService;
use App\Services\Event\RouteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RouteGeoJsonTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_route_dispatches_geojson_sync_after_persistence(): void
    {
        Queue::fake();

        $category = $this->createCategory();

        $route = app(RouteService::class)->createRoute([
            'distance_km' => 12.5,
            'elevation_gain_m' => 300,
            'elevation_loss_m' => 250,
            'highest_point_m' => 1200,
            'checkpoints' => [],
        ], $category->id);

        $this->assertDatabaseHas('route_profiles', [
            'id' => $route->id,
            'category_id' => $category->id,
            'distance_km' => 12.5,
            'gpx_file' => null,
        ]);

        Queue::assertPushed(SyncRouteGeoJson::class, function (SyncRouteGeoJson $job) use ($route): bool {
            return $job->routeProfileId === $route->id;
        });
    }

    public function test_sync_creates_geojson_from_checkpoint_coordinates_and_exposes_versioned_url(): void
    {
        Storage::fake('public');

        $category = $this->createCategory();
        $route = RouteProfile::query()->create([
            'category_id' => $category->id,
            'distance_km' => 4.2,
        ]);
        $checkpoint = Checkpoint::query()->create([
            'route_profile_id' => $route->id,
            'name' => 'Aid Station',
            'km_location' => 2.5,
            'type' => 'Aid_Station',
            'cut_off_time' => '02:30:00',
            'lat' => '-6.20000000',
            'long' => '106.81666600',
        ]);

        app(RouteGeoJsonService::class)->sync($route->fresh());

        $route = $route->fresh();
        $path = app(RouteGeoJsonService::class)->path($route);

        Storage::disk('public')->assertExists($path);
        $geoJson = json_decode(Storage::disk('public')->get($path), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('FeatureCollection', $geoJson['type']);
        $this->assertSame('checkpoint', $geoJson['features'][0]['properties']['kind']);
        $this->assertSame('Aid Station', $geoJson['features'][0]['properties']['name']);
        $this->assertSame('02:30:00', $geoJson['features'][0]['properties']['cut_off_time']);
        $this->assertSame([106.816666, -6.2], $geoJson['features'][0]['geometry']['coordinates']);
        $this->assertNotNull($route->geojson_synced_at);
        $this->assertStringContainsString('?v=', $route->geojson_url);
    }

    public function test_event_editor_can_update_checkpoints_through_category_route_endpoint(): void
    {
        Queue::fake();

        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $category = $this->createCategory();
        EventAdmin::query()->create([
            'event_id' => $category->event_id,
            'admin_id' => $admin->id,
            'permission' => EventRole::Edit->value,
        ]);

        $route = RouteProfile::query()->create([
            'category_id' => $category->id,
            'distance_km' => 4.2,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->putJson("/api/categories/{$category->id}/route", [
                'checkpoints' => [[
                    'name' => 'Finish',
                    'km_location' => 4.2,
                    'type' => 'Checkpoint',
                    'lat' => -6.2,
                    'long' => 106.8,
                ]],
            ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Route berhasil diupdate')
            ->assertJsonPath('data.id', $route->id);

        $this->assertDatabaseHas('checkpoints', [
            'route_profile_id' => $route->id,
            'name' => 'Finish',
        ]);
        Queue::assertPushed(SyncRouteGeoJson::class, function (SyncRouteGeoJson $job) use ($route): bool {
            return $job->routeProfileId === $route->id;
        });
    }

    private function createCategory(): Category
    {
        $event = Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'status' => 'draft',
        ]);

        return Category::query()->create([
            'event_id' => $event->id,
        ]);
    }
}
