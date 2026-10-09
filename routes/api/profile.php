<?php

use App\Http\Controllers\API\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    // For role Runner
    Route::get('/me', [ProfileController::class, 'getProfileRunnerAsRunner']);
    Route::post('/me', [ProfileController::class, 'createProfileRunner']);
    Route::patch('/me', [ProfileController::class, 'updateProfileRunner']);

    // For role Admin
    Route::get('/{id}', [ProfileController::class, 'getProfileRunnerAsAdmin']);
});
