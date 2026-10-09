<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ErrorHandlerMiddleware;
use App\Http\Requests\AdminRequest;
use App\Http\Requests\Profiles\CreateRequest;
use App\Http\Requests\Profiles\GetRequest;
use App\Http\Requests\Profiles\UpdateRequest;
use App\Http\Requests\RunnerRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;

class ProfileController extends Controller implements HasMiddleware
{
    protected ProfileService $profileService;

    public function __construct(ProfileService $profileService)
    {
        $this->profileService = $profileService;

        // Pendaftaran middleware error di level controller
        
    }

    public static function middleware(): array
    {
        return [
            new Middleware(ErrorHandlerMiddleware::class),
        ];
    }

    public function getProfileRunnerAsRunner(RunnerRequest $request): JsonResponse
    {
        $userId = $request->user()->id;
        Log::info('ProfileController: Fetching runner profile', ['user_id' => $userId]);

        $runner = $this->profileService->getProfileRunner($userId);

        return (new ProfileResource($runner))->additional([
            'message' => 'Profile runner berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function getProfileRunnerAsAdmin(GetRequest $request ,string $id): JsonResponse
    {
        Log::info('ProfileController: Admin fetching runner profile', ['target_id' => $id]);

        $runner = $this->profileService->getProfileRunner($id);

        return (new ProfileResource($runner))->additional([
            'message' => 'Profile runner berhasil diambil',
        ])->response()->setStatusCode(200);
    }

    public function createProfileRunner(CreateRequest $request): JsonResponse
    {
        $userId = $request->user()->id;
        Log::info('ProfileController: Creating runner profile', ['user_id' => $userId]);

        $runner = $this->profileService->createProfileRunner($userId, $request->validated());

        return (new ProfileResource($runner))->additional([
            'message' => 'Profile runner berhasil dibuat',
        ])->response()->setStatusCode(201);
    }

    public function updateProfileRunner(UpdateRequest $request): JsonResponse
    {
        $userId = $request->user()->id;
        Log::info('ProfileController: Updating runner profile', ['user_id' => $userId]);

        $runner = $this->profileService->updateProfileRunner($userId, $request->validated());

        return (new ProfileResource($runner))->additional([
            'message' => 'Profile runner berhasil diupdate',
        ])->response()->setStatusCode(200);
    }
}