<?php

namespace App\Console\Commands;

use App\Services\Notification\EventReminderService;
use Illuminate\Console\Command;

class SendEventReminders extends Command
{
    protected $signature = 'notifications:send-event-reminders';

    protected $description = 'Send event reminders to verified runners';

    public function handle(EventReminderService $service): int
    {
        $result = $service->dispatchReminders();
        $this->info(sprintf(
            'Dispatched %d reminder batches for %d recipients across %d events.',
            $result['dispatched'],
            $result['recipients'],
            $result['events']
        ));

        return self::SUCCESS;
    }
}
