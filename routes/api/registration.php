<?php

use App\Enums\EventRole;
use App\Http\Controllers\API\CategoryChangeController;
use App\Http\Controllers\API\RegistrationController;
use App\Http\Middleware\EnsureEventAdminPermission;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {

    // list registrasi: admin/superadmin per event (event_id wajib, akses event dicek di service), runner: miliknya sendiri
    Route::get('/', [RegistrationController::class, 'index']);
    // daftar ke sebuah kategori (runner)
    Route::post('/', [RegistrationController::class, 'store']);
    Route::get('/{id}', [RegistrationController::class, 'show'])
        ->middleware(EnsureEventAdminPermission::has(EventRole::View, EventRole::Edit, EventRole::Leader));
    Route::patch('/{id}', [RegistrationController::class, 'update'])
        ->middleware(EnsureEventAdminPermission::has(EventRole::Edit, EventRole::Leader));
    Route::delete('/{id}');

    Route::post('/{id}/change-requests', [CategoryChangeController::class, 'store']);
    Route::post('/{id}/check-in', [RegistrationController::class, 'checkIn'])
        ->middleware(EnsureEventAdminPermission::has(EventRole::Edit, EventRole::Leader));

    Route::get('/{id}/ticket', [RegistrationController::class, 'ticket']);
    // runner membatalkan registrasi WAITING_PAYMENT yang belum upload bukti bayar
    Route::post('/{id}/cancel', [RegistrationController::class, 'cancel']);

});
