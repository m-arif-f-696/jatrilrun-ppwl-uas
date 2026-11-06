<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Notification\IndexNotificationRequest;
use App\Http\Requests\Notification\MarkNotificationReadRequest;
use App\Http\Resources\NotificationResource;
use App\Services\Notification\NotificationService;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $service) {}

    public function index(IndexNotificationRequest $request): JsonResponse
    {
        $paginator = $this->service->list(
            $request->user(),
            $request->validated(),
            (int) $request->validated('per_page', config('notifications.default_per_page'))
        );

        return NotificationResource::collection($paginator->items())->additional([
            'message' => 'Notifikasi berhasil diambil',
            'has_more' => $paginator->hasMorePages(),
            'next_cursor' => $paginator->nextCursor()?->encode(),
            'unread_count' => $this->service->unreadCount($request->user()),
        ])->response();
    }

    public function markAsRead(MarkNotificationReadRequest $request, string $id): JsonResponse
    {
        return (new NotificationResource($this->service->markAsRead($id, $request->user())))
            ->additional([
                'message' => 'Notifikasi berhasil ditandai sudah dibaca',
            ])
            ->response();
    }
}
