<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckIn\IndexCheckInRequest;
use App\Http\Resources\CheckInListResource;
use App\Services\Registration\CheckInListService;
use Illuminate\Http\JsonResponse;

class CheckInController extends Controller
{
    public function __construct(private CheckInListService $service) {}

    public function index(IndexCheckInRequest $request, string $id): JsonResponse
    {
        $result = $this->service->list($id, $request->validated());

        return CheckInListResource::collection($result['tickets'])->additional([
            'message' => 'List check-in berhasil diambil',
            'counts' => $result['counts'],
        ])->response();
    }
}
