<?php

namespace App\Providers;

use App\Support\Permissions;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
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
        // Remember when people last signed in (shown on the users page).
        Event::listen(Login::class, fn (Login $e) => $e->user->forceFill(['last_login_at' => now()])->saveQuietly());

        // Permission names (e.g. "stock.move") resolve through the role matrix.
        Gate::before(function ($user, string $ability) {
            return in_array($ability, Permissions::ALL, true) ? $user->hasPermission($ability) : null;
        });
    }
}
