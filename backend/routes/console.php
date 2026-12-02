<?php

use App\Foundation\Admin\DevelopmentDatabaseIdentity;
use App\Foundation\Admin\TechnicalAccess;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('security:prune-audit', function () {
    $count = DB::table('security_audit_events')->where('created_at', '<', now()->subDays(90))->delete();
    $this->info("Pruned {$count} expired events (draft 90-day retention).");
})->purpose('Explicit audit retention maintenance; draft 90-day policy, not scheduled');

// Foundation has no scheduled jobs or domain commands.

Artisan::command('foundation:verify-development', function () {
    try {
        app(DevelopmentDatabaseIdentity::class)->verify();
    } catch (Throwable) {
        $this->error('Refused: development PostgreSQL identity could not be verified.');

        return 1;
    }
    $this->info('Development PostgreSQL identity verified; no data changed.');

    return 0;
})->purpose('Read-only verification of the pinned development PostgreSQL identity');

Artisan::command('foundation:grant-system-admin {email}', function () {
    try {
        app(DevelopmentDatabaseIdentity::class)->verify();
        DB::transaction(function () {
            app(DevelopmentDatabaseIdentity::class)->verify();
            DB::table('technical_roles')->where('code', 'system-administrator')->lockForUpdate()->firstOrFail();
            $user = DB::table('users')->where('email', strtolower(trim($this->argument('email'))))->where('is_active', true)->firstOrFail();
            DB::table('technical_user_roles')->insertOrIgnore(['user_id' => $user->id, 'role_code' => 'system-administrator']);
            TechnicalAccess::audit(null, 'role.bootstrap', 'user', $user->id, ['role' => 'system-administrator', 'source' => 'local-cli']);
        });
    } catch (Throwable) {
        $this->error('Refused: verified development identity and active existing account are required; no change committed.');

        return 1;
    }
    $this->info('Technical System Administrator assignment recorded.');

    return 0;
})->purpose('Explicit bootstrap for a verified development PostgreSQL cluster only; no clinical permissions');
