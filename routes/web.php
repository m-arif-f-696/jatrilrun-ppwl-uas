<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/login', 'auth.login')->middleware('guest.redirect')->name('login');
Route::view('/register', 'auth.register')->middleware('guest.redirect')->name('register');
Route::view('/events', 'events.index')->name('events');
Route::view('/complete-profile', 'auth.complete-profile')->middleware('auth');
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

Route::middleware(['auth', 'role:runner'])->group(function () {
    Route::view('/runner', 'runner.overview')->name('runner');
    Route::view('/runner/events', 'runner.my-events')->name('runner.events');
    Route::view('/runner/events/{id}', 'runner.event-detail')->name('runner.events.show');
    Route::view('/runner/events/{id}/confirm', 'runner.confirm')->name('runner.events.confirm');
    Route::view('/runner/events/{id}/payment', 'runner.payment')->name('runner.events.payment');
    Route::view('/runner/events/{id}/waiting', 'runner.waiting')->name('runner.events.waiting');
    Route::view('/runner/change-category', 'runner.change-category')->name('runner.change-category');
    Route::view('/runner/refund', 'runner.refund')->name('runner.refund');
    Route::view('/runner/profile', 'runner.profile')->name('runner.profile');
    Route::view('/runner/tickets', 'runner.tickets')->name('runner.tickets');
});

// admin
Route::prefix('admin')
    ->middleware(['auth', 'role:admin'])
    ->name('admin.')
    ->group(function () {
        Route::view('/', 'admin.overview')->name('overview');

        // Event Management
        Route::view('/events', 'admin.events', ['access' => 'lead'])->name('events');
        Route::view('/events/create', 'admin.events-create')->name('events.create');
        Route::view('/events/{id}/edit', 'admin.events-edit', ['access' => 'lead'])->whereNumber('id')->name('events.edit');
        Route::view('/events/access/view', 'admin.events', ['access' => 'view'])->name('events.view');
        Route::view('/events/access/view-edit', 'admin.events', ['access' => 'view_edit'])->name('events.view-edit');
        Route::view('/events/access/view-edit/{id}/edit', 'admin.events-edit', ['access' => 'view_edit'])->whereNumber('id')->name('events.view-edit.edit');

        // Peserta per Event
        Route::view('/events/{id}/runners', 'admin.runners')->whereNumber('id')->name('runners');
        Route::view('/events/{id}/runners/{runnerId}', 'admin.runner-detail')->whereNumber(['id', 'runnerId'])->name('runners.show');

        // Payment Verify
        Route::view('/payments', 'admin.payments')->name('payments');
        // Route::view('/payments/{id}', 'admin.payment-review')->whereNumber('id')->name('payments.review');

        // User Request
        Route::view('/requests', 'admin.user-requests')->name('requests');
        Route::view('/requests/{id}/category', 'admin.request-category')->whereNumber('id')->name('requests.category');
        Route::view('/requests/{id}/refund', 'admin.request-refund')->whereNumber('id')->name('requests.refund');

        // Check-in
        Route::view('/check-in', 'admin.check-in')->name('check-in');
        Route::view('/check-in/log', 'admin.check-in-log')->name('check-in.log');
    });

// superadmin
Route::prefix('superadmin')
    ->middleware(['auth', 'role:superadmin'])
    ->name('superadmin.')
    ->group(function () {
        Route::view('/', 'superadmin.overview')->name('overview');
    });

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
