<?php

use App\Enums\EventRole;
use App\Http\Controllers\API\Event\CategoryController;
use App\Http\Middleware\EnsureEventAdminPermission;
use Illuminate\Support\Facades\Route;

Route::get('/{id}', [CategoryController::class, 'show']); // get category by id (termasuk ringkasan event, rute, checkpoint, gear)
Route::get('/{id}/gpx', [CategoryController::class, 'gpx']); // unduh GPX rute (?source=original untuk file asli)
Route::get('/{id}/route', [CategoryController::class, 'route']); // get route in category (admin only)
Route::middleware('auth:sanctum')->group(function () {
    Route::middleware([EnsureEventAdminPermission::has(EventRole::Edit, EventRole::Leader)])->group(function () {
        Route::post('/', [CategoryController::class, 'store']); // create category (event admin)
        Route::put('/{id}', [CategoryController::class, 'update']); // update category (admin only)
        Route::delete('/{id}', [CategoryController::class, 'destroy']); // delete category (admin only)
        Route::put('/{id}/route', [CategoryController::class, 'updateRoute']); // update route in category (admin only)
    });
});
