<?php

use App\Http\Controllers\API\AuthController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');
Route::view('/events', 'events.index')->name('events');
Route::view('/complete-profile', 'auth.complete-profile');
Route::get('/events/{slug}', function ($slug) {
    return view('events.show', ['slug' => $slug]);
})->name('events.show');


Route::get('/api-docs/{file}', function (string $file) {
    $basePath = realpath(storage_path('api-docs'));
    $filePath = realpath(storage_path('api-docs/'.$file));

    abort_unless(
        $filePath !== false &&
        str_starts_with($filePath, $basePath.DIRECTORY_SEPARATOR) &&
        File::isFile($filePath),
        404
    );

    return response()->file($filePath, [
        'Content-Type' => str_ends_with($filePath, '.json')
            ? 'application/json'
            : 'application/yaml',
    ]);
})->where('file', '.*');

