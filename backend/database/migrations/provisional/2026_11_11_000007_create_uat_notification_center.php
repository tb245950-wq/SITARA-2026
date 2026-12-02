<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function assertDisposable(): void
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! app()->environment(['testing', 'local']) || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)
            || ! str_ends_with($database, '_provisional')) {
            throw new RuntimeException('Provisional notification schema is restricted to opted-in local/test *_provisional databases.');
        }
    }

    public function up(): void
    {
        $this->assertDisposable();

        Schema::table('administrative_session_history', function (Blueprint $table): void {
            $table->index(['actor_id', 'occurred_at'], 'admin_history_actor_time_idx');
        });

        Schema::create('uat_notification_preferences', function (Blueprint $table): void {
            $table->foreignId('user_id')->primary()->constrained('users')->restrictOnDelete();
            $table->boolean('in_app_enabled')->default(true);
            $table->timestampsTz();
        });

        Schema::create('uat_notification_reads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('history_event_id')->constrained('administrative_session_history')->restrictOnDelete();
            $table->timestampTz('read_at');
            $table->timestampsTz();
            $table->unique(['user_id', 'history_event_id'], 'uat_notification_reads_user_event_unique');
            $table->index(['user_id', 'read_at'], 'uat_notification_reads_user_time_idx');
        });
    }

    public function down(): void
    {
        $this->assertDisposable();
        Schema::dropIfExists('uat_notification_reads');
        Schema::dropIfExists('uat_notification_preferences');
        DB::statement('DROP INDEX IF EXISTS admin_history_actor_time_idx');
    }
};
