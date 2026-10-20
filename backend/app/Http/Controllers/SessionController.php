<?php

namespace App\Http\Controllers;

use App\Security\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

final class SessionController extends Controller
{
    public function login(Request $request)
    {
        // IP-only bucket also limits identifier spraying; no raw identifier in cache keys.
        $key = 'login:'.hash('sha256', (string) $request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            Audit::record('login_failed');

            return response()->json(['error' => ['status' => 429, 'message' => 'Too Many Requests']], 429)
                ->header('Retry-After', RateLimiter::availableIn($key));
        }
        RateLimiter::hit($key, 60);
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:1024'],
        ]);
        if ($validator->fails()) {
            Audit::record('login_failed');
            abort(422);
        }
        $credentials = $validator->validated();
        $credentials['email'] = strtolower(trim($credentials['email']));
        if (! Auth::guard('web')->attempt($credentials, false)) {
            Audit::record('login_failed');

            return response()->json(['error' => ['status' => 422, 'message' => 'Unprocessable Content']], 422);
        }
        try {
            Audit::record('login_success', Auth::id());
        } catch (\Throwable $error) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw $error;
        }
        $request->session()->regenerate();

        return $this->current($request);
    }

    public function current(Request $request)
    {
        return response()->json(['user' => ['id' => $request->user()->id, 'email' => $request->user()->email]])
            ->header('Cache-Control', 'no-store');
    }

    public function logout(Request $request)
    {
        Audit::record('logout', $request->user()->id);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
