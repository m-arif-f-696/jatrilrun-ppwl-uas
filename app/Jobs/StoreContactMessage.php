<?php

namespace App\Jobs;

use App\Models\ContactMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class StoreContactMessage implements ShouldQueue
{
    use Queueable;

    /**
     * @param  array{full_name: string, email: string, subject: string, message: string}  $contactMessageData
     */
    public function __construct(
        public string $contactMessageId,
        public array $contactMessageData
    ) {}

    public function handle(): void
    {
        if (ContactMessage::query()->whereKey($this->contactMessageId)->exists()) {
            return;
        }

        $contactMessage = new ContactMessage($this->contactMessageData);
        $contactMessage->id = $this->contactMessageId;
        $contactMessage->save();
    }
}
