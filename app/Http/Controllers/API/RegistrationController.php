<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Registration\CheckInRequest;
use App\Http\Requests\Registration\UpdateRegistrationRequest;
use App\Http\Requests\RunnerRequest;
use App\Http\Resources\RegistrationResource;
use App\Http\Resources\TicketResource;
use App\Services\Registration\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function __construct(private RegistrationService $registrationService) {}

    public function show(Request $request, string $id): JsonResponse
    {
        return (new RegistrationResource($this->registrationService->getRegistration($id, $request->user())))
            ->additional([
                'message' => 'Detail registrasi berhasil diambil',
            ])->response();
    }

    public function update(UpdateRegistrationRequest $request, string $id): JsonResponse
    {
        return (new RegistrationResource($this->registrationService->updateRegistration(
            $id,
            $request->user(),
            $request->validated()
        )))->additional([
            'message' => 'Registrasi berhasil diupdate',
        ])->response();
    }

    public function checkIn(CheckInRequest $request, string $id): JsonResponse
    {
        return (new RegistrationResource($this->registrationService->checkIn(
            $id,
            $request->user(),
            $request->validated('token')
        )))->additional([
            'message' => 'Check-in berhasil',
        ])->response();
    }

    public function ticket(RunnerRequest $request, string $id): JsonResponse
    {
        return (new TicketResource($this->registrationService->getTicket($id, $request->user())))
            ->additional([
                'message' => 'Tiket berhasil diambil',
            ])->response();
    }
}
