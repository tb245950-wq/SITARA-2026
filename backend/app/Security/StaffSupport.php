<?php

namespace App\Security;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class StaffSupport
{
    public static function presence(Request $request, bool $online): void
    {
        if (LocalDemo::workspace($request->user()) !== 'admin') {
            return;
        }
        $key = 'support-presence:'.$request->user()->id;
        $session = hash_hmac('sha256', $request->session()->getId(), config('app.key'));
        Cache::store('local_staff')->lock($key.':lock', 5)->block(2, function () use ($key, $session, $request, $online) {
            $sessions = array_filter(Cache::store('local_staff')->get($key, []), fn ($entry) => $entry['until'] > now()->timestamp);
            if ($online) {
                $sessions[$session] = ['until' => now()->timestamp + 45, 'password' => hash_hmac('sha256', $request->user()->password, config('app.key'))];
            } else {
                unset($sessions[$session]);
            }
            Cache::store('local_staff')->put($key, $sessions, 60);
        });
    }

    public static function online(): bool
    {
        $emails = array_keys(array_filter(config('local_demo.accounts'), fn ($workspace) => $workspace === 'admin'));
        foreach (User::whereIn('email', $emails)->get() as $user) {
            $password = hash_hmac('sha256', $user->password, config('app.key'));
            foreach (Cache::store('local_staff')->get('support-presence:'.$user->id, []) as $entry) {
                if ($entry['until'] > now()->timestamp && hash_equals($password, $entry['password'])) {
                    return true;
                }
            }
        }

        return false;
    }
}
