<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Beritahu Laravel URL Frontend tempat user akan mereset passwordnya
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return 'http://localhost:3000/reset-password?token='.$token.'&email='.$notifiable->getEmailForPasswordReset();
        });
    }
}
