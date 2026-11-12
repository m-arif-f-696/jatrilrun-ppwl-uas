<?php

namespace Database\Seeders;

use App\Enums\EventRole;
use Database\Seeders\Concerns\CreatesDemoAssets;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventSeeder extends Seeder
{
    use CreatesDemoAssets;

    public function run(): void
    {
        $now = now();
        $eventId = (string) Str::uuid();
        $eventStart = Carbon::now()->addDays(30)->setTime(6, 0);
        $adminId = $this->userId('admin@example.com');
        $organizerId = (string) DB::table('organizers')->where('email', 'organizer@example.com')->value('id');

        DB::table('events')->insert([
            'id' => $eventId, 'organizer_id' => $organizerId, 'name' => 'Jatrilrun Mountain Challenge',
            'slug' => 'jatrilrun-mountain-challenge', 'type' => 'trail_run', 'start_date' => $eventStart,
            'end_date' => $eventStart->copy()->addHours(10), 'start_location' => 'Gunung Pancar, Bogor',
            'latitude' => -6.6142, 'longitude' => 106.8339, 'description' => 'Event trail run demo.',
            'banner_image' => $this->asset('images/events/jatrilrun-mountain-challenge.svg', '#0f766e', 'JATRILRUN'),
            'refund_terms' => 'Refund mengikuti kebijakan event.', 'refund_percentage' => 75,
            'bib_last_number' => 100, 'status' => 'published', 'created_by' => $adminId,
            'registration_open_at' => now()->subDays(10), 'registration_close_at' => $eventStart->copy()->subDays(2),
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('event_admins')->insert([
            'id' => (string) Str::uuid(), 'event_id' => $eventId, 'admin_id' => $adminId,
            'permission' => EventRole::Edit->value, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $categoryTypeIds = [];
        foreach ([10, 21, 42] as $distance) {
            $id = (string) Str::uuid();
            $categoryTypeIds[$distance] = $id;
            DB::table('category_types')->insert([
                'id' => $id, 'name' => $distance.'K',
                'color' => [10 => '#22c55e', 21 => '#f59e0b', 42 => '#ef4444'][$distance],
                'distance_km' => $distance, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $categoryIds = [];
        foreach ([10 => 150000, 21 => 250000, 42 => 400000] as $distance => $price) {
            $id = (string) Str::uuid();
            $categoryIds[$distance] = $id;
            DB::table('categories')->insert([
                'id' => $id, 'event_id' => $eventId, 'category_type_id' => $categoryTypeIds[$distance],
                'price' => $price, 'quota' => 100, 'max_participant' => 100, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        DB::table('event_articles')->insert([
            'id' => (string) Str::uuid(), 'event_id' => $eventId, 'title' => 'Panduan Peserta Jatrilrun',
            'rules_regulation' => 'Peserta wajib mengikuti arahan panitia.', 'schedule_description' => 'Registrasi ulang pukul 04.30.',
            'accommodation_info' => 'Area parkir dan toilet tersedia.', 'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach ([[$categoryIds[10], 'Nomor dada'], [$categoryIds[42], 'Hydration pack']] as [$categoryId, $gear]) {
            DB::table('mandatory_gears')->insert([
                'id' => (string) Str::uuid(), 'event_id' => $eventId, 'category_id' => $categoryId,
                'gear_name' => $gear, 'is_required' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $routeId = (string) Str::uuid();
        DB::table('route_profiles')->insert([
            'id' => $routeId, 'category_id' => $categoryIds[10], 'distance_km' => 10,
            'elevation_gain_m' => 350, 'elevation_loss_m' => 350, 'highest_point_m' => 850,
            'gpx_file' => 'routes/demo-10k.gpx', 'created_at' => $now, 'updated_at' => $now,
        ]);
        foreach ([['Start', 0, 'Start'], ['Checkpoint 1', 5, 'Checkpoint'], ['Finish', 10, 'Finish']] as [$name, $km, $type]) {
            DB::table('checkpoints')->insert([
                'id' => (string) Str::uuid(), 'route_profile_id' => $routeId, 'name' => $name,
                'km_location' => $km, 'type' => $type, 'notes' => 'Checkpoint demo',
                'elevation_m' => 700, 'lat' => -6.6142, 'long' => 106.8339, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    private function userId(string $email): string
    {
        return (string) DB::table('users')->where('email', $email)->value('id');
    }
}
