<?php

use App\Http\Controllers\API\AuthController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/login', 'auth.login')->name('login');
Route::view('/register', 'auth.register')->name('register');
Route::view('/events', 'events.index')->name('events');
Route::view('/complete-profile', 'auth.complete-profile');
Route::view('/reset-password', 'auth.reset-password')->name('password.reset');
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

   Route::view('/admin', 'admin.overview')->name('admin.overview');
   Route::view('/admin/events', 'admin.events', ['access' => 'lead'])->name('admin.events');
   Route::view('/admin/events/create', 'admin.events-create')->name('admin.events.create');
   Route::view('/admin/events/{id}/edit', 'admin.events-edit', ['access' => 'lead'])->whereNumber('id')->name('admin.events.edit');
   // Hak akses: View (hanya lihat) & View + Edit (lihat + edit, tanpa tambah/hapus)
   Route::view('/admin/events/access/view', 'admin.events', ['access' => 'view'])->name('admin.events.view');
   Route::view('/admin/events/access/view-edit', 'admin.events', ['access' => 'view_edit'])->name('admin.events.view-edit');
   Route::view('/admin/events/access/view-edit/{id}/edit', 'admin.events-edit', ['access' => 'view_edit'])->whereNumber('id')->name('admin.events.view-edit.edit');
   // Peserta per event
   Route::view('/admin/events/{id}/runners', 'admin.runners')->whereNumber('id')->name('admin.runners');
   Route::view('/admin/events/{id}/runners/{runnerId}', 'admin.runner-detail')->whereNumber(['id', 'runnerId'])->name('admin.runners.show');
   // Payment Verify
   Route::view('/admin/payments', 'admin.payments')->name('admin.payments');
   Route::view('/admin/payments/{id}', 'admin.payment-review')->whereNumber('id')->name('admin.payments.review');
   // User Request
   Route::view('/admin/requests', 'admin.user-requests')->name('admin.requests');
   Route::view('/admin/requests/{id}/category', 'admin.request-category')->whereNumber('id')->name('admin.requests.category');
   Route::view('/admin/requests/{id}/refund', 'admin.request-refund')->whereNumber('id')->name('admin.requests.refund');
   // Check-in
   Route::view('/admin/check-in', 'admin.check-in')->name('admin.check-in');
   Route::view('/admin/check-in/log', 'admin.check-in-log')->name('admin.check-in.log');

   // ===== Superadmin: memakai ulang view admin (prefix URL menentukan panel) + 5 halaman baru =====
   Route::view('/superadmin', 'admin.overview')->name('superadmin.overview');
   Route::view('/superadmin/events', 'admin.events', ['access' => 'lead'])->name('superadmin.events');
   Route::view('/superadmin/events/create', 'admin.events-create')->name('superadmin.events.create');
   Route::view('/superadmin/events/{id}/edit', 'admin.events-edit', ['access' => 'lead'])->whereNumber('id')->name('superadmin.events.edit');
   Route::view('/superadmin/events/{id}/runners', 'admin.runners')->whereNumber('id')->name('superadmin.runners');
   Route::view('/superadmin/events/{id}/runners/{runnerId}', 'admin.runner-detail')->whereNumber(['id', 'runnerId'])->name('superadmin.runners.show');
   Route::view('/superadmin/payments', 'admin.payments')->name('superadmin.payments');
   Route::view('/superadmin/payments/{id}', 'admin.payment-review')->whereNumber('id')->name('superadmin.payments.review');
   Route::view('/superadmin/requests', 'admin.user-requests')->name('superadmin.requests');
   Route::view('/superadmin/requests/{id}/category', 'admin.request-category')->whereNumber('id')->name('superadmin.requests.category');
   Route::view('/superadmin/requests/{id}/refund', 'admin.request-refund')->whereNumber('id')->name('superadmin.requests.refund');
   Route::view('/superadmin/check-in', 'admin.check-in')->name('superadmin.check-in');
   Route::view('/superadmin/check-in/log', 'admin.check-in-log')->name('superadmin.check-in.log');
   Route::view('/superadmin/admins', 'superadmin.admins')->name('superadmin.admins');
   Route::view('/superadmin/admins/create', 'superadmin.admins-create')->name('superadmin.admins.create');
   Route::view('/superadmin/admins/{id}/edit', 'superadmin.admins-edit')->whereNumber('id')->name('superadmin.admins.edit');
   Route::view('/superadmin/organizers', 'superadmin.organizers')->name('superadmin.organizers');
   Route::view('/superadmin/organizers/{id}', 'superadmin.organizer-detail')->whereNumber('id')->name('superadmin.organizers.show');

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

