<?php
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    

    Route::get('/');
    Route::post('/');
    Route::post('/{id}');
    Route::patch('/{id}');
    Route::delete('/{id}');
    
    Route::post('/{id}/change-requests');
    Route::post('/{id}/check-in');

    Route::get('/{id}/ticket');

});