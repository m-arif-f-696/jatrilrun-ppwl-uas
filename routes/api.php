<?php

use Illuminate\Support\Facades\Route;

// Grouping rute Auth dari file terpisah
Route::prefix('auth')->group(base_path('routes/api/auth.php'));
Route::prefix('profiles')->group(base_path('routes/api/profile.php'));
Route::prefix('organizers')->group(base_path('routes/api/organizer.php'));
