<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ErrorHandlerMiddleware;
use App\Http\Requests\Admin\AvailableEventRequest;
use App\Http\Requests\Admin\AvailableOrganizerRequest;
use App\Http\Requests\Admin\IndexRequest;
use App\Http\Requests\Admin\StoreRequest;
use App\Http\Requests\Admin\UpdateRequest;
use App\Http\Requests\SuperAdminRequest;
use App\Http\Resources\Admin\AdminCollection;
use App\Http\Resources\Admin\AdminDetailResource;
use App\Http\Resources\Admin\AdminResource;
use App\Http\Resources\Admin\AvailableEventCollection;
use App\Http\Resources\Admin\AvailableOrganizerCollection;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller implements HasMiddleware
{
    public function __construct(protected AdminService $adminService) {}

    /**
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware(ErrorHandlerMiddleware::class),
        ];
    }

    public function getListAdmin(IndexRequest $request): JsonResponse
    {
        Log::info('AdminController: Get list admin', ['request' => $request->validated()]);

        $admins = $this->adminService->getListAdmin($request->validated());

        return (new AdminCollection($admins))->additional([
            'message' => 'List admin berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function createAdmin(StoreRequest $request): JsonResponse
    {
        Log::info('AdminController: Create admin', ['email' => $request->validated('email')]);

        $admin = $this->adminService->createAdmin($request->validated());

        return (new AdminResource($admin))->additional([
            'message' => 'Admin berhasil ditambahkan',
        ])->response()->setStatusCode(201);
    }

    public function getAvailableEvents(AvailableEventRequest $request, string $id): JsonResponse
    {
        Log::info('AdminController: Get available events', ['admin_id' => $id]);

        $events = $this->adminService->getAvailableEvents($id, $request->validated());

        return (new AvailableEventCollection($events))->additional([
            'message' => 'List event yang tersedia berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function getAvailableOrganizers(AvailableOrganizerRequest $request, string $id): JsonResponse
    {
        Log::info('AdminController: Get available organizers', ['admin_id' => $id]);

        $organizers = $this->adminService->getAvailableOrganizers($id, $request->validated());

        return (new AvailableOrganizerCollection($organizers))->additional([
            'message' => 'List organizer yang tersedia berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function updateAdmin(UpdateRequest $request, string $id): JsonResponse
    {
        Log::info('AdminController: Update admin', ['admin_id' => $id]);

        $admin = $this->adminService->updateAdmin($id, $request->validated());

        return (new AdminResource($admin))->additional([
            'message' => 'Admin berhasil diupdate',
        ])->response()->setStatusCode(200);
    }

    public function getDetailAdmin(SuperAdminRequest $request, string $id): JsonResponse
    {
        Log::info('AdminController: Get detail admin', ['admin_id' => $id]);

        $admin = $this->adminService->getDetailAdmin($id);

        return (new AdminDetailResource($admin))->additional([
            'message' => 'Detail admin berhasil diambil',
        ])->response()->setStatusCode(200);
    }
}
