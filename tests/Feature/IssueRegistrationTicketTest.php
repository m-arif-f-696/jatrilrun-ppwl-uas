<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Jobs\IssueRegistrationTicket;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\User;
use App\Services\Registration\BibNumberService;
use App\Services\Registration\RegistrationLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IssueRegistrationTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_registration_receives_a_bib_and_ticket(): void
    {
        $registration = $this->createRegistration(RegistrationStatus::VERIFIED);

        (new IssueRegistrationTicket($registration->id))->handle(
            app(BibNumberService::class),
            app(RegistrationLogService::class)
        );

        $registration->refresh();

        $this->assertSame('1', $registration->bib_number);
        $this->assertNotNull($registration->ticket);
        $this->assertSame($registration->id, $registration->ticket->registration_id);
        $this->assertDatabaseHas('registration_logs', [
            'registration_id' => $registration->id,
            'action' => 'TICKET_ISSUED',
        ]);
    }

    public function test_ticket_job_is_idempotent_for_a_verified_registration(): void
    {
        $registration = $this->createRegistration(RegistrationStatus::VERIFIED);
        $job = new IssueRegistrationTicket($registration->id);
        $bibNumberService = app(BibNumberService::class);
        $registrationLogService = app(RegistrationLogService::class);

        $job->handle($bibNumberService, $registrationLogService);
        $firstToken = $registration->fresh()->ticket->token;
        $job->handle($bibNumberService, $registrationLogService);

        $registration->refresh();

        $this->assertSame($firstToken, $registration->ticket->token);
        $this->assertSame(1, $registration->logs()->where('action', 'TICKET_ISSUED')->count());
        $this->assertSame(1, Event::query()->find($registration->event_id)->bib_last_number);
    }

    public function test_non_verified_registration_does_not_receive_a_ticket_or_bib(): void
    {
        $registration = $this->createRegistration(RegistrationStatus::WAITING_CONFIRMATION);

        (new IssueRegistrationTicket($registration->id))->handle(
            app(BibNumberService::class),
            app(RegistrationLogService::class)
        );

        $registration->refresh();

        $this->assertNull($registration->bib_number);
        $this->assertNull($registration->ticket);
        $this->assertDatabaseCount('registration_logs', 0);
    }

    private function createRegistration(RegistrationStatus $status): Registration
    {
        $runner = User::factory()->create();
        $organizer = Organizer::factory()->create();
        $event = Event::create([
            'organizer_id' => $organizer->id,
            'name' => 'Ticket Test Event',
            'slug' => 'ticket-test-event-'.uniqid(),
            'type' => 'run',
            'start_date' => now()->addDays(10),
            'end_date' => now()->addDays(11),
            'status' => 'published',
            'created_by' => $runner->id,
        ]);
        $category = Category::create([
            'event_id' => $event->id,
            'price' => 100000,
            'quota' => 0,
            'max_participant' => 100,
        ]);

        return Registration::create([
            'runner_id' => $runner->id,
            'event_id' => $event->id,
            'category_id' => $category->id,
            'status' => $status->value,
        ]);
    }
}
