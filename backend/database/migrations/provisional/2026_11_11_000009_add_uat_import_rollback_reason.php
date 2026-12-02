<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function assertDisposable(): void
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! app()->environment(['testing', 'local']) || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)
            || ! str_ends_with($database, '_provisional')) {
            throw new RuntimeException('Provisional import audit schema is restricted to opted-in local/test *_provisional databases.');
        }
    }

    public function up(): void
    {
        $this->assertDisposable();
        Schema::table('uat_import_batches', function (Blueprint $table): void {
            $table->string('rollback_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        $this->assertDisposable();
        Schema::table('uat_import_batches', function (Blueprint $table): void {
            $table->dropColumn('rollback_reason');
        });
    }
};
