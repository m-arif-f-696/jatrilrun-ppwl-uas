<?php

namespace Database\Seeders;

use App\Enums\EventRole;
use App\Models\RouteProfile;
use App\Services\Event\RouteGeoJsonService;
use App\Services\Event\RouteService;
use Database\Seeders\Concerns\CreatesDemoAssets;
use Faker\Factory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventSeeder extends Seeder
{
    use CreatesDemoAssets;

    /** File GPX di public/dummy-gpx per jarak kategori (km). */
    private const GPX_FILES = [
        20 => 'Final_Kullamannen_2026_20km_v1_4ac30a31b6.gpx',
        50 => 'Final_Kullamannen_2026_50km_v2_6475e67232.gpx',
        100 => 'Final_Kullamannen_2026_100_K_v3_ac1cebc7c9.gpx',
    ];

    private const TYPE_COLORS = [
        5 => '#06b6d4', 10 => '#22c55e', 20 => '#84cc16', 21 => '#f59e0b',
        42 => '#ef4444', 50 => '#a855f7', 100 => '#111827',
    ];

    /** Set kategori: [jarak km, harga, kuota]. */
    private const CATEGORY_SETS = [
        'demo' => [[10, 150000, 100], [20, 250000, 100], [50, 400000, 100]],
        'trail' => [[10, 175000, 150], [20, 300000, 120], [50, 500000, 80], [100, 850000, 50]],
        'trail_short' => [[10, 150000, 200], [20, 275000, 150]],
        'ultra' => [[50, 550000, 100], [100, 950000, 60]],
        'road' => [[5, 100000, 400], [10, 150000, 400], [21, 250000, 250], [42, 400000, 150]],
        'road_short' => [[5, 90000, 300], [10, 140000, 300]],
        'virtual' => [[5, 75000, 500], [10, 100000, 500], [21, 150000, 300]],
    ];

    private const TRAIL_GEARS = ['Headlamp', 'Jaket waterproof', 'Hydration pack', 'Emergency blanket', 'Peluit', 'Ponsel dengan baterai penuh', 'Cup lipat', 'Trekking pole'];

    private const ROAD_GEARS = ['Nomor dada', 'Chip timing', 'Botol minum', 'Kartu identitas'];

    private Generator $faker;

    /** @var array<int, array<string, mixed>> */
    private array $gpxStats = [];

    public function run(): void
    {
        $this->faker = Factory::create('id_ID');
        $this->faker->seed(2027);

        $categoryTypeIds = $this->seedCategoryTypes();
        $organizerIds = DB::table('organizers')->orderBy('email')->pluck('id', 'email')->all();
        $adminIds = DB::table('users')->where('role', 'admin')->orderBy('email')->pluck('id')->all();
        $routeService = app(RouteService::class);
        $geoJsonService = app(RouteGeoJsonService::class);

        foreach ($this->eventDefinitions() as $index => $definition) {
            $this->seedEvent($index, $definition, $categoryTypeIds, $organizerIds, $adminIds, $routeService, $geoJsonService);
        }
    }

    /**
     * @return array<int, string>
     */
    private function seedCategoryTypes(): array
    {
        $ids = [];
        $now = now();
        foreach (self::TYPE_COLORS as $distance => $color) {
            $ids[$distance] = (string) Str::uuid();
            DB::table('category_types')->insert([
                'id' => $ids[$distance], 'name' => $distance.'K', 'color' => $color,
                'distance_km' => $distance, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        return $ids;
    }

    /**
     * @param  array<string, mixed>  $d
     * @param  array<int, string>  $categoryTypeIds
     * @param  array<string, string>  $organizerIds
     * @param  array<int, string>  $adminIds
     */
    private function seedEvent(int $index, array $d, array $categoryTypeIds, array $organizerIds, array $adminIds, RouteService $routeService, RouteGeoJsonService $geoJsonService): void
    {
        $now = now();
        $eventId = (string) Str::uuid();
        $start = Carbon::now()->addDays($d['days'])->setTime(6, 0);
        $set = self::CATEGORY_SETS[$d['set']];
        $maxDistance = max(array_column($set, 0));
        $durationHours = match (true) {
            $maxDistance <= 21 => 6,
            $maxDistance <= 42 => 9,
            $maxDistance <= 50 => 14,
            default => 32,
        };
        $organizerEmail = $d['organizer'] === 1 ? 'organizer@example.com' : 'organizer'.$d['organizer'].'@example.com';
        $creatorId = $adminIds[$index % count($adminIds)];
        if ($d['organizer'] === 1) {
            $creatorId = (string) DB::table('users')->where('email', 'admin@example.com')->value('id');
        }
        $isDraft = $d['status'] === 'draft';

        DB::table('events')->insert([
            'id' => $eventId,
            'organizer_id' => $organizerIds[$organizerEmail],
            'name' => $d['name'],
            'slug' => Str::slug($d['name']),
            'type' => $d['type'],
            'start_date' => $start,
            'end_date' => $start->copy()->addHours($durationHours),
            'start_location' => $d['location'],
            'latitude' => $d['lat'],
            'longitude' => $d['lng'],
            'description' => $d['name'].' adalah event '.str_replace('_', ' ', $d['type']).' di '.$d['location'].'. '.$this->faker->paragraph(3),
            'banner_image' => $this->asset('images/events/'.Str::slug($d['name']).'.svg', $d['color'], strtoupper($d['name'])),
            'refund_terms' => 'Refund mengikuti kebijakan event. Pengembalian dana diproses maksimal 14 hari kerja.',
            'refund_percentage' => $this->faker->randomElement([50, 60, 75, 80, 90]),
            'bib_last_number' => 0,
            'status' => $d['status'],
            'created_by' => $creatorId,
            'registration_open_at' => $start->copy()->subDays(75),
            'registration_close_at' => $start->copy()->subDays(2),
            'created_at' => $now, 'updated_at' => $now,
        ]);

        // admin event: pembuat sebagai LEADER, 1–2 admin lain sebagai EDIT/VIEW
        $eventAdmins = [$creatorId => EventRole::Leader->value];
        foreach ($this->faker->randomElements($adminIds, 2) as $adminId) {
            $eventAdmins[$adminId] ??= $this->faker->randomElement([EventRole::Edit->value, EventRole::View->value]);
        }
        if ($d['organizer'] === 1) {
            $eventAdmins[(string) DB::table('users')->where('email', 'admin2@example.com')->value('id')] ??= EventRole::Edit->value;
        }
        foreach ($eventAdmins as $adminId => $permission) {
            DB::table('event_admins')->insert([
                'id' => (string) Str::uuid(), 'event_id' => $eventId, 'admin_id' => $adminId,
                'permission' => $permission, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        for ($a = 1; $a <= ($index % 2) + 1; $a++) {
            DB::table('event_articles')->insert([
                'id' => (string) Str::uuid(), 'event_id' => $eventId,
                'title' => $a === 1 ? 'Panduan Peserta '.$d['name'] : 'Informasi Tambahan '.$d['name'],
                'rules_regulation' => 'Peserta wajib mengikuti arahan panitia, membawa perlengkapan wajib, dan menjaga kebersihan jalur.',
                'schedule_description' => 'Registrasi ulang pukul 04.30, briefing 05.30, start pukul 06.00.',
                'accommodation_info' => 'Area parkir, toilet, dan penginapan terdekat tersedia di sekitar '.$d['location'].'.',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $isTrail = in_array($d['type'], ['trail_run'], true);
        foreach ($set as [$distance, $price, $quota]) {
            $categoryId = (string) Str::uuid();
            DB::table('categories')->insert([
                'id' => $categoryId, 'event_id' => $eventId, 'category_type_id' => $categoryTypeIds[$distance],
                'price' => $price, 'quota' => $quota, 'max_participant' => $quota, 'created_at' => $now, 'updated_at' => $now,
            ]);

            $pool = $isTrail ? self::TRAIL_GEARS : self::ROAD_GEARS;
            foreach ($this->faker->randomElements($pool, min(3, count($pool))) as $gear) {
                DB::table('mandatory_gears')->insert([
                    'id' => (string) Str::uuid(), 'event_id' => $eventId, 'category_id' => $categoryId,
                    'gear_name' => $gear, 'is_required' => $this->faker->boolean(80), 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            if (! $isDraft && isset(self::GPX_FILES[$distance]) && $isTrail) {
                $this->seedRoute($categoryId, $distance, $index, $routeService, $geoJsonService);
            }
        }
    }

    /**
     * Route profile dibangun dari GPX asli: statistik via RouteService, GeoJSON via RouteGeoJsonService.
     */
    private function seedRoute(string $categoryId, int $distance, int $eventIndex, RouteService $routeService, RouteGeoJsonService $geoJsonService): void
    {
        $now = now();
        $source = self::GPX_FILES[$distance];
        $this->gpxStats[$distance] ??= $routeService->calculateGPXstatistics(public_path('dummy-gpx/'.$source));
        $stats = $this->gpxStats[$distance];
        $routeId = (string) Str::uuid();

        DB::table('route_profiles')->insert([
            'id' => $routeId, 'category_id' => $categoryId,
            'distance_km' => $stats['distance_km'], 'elevation_gain_m' => $stats['elevation_gain_m'],
            'elevation_loss_m' => $stats['elevation_loss_m'], 'highest_point_m' => $stats['highest_point_m'],
            'gpx_file' => $this->copyDummyGpx($source, "seed-{$eventIndex}-{$distance}k-".substr($routeId, 0, 8)),
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $total = (float) $stats['distance_km'];
        $stations = max(1, (int) round($total / 12));
        $minutesPerKm = $distance >= 100 ? 9.5 : ($distance >= 50 ? 8.5 : 7.5);
        $checkpoints = [['Start', 0.0, 'Start']];
        for ($i = 1; $i <= $stations; $i++) {
            $checkpoints[] = [
                $i % 2 === 0 ? "Checkpoint {$i}" : "Aid Station {$i}",
                round($total * $i / ($stations + 1), 2),
                $i % 2 === 0 ? 'Checkpoint' : 'Aid_Station',
            ];
        }
        $checkpoints[] = ['Finish', $total, 'Finish'];

        // lat/long dikosongkan → RouteGeoJsonService menaruh titik tepat di garis rute (interpolasi km)
        $rows = [];
        foreach ($checkpoints as [$name, $km, $type]) {
            $minutes = (int) round($km * $minutesPerKm);
            $rows[] = [
                'name' => $name, 'km_location' => $km, 'type' => $type,
                'cut_off_time' => $type === 'Start' ? null : sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60),
                'notes' => $type === 'Aid_Station' ? 'Air, isotonik, buah, dan makanan ringan.' : 'Pengecekan nomor dada.',
                'elevation_m' => (int) max(0, round($stats['highest_point_m'] * $this->faker->randomFloat(2, 0.45, 0.95))),
            ];
        }
        $routeService->createCheckpoints($rows, $routeId);

        $geoJsonService->sync(RouteProfile::query()->findOrFail($routeId));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function eventDefinitions(): array
    {
        return [
            ['name' => 'Jatrilrun Mountain Challenge', 'type' => 'trail_run', 'location' => 'Gunung Pancar, Bogor', 'lat' => -6.6142, 'lng' => 106.8339, 'days' => 30, 'status' => 'published', 'organizer' => 1, 'set' => 'demo', 'color' => '#0f766e'],
            ['name' => 'Bromo Sunrise Trail', 'type' => 'trail_run', 'location' => 'Bromo Tengger Semeru, Probolinggo', 'lat' => -7.9425, 'lng' => 112.9530, 'days' => 55, 'status' => 'published', 'organizer' => 2, 'set' => 'trail', 'color' => '#c2410c'],
            ['name' => 'Rinjani Ultra 100', 'type' => 'trail_run', 'location' => 'Sembalun, Lombok Timur', 'lat' => -8.3690, 'lng' => 116.4260, 'days' => 120, 'status' => 'published', 'organizer' => 2, 'set' => 'ultra', 'color' => '#7c2d12'],
            ['name' => 'Ijen Crater Run', 'type' => 'trail_run', 'location' => 'Kawah Ijen, Banyuwangi', 'lat' => -8.0580, 'lng' => 114.2420, 'days' => 80, 'status' => 'published', 'organizer' => 4, 'set' => 'trail_short', 'color' => '#0e7490'],
            ['name' => 'Gede Pangrango Trail', 'type' => 'trail_run', 'location' => 'Cibodas, Cianjur', 'lat' => -6.7430, 'lng' => 107.0050, 'days' => 18, 'status' => 'published', 'organizer' => 5, 'set' => 'trail', 'color' => '#166534'],
            ['name' => 'Merapi Merbabu Skyrace', 'type' => 'trail_run', 'location' => 'Selo, Boyolali', 'lat' => -7.5100, 'lng' => 110.4400, 'days' => 95, 'status' => 'published', 'organizer' => 5, 'set' => 'trail', 'color' => '#9a3412'],
            ['name' => 'Kerinci Highland Trail', 'type' => 'trail_run', 'location' => 'Kayu Aro, Kerinci', 'lat' => -1.7000, 'lng' => 101.2640, 'days' => 150, 'status' => 'draft', 'organizer' => 3, 'set' => 'trail_short', 'color' => '#115e59'],
            ['name' => 'Dieng Plateau Ultra', 'type' => 'trail_run', 'location' => 'Dieng, Wonosobo', 'lat' => -7.2000, 'lng' => 109.9000, 'days' => -45, 'status' => 'published', 'organizer' => 1, 'set' => 'trail', 'color' => '#1e3a8a'],
            ['name' => 'Tambora Rim Challenge', 'type' => 'trail_run', 'location' => 'Doro Ncanga, Dompu', 'lat' => -8.2500, 'lng' => 118.0000, 'days' => -120, 'status' => 'published', 'organizer' => 4, 'set' => 'ultra', 'color' => '#78350f'],
            ['name' => 'Papandayan Forest Run', 'type' => 'trail_run', 'location' => 'Cisurupan, Garut', 'lat' => -7.3200, 'lng' => 107.7300, 'days' => -20, 'status' => 'published', 'organizer' => 5, 'set' => 'trail_short', 'color' => '#365314'],
            ['name' => 'Lawu Night Trail', 'type' => 'trail_run', 'location' => 'Cemoro Sewu, Magetan', 'lat' => -7.6250, 'lng' => 111.1930, 'days' => -75, 'status' => 'cancelled', 'organizer' => 2, 'set' => 'trail', 'color' => '#27272a'],
            ['name' => 'Jakarta City Run 2027', 'type' => 'run', 'location' => 'Monas, Jakarta Pusat', 'lat' => -6.1754, 'lng' => 106.8272, 'days' => 45, 'status' => 'published', 'organizer' => 6, 'set' => 'road', 'color' => '#dc2626'],
            ['name' => 'Bandung Heritage Run', 'type' => 'run', 'location' => 'Gedung Sate, Bandung', 'lat' => -6.9025, 'lng' => 107.6186, 'days' => 25, 'status' => 'published', 'organizer' => 6, 'set' => 'road', 'color' => '#b91c1c'],
            ['name' => 'Bali Marathon Sunset', 'type' => 'run', 'location' => 'Pantai Sanur, Denpasar', 'lat' => -8.6850, 'lng' => 115.2620, 'days' => 110, 'status' => 'published', 'organizer' => 4, 'set' => 'road', 'color' => '#ea580c'],
            ['name' => 'Borneo Riverside Run', 'type' => 'run', 'location' => 'Tepian Mahakam, Samarinda', 'lat' => -0.5022, 'lng' => 117.1536, 'days' => 65, 'status' => 'published', 'organizer' => 3, 'set' => 'road_short', 'color' => '#0369a1'],
            ['name' => 'Yogyakarta Malioboro Fun Run', 'type' => 'run', 'location' => 'Malioboro, Yogyakarta', 'lat' => -7.7926, 'lng' => 110.3658, 'days' => 38, 'status' => 'published', 'organizer' => 6, 'set' => 'road_short', 'color' => '#a16207'],
            ['name' => 'Surabaya Harbour 10K', 'type' => 'run', 'location' => 'Tanjung Perak, Surabaya', 'lat' => -7.2000, 'lng' => 112.7350, 'days' => 140, 'status' => 'draft', 'organizer' => 6, 'set' => 'road', 'color' => '#075985'],
            ['name' => 'Makassar Losari Run', 'type' => 'run', 'location' => 'Pantai Losari, Makassar', 'lat' => -5.1430, 'lng' => 119.4060, 'days' => -30, 'status' => 'published', 'organizer' => 3, 'set' => 'road', 'color' => '#be185d'],
            ['name' => 'Semarang Lawang Sewu Run', 'type' => 'run', 'location' => 'Lawang Sewu, Semarang', 'lat' => -6.9840, 'lng' => 110.4106, 'days' => -90, 'status' => 'published', 'organizer' => 1, 'set' => 'road', 'color' => '#7e22ce'],
            ['name' => 'Medan Danau Toba Run', 'type' => 'run', 'location' => 'Parapat, Simalungun', 'lat' => 2.6670, 'lng' => 98.9360, 'days' => -150, 'status' => 'cancelled', 'organizer' => 3, 'set' => 'road_short', 'color' => '#0f766e'],
            ['name' => 'Merdeka Virtual Challenge', 'type' => 'virtual_challenge', 'location' => 'Virtual (di mana saja)', 'lat' => null, 'lng' => null, 'days' => 20, 'status' => 'published', 'organizer' => 6, 'set' => 'virtual', 'color' => '#e11d48'],
            ['name' => 'Ramadan Virtual Run', 'type' => 'virtual_challenge', 'location' => 'Virtual (di mana saja)', 'lat' => null, 'lng' => null, 'days' => -60, 'status' => 'published', 'organizer' => 6, 'set' => 'virtual', 'color' => '#15803d'],
            ['name' => 'Nusantara 1000K Virtual', 'type' => 'virtual_challenge', 'location' => 'Virtual (di mana saja)', 'lat' => null, 'lng' => null, 'days' => 170, 'status' => 'draft', 'organizer' => 2, 'set' => 'virtual', 'color' => '#4338ca'],
            ['name' => 'Kullamannen Trail Indonesia', 'type' => 'trail_run', 'location' => 'Lembang, Bandung Barat', 'lat' => -6.8120, 'lng' => 107.6180, 'days' => 8, 'status' => 'published', 'organizer' => 5, 'set' => 'trail', 'color' => '#0c4a6e'],
        ];
    }
}
