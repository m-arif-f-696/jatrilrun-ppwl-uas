<?php

use App\Http\Middleware\EnsureProfileIsCompleted;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ErrorHandlerMiddleware;
use App\Http\Middleware\RedirectIfProfileCompleted;
use App\Http\Middleware\web\RedirectIfAuthenticated;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;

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
        $schedule->command('app:clean-temp-uploads')
            ->daily()
            ->withoutOverlapping()
            ->onOneServer();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        // stateful middleware untuk request API dari domain frontend
        $middleware->statefulApi();
        // Railway berada di belakang reverse proxy: percaya X-Forwarded-* agar IP klien benar untuk rate limiter
        $middleware->trustProxies(at: '*');
        // Limiter global dipasang sebagai middleware global (setelah TrustProxies) supaya berjalan
        // sebelum auth:sanctum; kalau lewat group 'api', request 401 tidak ikut terhitung.
        $middleware->append(ThrottleRequests::class.':api');
        $middleware->alias([
            'error.handler' => ErrorHandlerMiddleware::class,
            'guest.redirect' => RedirectIfAuthenticated::class,
            'profile.completed' => EnsureProfileIsCompleted::class,
            'profile.incomplete' => RedirectIfProfileCompleted::class,
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
