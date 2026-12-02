<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
            throw new RuntimeException('UAT settings migration requires an opted-in local/test PostgreSQL *_provisional database.');
        }
    }

    public function up(): void
    {
        $this->assertDisposable();
        Schema::create('uat_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('setting_key', 80)->unique();
            $table->jsonb('setting_value');
            $table->foreignId('updated_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
        });
        Schema::create('uat_registration_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('registration_id')->unique()->constrained('patient_registrations')->restrictOnDelete();
            $table->string('service_requested', 160)->nullable();
            $table->text('request_summary')->nullable();
            $table->string('reminder_consent', 24)->default('unknown');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        $this->assertDisposable();
        Schema::dropIfExists('uat_registration_details');
        Schema::dropIfExists('uat_settings');
    }
};
