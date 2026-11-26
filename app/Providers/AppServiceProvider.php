<?php

namespace App\Providers;

use App\Services\Auth\FirebaseTokenVerifier;
use App\Services\Auth\GoogleFirebaseTokenVerifier;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            FirebaseTokenVerifier::class,
            fn () => new GoogleFirebaseTokenVerifier(config('services.firebase.project_id')),
        );
    }

    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    /**
     * Límites contra abuso: envío de correos (spam) y adivinar contraseñas o códigos.
     * Cada límite responde 429 con la cabecera Retry-After.
     */
    private function configureRateLimiting(): void
    {
        $email = fn (Request $request) => mb_strtolower(trim((string) $request->input('email')));

        RateLimiter::for('email-code-send', fn (Request $request) => [
            Limit::perMinute(1)->by('send-min:'.$email($request)),
            Limit::perHour(5)->by('send-hour:'.$email($request)),
            Limit::perHour(20)->by('send-ip:'.$request->ip()),
        ]);

        RateLimiter::for('email-code-verify', fn (Request $request) => [
            Limit::perMinute(10)->by('verify:'.$email($request).'|'.$request->ip()),
        ]);

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.$email($request).'|'.$request->ip()),
            Limit::perMinute(30)->by('login-ip:'.$request->ip()),
        ]);
    }
}
