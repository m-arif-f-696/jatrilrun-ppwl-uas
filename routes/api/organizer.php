<?php

use App\Http\Controllers\API\OrganizerController;
use Illuminate\Support\Facades\Route;

Route::get('/', [OrganizerController::class, 'getListOrganizer']); // list semua oranizer
Route::get('/{id}', [OrganizerController::class, 'getDetailOrganizer']); // detail oranizer

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/', [OrganizerController::class, 'createOrganizer']); // create oranizer
    Route::patch('/{id}', [OrganizerController::class, 'updateOrganizer']); // update oranizer
    Route::delete('/{id}', [OrganizerController::class, 'deleteOrganizer']); // delete organizer

    Route::get('/{id}/admins', [OrganizerController::class, 'getListOrganizerAdmins']); // get admins in organizer
    Route::post('/{id}/admins', [OrganizerController::class, 'addOrganizerAdmin']); // add admins in oraganizer
    Route::patch('/{id}/admins/{admin_id}', [OrganizerController::class, 'updateOrganizerAdminPosition']); // update posisiton
    Route::delete('/{id}/admins/{admin_id}', [OrganizerController::class, 'deleteOrganizerAdmin']); // delete admins in oraganizer
});
