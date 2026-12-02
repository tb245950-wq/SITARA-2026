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
        if (! app()->environment(['testing', 'local']) || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false) || ! str_ends_with($database, '_provisional')) {
            throw new RuntimeException('Provisional domain schema requires APP_ENV=testing/local, SITARA_PROVISIONAL_DOMAIN_SCHEMA=true, and a database name ending in _provisional.');
        }
    }

    public function up(): void
    {
        $this->assertDisposable();

        Schema::create('practitioner_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->string('display_name', 160);
            $table->string('profession_code', 48);
            $table->string('credential_reference', 160)->nullable();
            $table->string('verification_status', 24)->default('unverified');
            $table->timestampTz('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->boolean('operational_enabled')->default(false);
            $table->timestampsTz();
            $table->index(['profession_code', 'verification_status', 'operational_enabled'], 'practitioner_eligibility_idx');
        });

        Schema::create('patient_service_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('service_catalog')->restrictOnDelete();
            $table->string('status', 24)->default('proposed');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['patient_id', 'status', 'effective_from', 'effective_to'], 'patient_enrollment_scope_idx');
        });
        DB::statement("CREATE UNIQUE INDEX patient_service_one_active_unique ON patient_service_enrollments (patient_id, service_id) WHERE status = 'active'");

        Schema::create('patient_practitioner_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('practitioner_profile_id')->constrained('practitioner_profiles')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('service_catalog')->restrictOnDelete();
            $table->string('status', 24)->default('proposed');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('revoked_at')->nullable();
            $table->string('revocation_reason', 500)->nullable();
            $table->timestampsTz();
            $table->index(['patient_id', 'practitioner_profile_id', 'status'], 'assignment_object_scope_idx');
            $table->index(['service_id', 'effective_from', 'effective_to'], 'assignment_service_dates_idx');
        });

        Schema::create('patient_service_enrollment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('patient_service_enrollments')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type', 32);
            $table->string('previous_status', 24)->nullable();
            $table->string('new_status', 24);
            $table->text('reason')->nullable();
            $table->timestampTz('occurred_at');
            $table->timestampsTz();
            $table->index(['enrollment_id', 'occurred_at'], 'enrollment_event_time_idx');
        });

        Schema::create('patient_assignment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assignment_id')->constrained('patient_practitioner_assignments')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type', 32);
            $table->string('previous_status', 24)->nullable();
            $table->string('new_status', 24);
            $table->text('reason')->nullable();
            $table->timestampTz('occurred_at');
            $table->timestampsTz();
            $table->index(['assignment_id', 'occurred_at'], 'assignment_event_time_idx');
        });

        Schema::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('service_catalog')->restrictOnDelete();
            $table->foreignId('practitioner_profile_id')->constrained('practitioner_profiles')->restrictOnDelete();
            $table->foreignId('assignment_id')->constrained('patient_practitioner_assignments')->restrictOnDelete();
            $table->timestampTz('starts_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('buffer_minutes')->default(0);
            $table->string('status', 24)->default('scheduled');
            $table->text('administrative_note')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('rescheduled_from_id')->nullable()->constrained('appointments')->restrictOnDelete();
            $table->timestampTz('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('cancellation_reason', 500)->nullable();
            $table->timestampsTz();
            $table->index(['practitioner_profile_id', 'starts_at', 'status'], 'appointment_practitioner_time_idx');
            $table->index(['patient_id', 'starts_at', 'status'], 'appointment_patient_time_idx');
            $table->index(['service_id', 'starts_at'], 'appointment_service_time_idx');
        });

        Schema::create('appointment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_id')->constrained('appointments')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type', 32);
            $table->string('previous_status', 24)->nullable();
            $table->string('new_status', 24);
            $table->text('reason')->nullable();
            $table->timestampTz('occurred_at');
            $table->timestampsTz();
            $table->index(['appointment_id', 'occurred_at'], 'appointment_event_time_idx');
        });

        Schema::create('appointment_attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained('appointments')->restrictOnDelete();
            $table->string('status', 24);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('recorded_at');
            $table->text('correction_reason')->nullable();
            $table->timestampsTz();
        });

        Schema::create('administrative_session_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->restrictOnDelete();
            $table->foreignId('service_id')->constrained('service_catalog')->restrictOnDelete();
            $table->foreignId('practitioner_profile_id')->constrained('practitioner_profiles')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type', 48);
            $table->string('result', 24);
            $table->timestampTz('occurred_at');
            $table->jsonb('metadata')->default('{}');
            $table->timestampsTz();
            $table->index(['patient_id', 'occurred_at'], 'admin_history_patient_time_idx');
        });

        Schema::create('appointment_attendance_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_id')->constrained('appointments')->restrictOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained('appointment_attendance')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type', 32);
            $table->string('previous_status', 24)->nullable();
            $table->string('new_status', 24);
            $table->text('reason')->nullable();
            $table->timestampTz('occurred_at');
            $table->timestampsTz();
            $table->index(['appointment_id', 'occurred_at'], 'attendance_event_appointment_time_idx');
        });

        Schema::create('patient_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->string('scope_code', 64);
            $table->string('status', 24);
            $table->string('evidence_reference', 200)->nullable();
            $table->timestampTz('effective_at')->nullable();
            $table->timestampTz('withdrawn_at')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();
            $table->index(['patient_id', 'scope_code', 'status'], 'patient_consent_scope_idx');
        });

        Schema::create('clinical_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->restrictOnDelete();
            $table->foreignId('practitioner_profile_id')->constrained('practitioner_profiles')->restrictOnDelete();
            $table->foreignId('template_version_id')->constrained('template_versions')->restrictOnDelete();
            $table->foreignId('consent_id')->nullable()->constrained('patient_consents')->restrictOnDelete();
            $table->string('document_kind', 48);
            $table->string('status', 24)->default('draft');
            $table->unsignedInteger('current_version')->default(1);
            $table->timestampsTz();
            $table->index(['patient_id', 'document_kind', 'status'], 'clinical_document_patient_idx');
        });

        Schema::create('clinical_document_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinical_document_id')->constrained('clinical_documents')->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->foreignId('author_profile_id')->constrained('practitioner_profiles')->restrictOnDelete();
            $table->jsonb('content');
            $table->char('content_sha256', 64);
            $table->string('lifecycle_state', 24)->default('draft');
            $table->timestampTz('signed_at')->nullable();
            $table->foreignId('signed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('amendment_reason', 500)->nullable();
            $table->timestampsTz();
            $table->unique(['clinical_document_id', 'version_number'], 'clinical_document_version_unique');
            $table->index(['author_profile_id', 'lifecycle_state'], 'clinical_version_author_state_idx');
        });

        Schema::create('clinical_document_audit_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('clinical_document_id')->constrained('clinical_documents')->restrictOnDelete();
            $table->foreignId('clinical_document_version_id')->nullable()->constrained('clinical_document_versions')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type', 48);
            $table->string('result', 24);
            $table->string('reason', 500)->nullable();
            $table->timestampTz('occurred_at');
            $table->string('retention_class', 48)->default('provisional_unset');
            $table->timestampsTz();
            $table->index(['clinical_document_id', 'occurred_at'], 'clinical_audit_document_time_idx');
        });

        DB::unprepared(<<<'SQL'
            CREATE FUNCTION sitara_reject_provisional_update_delete() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Provisional audit and version records are append-only';
            END;
            $$ LANGUAGE plpgsql;
            CREATE TRIGGER clinical_versions_append_only BEFORE UPDATE OR DELETE ON clinical_document_versions
                FOR EACH ROW EXECUTE FUNCTION sitara_reject_provisional_update_delete();
            CREATE TRIGGER clinical_audit_append_only BEFORE UPDATE OR DELETE ON clinical_document_audit_events
                FOR EACH ROW EXECUTE FUNCTION sitara_reject_provisional_update_delete();
            CREATE TRIGGER administrative_history_append_only BEFORE UPDATE OR DELETE ON administrative_session_history
                FOR EACH ROW EXECUTE FUNCTION sitara_reject_provisional_update_delete();
            CREATE TRIGGER enrollment_events_append_only BEFORE UPDATE OR DELETE ON patient_service_enrollment_events
                FOR EACH ROW EXECUTE FUNCTION sitara_reject_provisional_update_delete();
            CREATE TRIGGER assignment_events_append_only BEFORE UPDATE OR DELETE ON patient_assignment_events
                FOR EACH ROW EXECUTE FUNCTION sitara_reject_provisional_update_delete();
            CREATE TRIGGER appointment_events_append_only BEFORE UPDATE OR DELETE ON appointment_events
                FOR EACH ROW EXECUTE FUNCTION sitara_reject_provisional_update_delete();
            CREATE TRIGGER attendance_events_append_only BEFORE UPDATE OR DELETE ON appointment_attendance_events
                FOR EACH ROW EXECUTE FUNCTION sitara_reject_provisional_update_delete();
        SQL);
    }

    public function down(): void
    {
        $this->assertDisposable();
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS clinical_versions_append_only ON clinical_document_versions;
            DROP TRIGGER IF EXISTS clinical_audit_append_only ON clinical_document_audit_events;
            DROP TRIGGER IF EXISTS administrative_history_append_only ON administrative_session_history;
            DROP TRIGGER IF EXISTS attendance_events_append_only ON appointment_attendance_events;
            DROP TRIGGER IF EXISTS appointment_events_append_only ON appointment_events;
            DROP TRIGGER IF EXISTS assignment_events_append_only ON patient_assignment_events;
            DROP TRIGGER IF EXISTS enrollment_events_append_only ON patient_service_enrollment_events;
            DROP FUNCTION IF EXISTS sitara_reject_provisional_update_delete();
        SQL);
        DB::statement('DROP INDEX IF EXISTS patient_service_one_active_unique');
        foreach ([
            'clinical_document_audit_events', 'clinical_document_versions', 'clinical_documents', 'patient_consents',
            'administrative_session_history', 'appointment_attendance_events', 'appointment_attendance', 'appointment_events', 'appointments',
            'patient_assignment_events', 'patient_practitioner_assignments', 'patient_service_enrollment_events', 'patient_service_enrollments', 'practitioner_profiles',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
