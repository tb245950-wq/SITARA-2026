<?php

use App\Foundation\Admin\TechnicalAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('preferred_name', 255)->nullable();
            $table->string('nationality', 255)->nullable();
        });
        Schema::table('patient_registrations', function (Blueprint $table) {
            $table->string('form_code', 10)->nullable();
            $table->jsonb('form_answers')->default(DB::raw("'{}'::jsonb"));
            $table->char('request_hash', 64)->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->restrictOnDelete()->restrictOnUpdate();
        });
        DB::statement("ALTER TABLE patient_registrations ADD CONSTRAINT patient_registrations_form_code_check CHECK (form_code IS NULL OR form_code IN ('FORM-001', 'FORM-002'))");
        DB::statement('ALTER TABLE patient_registrations DROP CONSTRAINT patient_registrations_identity_keys_check');
        DB::statement("ALTER TABLE patient_registrations ADD CONSTRAINT patient_registrations_identity_keys_check CHECK (jsonb_typeof(identity_data) = 'object' AND identity_data - ARRAY['patient_name','preferred_name','birth_place_date','sex','religion','nationality','education','occupation','address','phone','marital_status']::text[] = '{}'::jsonb)");

        Schema::create('registration_intake_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete()->restrictOnUpdate();
            $table->foreignId('registration_id')->constrained('patient_registrations')->restrictOnDelete()->restrictOnUpdate();
            $table->string('event_type', 40);
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['registration_id', 'created_at']);
        });
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION sitara_reject_registration_intake_event_mutation() RETURNS trigger AS $$
            BEGIN RAISE EXCEPTION 'registration_intake_events is append-only' USING ERRCODE = '55000'; END;
            $$ LANGUAGE plpgsql;
            CREATE TRIGGER registration_intake_events_immutable
            BEFORE UPDATE OR DELETE ON registration_intake_events
            FOR EACH ROW EXECUTE FUNCTION sitara_reject_registration_intake_event_mutation();
            SQL);

        DB::table('technical_roles')->updateOrInsert(['code' => 'admin_klinik'], [
            'label' => 'Admin Klinik',
            'permissions' => json_encode(TechnicalAccess::REGISTRATION_PERMISSIONS, JSON_THROW_ON_ERROR),
        ]);
    }

    public function down(): void
    {
        if (DB::table('registration_intake_events')->exists() || DB::table('patient_registrations')->whereNotNull('form_code')->exists()
            || DB::table('patient_registrations')->whereRaw("jsonb_exists(identity_data, 'preferred_name') OR jsonb_exists(identity_data, 'nationality')")->exists()
            || DB::table('patients')->whereNotNull('preferred_name')->orWhereNotNull('nationality')->exists()) {
            throw new RuntimeException('Refusing to roll back patient intake and registration audit data.');
        }
        DB::unprepared('DROP TRIGGER IF EXISTS registration_intake_events_immutable ON registration_intake_events');
        DB::unprepared('DROP FUNCTION IF EXISTS sitara_reject_registration_intake_event_mutation()');
        Schema::dropIfExists('registration_intake_events');
        DB::statement('ALTER TABLE patient_registrations DROP CONSTRAINT patient_registrations_form_code_check');
        DB::statement('ALTER TABLE patient_registrations DROP CONSTRAINT patient_registrations_identity_keys_check');
        DB::statement("ALTER TABLE patient_registrations ADD CONSTRAINT patient_registrations_identity_keys_check CHECK (jsonb_typeof(identity_data) = 'object' AND identity_data - ARRAY['patient_name','birth_place_date','sex','religion','education','occupation','address','phone','marital_status']::text[] = '{}'::jsonb)");
        Schema::table('patient_registrations', function (Blueprint $table) {
            $table->dropForeign(['created_by_user_id']);
            $table->dropForeign(['updated_by_user_id']);
            $table->dropColumn(['form_code', 'form_answers', 'request_hash', 'created_by_user_id', 'updated_by_user_id']);
        });
        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['preferred_name', 'nationality']);
        });
        DB::table('technical_roles')->updateOrInsert(['code' => 'admin_klinik'], [
            'label' => 'Admin Klinik',
            'permissions' => json_encode(['patients.registration.confirm'], JSON_THROW_ON_ERROR),
        ]);
    }
};
