<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::command('security:prune-audit', function () {
    $count = DB::table('security_audit_events')->where('created_at', '<', now()->subDays(90))->delete();
    $this->info("Pruned {$count} expired events (draft 90-day retention).");
})->purpose('Explicit audit retention maintenance; draft 90-day policy, not scheduled');

// Foundation has no scheduled jobs or domain commands.
