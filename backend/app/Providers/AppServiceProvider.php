<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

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
        Gate::define('security.audit.read',
            fn (User $user) => $user->hasPermission('security.audit.read'));
        // No token model/issuance: accept only the first-party session guard.
        Sanctum::getAccessTokenFromRequestUsing(fn () => null);
    }
}
