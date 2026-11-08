<?php

namespace App\Services\Notification;

use App\Enums\RegistrationStatus;
use App\Jobs\SendNotificationBulk;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class EventReminderService
{
    /**
     * @return array{events: int, recipients: int, dispatched: int}
     */
    public function dispatchReminders(): array
    {
        $timezone = config('app.timezone');
        $targetDate = Carbon::now($timezone)->addDays((int) config('notifications.event_reminder_days_before', 1));
        $eventIds = Event::query()
            ->where('status', 'published')
            ->whereBetween('start_date', [$targetDate->copy()->startOfDay(), $targetDate->copy()->endOfDay()])
            ->pluck('id');

        $recipientIds = Registration::query()
            ->whereIn('event_id', $eventIds)
            ->where('status', RegistrationStatus::VERIFIED->value)
            ->whereDoesntHave('refundRequests', fn ($query) => $query->where('status', 'PENDING'))
            ->pluck('id');

        $chunkSize = max(1, (int) config('notifications.bulk_chunk_size', 100));
        foreach ($recipientIds->chunk($chunkSize) as $chunk) {
            SendNotificationBulk::dispatch($chunk->values()->all())->onQueue(config('notifications.queue'));
        }

        $result = [
            'events' => $eventIds->count(),
            'recipients' => $recipientIds->count(),
            'dispatched' => (int) ceil($recipientIds->count() / $chunkSize),
        ];
        Log::info('Event reminder dispatch completed', $result);

        return $result;
    }
}
