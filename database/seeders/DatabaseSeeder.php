<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * RegistrationSeeder (data acak dalam jumlah besar, untuk uji performa) tidak ikut dijalankan secara default:
     * php artisan db:seed --class=RegistrationSeeder (setelah seeder lain), lalu NotificationSeeder.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call([
                UserSeeder::class,
                EventSeeder::class,
                ScenarioSeeder::class,
                GallerySeeder::class,
                ContactMessageSeeder::class,
                NotificationSeeder::class,
            ]);
        });
    }
}
