<?php

namespace App\Foundation\Admin;

use App\Models\User;
use App\Security\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

final class ActiveInternalAccount
{
    public function handle(Request $request, Closure $next)
    {
        $guard = Auth::guard('web');
        if (! $guard->user() && ! ($request->is('api/auth/login') && $request->isMethod('POST'))) {
            return $next($request);
        }
        // Remain compatible with the existing auth schema before the additive migration.
        if (! Schema::hasColumn('users', 'is_active')) {
            return $next($request);
        }
        if (($user = $guard->user()) && ! $user->is_active) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            abort(401);
        }
        if ($request->is('api/auth/login') && $request->isMethod('POST') && is_string($request->input('email'))) {
            $inactive = User::where('email', strtolower(trim($request->input('email'))))->where('is_active', false)->exists();
            if ($inactive) {
                $key = 'login:'.hash('sha256', (string) $request->ip());
                if (RateLimiter::tooManyAttempts($key, 5)) {
                    abort(429);
                }
                RateLimiter::hit($key, 60);
                Audit::record('login_failed');
                abort(422);
            }
        }

        return $next($request);
    }
}
