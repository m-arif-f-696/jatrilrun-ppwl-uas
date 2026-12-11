<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\EventGalleryController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

// Public & Auth Routes
Route::view('/', 'home')->name('home');
Route::view('/login', 'auth.login')->middleware('guest.redirect')->name('login');
Route::view('/register', 'auth.register')->middleware('guest.redirect')->name('register');
Route::view('/complete-profile', 'auth.complete-profile')
    ->middleware(['auth', 'role:runner', 'profile.incomplete'])
    ->name('complete-profile');

Route::view('/events', 'events.index')->name('events');
Route::view('/reset-password', 'auth.reset-password')->name('password.reset');
Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
    ->middleware('signed')
    ->name('verification.verify');
Route::get('/events/{slug}', function ($slug) {
    return view('events.show', ['slug' => $slug]);
})->name('events.show');
Route::get('/events/{slug}/{categoryId}', function (string $slug, string $categoryId) {
    return view('events.category', compact('slug', 'categoryId'));
})->whereUuid('categoryId')->name('events.category');

Route::get('/gallery', [EventGalleryController::class, 'index'])->name('gallery.index');
Route::get('/gallery/{event:slug}', [EventGalleryController::class, 'show'])->name('gallery.show');

// Hasil lomba publik: arsip event selesai, hasil satu event (semua kategori), dan hasil per kategori (id kategori).
Route::view('/results', 'results.index')->name('results');
Route::get('/results/{slug}', function (string $slug) {
    return view('results.race', ['slug' => $slug, 'categoryId' => null]);
})->name('results.show');
Route::get('/results/{slug}/{categoryId}', function (string $slug, string $categoryId) {
    return view('results.race', compact('slug', 'categoryId'));
})->whereUuid('categoryId')->name('results.category');

