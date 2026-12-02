<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\CheckInRequest;
use App\Http\Requests\Registration\IndexRegistrationRequest;
use App\Http\Requests\Registration\StoreRegistrationRequest;
use App\Http\Requests\Registration\UpdateRegistrationRequest;
use App\Http\Requests\RunnerRequest;
use App\Http\Resources\Event\EventResource;
use App\Http\Resources\RegistrationListResource;
use App\Http\Resources\RegistrationResource;
use App\Http\Resources\TicketResource;
use App\Services\Event\EventService;
use App\Services\Registration\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function __construct(
        private RegistrationService $registrationService,
        private EventService $eventService
    ) {}

    public function index(IndexRegistrationRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $eventId = $filters['event_id'] ?? null;
        $event = null;

        // Jika slug diberikan, event (beserta kategori) diambil di request yang sama.
        if (! empty($filters['slug'])) {
            $event = $this->eventService->getDetailEvent($filters['slug'], $request->user());
            $eventId = $event->id;
        }

        $registrations = $this->registrationService->getRegistrationList(
            $request->user(),
            $eventId,
            (int) ($filters['page'] ?? 1),
            (int) ($filters['per_page'] ?? 10),
            $filters
        );

        $additional = [
            'message' => 'List registrasi berhasil diambil',
            'counts' => $this->registrationService->getRegistrationCounts($request->user(), $eventId, $filters),
        ];

        if ($event) {
            $additional['event'] = new EventResource($event);
        }

        return RegistrationListResource::collection($registrations)->additional($additional)->response();
    }

    public function store(StoreRegistrationRequest $request): JsonResponse
    {
        $registration = $this->registrationService->createRegistration(
            $request->user(),
            $request->validated('event_id'),
            $request->validated('category_id')
        );

        // refresh: status awal (WAITING_PAYMENT) berasal dari default database.
        return (new RegistrationResource($registration->refresh()))->additional([
            'message' => 'Registrasi berhasil dibuat',
        ])->response()->setStatusCode(201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return (new RegistrationResource($this->registrationService->getRegistration($id, $request->user())))
            ->additional([
                'message' => 'Detail registrasi berhasil diambil',
            ])->response();
    }

    public function update(UpdateRegistrationRequest $request, string $id): JsonResponse
    {
        return (new RegistrationResource($this->registrationService->updateRegistration(
            $id,
            $request->user(),
            $request->validated()
        )))->additional([
            'message' => 'Registrasi berhasil diupdate',
        ])->response();
    }

    public function checkIn(CheckInRequest $request, string $id): JsonResponse
    {
        return (new RegistrationResource($this->registrationService->checkIn(
            $id,
            $request->user(),
            $request->validated('token')
        )))->additional([
            'message' => 'Check-in berhasil',
        ])->response();
    }

    public function ticket(RunnerRequest $request, string $id): JsonResponse
    {
        return (new TicketResource($this->registrationService->getTicket($id, $request->user())))
            ->additional([
                'message' => 'Tiket berhasil diambil',
            ])->response();
    }

    public function cancel(RunnerRequest $request, string $id): JsonResponse
    {
        return (new RegistrationResource($this->registrationService->cancelUnpaidRegistration($id, $request->user())))
            ->additional([
                'message' => 'Registrasi berhasil dibatalkan',
            ])->response();
    }
}
