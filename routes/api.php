<?php

use App\Enums\EventRole;
use App\Http\Controllers\API\CategoryChangeController;
use App\Http\Controllers\API\DashboardController;
use App\Http\Controllers\API\MediaUploadController;
use App\Http\Controllers\API\RefundRequestController;
use App\Http\Controllers\API\RegistrationLogController;
use App\Http\Middleware\EnsureEventAdminPermission;
use Illuminate\Support\Facades\Route;

// Grouping rute Auth dari file terpisah
Route::prefix('auth')->group(base_path('routes/api/auth.php'));
Route::prefix('profiles')->group(base_path('routes/api/profile.php'));
Route::prefix('admin')->group(base_path('routes/api/admin.php'));
Route::prefix('organizers')->group(base_path('routes/api/organizer.php'));
Route::prefix('events')->group(base_path('routes/api/event.php'));
Route::prefix('categories')->group(base_path('routes/api/category.php'));
Route::prefix('categories-type')->group(base_path('routes/api/category-type.php'));
Route::prefix('registrations')->group(base_path('routes/api/registration.php'));
Route::middleware('auth:sanctum')->get('/registration-logs', [RegistrationLogController::class, 'index']);
Route::prefix('notifications')->group(base_path('routes/api/notification.php'));
Route::prefix('change-requests')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/', [CategoryChangeController::class, 'index'])
            ->middleware(EnsureEventAdminPermission::has(EventRole::View, EventRole::Edit, EventRole::Leader));
        Route::patch('/{id}', [CategoryChangeController::class, 'update'])
            ->middleware(EnsureEventAdminPermission::has(EventRole::Edit, EventRole::Leader));
    });
});
Route::prefix('transactions')->group(base_path('routes/api/transaction.php'));
Route::prefix('refund-requests')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        // Akses dibatasi per role di RefundRequestService::list (runner: miliknya, admin: event yang dikelola).
        Route::get('/', [RefundRequestController::class, 'index']);
        Route::post('/', [RefundRequestController::class, 'store']);
        // runner melengkapi rekening tujuan refund miliknya (refund massal event dibatalkan)
        Route::patch('/{id}/account', [RefundRequestController::class, 'updateAccount']);
        Route::get('/{id}', [RefundRequestController::class, 'show'])
            ->middleware(EnsureEventAdminPermission::has(EventRole::View, EventRole::Edit, EventRole::Leader));
        Route::patch('/{id}', [RefundRequestController::class, 'update'])
            ->middleware(EnsureEventAdminPermission::has(EventRole::Edit, EventRole::Leader));
    });
});
Route::prefix('dashboard')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/admin/stats', [DashboardController::class, 'getAdminStats']);
        Route::get('/superadmin/stats', [DashboardController::class, 'getSuperAdminStats']);
        Route::get('/runner/stats', [DashboardController::class, 'getRunnerStats']);
    });
});

Route::prefix('media')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/upload', [MediaUploadController::class, 'storeTemp'])
            ->middleware('throttle:uploads')
            ->name('media.upload');
    });
});
