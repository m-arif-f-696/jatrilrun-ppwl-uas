<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Refund\CreateRefundRequest;
use App\Http\Requests\Refund\ReviewRefundRequest;
use App\Http\Resources\RefundRequestResource;
use App\Services\Refund\RefundRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RefundRequestController extends Controller
{
    public function __construct(private RefundRequestService $service) {}

    public function index(Request $request): JsonResponse
    {
        return RefundRequestResource::collection($this->service->list(
            $request->user(),
            $request->only('status'),
            (int) $request->input('per_page', 10)
        ))->additional([
            'message' => 'List refund request berhasil diambil',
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

    public function update(ReviewRefundRequest $request, string $id): JsonResponse
    {
        return (new RefundRequestResource($this->service->review(
            $id,
            $request->user(),
            $request->validated('status'),
            $request->validated('rejection_reason'),
            $request->validated('proof_path')
        )))->additional([
            'message' => 'Refund request berhasil direview',
        ])->response();
    }
}
