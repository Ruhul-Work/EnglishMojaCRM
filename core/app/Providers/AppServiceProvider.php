<?php

namespace App\Providers;

use App\Models\User;
use App\View\Composers\LayoutComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Support\Geo::class);
    }

    public function boot(): void
    {
        // Role-based permissions: every permission slug (e.g. "orders.create") is a gate ability,
        // so routes can use ->can('orders.create') and Blade can use @can.
        Gate::before(function (User $user, string $ability) {
            return $user->is_active && $user->hasPermission($ability) ? true : null;
        });

        RateLimiter::for('login', function (Request $request) {
            $key = mb_strtolower((string) $request->input('login')).'|'.$request->ip();

            return [Limit::perMinute(5)->by($key), Limit::perMinute(20)->by($request->ip())];
        });

        // Sidebar items, badges and notifications for the signed-in shell.
        View::composer('layouts.app', LayoutComposer::class);

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(600)->by($request->user()?->id ?: $request->ip()));
    }
}
