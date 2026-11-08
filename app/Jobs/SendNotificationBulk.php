<?php

namespace App\Jobs;

use App\Models\Registration;
use App\Services\Notification\DomainNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendNotificationBulk implements ShouldQueue
{
    use Queueable;

    public function __construct(public array $registrationIds) {}

    public function handle(DomainNotifier $notifier): void
    {
        Registration::query()
            ->with(['runner', 'event'])
            ->whereIn('id', $this->registrationIds)
            ->each(fn (Registration $registration) => $notifier->eventReminder($registration));
    }
}
