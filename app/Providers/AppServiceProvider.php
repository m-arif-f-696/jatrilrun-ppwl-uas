<?php

namespace App\Providers;

use App\Services\Notification\FirebasePushSender;
use App\Services\Notification\PushSender;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
     * Definisikan rate limiter untuk melindungi API dari abuse/DDoS.
     */
    protected function configureRateLimiting(): void
    {
        $identifier = fn (Request $request): string => $request->user()?->getAuthIdentifier()
            ? 'user:'.$request->user()->getAuthIdentifier()
            : 'ip:'.$request->ip();

        // Limiter global untuk seluruh endpoint API
        // Limiter global (dipasang sebagai middleware global agar request tak terautentikasi pun terhitung).
        RateLimiter::for('api', fn (Request $request) => $request->is('api/*')
            ? Limit::perMinute((int) config('rate-limit.api', 120))->by('api-ip:'.$request->ip())
            : Limit::perMinute((int) config('rate-limit.web', 300))->by('web-ip:'.$request->ip()));

        // Login: dibatasi per kombinasi email+IP dan per IP
        RateLimiter::for('auth-login', fn (Request $request) => [
            Limit::perMinute((int) config('rate-limit.login', 5))
                ->by('login:'.Str::lower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute((int) config('rate-limit.login_ip', 20))->by('login-ip:'.$request->ip()),
        ]);

        // Signup, forgot/reset password, dan endpoint sensitif lain (kirim email)
        RateLimiter::for('auth-sensitive', fn (Request $request) => [
            Limit::perMinute((int) config('rate-limit.sensitive', 5))->by('sensitive:'.$request->ip()),
            Limit::perHour((int) config('rate-limit.sensitive_hourly', 30))->by('sensitive-h:'.$request->ip()),
        ]);

        // Upload file
        RateLimiter::for('uploads', fn (Request $request) => Limit::perMinute((int) config('rate-limit.uploads', 20))
            ->by($identifier($request)));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        Auth::resolved(function ($auth) {
            $auth->guard('web')->setRememberDuration(config('session.remember_lifetime', 20160));
        });
        // Beritahu Laravel URL web tempat user akan mereset passwordnya.
        ResetPassword::createUrlUsing(function (object $notifiable, string $token) {
            return route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ]);
        });
    }
}
