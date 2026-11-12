<?php

use App\Enums\EventRole;
use App\Http\Controllers\API\TransactionController;
use App\Http\Middleware\EnsureEventAdminPermission;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/', [TransactionController::class, 'index']);
    Route::get('/{id}', [TransactionController::class, 'show'])
        ->middleware(EnsureEventAdminPermission::has(EventRole::View, EventRole::Edit, EventRole::Leader));
    Route::post('/{id}/pay', [TransactionController::class, 'process']);
    Route::patch('/{id}/approve', [TransactionController::class, 'approve'])
        ->middleware(EnsureEventAdminPermission::has(EventRole::Edit, EventRole::Leader));
    Route::patch('/{id}/reject', [TransactionController::class, 'reject'])
        ->middleware(EnsureEventAdminPermission::has(EventRole::Edit, EventRole::Leader));
});
