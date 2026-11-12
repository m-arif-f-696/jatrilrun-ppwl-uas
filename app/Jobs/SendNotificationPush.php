<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Models\DeviceToken;
use App\Models\Notification;
use App\Models\NotificationDelivery;
use App\Services\Notification\PushSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendNotificationPush implements ShouldQueue
{
    use Queueable;

    public int $tries;

    public int $backoff;

    public int $timeout;

    public function __construct(public string $notificationId)
    {
        $this->tries = (int) config('notifications.job.tries');
        $this->backoff = (int) config('notifications.job.backoff');
        $this->timeout = (int) config('notifications.job.timeout');
    }

    public function handle(PushSender $pushSender): void
    {
        $notification = Notification::query()->find($this->notificationId);
        $delivery = $notification?->deliveries()
            ->where('channel', 'push')
            ->first();

        if (! $notification || ! $delivery || $delivery->status === NotificationStatus::SENT) {
            return;
        }

        if (! config('notifications.push_enabled')) {
            $this->markFailed($delivery->id, 'Push notification dinonaktifkan.');

            return;
        }

        $delivery->increment('attempts');
        $tokens = DeviceToken::query()
            ->where('user_id', $notification->user_id)
            ->pluck('token')
            ->all();

        if ($tokens === []) {
            $this->markFailed($delivery->id, 'Tidak ada token device.');

            return;
        }

        $result = $pushSender->send($notification, $tokens);
        if ($result['invalid_tokens'] !== []) {
            DeviceToken::query()
                ->whereIn('token', $result['invalid_tokens'])
                ->delete();
        }

        if ($result['sent'] > 0) {
            $delivery->update([
                'status' => NotificationStatus::SENT->value,
                'sent_at' => now(),
                'error' => null,
            ]);

            return;
        }

        if ($result['transient_failures'] > 0) {
            throw new \RuntimeException('Pengiriman push notification gagal sementara.');
        }

        $this->markFailed($delivery->id, 'Semua token device tidak valid.');
    }

    public function failed(Throwable $exception): void
    {
        Notification::query()
            ->find($this->notificationId)?->deliveries()
            ->where('channel', 'push')
            ->update([
                'status' => NotificationStatus::FAILED->value,
                'error' => mb_substr($exception->getMessage(), 0, 1000),
            ]);
    }

    private function markFailed(string $deliveryId, string $reason): void
    {
        NotificationDelivery::query()
            ->whereKey($deliveryId)
            ->update([
                'status' => NotificationStatus::FAILED->value,
                'error' => $reason,
            ]);
    }
}
