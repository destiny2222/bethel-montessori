<?php

namespace App\Providers;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        Gate::define('viewApiDocs', function (?Authenticatable $user = null): bool {
            $admin = Auth::guard('admin')->user();

            return $admin instanceof Admin && $admin->isSuperAdmin();
        });

        ResetPassword::createUrlUsing(function (User $user, string $token): string {
            return rtrim((string) config('app.frontend_url'), '/').'/reset-password?'.http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });

        // Password reset requests: 5 per minute per email/IP
        RateLimiter::for('password-reset', function (Request $request) {
            return Limit::perMinute(5)
                ->by('password-reset:'.strtolower((string) $request->input('email', '')).'|'.$request->ip());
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
