<?php

namespace App\Services\Event;

use App\Enums\EventRole;
use App\Models\Event;
use App\Models\EventAdmin;
use App\Models\User;
use App\Services\FileUploadService;
use App\Services\Notification\DomainNotifier;
use App\Services\Refund\RefundRequestService;
use App\Services\Registration\CategoryQuotaService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class EventService
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        protected CategoryService $categoryService,
        protected FileUploadService $fileUploadService,
        protected CategoryQuotaService $categoryQuotaService
    ) {}

    public function getListEvent(array $filter = [], int $perPage = 10, ?User $user = null): LengthAwarePaginator
    {
        Log::info('EventService: Getting list of events', [
            'filter' => $filter,
            'perPage' => $perPage,
            'user' => $user?->id,
            'role' => $user?->role,
        ]);

        $events = Event::visibleTo($user)
            ->filter($filter)
            ->select(
                'id',
                'organizer_id',
                'name',
                'slug',
                'type',
                'start_date',
                'end_date',
                'banner_image',
                'status',
                'created_by'

            )
            ->with([
                'categories' => function ($query) {
                    $query->join('category_types', 'categories.category_type_id', '=', 'category_types.id')
                        ->select(
                            'categories.id',
                            'categories.event_id',
                            'categories.category_type_id'
                        )
                        ->orderBy('category_types.distance_km', 'asc');
                },
                'categories.categoryType' => function ($query) {
                    $query->select('id', 'name', 'color');
                },
            ])
            ->orderBy('start_date', 'asc')
            ->paginate($perPage);

        if (! $events) {
            Log::warning('EventService: List of events not found', [
                'filter' => $filter,
                'perPage' => $perPage,
                'user' => $user?->id,
                'role' => $user?->role,
            ]);
            throw new HttpResponseException(response()->json([
                'message' => 'Event tidak ditemukan',
            ], 404));
        }

        Log::info('EventService: List of events fetched successfully', [
            'filter' => $filter,
            'perPage' => $perPage,
            'user' => $user?->id,
            'role' => $user?->role,
        ]);

        return $events;
    }

    public function getDetailEvent(string $slug, ?User $user = null): Event
    {
        Log::info('EventService: Getting detail of event', [
            'slug' => $slug,
            'user' => $user?->id,
            'role' => $user?->role,
        ]);

        $event = Event::visibleTo($user)
            ->where('slug', $slug)
            ->with([
                'organizer:id,name,email',
                'categories' => function ($query) {
                    $query->select('categories.*')
                        ->join('category_types', 'categories.category_type_id', '=', 'category_types.id')
                        ->orderBy('category_types.distance_km', 'asc');
                },
                'categories.categoryType',
                'categories.mandatoryGears',
            ])->first();

        if (! $event) {
            Log::warning('EventService: Event not found', [
                'slug' => $slug,
            ]);
            throw new HttpResponseException(response()->json([
                'message' => 'Event tidak ditemukan',
            ], 404));
        }

        Log::info('EventService: Detail of event fetched successfully', [
            'slug' => $slug,
            'user' => $user?->id,
            'role' => $user?->role,
        ]);

        // Hak akses admin pada event ini (untuk membedakan edit vs view di halaman admin).
        if ($user?->hasRole('superadmin')) {
            $event->setAttribute('permission', 'SUPERADMIN');
        } elseif ($user?->hasRole('admin')) {
            $event->setAttribute('permission', EventAdmin::query()
                ->where('event_id', $event->id)
                ->where('admin_id', $user->id)
                ->value('permission'));
        }

        foreach ($event->categories as $category) {
            $maxParticipant = $category->max_participant ?? $category->quota;

            if ($maxParticipant !== null) {
                $category->quota = $this->categoryQuotaService->remainingQuota($category->id, $maxParticipant);
            }
        }

        return $event;
    }

    public function getEventSchedule(?string $startDate = null, ?string $endDate = null)
    {
        Log::info('EventService: Getting schedule of events', [
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);

        // Format jam ke awal hari (00:00:00) dan akhir hari (23:59:59)
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : Carbon::now()->startOfDay();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : $start->copy()->addDays(30)->endOfDay();

        $events = Event::query()
            ->select(
                'id',
                'name',
                'slug',
                'start_date',
                'end_date',
                'status'
            )
            ->whereBetween('start_date', [$start, $end])
            ->whereIn('status', ['published', 'completed'])
            ->orderBy('start_date', 'asc')
            ->get();

        Log::info('EventService: Schedule of events fetched successfully', [
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);

        return $events;
    }

    public function getListEventAdmin(?string $adminId, array $filter = [], int $perPage = 10): LengthAwarePaginator
    {
        Log::info('EventService: Getting list of events', [
            'filter' => $filter,
            'perPage' => $perPage,
            'user' => $adminId,
        ]);

        $events = Event::filter($filter)
            ->select(
                'id',
                'organizer_id',
                'name',
                'slug',
                'type',
                'start_date',
                'end_date',
                'start_location',
                'banner_image',
                'status',
                'created_by'

            )
            ->when($adminId !== null, fn ($builder) => $builder->whereHas('admins', function ($query) use ($adminId) {
                $query->where('admin_id', $adminId);
            }))
            ->with([
                // Hanya baris hak akses milik admin ini (untuk atribut `permission`).
                'admins' => fn ($query) => $query->when($adminId !== null, fn ($admins) => $admins->where('admin_id', $adminId)),
                'categories' => function ($query) {
                    $query->join('category_types', 'categories.category_type_id', '=', 'category_types.id')
                        ->select(
                            'categories.id',
                            'categories.event_id',
                            'categories.category_type_id'
                        )
                        ->orderBy('category_types.distance_km', 'asc');
                },
                'categories.categoryType' => function ($query) {
                    $query->select('id', 'name', 'color');
                },
            ])
            ->orderBy('start_date', 'asc')
            ->paginate($perPage);

        // Sertakan hak akses admin pada tiap event; superadmin mengelola semua event.
        $events->getCollection()->each(function (Event $event) use ($adminId): void {
            $event->setAttribute('permission', $adminId === null ? 'SUPERADMIN' : $event->admins->first()?->permission);
            $event->unsetRelation('admins');
        });

        if (! $events) {
            Log::warning('EventService: List of events not found', [
                'filter' => $filter,
                'perPage' => $perPage,
                'user' => $adminId,
            ]);
            throw new HttpResponseException(response()->json([
                'message' => 'Event tidak ditemukan',
            ], 404));
        }

        Log::info('EventService: List of events fetched successfully', [
            'filter' => $filter,
            'perPage' => $perPage,
            'user' => $adminId,
        ]);

        return $events;
    }

    public function createEvent(string $organizerId, string $adminId, array $data, bool $registerCreatorAsAdmin = true): Event
    {
        Log::info('EventService: Creating event', [
            'organizerId' => $organizerId,
            'adminId' => $adminId,
            'data' => $data,
        ]);

        try {
            return DB::transaction(function () use ($organizerId, $adminId, $data, $registerCreatorAsAdmin) {
                $categories = $data['categories'] ?? [];

                if (isset($data['banner_image']) && ! empty($data['banner_image'])) {
                    $data['banner_image'] = $this->fileUploadService->moveToPermanent(
                        $data['banner_image'],
                        'events/banner'
                    );
                }

                $event = Event::create([
                    'organizer_id' => $organizerId,
                    'name' => $data['name'] ?? null,
                    'type' => $data['type'] ?? null,
                    'start_date' => $data['start_date'] ?? null,
                    'end_date' => $data['end_date'] ?? null,
                    'start_location' => $data['start_location'] ?? null,
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'description' => $data['description'] ?? null,
                    'banner_image' => $data['banner_image'] ?? null,
                    'refund_terms' => $data['refund_terms'] ?? null,
                    'refund_percentage' => $data['refund_percentage'] ?? null,
                    'status' => $data['status'] ?? 'draft',
                    'registration_open_at' => $data['registration_open_at'] ?? null,
                    'registration_close_at' => $data['registration_close_at'] ?? null,
                    'created_by' => $adminId,
                ]);

                // create event admins (superadmin tidak perlu didaftarkan sebagai admin event)
                if ($registerCreatorAsAdmin) {
                    EventAdmin::create([
                        'event_id' => $event->id,
                        'admin_id' => $adminId,
                        'permission' => EventRole::Leader->value,
                    ]);
                }

                if (! empty($categories)) {
                    $this->categoryService->createCategories($categories, $event->id);
                }

                Log::info('EventService: Event created successfully', [
                    'organizerId' => $organizerId,
                    'eventId' => $event->id,
                    'adminId' => $adminId,
                    'data' => $data,
                ]);

                return $event;
            });
        } catch (\Exception $e) {
            Log::error('EventService: Error creating event', [
                'organizerId' => $organizerId,
                'adminId' => $adminId,
                'data' => $data,
                'error' => $e->getMessage(),
            ]);

            // hapus file banner yang sudah diupload jika terjadi error
            if (isset($data['banner_image']) && ! empty($data['banner_image'])) {
                $this->fileUploadService->deleteFile($data['banner_image']);
            }

            // hapus file GPX yang sudah diupload jika terjadi error
            if (isset($data['categories'])) {
                foreach ($data['categories'] as $category) {
                    if (isset($category['route']['gpx_file']) && ! empty($category['route']['gpx_file'])) {
                        $this->fileUploadService->deleteFile($category['route']['gpx_file']);
                    }
                }
            }
            throw $e;
        }
    }

    public function editEvent(string $adminId, string $eventId, array $data, ?string $banner = null): Event
    {
        Log::info('EventService: Editing event', [
            'eventId' => $eventId,
            'adminId' => $adminId,
        ]);

        $event = $this->findEventById($eventId);
        $attributes = $data;
        unset($attributes['banner_image'], $attributes['status']);

        if ($banner !== null && $banner !== '') {
            $attributes['banner_image'] = $this->fileUploadService->moveToPermanent(
                $banner,
                'events/banner'
            );
        }

        $event->update($attributes);

        Log::info('EventService: Event edited successfully', [
            'eventId' => $eventId,
        ]);

        return $event->refresh();
    }

    public function publishEvent(string $eventId, string $adminId)
    {
        Log::info('EventService: Publishing event', [
            'eventId' => $eventId,
            'adminId' => $adminId,
        ]);

        // Load relasi & hitung kondisinya sekaligus dalam 1 query
        $event = $this->findEventById($eventId);

        if ($event->status !== 'draft') {
            $this->throwPublishError($eventId, 'Cannot publish non-draft event', 'Hanya event berstatus draft yang dapat dipublish');
        }

        $event->loadCount([
            'categories',
            'categories as categories_without_route_count' => function ($query) {
                $query->whereDoesntHave('routeProfiles');
            },
            'categories as categories_without_gears_count' => function ($query) {
                $query->whereDoesntHave('mandatoryGears');
            },
        ]);

        // 1. Cek Kategori
        if ($event->categories_count === 0) {
            $this->throwPublishError($eventId, 'Cannot publish event without categories', 'Event harus memiliki kategori sebelum dipublish');
        }

        // 2. Cek Rute Kategori
        if ($event->categories_without_route_count > 0) {
            $this->throwPublishError($eventId, 'Cannot publish event with categories without route', 'Semua kategori harus memiliki rute sebelum event dipublish');
        }

        // 3. Cek Mandatory Gears Kategori
        if ($event->categories_without_gears_count > 0) {
            $this->throwPublishError($eventId, 'Cannot publish event with categories without mandatory gears', 'Semua kategori harus memiliki mandatory gears sebelum event dipublish');
        }

        // Update Status Event
        $event->update([
            'status' => 'published',
        ]);

        Log::info('EventService: Event published successfully', [
            'eventId' => $eventId,
            'adminId' => $adminId,
        ]);

        return $event;
    }

    public function cancelEvent(string $eventId, string $adminId)
    {
        Log::info('EventService: Cancelling event', [
            'eventId' => $eventId,
            'adminId' => $adminId,
        ]);

        $event = $this->findEventById($eventId);

        if ($event->status === 'cancelled') {
            Log::warning('EventService: Event already cancelled', ['eventId' => $eventId]);

            throw new HttpResponseException(response()->json([
                'message' => 'Event sudah dibatalkan',
            ], 400));
        }

        if ($event->status !== 'published') {
            Log::warning('EventService: Cannot cancel unpublished event', ['eventId' => $eventId]);

            throw new HttpResponseException(response()->json([
                'message' => 'Hanya event yang sudah dipublish yang dapat dibatalkan',
            ], 400));
        }

        DB::transaction(function () use ($eventId, $adminId): void {
            $lockedEvent = Event::query()->lockForUpdate()->findOrFail($eventId);
            if ($lockedEvent->status !== 'published') {
                throw new HttpResponseException(response()->json([
                    'message' => 'Hanya event yang sudah dipublish yang dapat dibatalkan',
                ], 400));
            }

            $lockedEvent->update([
                'status' => 'cancelled',
            ]);

            $refundCount = app(RefundRequestService::class)
                ->createEventCancellationRefunds($lockedEvent, User::query()->findOrFail($adminId));

            app(DomainNotifier::class)->eventCancelled($lockedEvent);

            Log::info('EventService: Event cancellation refunds created', [
                'eventId' => $eventId,
                'refundCount' => $refundCount,
            ]);
        });

        $event->refresh();

        Log::info('EventService: Event cancelled successfully', [
            'eventId' => $eventId,
            'adminId' => $adminId,
        ]);

        return $event;
    }

    /**
     * Helper untuk melempar Exception & Logging agar kode di atas tetap bersih
     */
    private function throwPublishError(string $eventId, string $logMessage, string $responseMessage): void
    {
        Log::warning("EventService: {$logMessage}", ['eventId' => $eventId]);

        throw new HttpResponseException(response()->json([
            'message' => $responseMessage,
        ], 400));
    }

    public function deleteEvent(string $eventId, string $adminId)
    {
        Log::info('EventService: Deleting event', [
            'eventId' => $eventId,
            'adminId' => $adminId,
        ]);

        $event = $this->findEventById($eventId);

        $event->delete();

        Log::info('EventService: Event deleted successfully', [
            'eventId' => $eventId,
            'adminId' => $adminId,
        ]);

        return $event;
    }

    public function getEventAdmins(string $eventId, array $filter = [], int $perPage = 10): LengthAwarePaginator
    {
        $admins = EventAdmin::with([
            'admin' => function ($query) {
                $query->select('id', 'name', 'email');
            },
        ])
            ->where('event_id', $eventId)
            ->filter($filter)
            ->paginate($perPage);

        return $admins;
    }

    public function addAdminToEvent(string $eventId, string $adminId, EventRole $permission): EventAdmin
    {
        Log::info('EventService: Adding admin to event', [
            'eventId' => $eventId,
            'adminId' => $adminId,
            'permission' => $permission->value,
        ]);

        $alreadyManaged = EventAdmin::where('event_id', $eventId)->where('admin_id', $adminId)->exists();
        if ($alreadyManaged) {
            throw new HttpResponseException(response()->json([
                'message' => 'Admin sudah mengelola event ini',
            ], 409));
        }

        $eventAdmin = EventAdmin::create([
            'event_id' => $eventId,
            'admin_id' => $adminId,
            'permission' => $permission->value,
        ]);

        Log::info('EventService: Admin added to event successfully', [
            'eventId' => $eventId,
            'adminId' => $adminId,
            'permission' => $permission->value,
        ]);

        return $eventAdmin;
    }

    public function editAdminPermission(string $eventId, string $adminId, EventRole $permission): EventAdmin
    {
        Log::info('EventService: Editing admin permission', [
            'eventId' => $eventId,
            'adminId' => $adminId,
            'permission' => $permission->value,
        ]);

        $eventAdmin = $this->findEventAdminById($eventId, $adminId);

        $eventAdmin->update([
            'permission' => $permission->value,
        ]);

        Log::info('EventService: Admin permission edited successfully', [
            'eventId' => $eventId,
            'adminId' => $adminId,
            'permission' => $permission->value,
        ]);

        return $eventAdmin;
    }

    public function revokeAdminPermission(string $eventId, string $adminId): EventAdmin
    {
        Log::info('EventService: Revoking admin permission', [
            'eventId' => $eventId,
            'adminId' => $adminId,
        ]);

        $eventAdmin = $this->findEventAdminById($eventId, $adminId);

        $eventAdmin->delete();

        Log::info('EventService: Admin permission revoked successfully', [
            'eventId' => $eventId,
            'adminId' => $adminId,
        ]);

        return $eventAdmin;
    }

    private function findEventById(string $eventId): Event
    {
        $event = Event::where('id', $eventId)->first();
        if (! $event) {
            Log::warning('EventService: Event not found', [
                'eventId' => $eventId,
            ]);
            throw new HttpResponseException(response()->json([
                'message' => 'Event tidak ditemukan',
            ], 404));
        }

        return $event;
    }

    private function findEventAdminById(string $eventId, string $adminId): EventAdmin
    {
        $eventAdmin = EventAdmin::where('event_id', $eventId)->where('admin_id', $adminId)->first();
        if (! $eventAdmin) {
            Log::warning('EventService: Event admin not found', [
                'eventId' => $eventId,
                'adminId' => $adminId,
            ]);
            throw new HttpResponseException(response()->json([
                'message' => 'Event admin tidak ditemukan',
            ], 404));
        }

        return $eventAdmin;
    }
}
