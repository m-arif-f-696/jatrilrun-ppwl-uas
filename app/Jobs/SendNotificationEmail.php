<?php

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Mail\NotificationMail;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendNotificationEmail implements ShouldQueue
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

    public function handle(): void
    {
        $notification = Notification::query()->with('user')->find($this->notificationId);
        $delivery = $notification?->deliveries()
            ->where('channel', 'email')
            ->first();

        if (! $notification || ! $delivery || $delivery->status === NotificationStatus::SENT) {
            return;
        }

        $delivery->increment('attempts');
        Mail::to($notification->user->email)->send(new NotificationMail(
            $notification->title,
            $notification->message
        ));

        $delivery->update([
            'status' => NotificationStatus::SENT->value,
            'sent_at' => now(),
            'error' => null,
        ]);
    }

    public function failed(Throwable $exception): void
    {
        Notification::query()
            ->find($this->notificationId)?->deliveries()
            ->where('channel', 'email')
            ->update([
                'status' => NotificationStatus::FAILED->value,
                'error' => mb_substr($exception->getMessage(), 0, 1000),
            ]);
    }
}
