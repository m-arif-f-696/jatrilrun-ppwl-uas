<?php

namespace Database\Seeders;

use App\Enums\NotificationType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $runnerId = (string) DB::table('users')->where('email', 'runner@example.com')->value('id');
        $eventId = (string) DB::table('events')->where('slug', 'jatrilrun-mountain-challenge')->value('id');
        $notificationId = (string) Str::uuid();

        DB::table('notifications')->insert([
            'id' => $notificationId, 'user_id' => $runnerId, 'title' => 'Selamat datang',
            'message' => 'Data demo berhasil dibuat.', 'channels' => json_encode(['in_app']),
            'type' => NotificationType::EVENT_REMINDER->value, 'dedupe_key' => 'seed:welcome:'.$runnerId,
            'related_type' => 'EVENT', 'related_id' => $eventId, 'created_at' => $now,
        ]);
        DB::table('notification_deliveries')->insert([
            'id' => (string) Str::uuid(), 'notification_id' => $notificationId, 'channel' => 'in_app',
            'status' => 'sent', 'attempts' => 0, 'sent_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('device_tokens')->insert([
            'id' => (string) Str::uuid(), 'user_id' => $runnerId,
            'token' => 'seed-device-token-'.$runnerId, 'platform' => 'android',
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }
}
