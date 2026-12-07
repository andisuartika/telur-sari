<?php

namespace App\Providers;

use App\Models\User;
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
        // Izin dinamis dari peran: @can('sales.create') dan middleware can:sales.create.
        Gate::before(fn (User $user, string $ability) => $user->hasPermission($ability) ?: null);
    }
}
