<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // admin: full configuration access; staff: day-to-day handling of registrations and payments.
        Gate::define('admin', fn (User $user) => $user->is_active && $user->role === 'admin');
        Gate::define('staff', fn (User $user) => $user->is_active && in_array($user->role, ['admin', 'staff'], true));

        // Separate buckets per purpose; keyed by account + IP so one attacker cannot lock out everyone.
        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by('login|'.mb_strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perMinute(20)->by('login-ip|'.$r->ip()),
        ]);
        RateLimiter::for('two-factor', fn (Request $r) => Limit::perMinute(5)->by('2fa|'.($r->session()->get('login.two_factor.id') ?? $r->user()?->id ?? $r->ip())));
        RateLimiter::for('password-reset', fn (Request $r) => [
            Limit::perMinute(3)->by('reset|'.mb_strtolower((string) $r->input('email')).'|'.$r->ip()),
            Limit::perHour(20)->by('reset-ip|'.$r->ip()),
        ]);
        RateLimiter::for('order-links', fn (Request $r) => [
            Limit::perMinute(3)->by('links|'.$r->ip()),
            Limit::perHour(5)->by('links-mail|'.mb_strtolower((string) $r->input('email'))),
        ]);

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
