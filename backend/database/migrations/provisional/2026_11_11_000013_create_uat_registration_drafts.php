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
            throw new RuntimeException('UAT registration drafts are restricted to opted-in local/test *_provisional databases.');
        }
    }

    public function up(): void
    {
        $this->assertDisposable();
        Schema::create('uat_registration_drafts', function (Blueprint $table): void {
            $table->id();
            $table->char('token_hash', 64)->unique();
            $table->string('form_code', 16);
            $table->jsonb('answers');
            $table->string('service_requested', 160)->nullable();
            $table->boolean('reminder_consent')->default(false);
            $table->string('request_summary', 1000)->nullable();
            $table->timestampTz('expires_at')->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        $this->assertDisposable();
        Schema::dropIfExists('uat_registration_drafts');
    }
};
