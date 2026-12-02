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
        if (! app()->environment(['testing', 'local'])
            || config("database.connections.{$connection}.driver") !== 'pgsql'
            || ! (bool) config('provisional_operations.uat.enabled')
            || ! (bool) config('provisional_operations.uat.synthetic_only')
            || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)
            || ! str_ends_with($database, '_provisional')) {
            throw new RuntimeException('Exploratory UAT tables require an explicitly enabled local/test PostgreSQL *_provisional database.');
        }
    }

    public function up(): void
    {
        $this->assertDisposable();

        Schema::create('uat_patient_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->unique()->constrained('patients')->restrictOnDelete();
            $table->string('demo_code', 32)->unique();
            $table->string('full_name', 160);
            $table->date('date_of_birth')->nullable();
            $table->string('sex', 24)->nullable();
            $table->string('contact_phone', 32)->nullable();
            $table->timestampsTz();
        });

        Schema::create('uat_patient_guardians', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('full_name', 160);
            $table->string('relationship_code', 40);
            $table->string('contact_phone', 32);
            $table->boolean('is_primary')->default(false);
            $table->timestampsTz();
            $table->index(['patient_id', 'is_primary'], 'uat_guardian_patient_primary_idx');
        });

        Schema::create('uat_practitioner_services', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('practitioner_profile_id')->constrained('practitioner_profiles')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('service_catalog')->restrictOnDelete();
            $table->string('qualification_label', 120);
            $table->string('evidence_reference', 160)->default('SYNTHETIC-UAT-ONLY');
            $table->string('status', 24)->default('active');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->unique(['practitioner_profile_id', 'service_id'], 'uat_practitioner_service_unique');
        });

        Schema::create('uat_practitioner_availability', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('practitioner_profile_id')->constrained('practitioner_profiles')->restrictOnDelete();
            $table->unsignedSmallInteger('weekday');
            $table->unsignedSmallInteger('start_minute');
            $table->unsignedSmallInteger('end_minute');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['practitioner_profile_id', 'weekday', 'is_active'], 'uat_practitioner_availability_idx');
        });

        Schema::create('uat_therapy_packages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('service_catalog')->restrictOnDelete();
            $table->string('package_code', 48)->unique();
            $table->unsignedSmallInteger('sessions_allocated');
            $table->date('effective_from');
            $table->date('expires_on')->nullable();
            $table->string('status', 24)->default('active');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['patient_id', 'status'], 'uat_package_patient_status_idx');
        });

        Schema::create('uat_package_ledger_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('package_id')->constrained('uat_therapy_packages')->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->restrictOnDelete();
            $table->string('event_type', 24);
            $table->smallInteger('session_delta');
            $table->string('reason', 500);
            $table->string('idempotency_key', 100)->unique();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->timestampTz('occurred_at');
            $table->timestampsTz();
            $table->index(['package_id', 'occurred_at'], 'uat_package_ledger_time_idx');
        });

        Schema::create('uat_invoices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('service_catalog')->restrictOnDelete();
            $table->string('invoice_code', 48)->unique();
            $table->unsignedBigInteger('total_amount_minor');
            $table->string('currency', 3)->default('IDR');
            $table->string('status', 24)->default('open');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['patient_id', 'status'], 'uat_invoice_patient_status_idx');
        });

        Schema::create('uat_payment_simulations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('invoice_id')->constrained('uat_invoices')->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->string('method_code', 32);
            $table->string('status', 24)->default('pending_verification');
            $table->string('simulation_reference', 64)->unique();
            $table->foreignId('entered_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('verified_at')->nullable();
            $table->string('decision_reason', 500)->nullable();
            $table->timestampsTz();
            $table->index(['invoice_id', 'status'], 'uat_payment_invoice_status_idx');
        });

        Schema::create('uat_reminder_simulations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_id')->constrained('appointments')->restrictOnDelete();
            $table->string('recipient_label', 160);
            $table->string('recipient_phone', 32);
            $table->string('consent_state', 24);
            $table->string('template_code', 48);
            $table->text('message_preview');
            $table->string('status', 24)->default('queued');
            $table->string('simulation_result', 24)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('simulated_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'created_at'], 'uat_reminder_status_time_idx');
        });

        Schema::create('uat_import_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('batch_code', 48)->unique();
            $table->string('source_filename', 180);
            $table->string('status', 24)->default('dry_run');
            $table->jsonb('column_mapping')->default('{}');
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedInteger('valid_count')->default(0);
            $table->unsignedInteger('invalid_count')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('committed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('committed_at')->nullable();
            $table->timestampTz('reverted_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('uat_import_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('batch_id')->constrained('uat_import_batches')->restrictOnDelete();
            $table->unsignedInteger('row_number');
            $table->jsonb('synthetic_payload');
            $table->jsonb('validation_errors')->default('[]');
            $table->string('status', 24)->default('valid');
            $table->foreignId('patient_id')->nullable()->constrained('patients')->restrictOnDelete();
            $table->timestampsTz();
            $table->unique(['batch_id', 'row_number'], 'uat_import_batch_row_unique');
        });
    }

    public function down(): void
    {
        $this->assertDisposable();
        Schema::dropIfExists('uat_import_rows');
        Schema::dropIfExists('uat_import_batches');
        Schema::dropIfExists('uat_reminder_simulations');
        Schema::dropIfExists('uat_payment_simulations');
        Schema::dropIfExists('uat_invoices');
        Schema::dropIfExists('uat_package_ledger_events');
        Schema::dropIfExists('uat_therapy_packages');
        Schema::dropIfExists('uat_practitioner_availability');
        Schema::dropIfExists('uat_practitioner_services');
        Schema::dropIfExists('uat_patient_guardians');
        Schema::dropIfExists('uat_patient_profiles');
    }
};
