<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function assertDisposable(): void
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        if (! app()->environment(['testing', 'local']) || config("database.connections.{$connection}.driver") !== 'pgsql'
            || ! (bool) config('provisional_operations.uat.enabled') || ! (bool) config('provisional_operations.uat.synthetic_only')
            || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false) || ! str_ends_with($database, '_provisional')) {
            throw new RuntimeException('Practitioner qualification dates require an opted-in local/test PostgreSQL *_provisional database.');
        }
    }

    public function up(): void
    {
        $this->assertDisposable();
        Schema::table('uat_practitioner_services', function (Blueprint $table): void {
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
        });
        DB::table('uat_practitioner_services')->whereNull('effective_from')->update([
            'effective_from' => DB::raw("(created_at AT TIME ZONE 'Asia/Jakarta')::date"),
        ]);
        DB::statement('ALTER TABLE uat_practitioner_services ADD CONSTRAINT uat_practitioner_qualification_window_check CHECK (effective_to IS NULL OR effective_to >= effective_from)');
        Schema::table('uat_practitioner_services', function (Blueprint $table): void {
            $table->date('effective_from')->nullable(false)->change();
            $table->index(['practitioner_profile_id', 'service_id', 'status', 'effective_from', 'effective_to'], 'uat_practitioner_qualification_window_idx');
        });
    }

    public function down(): void
    {
        $this->assertDisposable();
        DB::statement('ALTER TABLE uat_practitioner_services DROP CONSTRAINT uat_practitioner_qualification_window_check');
        Schema::table('uat_practitioner_services', function (Blueprint $table): void {
            $table->dropIndex('uat_practitioner_qualification_window_idx');
            $table->dropColumn(['effective_from', 'effective_to']);
        });
    }
};
