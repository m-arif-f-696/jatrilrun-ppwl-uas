<?php

namespace App\Jobs;

use App\Enums\RegistrationAction;
use App\Models\RegistrationLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class LogRegistrationAction implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $registrationId,
        public RegistrationAction $action,
        public ?string $actorBy = null,
        public ?string $fromCategoryId = null,
        public ?string $toCategoryId = null,
        public ?string $notes = null,
        public ?string $relatedRequestId = null
    ) {}

    public function handle(): void
    {
        RegistrationLog::create([
            'registration_id' => $this->registrationId,
            'action' => $this->action,
            'from_category_id' => $this->fromCategoryId,
            'to_category_id' => $this->toCategoryId,
            'actor_by' => $this->actorBy,
            'notes' => $this->notes,
            'related_request_id' => $this->relatedRequestId,
        ]);
    }
}
