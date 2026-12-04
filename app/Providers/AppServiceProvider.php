<?php

namespace App\Providers;

use App\Support\Permissions;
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
        // Permission names (e.g. "stock.move") resolve through the role matrix.
        Gate::before(function ($user, string $ability) {
            return in_array($ability, Permissions::ALL, true) ? $user->hasPermission($ability) : null;
        });
    }
}
