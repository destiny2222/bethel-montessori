<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        Gate::before(function ($user, string $ability): ?bool {
            if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
                return true;
            }

            return null;
        });

        // Public enrollment: 10 requests per minute per IP
        RateLimiter::for('enrollment', function (Request $request) {
            return Limit::perMinute(10)
                ->by('enrollment:'.$request->ip());
        });

        // Registration: 5 requests per minute per IP
        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)
                ->by($request->ip());
        });

        // Login: 5 attempts per minute per email/IP
        // Plus an IP-wide limit
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower($request->input('email', ''));

            return [
                Limit::perMinute(5)
                    ->by('login:'.$email.'|'.$request->ip()),

                Limit::perMinute(20)
                    ->by('login-ip:'.$request->ip()),
            ];
        });

        // OTP verification: 5 attempts per minute
        RateLimiter::for('verify-otp', function (Request $request) {
            return Limit::perMinute(5)
                ->by(
                    strtolower($request->input('email', ''))
                    .'|'.$request->ip()
                );
        });

        // Resend OTP: 3 requests every 5 minutes
        RateLimiter::for('resend-otp', function (Request $request) {
            return Limit::perMinutes(5, 3)
                ->by(
                    strtolower($request->input('email', ''))
                    .'|'.$request->ip()
                );
        });
    }
}
