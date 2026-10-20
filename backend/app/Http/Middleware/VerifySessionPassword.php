<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class VerifySessionPassword
{
    public function handle(Request $request, Closure $next)
    {
        // Explicit web guard: Sanctum's RequestGuard is not a remember-me/session guard.
        $guard = Auth::guard('web');
        if ($request->hasSession() && ($user = $guard->user())) {
            $current = $guard->hashPasswordForCookie($user->getAuthPassword());
            $previous = $request->session()->get('password_hash_web');
            if ($previous && ! hash_equals($current, $previous)) {
                $guard->logoutCurrentDevice();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                throw new AuthenticationException;
            }
            $request->session()->put('password_hash_web', $current);
        }

        return $next($request);
    }
}
