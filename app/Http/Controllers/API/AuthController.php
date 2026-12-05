<?php

namespace App\Http\Controllers\API;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SendResetRequest;
use App\Http\Resources\AuthResource;
use App\Services\AuthService;
use Exception;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Socialite;

class AuthController extends Controller
{
    //
    protected AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $response = $this->authService->register($request->validated());

        return (new AuthResource($response))->response()->setStatusCode(201);
    }

    public function verifyEmail($id, $hash)
    {
        try {
            $this->authService->verifyEmail($id, $hash);

            return redirect()->route('login')->with([
                'message' => 'Email berhasil diverifikasi. Silakan login.',
                'verification_modal' => [
                    'title' => 'Email berhasil diverifikasi',
                    'message' => 'Akunmu sudah aktif. Silakan masuk dengan email dan password yang telah didaftarkan.',
                    'variant' => 'primary',
                ],
            ]);
        } catch (HttpResponseException $e) {
            $content = json_decode((string) $e->getResponse()->getContent(), true);
            $errorMessage = is_array($content) && isset($content['message'])
                ? $content['message']
                : 'Link verifikasi tidak valid atau telah kedaluwarsa.';

            return redirect()->route('login')->with('verification_modal', [
                'title' => 'Verifikasi email',
                'message' => $errorMessage,
                'variant' => 'danger',
            ]);
        }
    }

    // public function resendEmailVerification(Request $request) : JsonResponse {

    // }

    public function login(LoginRequest $request): JsonResponse
    {

        $response = $this->authService->login($request->validated());

        return (new AuthResource($response))->additional([
            'message' => 'Login berhasil',
        ])->response()->setStatusCode(200);
    }

    public function session(Request $request): JsonResponse
    {
        $data = $request->user();
        if ($data->role == UserRole::Admin->value) {
            $data->is_organizer_admin = $request->session()->get('is_organizer_admin');
        }

        return response()->json([
            'message' => 'Get Session Success',
            'data' => $data,
        ], 200);
    }

    public function signout(): JsonResponse
    {
        $this->authService->logout();

        return response()->json([
            'message' => 'Logout berhasil',
        ], 200);
    }

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $user = $this->authService->handleGoogleCallback();

            // return (new AuthResource($user))->additional([
            //     'message' => 'Google login successful',
            // ])->response()->setStatusCode(200);
            return redirect()->route('runner')->with('message', 'Google login successful');
        } catch (Exception $e) {
            return redirect()->route('login')->with('error', 'Google login failed: '.$e->getMessage());
        }
    }

    public function sendResetLinkEmail(SendResetRequest $request): JsonResponse
    {
        $response = $this->authService->sendResetLinkEmail($request->validated()['email']);

        return response()->json([
            'message' => 'Link reset password berhasil dikirim',
            'data' => $response,
        ], 200);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $response = $this->authService->resetPassword($request->validated());

        return response()->json([
            'message' => 'Password berhasil diubah',
            'data' => $response,
        ], 200);
    }
}
