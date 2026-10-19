<?php

use App\Http\Controllers\API\MediaUploadController;
use Illuminate\Support\Facades\Route;

// Grouping rute Auth dari file terpisah
Route::prefix('auth')->group(base_path('routes/api/auth.php'));
Route::prefix('profiles')->group(base_path('routes/api/profile.php'));
Route::prefix('organizers')->group(base_path('routes/api/organizer.php'));
Route::prefix('events')->group(base_path('routes/api/event.php'));
Route::prefix('categories')->group(base_path('routes/api/category.php'));
Route::prefix('categories-type')->group(base_path('routes/api/category-type.php'));
Route::prefix('registrations')->group(base_path('routes/api/registration.php'));
Route::prefix('change-requests')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/');
        Route::patch('/{id}');
    });
});

Route::prefix('media')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/upload', [MediaUploadController::class, 'storeTemp'])->name('media.upload');
    });
});
