<?php

namespace App\Jobs;

use App\Enums\RegistrationAction;
use App\Models\Registration;
use App\Models\Ticket;
use App\Services\Registration\BibNumberService;
use App\Services\Registration\RegistrationLogService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

class IssueRegistrationTicket implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $registrationId) {}

    public function handle(
        BibNumberService $bibNumberService,
        RegistrationLogService $registrationLogService
    ): void {
        $registration = Registration::query()->findOrFail($this->registrationId);

        if ($registration->status->value !== 'VERIFIED') {
            return;
        }

        $bibNumberService->assign($registration);
        $ticket = Ticket::query()->firstOrCreate(
            ['registration_id' => $registration->id],
            ['token' => Str::random(64)]
        );

        if ($ticket->wasRecentlyCreated) {
            $registrationLogService->log(
                $registration->id,
                RegistrationAction::TICKET_ISSUED,
                notes: 'Tiket registrasi dibuat.'
            );
        }
    }
}
