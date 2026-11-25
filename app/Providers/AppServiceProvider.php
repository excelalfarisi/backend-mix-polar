<?php

namespace App\Providers;

use App\Http\Middleware\EnsurePolarRoleModuleAccess;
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
        // Re-apply portal role checks to Livewire requests as well as initial page loads.
        \Livewire\Livewire::addPersistentMiddleware(EnsurePolarRoleModuleAccess::class);
    }
}
