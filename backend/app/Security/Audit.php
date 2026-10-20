<?php

namespace App\Security;

use Illuminate\Support\Facades\DB;

final class Audit
{
    public static function record(string $event, ?int $actor = null): void
    {
        DB::table('security_audit_events')->insert([
            'event' => $event, 'actor_id' => $actor, 'created_at' => now(),
        ]);
    }
}
