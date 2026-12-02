<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Refund\CreateRefundRequest;
use App\Http\Requests\Refund\IndexRefundRequest;
use App\Http\Requests\Refund\ReviewRefundRequest;
use App\Http\Requests\Refund\UpdateRefundAccountRequest;
use App\Http\Resources\RefundRequestListResource;
use App\Http\Resources\RefundRequestResource;
use App\Services\Refund\RefundRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RefundRequestController extends Controller
{
    public function __construct(private RefundRequestService $service) {}

    public function index(IndexRefundRequest $request): JsonResponse
    {
        $filters = $request->validated();

        return RefundRequestListResource::collection($this->service->list(
            $request->user(),
            $filters,
            (int) ($filters['per_page'] ?? 10)
        ))->additional([
            'message' => 'List refund request berhasil diambil',
            'counts' => $this->service->counts($request->user(), $filters),
        ])->response();
    }

    public function store(CreateRefundRequest $request): JsonResponse
    {
        return (new RefundRequestResource($this->service->create(
            $request->user(),
            $request->validated()
        )))->additional([
            'message' => 'Refund request berhasil dibuat',
        ])->response()->setStatusCode(201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return (new RefundRequestResource($this->service->get($id, $request->user())))
            ->additional([
                'message' => 'Detail refund request berhasil diambil',
            ])->response();
    }

    public function updateAccount(UpdateRefundAccountRequest $request, string $id): JsonResponse
    {
        return (new RefundRequestResource($this->service->updateAccount($id, $request->user(), $request->validated())))
            ->additional([
                'message' => 'Rekening refund berhasil disimpan',
            ])->response();
    }

    public function update(ReviewRefundRequest $request, string $id): JsonResponse
    {
        return (new RefundRequestResource($this->service->review(
            $id,
            $request->user(),
            $request->validated('status'),
            $request->validated('rejection_reason'),
            $request->validated('proof_path'),
            $request->validated('refund_amount') !== null ? (float) $request->validated('refund_amount') : null
        )))->additional([
            'message' => 'Refund request berhasil direview',
        ])->response();
    }
}
