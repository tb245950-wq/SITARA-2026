<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE rm_number_sequence AS BIGINT START WITH 1 INCREMENT BY 1 NO CYCLE');
        Schema::table('patients', function (Blueprint $table) {
            foreach (['patient_name', 'birth_place_date', 'sex', 'religion', 'education', 'occupation', 'address', 'phone', 'marital_status'] as $field) {
                $table->string($field, 255)->nullable();
            }
        });
        Schema::create('patient_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('status', 32)->default('PENDING_VERIFICATION');
            $table->jsonb('identity_data');
            $table->foreignId('verified_patient_id')->nullable()->constrained('patients')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->restrictOnDelete()->restrictOnUpdate();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->foreignId('confirmed_by_user_id')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->timestampTz('confirmed_at')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'created_at']);
        });
        DB::statement("ALTER TABLE patient_registrations ADD CONSTRAINT patient_registrations_status_check CHECK (status IN ('PENDING_VERIFICATION', 'CONFIRMED', 'REJECTED'))");
        DB::statement("ALTER TABLE patient_registrations ADD CONSTRAINT patient_registrations_identity_keys_check CHECK (jsonb_typeof(identity_data) = 'object' AND identity_data - ARRAY['patient_name','birth_place_date','sex','religion','education','occupation','address','phone','marital_status']::text[] = '{}'::jsonb)");
        Schema::create('application_audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->string('event_type', 80);
            $table->foreignId('registration_id')->constrained('patient_registrations')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('rm_record_id')->constrained('rm_records')->restrictOnDelete()->restrictOnUpdate();
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['event_type', 'registration_id']);
            $table->index(['actor_id', 'created_at']);
        });
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION sitara_reject_application_audit_mutation() RETURNS trigger AS $$
            BEGIN RAISE EXCEPTION 'application_audit_events is append-only' USING ERRCODE = '55000'; END;
            $$ LANGUAGE plpgsql;
            CREATE TRIGGER application_audit_events_immutable
            BEFORE UPDATE OR DELETE ON application_audit_events
            FOR EACH ROW EXECUTE FUNCTION sitara_reject_application_audit_mutation();
            SQL);
    }

    public function down(): void
    {
        if (DB::table('patient_registrations')->exists() || DB::table('application_audit_events')->exists()
            || DB::table('rm_records')->exists()
            || DB::table('patients')->whereNotNull('patient_name')->orWhereNotNull('birth_place_date')->orWhereNotNull('sex')
                ->orWhereNotNull('religion')->orWhereNotNull('education')->orWhereNotNull('occupation')
                ->orWhereNotNull('address')->orWhereNotNull('phone')->orWhereNotNull('marital_status')->exists()) {
            throw new RuntimeException('Refusing to roll back registration, audit, identity, or RM data.');
        }
        DB::unprepared('DROP TRIGGER IF EXISTS application_audit_events_immutable ON application_audit_events');
        DB::unprepared('DROP FUNCTION IF EXISTS sitara_reject_application_audit_mutation()');
        Schema::dropIfExists('application_audit_events');
        Schema::dropIfExists('patient_registrations');
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['patient_name', 'birth_place_date', 'sex', 'religion', 'education', 'occupation', 'address', 'phone', 'marital_status']);
        });
        DB::statement('DROP SEQUENCE IF EXISTS rm_number_sequence');
    }
};
