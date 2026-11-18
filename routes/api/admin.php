<?php

use App\Http\Controllers\API\AdminController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/', [AdminController::class, 'getListAdmin']); // list admin
    Route::post('/', [AdminController::class, 'createAdmin']); // tambah admin
    Route::get('/{id}', [AdminController::class, 'getDetailAdmin']); // detail admin
    Route::patch('/{id}', [AdminController::class, 'updateAdmin']); // update data admin (name, email, password opsional)
    Route::get('/{id}/available-events', [AdminController::class, 'getAvailableEvents']); // event yang belum dikelola admin (ringan)
    Route::get('/{id}/available-organizers', [AdminController::class, 'getAvailableOrganizers']); // organizer yang belum diikuti admin (ringan)
});
