<?php

namespace App\Security;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class Audit
{
    public static function record(string $event, ?int $actor = null, ?int $entityId = null): void
    {
        $record = ['event' => $event, 'actor_id' => $actor, 'created_at' => now()];
        if ($entityId !== null && Schema::hasColumn('security_audit_events', 'entity_id')) {
            $record['entity_id'] = $entityId;
        }
        DB::table('security_audit_events')->insert($record);
    }
}
