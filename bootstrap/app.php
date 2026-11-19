<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ErrorHandlerMiddleware;
use App\Http\Middleware\web\RedirectIfAuthenticated;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('app:expire-transactions')
            ->everyMinute()
            ->withoutOverlapping();
        $schedule->command('notifications:send-event-reminders')
            ->dailyAt(config('notifications.event_reminder_send_time'))
            ->withoutOverlapping()
            ->onOneServer();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        // stateful middleware untuk request API dari domain frontend
        $middleware->statefulApi();
        $middleware->alias([
            'error.handler' => ErrorHandlerMiddleware::class,
            'guest.redirect' => RedirectIfAuthenticated::class,
            'role' => EnsureUserHasRole::class,
        ]);

        // Exclude route API dari verifikasi CSRF (memudahkan testing Postman)
        // Harus dihapus saat production
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
