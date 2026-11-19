<?php

namespace Database\Seeders;

use App\Enums\NotificationRelatedType;
use App\Enums\NotificationType;
use Faker\Factory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    private Generator $faker;

    /** @var array<int, array<string, mixed>> */
    private array $notifications = [];

    /** @var array<int, array<string, mixed>> */
    private array $deliveries = [];

    public function run(): void
    {
        $this->faker = Factory::create('id_ID');
        $this->faker->seed(2029);
        $now = now();
        $adminId = (string) DB::table('users')->where('email', 'admin@example.com')->value('id');

        $registrations = DB::table('registrations')
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->get(['registrations.id', 'registrations.runner_id', 'registrations.status', 'registrations.created_at', 'events.id as event_id', 'events.name as event_name', 'events.start_date']);

        foreach ($registrations as $registration) {
            $createdAt = Carbon::parse($registration->created_at);
            $type = match ($registration->status) {
                'VERIFIED' => NotificationType::PAYMENT_VERIFIED,
                'REJECTED' => NotificationType::PAYMENT_REJECTED,
                'EXPIRED' => NotificationType::TRANSACTION_EXPIRED,
                'WAITING_CONFIRMATION' => NotificationType::PAYMENT_SUBMITTED,
                'CANCELLED' => NotificationType::REFUND_APPROVED,
                default => null,
            };

            if ($type !== null) {
                $this->add($registration->runner_id, $adminId, $type, $registration->event_name, NotificationRelatedType::REGISTRATION->value, $registration->id, $createdAt->copy()->addHours(2), $now);
            }
            if ($registration->status === 'VERIFIED' && Carbon::parse($registration->start_date)->isFuture()) {
                $this->add($registration->runner_id, $adminId, NotificationType::EVENT_REMINDER, $registration->event_name, NotificationRelatedType::EVENT->value, $registration->event_id, $now->copy()->subHours($this->faker->numberBetween(1, 48)), $now);
            }
        }

        // notifikasi untuk pengajuan refund & pindah kategori
        $refunds = DB::table('refund_requests')->join('registrations', 'registrations.id', '=', 'refund_requests.registration_id')
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->get(['refund_requests.id', 'refund_requests.status', 'refund_requests.requested_at', 'registrations.runner_id', 'events.name as event_name']);
        foreach ($refunds as $refund) {
            $type = match ($refund->status) {
                'REJECTED' => NotificationType::REFUND_REJECTED,
                'REFUNDED' => NotificationType::REFUND_TRANSFERRED,
                'APPROVED' => NotificationType::REFUND_APPROVED,
                default => NotificationType::REFUND_REQUESTED,
            };
            $this->add($refund->runner_id, $adminId, $type, $refund->event_name, NotificationRelatedType::REFUND_REQUEST->value, $refund->id, Carbon::parse($refund->requested_at)->addHours(9), $now);
        }

        $changes = DB::table('category_change_requests')->join('registrations', 'registrations.id', '=', 'category_change_requests.registration_id')
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->where('category_change_requests.status', '!=', 'PENDING')
            ->get(['category_change_requests.id', 'category_change_requests.status', 'category_change_requests.reviewed_at', 'registrations.runner_id', 'events.name as event_name']);
        foreach ($changes as $change) {
            $type = $change->status === 'APPROVED' ? NotificationType::CHANGE_REQUEST_APPROVED : NotificationType::CHANGE_REQUEST_REJECTED;
            $this->add($change->runner_id, $adminId, $type, $change->event_name, NotificationRelatedType::CATEGORY_CHANGE_REQUEST->value, $change->id, Carbon::parse($change->reviewed_at), $now);
        }

        // notifikasi pembatalan event untuk peserta event yang dibatalkan
        $cancelled = DB::table('registrations')->join('events', 'events.id', '=', 'registrations.event_id')
            ->where('events.status', 'cancelled')->get(['registrations.runner_id', 'events.id as event_id', 'events.name as event_name', 'events.start_date']);
        foreach ($cancelled as $row) {
            $this->add($row->runner_id, $adminId, NotificationType::EVENT_CANCELLED, $row->event_name, NotificationRelatedType::EVENT->value, $row->event_id, Carbon::parse($row->start_date)->subDays(10), $now);
        }

        foreach (array_chunk($this->notifications, 200) as $chunk) {
            DB::table('notifications')->insert($chunk);
        }
        foreach (array_chunk($this->deliveries, 200) as $chunk) {
            DB::table('notification_deliveries')->insert($chunk);
        }

        $this->seedDeviceTokens($now);
    }

    private function add(string $userId, string $fromUserId, NotificationType $type, string $eventName, string $relatedType, string $relatedId, Carbon $createdAt, Carbon $now): void
    {
        $dedupeKey = 'seed:'.$type->value.':'.$relatedId;
        if (isset($this->notifications[$userId.$dedupeKey])) {
            return;
        }

        $id = (string) Str::uuid();
        $channels = $this->faker->randomElement([['in_app'], ['in_app', 'email'], ['in_app', 'push'], ['in_app', 'email', 'push']]);
        $createdAt = $createdAt->min($now);

        $this->notifications[$userId.$dedupeKey] = [
            'id' => $id, 'user_id' => $userId, 'from_user_id' => $fromUserId,
            'title' => $this->title($type), 'message' => $this->title($type).' untuk event '.$eventName.'.',
            'channels' => json_encode($channels), 'type' => $type->value, 'dedupe_key' => $dedupeKey,
            'read_at' => $this->faker->boolean(55) ? $createdAt->copy()->addMinutes($this->faker->numberBetween(5, 3000))->min($now) : null,
            'related_type' => $relatedType, 'related_id' => $relatedId, 'created_at' => $createdAt,
        ];

        foreach ($channels as $channel) {
            $status = $this->faker->randomElement(['sent', 'sent', 'sent', 'pending', 'failed']);
            $this->deliveries[] = [
                'id' => (string) Str::uuid(), 'notification_id' => $id, 'channel' => $channel, 'status' => $status,
                'attempts' => $status === 'pending' ? 0 : ($status === 'failed' ? 3 : 1),
                'error' => $status === 'failed' ? 'Gagal mengirim notifikasi (seed).' : null,
                'sent_at' => $status === 'sent' ? $createdAt : null, 'created_at' => $createdAt, 'updated_at' => $createdAt,
            ];
        }
    }

    private function title(NotificationType $type): string
    {
        return match ($type) {
            NotificationType::EVENT_REMINDER => 'Pengingat event',
            NotificationType::PAYMENT_SUBMITTED => 'Pembayaran sedang diperiksa',
            NotificationType::PAYMENT_VERIFIED => 'Pembayaran terverifikasi',
            NotificationType::PAYMENT_REJECTED => 'Pembayaran ditolak',
            NotificationType::TRANSACTION_EXPIRED => 'Transaksi kedaluwarsa',
            NotificationType::REFUND_REQUESTED => 'Pengajuan refund diterima',
            NotificationType::REFUND_APPROVED => 'Refund disetujui',
            NotificationType::REFUND_REJECTED => 'Refund ditolak',
            NotificationType::REFUND_TRANSFERRED => 'Refund telah ditransfer',
            NotificationType::CHANGE_REQUEST_APPROVED => 'Pindah kategori disetujui',
            NotificationType::CHANGE_REQUEST_REJECTED => 'Pindah kategori ditolak',
            NotificationType::EVENT_CANCELLED => 'Event dibatalkan',
        };
    }

    private function seedDeviceTokens(Carbon $now): void
    {
        $rows = [];
        foreach (DB::table('users')->where('role', 'runner')->pluck('id') as $userId) {
            if ($userId !== DB::table('users')->where('email', 'runner@example.com')->value('id') && ! $this->faker->boolean(60)) {
                continue;
            }
            $rows[] = [
                'id' => (string) Str::uuid(), 'user_id' => $userId, 'token' => 'seed-device-token-'.$userId,
                'platform' => $this->faker->randomElement(['android', 'ios']), 'created_at' => $now, 'updated_at' => $now,
            ];
        }
        DB::table('device_tokens')->insert($rows);
    }
}
