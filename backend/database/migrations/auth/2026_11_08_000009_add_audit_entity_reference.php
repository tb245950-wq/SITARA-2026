<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('security_audit_events', function (Blueprint $table): void {
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->index(['event', 'entity_id', 'created_at'], 'security_audit_entity_lookup');
        });
    }

    public function down(): void
    {
        if (DB::table('security_audit_events')->whereNotNull('entity_id')->exists()) {
            throw new RuntimeException('Refusing to roll back audit entity references that have been recorded.');
        }
        Schema::table('security_audit_events', function (Blueprint $table): void {
            $table->dropIndex('security_audit_entity_lookup');
            $table->dropColumn('entity_id');
        });
    }
};
