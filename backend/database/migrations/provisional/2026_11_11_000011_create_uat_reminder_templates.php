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
            throw new RuntimeException('Reminder template migration requires an opted-in local/test PostgreSQL *_provisional database.');
        }
    }

    public function up(): void
    {
        $this->assertDisposable();
        Schema::create('uat_reminder_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 48)->unique();
            $table->string('name', 120);
            $table->text('body');
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampsTz();
        });
        $templateId = DB::table('uat_reminder_templates')->insertGetId([
            'code' => 'UAT_APPOINTMENT_REMINDER',
            'name' => 'Pengingat janji UAT',
            'body' => 'Halo {{guardian_name}}, ini simulasi pengingat untuk {{patient_name}} pada {{appointment_date}} pukul {{appointment_time}} untuk layanan {{service_name}}. Pesan ini tidak dikirim.',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Schema::table('uat_reminder_simulations', function (Blueprint $table): void {
            $table->foreignId('template_id')->nullable()->after('appointment_id')
                ->constrained('uat_reminder_templates')->restrictOnDelete();
        });
        DB::table('uat_reminder_simulations')->where('template_code', 'UAT_APPOINTMENT_REMINDER')
            ->update(['template_id' => $templateId]);
    }

    public function down(): void
    {
        $this->assertDisposable();
        Schema::table('uat_reminder_simulations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('template_id');
        });
        Schema::dropIfExists('uat_reminder_templates');
    }
};
