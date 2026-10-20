<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Security\Audit;
use App\Security\LocalDemo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;

final class RecoveryController extends Controller
{
    private function protect(Request $request, string $action): void
    {
        abort_unless(LocalDemo::enabled(), 404);
        $key = 'recovery:'.$action.':'.hash('sha256', (string) $request->ip());
        abort_if(RateLimiter::tooManyAttempts($key, 5), 429);
        RateLimiter::hit($key, 60);
    }

    public function forgot(Request $request)
    {
        $this->protect($request, 'request');
        $data = $request->validate(['email' => ['required', 'email', 'max:254']]);
        $email = strtolower(trim($data['email']));
        // Unknown addresses have the same response and timebox as configured demo accounts.
        $target = array_key_exists($email, config('local_demo.accounts')) ? $email : 'unknown-demo@example.invalid';
        Cache::store('local_staff')->lock('reset-lock:'.hash('sha256', $target), 10)->block(3, function () use ($target) {
            Password::broker('local_staff')->sendResetLink(['email' => $target], function (User $user, string $token) {
                $url = rtrim(config('app.url'), '/').'/reset-password#'.http_build_query(['token' => $token, 'email' => $user->email]);
                // Simulated email inbox: encrypted Redis, no public HTTP mailbox or log transport.
                Cache::store('local_staff')->put('demo-mail:'.hash('sha256', $user->email), Crypt::encryptString(json_encode([
                    'to' => $user->email, 'url' => $url, 'expires_at' => now()->addMinutes(15)->toIso8601String(),
                ], JSON_THROW_ON_ERROR)), 900);
            });
        });
        Audit::record('reset_requested');

        return response()->json(['message' => 'Jika email staf terdaftar, tautan reset telah dikirim.'], 202)->header('Cache-Control', 'no-store');
    }

    public function reset(Request $request)
    {
        $this->protect($request, 'reset');
        $data = $request->validate([
            'email' => ['required', 'email', 'max:254'],
            'token' => ['required', 'string', 'regex:/^[a-f0-9]{64}$/'],
            'password' => ['required', 'string', 'min:12', 'max:128', 'confirmed'],
        ]);
        $data['email'] = strtolower(trim($data['email']));
        abort_unless(array_key_exists($data['email'], config('local_demo.accounts')), 422);
        $status = Cache::store('local_staff')->lock('reset-lock:'.hash('sha256', $data['email']), 10)->block(3, function () use ($data) {
            return Password::broker('local_staff')->reset($data, function (User $user, string $password) {
                DB::transaction(function () use ($user, $password) {
                    Audit::record('password_reset', $user->id);
                    $user->password = $password;
                    $user->save();
                });
                Cache::store('local_staff')->forget('demo-mail:'.hash('sha256', $user->email));
            });
        });
        abort_unless($status === Password::PASSWORD_RESET, 422);
        if ($request->user()) {
            Auth::guard('web')->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Kata sandi berhasil diperbarui. Silakan masuk kembali.'])->header('Cache-Control', 'no-store');
    }
}
