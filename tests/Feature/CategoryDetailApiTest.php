<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Checkpoint;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\RouteProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryDetailApiTest extends TestCase
{
    use RefreshDatabase;

    private const GPX = <<<'GPX'
<?xml version="1.0" encoding="UTF-8"?>
<gpx version="1.1" creator="test" xmlns="http://www.topografix.com/GPX/1/1">
  <trk><name>Rute</name><trkseg>
    <trkpt lat="-7.0000" lon="110.0000"><ele>100</ele></trkpt>
    <trkpt lat="-7.0100" lon="110.0000"><ele>150</ele></trkpt>
    <trkpt lat="-7.0200" lon="110.0000"><ele>120</ele></trkpt>
  </trkseg></trk>
</gpx>
GPX;

    public function test_category_detail_returns_event_route_checkpoints_and_gear_in_one_request(): void
    {
        [$event, $category, $route] = $this->createCategoryWithRoute();
        $category->mandatoryGears()->forceCreate(['event_id' => $event->id, 'gear_name' => 'Headlamp', 'is_required' => true]);

        $this->getJson("/api/categories/{$category->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $category->id)
            ->assertJsonPath('data.category_type.name', '10K')
            ->assertJsonPath('data.event.slug', $event->slug)
            ->assertJsonPath('data.event.name', $event->name)
            ->assertJsonPath('data.event.phase', 'upcoming')
            ->assertJsonPath('data.route_profiles.0.id', $route->id)
            ->assertJsonCount(2, 'data.route_profiles.0.checkpoints')
            ->assertJsonPath('data.mandatory_gears.0.gear_name', 'Headlamp');
    }

    public function test_generated_gpx_contains_route_and_latest_checkpoints(): void
    {
        [, $category, $route] = $this->createCategoryWithRoute();

        // Checkpoint diubah admin setelah GeoJSON terakhir di-sync: GPX harus tetap memuat nama terbaru.
        Checkpoint::query()->where('route_profile_id', $route->id)->where('type', 'Checkpoint')->update(['name' => 'Pos Baru']);

        $response = $this->get("/api/categories/{$category->id}/gpx");

        $response->assertOk();
        $this->assertStringContainsString('application/gpx+xml', $response->headers->get('content-type'));
        $this->assertStringContainsString('attachment; filename=', $response->headers->get('content-disposition'));

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $xml->registerXPathNamespace('g', 'http://www.topografix.com/GPX/1/1');

        $this->assertCount(3, $xml->xpath('//g:trkpt'));
        $names = array_map('strval', $xml->xpath('//g:wpt/g:name'));
        sort($names);
        $this->assertSame(['Finish', 'Pos Baru'], $names);

        $stored = $xml->xpath('//g:wpt[g:name="Finish"]')[0];
        $this->assertEqualsWithDelta(-7.02, (float) $stored['lat'], 0.00001);
        $this->assertEqualsWithDelta(110.0, (float) $stored['lon'], 0.00001);
    }

    public function test_original_gpx_downloads_uploaded_file_and_404_when_missing(): void
    {
        [, $category, $route] = $this->createCategoryWithRoute();

        $response = $this->get("/api/categories/{$category->id}/gpx?source=original");
        $response->assertOk();
        $this->assertSame(self::GPX, $response->streamedContent());

        Storage::disk('public')->delete($route->gpx_file);

        $this->getJson("/api/categories/{$category->id}/gpx?source=original")->assertNotFound();
        $this->getJson("/api/categories/{$category->id}/gpx?source=lain")->assertStatus(422);
    }

    public function test_gpx_is_not_available_for_category_without_route(): void
    {
        $event = $this->createEvent();
        $category = $this->createCategory($event);

        $this->getJson("/api/categories/{$category->id}/gpx")->assertNotFound();
        $this->getJson("/api/categories/{$category->id}/gpx?source=original")->assertNotFound();
    }

    public function test_event_list_is_paginated_and_filterable_by_month(): void
    {
        foreach ([1, 2, 3] as $number) {
            $this->createEvent(now()->addYear()->startOfYear()->addMonths($number > 2 ? 5 : 0)->addDays($number));
        }

        $this->getJson('/api/events?phase=upcoming&per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.last_page', 2);

        $this->getJson('/api/events?phase=upcoming&per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/events?phase=upcoming&month=1')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/events?month=13')->assertStatus(422);
    }

    public function test_category_page_requires_uuid_and_renders(): void
    {
        $event = $this->createEvent();
        $category = $this->createCategory($event);

        $this->get("/events/{$event->slug}/{$category->id}")->assertOk();
        $this->get("/events/{$event->slug}/10k")->assertNotFound();
        $this->get('/events')->assertOk();
    }

    /**
     * @return array{0: Event, 1: Category, 2: RouteProfile}
     */
    private function createCategoryWithRoute(): array
    {
        Storage::fake('public');

        $event = $this->createEvent();
        $category = $this->createCategory($event);

        Storage::disk('public')->put('gpx/route.gpx', self::GPX);

        $route = RouteProfile::query()->create([
            'category_id' => $category->id,
            'distance_km' => 2.2,
            'elevation_gain_m' => 50,
            'elevation_loss_m' => 30,
            'highest_point_m' => 150,
            'gpx_file' => 'gpx/route.gpx',
        ]);

        Checkpoint::query()->create(['route_profile_id' => $route->id, 'name' => 'Pos 1', 'km_location' => 1, 'type' => 'Checkpoint', 'cut_off_time' => '01:00']);
        Checkpoint::query()->create(['route_profile_id' => $route->id, 'name' => 'Finish', 'km_location' => 2.2, 'type' => 'Finish', 'lat' => -7.02, 'long' => 110.0]);

        return [$event, $category, $route];
    }

    private function createEvent(?\DateTimeInterface $start = null): Event
    {
        $start ??= now()->addDays(20);

        return Event::query()->create([
            'organizer_id' => Organizer::factory()->create()->id,
            'name' => 'Detail Event '.uniqid(),
            'slug' => 'detail-event-'.uniqid(),
            'type' => 'trail_run',
            'start_date' => $start,
            'end_date' => (clone $start)->modify('+1 day'),
            'status' => 'published',
        ]);
    }

    private function createCategory(Event $event): Category
    {
        $type = CategoryType::query()->firstOrCreate(['name' => '10K'], ['color' => '#FF0000', 'distance_km' => 10]);

        return Category::query()->create([
            'event_id' => $event->id,
            'category_type_id' => $type->id,
            'price' => 100000,
            'max_participant' => 100,
        ]);
    }
}
