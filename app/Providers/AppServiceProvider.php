<?php

namespace App\Providers;

use App\Services\Notification\FirebasePushSender;
use App\Services\Notification\PushSender;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PushSender::class, FirebasePushSender::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::resolved(function ($auth) {
            $auth->guard('web')->setRememberDuration(config('session.remember_lifetime', 20160));
        });
        // Beritahu Laravel URL Frontend tempat user akan mereset passwordnya
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return config('app.frontend_url').'/reset-password?token='.$token.'&email='.$notifiable->getEmailForPasswordReset();
        });
    }
}
