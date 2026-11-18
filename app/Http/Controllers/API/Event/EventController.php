<?php

namespace App\Http\Controllers\API\Event;

use App\Enums\EventRole;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ErrorHandlerMiddleware;
use App\Http\Requests\Event\AddAdminRequest;
use App\Http\Requests\Event\AdminListRequest;
use App\Http\Requests\Event\CreateRequest;
use App\Http\Requests\Event\GetRequest;
use App\Http\Requests\Event\MyEventRequest;
use App\Http\Requests\Event\ScheduleRequest;
use App\Http\Requests\Event\UpdateAdminRequest;
use App\Http\Requests\Event\UpdateRequest;
use App\Http\Requests\OrganizerRequest;
use App\Http\Requests\SuperAdminRequest;
use App\Http\Resources\Event\EventAdminCollection;
use App\Http\Resources\Event\EventAdminResource;
use App\Http\Resources\Event\EventCollection;
use App\Http\Resources\Event\EventResource;
use App\Services\Event\EventService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class EventController extends Controller implements HasMiddleware
{
    protected EventService $eventService;

    public function __construct(EventService $eventService)
    {
        $this->eventService = $eventService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware(ErrorHandlerMiddleware::class),
        ];
    }

    public function index(GetRequest $request): JsonResponse
    {
        Log::info('EventController: Get list event', ['request' => $request->validated()]);

        $data = $request->validated();
        $events = $this->eventService->getListEvent(
            $data,
            (int) ($data['per_page'] ?? 10),
            $request->user()
        );

        return (new EventCollection($events))->additional([
            'message' => 'List event berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        Log::info('EventController: Get detail event', ['slug' => $slug]);

        $event = $this->eventService->getDetailEvent($slug, $request->user());

        return (new EventResource($event))->additional([
            'message' => 'Detail event berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function schedule(ScheduleRequest $request): JsonResponse
    {
        Log::info('EventController: Get event schedule', ['request' => $request->validated()]);

        $data = $request->validated();
        $events = $this->eventService->getEventSchedule(
            $data['start_date'] ?? null,
            $data['end_date'] ?? null
        );

        return EventResource::collection($events)->additional([
            'message' => 'Jadwal event berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function myEvents(MyEventRequest $request): JsonResponse
    {
        Log::info('EventController: Get my events', [
            'admin_id' => $request->user()->id,
            'request' => $request->validated(),
        ]);

        $data = $request->validated();
        $events = $this->eventService->getListEventAdmin(
            // Superadmin melihat semua event; admin hanya event yang dikelolanya.
            $request->user()->hasRole('superadmin') ? null : (string) $request->user()->id,
            $data,
            (int) ($data['per_page'] ?? 10)
        );

        return (new EventCollection($events))->additional([
            'message' => 'List event admin berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function store(CreateRequest $request): JsonResponse
    {
        Log::info('EventController: Create event', [
            'admin_id' => $request->user()->id,
            'organizer_id' => $request->validated('organizer_id'),
        ]);

        $data = $request->validated();
        $organizerId = $data['organizer_id'];
        unset($data['organizer_id']);

        $event = $this->eventService->createEvent(
            (string) $organizerId,
            (string) $request->user()->id,
            $data,
            ! $request->user()->hasRole('superadmin')
        );

        return (new EventResource($event))->additional([
            'message' => 'Event berhasil dibuat',
        ])->response()->setStatusCode(201);
    }

    public function update(UpdateRequest $request, string $id): JsonResponse
    {
        Log::info('EventController: Update event', [
            'event_id' => $id,
            'admin_id' => $request->user()->id,
        ]);

        $data = $request->validated();
        $event = $this->eventService->editEvent((string) $request->user()->id, $id, $data, $data['banner_image'] ?? null);

        return (new EventResource($event))->additional([
            'message' => 'Event berhasil diupdate',
        ])->response()->setStatusCode(200);
    }

    public function publish(OrganizerRequest $request, string $id): JsonResponse
    {
        Log::info('EventController: Publish event', [
            'event_id' => $id,
            'admin_id' => $request->user()->id,
        ]);

        $event = $this->eventService->publishEvent($id, (string) $request->user()->id);

        return (new EventResource($event))->additional([
            'message' => 'Event berhasil dipublish',
        ])->response()->setStatusCode(200);
    }

    public function cancel(OrganizerRequest $request, string $id): JsonResponse
    {
        Log::info('EventController: Cancel event', [
            'event_id' => $id,
            'admin_id' => $request->user()->id,
        ]);

        $event = $this->eventService->cancelEvent($id, (string) $request->user()->id);

        return (new EventResource($event))->additional([
            'message' => 'Event berhasil dibatalkan',
        ])->response()->setStatusCode(200);
    }

    public function destroy(OrganizerRequest $request, string $id): JsonResponse
    {
        Log::info('EventController: Delete event', [
            'event_id' => $id,
            'admin_id' => $request->user()->id,
        ]);

        $event = $this->eventService->deleteEvent($id, (string) $request->user()->id);

        return (new EventResource($event))->additional([
            'message' => 'Event berhasil dihapus',
        ])->response()->setStatusCode(200);
    }

    public function admins(AdminListRequest $request, string $id): JsonResponse
    {
        Log::info('EventController: Get event admins', [
            'event_id' => $id,
            'request' => $request->validated(),
        ]);

        $data = $request->validated();
        $admins = $this->eventService->getEventAdmins(
            $id,
            $data,
            (int) ($data['per_page'] ?? 10)
        );

        return (new EventAdminCollection($admins))->additional([
            'message' => 'List admin event berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function addAdmin(AddAdminRequest $request, string $id): JsonResponse
    {
        Log::info('EventController: Add event admin', [
            'event_id' => $id,
            'admin_id' => $request->validated('admin_id'),
        ]);

        $data = $request->validated();
        $admin = $this->eventService->addAdminToEvent(
            $id,
            $data['admin_id'],
            EventRole::from($data['permission'])
        );
        $admin->loadMissing('admin');

        return (new EventAdminResource($admin))->additional([
            'message' => 'Admin event berhasil ditambahkan',
        ])->response()->setStatusCode(201);
    }

    public function updateAdmin(UpdateAdminRequest $request, string $id, string $adminId): JsonResponse
    {
        Log::info('EventController: Update event admin permission', [
            'event_id' => $id,
            'admin_id' => $adminId,
        ]);

        $admin = $this->eventService->editAdminPermission(
            $id,
            $adminId,
            EventRole::from($request->validated('permission'))
        );
        $admin->loadMissing('admin');

        return (new EventAdminResource($admin))->additional([
            'message' => 'Permission admin event berhasil diupdate',
        ])->response()->setStatusCode(200);
    }

    public function removeAdmin(SuperAdminRequest $request, string $id, string $adminId): JsonResponse
    {
        Log::info('EventController: Remove event admin', [
            'event_id' => $id,
            'admin_id' => $adminId,
        ]);

        $admin = $this->eventService->revokeAdminPermission($id, $adminId);
        $admin->loadMissing('admin');

        return (new EventAdminResource($admin))->additional([
            'message' => 'Admin event berhasil dihapus',
        ])->response()->setStatusCode(200);
    }
}
