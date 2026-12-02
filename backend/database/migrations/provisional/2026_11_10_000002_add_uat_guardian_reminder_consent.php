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
            throw new RuntimeException('Reminder consent UAT migration requires an opted-in local/test PostgreSQL *_provisional database.');
        }
    }

    public function up(): void
    {
        $this->assertDisposable();
        Schema::table('uat_patient_guardians', function (Blueprint $table): void {
            $table->string('reminder_consent', 24)->default('unknown');
            $table->timestampTz('reminder_consent_updated_at')->nullable();
        });
        Schema::table('uat_reminder_simulations', function (Blueprint $table): void {
            $table->foreignId('simulated_by')->nullable()->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        $this->assertDisposable();
        Schema::table('uat_reminder_simulations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('simulated_by');
        });
        Schema::table('uat_patient_guardians', function (Blueprint $table): void {
            $table->dropColumn(['reminder_consent', 'reminder_consent_updated_at']);
        });
    }
};
