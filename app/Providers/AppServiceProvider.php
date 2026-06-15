<?php

namespace App\Providers;

use App\Models\Hotel;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Gate;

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
        Gate::define('manage-hotel', fn ($user): bool => $user->hasRole('admin', 'manager', 'receptionist'));
        Gate::define('manage-inventory', fn ($user): bool => $user->hasPermission('manage-rooms'));
        Gate::define('manage-reports', fn ($user): bool => $user->hasPermission('view-reports'));
        Gate::define('manage-staff', fn ($user): bool => $user->hasPermission('manage-staff'));
        View::composer('layouts.site', function ($view): void {
            $view->with('hotel', Hotel::query()->first());
        });
    }
}
