<?php

use App\Http\Controllers\API\Event\CategoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CategoryController::class, 'indexType']); // get all category types
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/', [CategoryController::class, 'storeType']); // add new category type (admin, super admin only)
    Route::patch('/{id}', [CategoryController::class, 'updateType']); // update category type (admin, super admin only)
    Route::delete('/{id}', [CategoryController::class, 'destroyType']); // delete category (super admin only)
});
