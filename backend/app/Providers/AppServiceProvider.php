<?php

namespace App\Providers;

use App\Models\User;
use App\Patients\ConfiguredRmNumberFormatter;
use App\Patients\MedicalRecordNumberGenerator;
use App\Patients\PostgresMedicalRecordNumberGenerator;
use App\Patients\RmNumberFormatter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(RmNumberFormatter::class, ConfiguredRmNumberFormatter::class);
        $this->app->bind(MedicalRecordNumberGenerator::class, PostgresMedicalRecordNumberGenerator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(
            $request->is('api/provisional-uat/*') ? 120 : 60,
        )->by((string) $request->ip()));
        Gate::define('security.audit.read',
            fn (User $user) => $user->hasPermission('security.audit.read'));
        // No token model/issuance: accept only the first-party session guard.
        Sanctum::getAccessTokenFromRequestUsing(fn () => null);
    }
}
