<?php

namespace App\Security;

use App\Models\User;

final class LocalDemo
{
    public static function enabled(): bool
    {
        return config('local_demo.enabled') && app()->environment('local')
            && config('database.default') === 'pgsql'
            && ! config('database.connections.pgsql.url')
            && config('database.connections.pgsql.host') === 'postgres'
            && preg_match('/^(sitara_dev|sitara_p3_[a-f0-9]{12})$/', config('database.connections.pgsql.database'));
    }

    public static function workspace(?User $user): ?string
    {
        return self::enabled() && $user ? config('local_demo.accounts')[$user->email] ?? null : null;
    }
}
