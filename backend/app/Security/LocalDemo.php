<?php

namespace App\Security;

use App\Foundation\Admin\TechnicalAccess;
use App\Models\User;

final class LocalDemo
{
    public static function enabled(): bool
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        $ordinaryLocalDatabase = preg_match('/^(sitara_dev|sitara_p3_[a-f0-9]{12})$/', $database) === 1;
        $syntheticUatDatabase = (bool) config('provisional_operations.uat.enabled')
            && (bool) config('provisional_operations.uat.synthetic_only')
            && str_ends_with($database, '_provisional');

        return config('local_demo.enabled') && app()->environment('local')
            && config("database.connections.{$connection}.driver") === 'pgsql'
            && ! config("database.connections.{$connection}.url")
            && config("database.connections.{$connection}.host") === 'postgres'
            && ($ordinaryLocalDatabase || $syntheticUatDatabase);
    }

    public static function workspace(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        if (self::enabled() && ($workspace = config('local_demo.accounts')[$user->email] ?? null)) {
            return $workspace;
        }

        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        if (self::enabled() && config('provisional_operations.uat.enabled') && config('provisional_operations.uat.synthetic_only')
            && str_ends_with($database, '_provisional')) {
            $workspaces = ['admin_klinik' => 'admin', 'terapis' => 'tka', 'psikolog' => 'psychologist'];
            foreach (TechnicalAccess::roles($user) as $role) {
                if (isset($workspaces[$role])) {
                    return $workspaces[$role];
                }
            }
        }

        if (! app()->environment('staging') || ! config('local_demo.staging_role_workspaces')) {
            return null;
        }

        $workspaces = [
            'admin_klinik' => 'admin',
            'terapis' => 'tka',
            'psikolog' => 'psychologist',
        ];
        foreach (TechnicalAccess::roles($user) as $role) {
            if (isset($workspaces[$role])) {
                return $workspaces[$role];
            }
        }

        return null;
    }
}
