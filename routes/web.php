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

   Route::get('/results/{slug}', function (string $slug) {
       abort_unless($slug === 'bali-trail-run-2026', 404);

       return redirect()->route('results.category', [$slug, '30k']);
   })->name('results.show');

   Route::get('/results/{slug}/{categorySlug}', function (string $slug, string $categorySlug) {
       abort_unless($slug === 'bali-trail-run-2026' && $categorySlug === '30k', 404);

       return view('results.race', compact('slug', 'categorySlug'));
   })->name('results.category');

   Route::view('/racepack', 'racepack')->name('racepack');

   Route::view('/schedule', 'schedule')->name('schedule');

   Route::view('/faq', 'faq')->name('faq');

   Route::get('/events/{slug}/{categorySlug}', function (string $slug, string $categorySlug) {
        $view = ($slug === 'bali-trail-run-2026' && $categorySlug === '30k')
            ? 'events.category'
            : 'events.category-pending';

        return view($view, compact('slug', 'categorySlug'));
    })->name('events.category');

Route::view('/results', 'results.index');

   Route::view('/runner', 'runner.overview');
   Route::view('/runner/events', 'runner.my-events')->name('runner.events');
   Route::view('/runner/events/{id}', 'runner.event-detail')->name('runner.events.show');
   Route::view('/runner/events/{id}/confirm', 'runner.confirm')->name('runner.events.confirm');
   Route::view('/runner/events/{id}/payment', 'runner.payment')->name('runner.events.payment');
   Route::view('/runner/events/{id}/waiting', 'runner.waiting')->name('runner.events.waiting');
   Route::view('/runner/change-category', 'runner.change-category')->name('runner.change-category');
   Route::view('/runner/refund', 'runner.refund')->name('runner.refund');
   Route::view('/runner/profile', 'runner.profile')->name('runner.profile');
   Route::view('/runner/tickets', 'runner.tickets')->name('runner.tickets');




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

