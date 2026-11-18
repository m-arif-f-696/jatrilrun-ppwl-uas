<?php

namespace App\Http\Controllers\API;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Middleware\ErrorHandlerMiddleware;
use App\Http\Requests\Organizer\AddAdminRequest;
use App\Http\Requests\Organizer\CreateRequest;
use App\Http\Requests\Organizer\GetRequest;
use App\Http\Requests\Organizer\UpdateAdminRequest;
use App\Http\Requests\Organizer\UpdateRequest;
use App\Http\Requests\SuperAdminRequest;
use App\Http\Resources\Organizer\OrganizerAdminCollection;
use App\Http\Resources\Organizer\OrganizerAdminResource;
use App\Http\Resources\Organizer\OrganizerCollection;
use App\Http\Resources\Organizer\OrganizerResource;
use App\Services\OrganizerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class OrganizerController extends Controller implements HasMiddleware
{
    //
    protected OrganizerService $organizerService;

    public function __construct(OrganizerService $organizerService)
    {
        $this->organizerService = $organizerService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware(ErrorHandlerMiddleware::class),
        ];
    }

    public function getListOrganizer(GetRequest $request): JsonResponse
    {
        Log::info('OrganizerController: Get list organizer', ['request' => $request->validated()]);

        $organizers = $this->organizerService->getListOrganizer($request->validated());

        return (new OrganizerCollection($organizers))->additional([
            'message' => 'List organizer berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function getDetailOrganizer(Request $request, $id): JsonResponse
    {
        Log::info('OrganizerController: Get detail organizer', ['organizer_id' => $id]);

        // Endpoint publik: admin & event yang dikelola hanya untuk superadmin.
        $isSuperAdmin = $request->user('sanctum')?->role === UserRole::SuperAdmin->value;

        $organizer = $this->organizerService->getDetailOrganizer($id, $isSuperAdmin);

        return (new OrganizerResource($organizer))->additional([
            'message' => 'Detail organizer berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function createOrganizer(CreateRequest $request): JsonResponse
    {
        Log::info('OrganizerController: Create organizer', ['request' => $request->validated()]);

        $data = $request->validated();
        $userId = $request->user()->id;
        $photo = $request->file('logo');

        $organizer = $this->organizerService->createOrganizer($userId, $data, $photo);

        return (new OrganizerResource($organizer))->additional([
            'message' => 'Organizer berhasil dibuat',
        ])->response()->setStatusCode(200);
    }

    public function updateOrganizer(UpdateRequest $request, $id): JsonResponse
    {
        Log::info('OrganizerController: Update organizer', ['request' => $request->validated()]);

        $data = $request->validated();
        $userId = $request->user()->id;
        $photo = $request->file('logo');

        $organizer = $this->organizerService->updateOrganizer($userId, $id, $data, $photo);

        return (new OrganizerResource($organizer))->additional([
            'message' => 'Organizer berhasil diupdate',
        ])->response()->setStatusCode(200);
    }

    public function deleteOrganizer(SuperAdminRequest $request, $id): JsonResponse
    {
        Log::info('OrganizerController: Delete organizer', ['organizer_id' => $id]);

        $organizer = $this->organizerService->deleteOrganizer($request->user()->id, $id);

        return (new OrganizerResource($organizer))->additional([
            'message' => 'Organizer berhasil dihapus',
        ])->response()->setStatusCode(200);
    }

    public function getListOrganizerAdmins(SuperAdminRequest $request, $id): JsonResponse
    {
        Log::info('OrganizerController: Get list admin organizer', ['organizer_id' => $id]);
        $perPage = $request->query('per_page', 10);

        $admin = $this->organizerService->getListOrganizerAdmins($request->user()->id, $id, $perPage);

        return (new OrganizerAdminCollection($admin))->additional([
            'message' => 'List admin organizer berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function addOrganizerAdmin(AddAdminRequest $request, $id): JsonResponse
    {
        Log::info('OrganizerController: Add admin organizer', ['organizer_id' => $id]);
        $data = $request->validated();
        $admin = $this->organizerService->addOrganizerAdmin($request->user()->id, $id, $data);

        return (new OrganizerAdminResource($admin))->additional([
            'message' => 'Admin organizer berhasil ditambahkan',
        ])->response()->setStatusCode(201);
    }

    public function updateOrganizerAdminPosition(UpdateAdminRequest $request, $id, $adminId): JsonResponse
    {
        Log::info('OrganizerController: Update admin organizer position', ['organizer_id' => $id, 'admin_id' => $adminId]);
        $data = $request->validated();
        $admin = $this->organizerService->updateOrganizerAdminPosition($request->user()->id, $id, $adminId, $data);

        return (new OrganizerAdminResource($admin))->additional([
            'message' => 'Admin organizer berhasil diupdate',
        ])->response()->setStatusCode(200);
    }

    public function deleteOrganizerAdmin(SuperAdminRequest $request, $id, $adminId): JsonResponse
    {
        Log::info('OrganizerController: Delete admin organizer', ['organizer_id' => $id, 'admin_id' => $adminId]);
        $admin = $this->organizerService->deleteOrganizerAdmin($request->user()->id, $id, $adminId);

        return (new OrganizerAdminResource($admin))->additional([
            'message' => 'Admin organizer berhasil dihapus',
        ])->response()->setStatusCode(200);
    }
}
