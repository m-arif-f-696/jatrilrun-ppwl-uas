<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RegistrationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeederSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_and_registration_seeders_run_against_latest_schema(): void
    {
        Storage::fake('public');
        Storage::fake('private');

        $this->seed(DatabaseSeeder::class);
        $this->seed(RegistrationSeeder::class);

        $this->assertGreaterThan(0, DB::table('events')->count());
        $this->assertDatabaseCount('contact_messages', 5);
        $galleryImage = DB::table('gallery_images')->first();
        $this->assertNotNull($galleryImage);
        $this->assertStringStartsWith('<svg', Storage::disk('public')->get($galleryImage->image_path));
        $this->assertSame(
            DB::table('galleries')->count(),
            DB::table('galleries')->distinct('event_id')->count('event_id')
        );
        $this->assertDatabaseHas('events', [
            'slug' => 'qa-open-registration',
        ]);
        $this->assertGreaterThan(0, DB::table('refund_requests')->whereNotNull('category_change_request_id')->count());
        $this->assertSame(
            0,
            DB::table('events')
                ->whereNotNull('refund_terms')
                ->whereRaw("refund_terms NOT LIKE '____-__-__%'")
                ->count()
        );
    }
}