Route::view('/schedule', 'schedule')->name('schedule');
Route::view('/faq', 'faq')->name('faq');
Route::get('/contact', [ContactMessageController::class, 'create'])->name('contact.create');
Route::post('/contact', [ContactMessageController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');

// Runner
Route::middleware(['auth', 'role:runner', 'profile.completed'])->group(function () {
    Route::view('/runner', 'runner.overview')->name('runner');
    Route::view('/runner/events', 'runner.my-events')->name('runner.events');
    Route::view('/runner/events/{id}', 'runner.event-detail')->name('runner.events.show');
    Route::view('/runner/events/{slug}/confirm', 'runner.confirm')->name('runner.events.confirm');
    Route::view('/runner/events/{id}/payment', 'runner.payment')->name('runner.events.payment');
    Route::view('/runner/events/{id}/waiting', 'runner.waiting')->name('runner.events.waiting');
    Route::view('/runner/events/{id}/rejected', 'runner.rejected')->name('runner.events.rejected');
    Route::view('/runner/events/{id}/expired', 'runner.expired')->name('runner.events.expired');
    Route::view('/runner/change-category', 'runner.change-category')->name('runner.change-category');
    Route::view('/runner/change-category/create', 'runner.change-category-create')->name('runner.change-category.create');
    Route::view('/runner/refund', 'runner.refund')->name('runner.refund');
    Route::view('/runner/refund/create', 'runner.refund-create')->name('runner.refund.create');
    Route::view('/runner/refund/{id}/edit', 'runner.refund-edit')->name('runner.refund.edit');
    Route::view('/runner/profile', 'runner.profile')->name('runner.profile');
    Route::view('/runner/tickets', 'runner.tickets')->name('runner.tickets');
});

// Admin
Route::prefix('admin')
    ->middleware(['auth', 'role:admin'])
    ->name('admin.')
    ->group(function () {
        Route::view('/', 'admin.overview')->name('overview');
        Route::view('/events', 'admin.events', ['access' => 'lead'])->name('events');
        Route::view('/events/create', 'admin.events-create')->name('events.create');
        Route::view('/events/{slug}/edit', 'admin.events-edit', ['access' => 'lead'])->name('events.edit');

        // Hak akses: View (hanya lihat) & View + Edit (lihat + edit, tanpa tambah/hapus)
        Route::view('/events/access/view', 'admin.events', ['access' => 'view'])->name('events.view');
        Route::view('/events/access/view-edit', 'admin.events', ['access' => 'view_edit'])->name('events.view-edit');
        Route::view('/events/access/view-edit/{slug}/edit', 'admin.events-edit', ['access' => 'view_edit'])->name('events.view-edit.edit');

        // Peserta per Event
        Route::view('/events/{slug}/runners', 'admin.runners')->name('runners');
        Route::view('/events/{slug}/runners/{runnerId}', 'admin.runner-detail')->whereNumber('runnerId')->name('runners.show');
        Route::get('/events/{event:slug}/gallery', [EventGalleryController::class, 'manage'])->name('events.gallery.manage');
        Route::post('/events/{event:slug}/gallery', [EventGalleryController::class, 'store'])->name('events.gallery.store');
        Route::get('/events/{event:slug}/gallery/{image}/edit', [EventGalleryController::class, 'edit'])->name('events.gallery.edit');
        Route::put('/events/{event:slug}/gallery/{image}', [EventGalleryController::class, 'update'])->name('events.gallery.update');
        Route::delete('/events/{event:slug}/gallery/{image}', [EventGalleryController::class, 'destroy'])->name('events.gallery.destroy');

        // Payment Verify
        Route::view('/payments', 'admin.payments')->name('payments');
        Route::view('/payments/{id}', 'admin.payment-review')->whereNumber('id')->name('payments.review');

        // User Request
        Route::view('/requests', 'admin.user-requests')->name('requests');
        Route::view('/requests/{id}/category', 'admin.request-category')->whereNumber('id')->name('requests.category');
        Route::view('/requests/{id}/refund', 'admin.request-refund')->whereNumber('id')->name('requests.refund');
        Route::get('/contact-messages', [ContactMessageController::class, 'index'])->name('contact-messages.index');
        Route::post('/contact-messages/{contactMessage}/read', [ContactMessageController::class, 'markAsRead'])
            ->whereUuid('contactMessage')
            ->name('contact-messages.read');

        // Check-in
        Route::view('/check-in', 'admin.check-in')->name('check-in');
        Route::view('/check-in/log', 'admin.check-in-log')->name('check-in.log');
        Route::view('/check-in/archive', 'admin.check-in-archive')->name('check-in.archive');
    });

// Superadmin (memakai ulang view admin + 5 halaman khusus superadmin)
Route::prefix('superadmin')
    ->middleware(['auth', 'role:superadmin'])
    ->name('superadmin.')
    ->group(function () {
        Route::view('/', 'admin.overview')->name('overview');
        Route::view('/events', 'admin.events', ['access' => 'lead'])->name('events');
        Route::view('/events/create', 'admin.events-create')->name('events.create');
        Route::view('/events/{slug}/edit', 'admin.events-edit', ['access' => 'lead'])->name('events.edit');

        // Peserta per Event
        Route::view('/events/{slug}/runners', 'admin.runners')->name('runners');
        Route::view('/events/{slug}/runners/{runnerId}', 'admin.runner-detail')->whereNumber('runnerId')->name('runners.show');
        Route::get('/events/{event:slug}/gallery', [EventGalleryController::class, 'manage'])->name('events.gallery.manage');
        Route::post('/events/{event:slug}/gallery', [EventGalleryController::class, 'store'])->name('events.gallery.store');
        Route::get('/events/{event:slug}/gallery/{image}/edit', [EventGalleryController::class, 'edit'])->name('events.gallery.edit');
        Route::put('/events/{event:slug}/gallery/{image}', [EventGalleryController::class, 'update'])->name('events.gallery.update');
        Route::delete('/events/{event:slug}/gallery/{image}', [EventGalleryController::class, 'destroy'])->name('events.gallery.destroy');

        // Payment Verify
        Route::view('/payments', 'admin.payments')->name('payments');
        Route::view('/payments/{id}', 'admin.payment-review')->whereNumber('id')->name('payments.review');

        // User Request
        Route::view('/requests', 'admin.user-requests')->name('requests');
        Route::view('/requests/{id}/category', 'admin.request-category')->whereNumber('id')->name('requests.category');
        Route::view('/requests/{id}/refund', 'admin.request-refund')->whereNumber('id')->name('requests.refund');
        Route::get('/contact-messages', [ContactMessageController::class, 'index'])->name('contact-messages.index');
        Route::post('/contact-messages/{contactMessage}/read', [ContactMessageController::class, 'markAsRead'])
            ->whereUuid('contactMessage')
            ->name('contact-messages.read');

        // Check-in
        Route::view('/check-in', 'admin.check-in')->name('check-in');
        Route::view('/check-in/log', 'admin.check-in-log')->name('check-in.log');
        Route::view('/check-in/archive', 'admin.check-in-archive')->name('check-in.archive');

        // Manajemen Admin & Organizer
        Route::view('/admins', 'superadmin.admins')->name('admins');
        Route::view('/admins/create', 'superadmin.admins-create')->name('admins.create');
        Route::view('/admins/{id}/detail', 'superadmin.admins-edit')->whereUuid('id')->name('admins.detail');
        Route::view('/organizers', 'superadmin.organizers')->name('organizers');
        Route::view('/organizers/create', 'superadmin.organizers-create')->name('organizers.create');
        Route::view('/organizers/{id}', 'superadmin.organizer-detail')->whereUuid('id')->name('organizers.show');
    });

// API Docs
Route::get('/api-docs/{file}', function (string $file) {
    $basePath = realpath(storage_path('api-docs'));
    $filePath = realpath(storage_path('api-docs/'.$file));

    abort_unless(
        $filePath !== false &&
        str_starts_with($filePath, $basePath.DIRECTORY_SEPARATOR) &&
        File::isFile($filePath),
        404
    );

    $response = response()->file($filePath, [
        'Content-Type' => str_ends_with($filePath, '.json')
            ? 'application/json'
            : 'application/yaml',
    ]);
    $response->headers->set('Cache-Control', 'no-cache, must-revalidate');

    return $response;
})->where('file', '.*');
