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
            throw new RuntimeException('Provisional clinical amendment schema is restricted to opted-in local/test *_provisional databases.');
        }
    }

    public function up(): void
    {
        $this->assertDisposable();
        Schema::table('clinical_document_versions', function (Blueprint $table): void {
            $table->unsignedInteger('amends_version')->nullable();
        });
        DB::statement('ALTER TABLE clinical_document_versions ADD CONSTRAINT clinical_version_amends_prior_check CHECK (amends_version IS NULL OR amends_version < version_number)');
    }

    public function down(): void
    {
        $this->assertDisposable();
        if (DB::table('clinical_document_versions')->whereNotNull('amends_version')->exists()) {
            throw new RuntimeException('Refusing to remove amendment lineage while provisional amendment history exists.');
        }
        DB::statement('ALTER TABLE clinical_document_versions DROP CONSTRAINT IF EXISTS clinical_version_amends_prior_check');
        Schema::table('clinical_document_versions', function (Blueprint $table): void {
            $table->dropColumn('amends_version');
        });
    }
};
