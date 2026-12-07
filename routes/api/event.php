<?php

use App\Enums\EventRole;
use App\Http\Controllers\API\CategoryChangeController;
use App\Http\Controllers\API\CheckInController;
use App\Http\Controllers\API\Event\CategoryController;
use App\Http\Controllers\API\Event\EventController;
use App\Http\Controllers\API\ParticipantExportController;
use App\Http\Controllers\API\RaceResultController;
use App\Http\Middleware\EnsureEventAdminPermission;
use Illuminate\Support\Facades\Route;

Route::get('/', [EventController::class, 'index']); // get all events #
Route::get('/schedule', [EventController::class, 'schedule']); // get event schedule #

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/my-events', [EventController::class, 'myEvents']);
});

Route::get('/{slug}', [EventController::class, 'show']); // get event by slug #
// Route::get('/{i}/result', [EventController::class, ]);
Route::get('/{slug}/runners', [EventController::class, 'runners']); // get runners in event #
Route::get('/{slug}/results', [RaceResultController::class, 'index']); // hasil lomba publik (event completed)
Route::get('/{event_id}/change-requests/{id}', [CategoryChangeController::class, 'show'])
    ->middleware(['auth:sanctum', EnsureEventAdminPermission::has(EventRole::View, EventRole::Edit, EventRole::Leader)]);

Route::middleware('auth:sanctum')->group(function () {

    $editPermission = implode(',', [EventRole::Edit->value, EventRole::Leader->value]);
    $leaderPermission = EventRole::Leader->value;

    Route::middleware([EnsureEventAdminPermission::has(EventRole::Edit, EventRole::Leader)])->group(function () {
        Route::put('/{id}', [EventController::class, 'update']); // update event (admin event / superadmin, permission Edit)
    });

    Route::middleware([EnsureEventAdminPermission::has(EventRole::Leader)])->group(function () {
        Route::patch('/{id}/publish', [EventController::class, 'publish']); // publish event (admin only and in organize)
        Route::patch('/{id}/cancel', [EventController::class, 'cancel']); // cancel event (admin only and in organize)
        Route::delete('/{id}', [EventController::class, 'destroy']); // delete event (admin only and in organize)
    });
    Route::post('/', [EventController::class, 'store']); // create event (admin only and in organize) #
    Route::get('/{id}/admins', [EventController::class, 'admins']); // get admins in event (super admin only)
    Route::post('/{id}/admins', [EventController::class, 'addAdmin']); // add admins to event (super admin only)
    Route::delete('/{id}/admins/{admin_id}', [EventController::class, 'removeAdmin']); // remove admins from event (super admin only)
    Route::patch('/{id}/admins/{admin_id}', [EventController::class, 'updateAdmin']); // update admins in event (super admin only)
    Route::post('/{id}/categories', [CategoryController::class, 'store'])
        ->middleware(EnsureEventAdminPermission::has(EventRole::Edit, EventRole::Leader)); // add categories to event (event admin only)
    Route::get('/{event_id}/participants/export', ParticipantExportController::class)
        ->middleware(EnsureEventAdminPermission::has(EventRole::View, EventRole::Edit, EventRole::Leader)); // unduh data peserta (.xlsx), terpisah dari template race result
    Route::get('/{event_id}/race-results/export', [RaceResultController::class, 'export'])
        ->middleware(EnsureEventAdminPermission::has(EventRole::View, EventRole::Edit, EventRole::Leader)); // unduh template hasil lomba .xlsx (event admin)
    Route::post('/{event_id}/race-results/preview', [RaceResultController::class, 'preview'])
        ->middleware(['throttle:uploads', EnsureEventAdminPermission::has(EventRole::Edit, EventRole::Leader)]); // periksa file hasil lomba tanpa menyimpan (event admin edit/leader)
    Route::post('/{event_id}/race-results', [RaceResultController::class, 'store'])
        ->middleware(['throttle:uploads', EnsureEventAdminPermission::has(EventRole::Edit, EventRole::Leader)]); // simpan hasil lomba (timpa) + event jadi completed
    Route::get('/{id}/check-ins', [CheckInController::class, 'index'])
        ->middleware(EnsureEventAdminPermission::has(EventRole::View, EventRole::Edit, EventRole::Leader)); // daftar tiket & status check-in peserta (event admin)
});
