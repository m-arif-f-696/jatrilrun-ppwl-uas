<?php

use App\Http\Controllers\API\AuthController;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;

Route::post('/signup', [AuthController::class, 'register'])->middleware('throttle:auth-sensitive');
Route::get('verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware('signed')->name('verification.verify');
Route::post('/signin', [AuthController::class, 'login'])->middleware('throttle:auth-login');
Route::post('/signout', [AuthController::class, 'signout'])->middleware('auth:sanctum');
Route::get('/session', [AuthController::class, 'session'])->middleware('auth:sanctum');
// Google OAuth
Route::middleware([
    EncryptCookies::class,
    StartSession::class,
])->group(function () {
    Route::get('/google', [AuthController::class, 'redirectToGoogle']);
    Route::get('/google/callback', [AuthController::class, 'handleGoogleCallback']);
});
Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->middleware('throttle:auth-sensitive');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:auth-sensitive');
