<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegistrationLog\IndexRegistrationLogRequest;
use App\Http\Resources\RegistrationLogResource;
use App\Services\Registration\RegistrationLogService;
use Illuminate\Http\JsonResponse;

class RegistrationLogController extends Controller
{
    public function __construct(
        private RegistrationLogService $registrationLogService
    ) {}

    public function index(IndexRegistrationLogRequest $request): JsonResponse
    {
        $paginator = $this->registrationLogService->getRegistrationLogs(
            $request->user(),
            $request->validated()
        );

        return RegistrationLogResource::collection($paginator->items())->additional([
            'message' => 'Log registrasi berhasil diambil',
            'has_more' => $paginator->hasMorePages(),
            'next_cursor' => $paginator->nextCursor()?->encode(),
        ])->response();
    }
}
