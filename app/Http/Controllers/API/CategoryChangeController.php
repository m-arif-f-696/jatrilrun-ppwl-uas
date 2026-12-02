<?php

namespace App\Http\Controllers\API;

use App\Enums\CategoryChangeStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\CategoryChangeRequest;
use App\Http\Requests\Registration\IndexCategoryChangeRequest;
use App\Http\Requests\Registration\ReviewCategoryChangeRequest;
use App\Http\Resources\CategoryChangeRequestListResource;
use App\Http\Resources\CategoryChangeRequestResource;
use App\Services\Registration\CategoryChangeService;
use Illuminate\Http\JsonResponse;

class CategoryChangeController extends Controller
{
    public function __construct(private CategoryChangeService $service) {}

    public function store(CategoryChangeRequest $request, string $id): JsonResponse
    {
        return (new CategoryChangeRequestResource($this->service->create(
            $id,
            $request->user(),
            $request->validated('to_category_id'),
            $request->validated('reason')
        )))->additional([
            'message' => 'Permintaan perubahan kategori berhasil dibuat',
        ])->response()->setStatusCode(201);
    }

    public function index(IndexCategoryChangeRequest $request): JsonResponse
    {
        $filters = $request->validated();

        return CategoryChangeRequestListResource::collection($this->service->list(
            $request->user(),
            $filters,
            (int) ($filters['per_page'] ?? 10)
        ))->additional([
            'message' => 'List permintaan perubahan kategori berhasil diambil',
            'counts' => $this->service->counts($request->user(), $filters),
        ])->response();
    }

    public function show(string $eventId, string $id): JsonResponse
    {
        return (new CategoryChangeRequestResource($this->service->detail($id, $eventId)))->additional([
            'message' => 'Detail permintaan perubahan kategori berhasil diambil',
        ])->response();
    }

    public function update(ReviewCategoryChangeRequest $request, string $id): JsonResponse
    {
        return (new CategoryChangeRequestResource($this->service->review(
            $id,
            $request->user(),
            CategoryChangeStatus::from($request->validated('status')),
            $request->validated('reason'),
            $request->validated('amount'),
            $request->validated('proof_path')
        )))->additional([
            'message' => 'Permintaan perubahan kategori berhasil direview',
        ])->response();
    }
}
