<?php

namespace Tests\Feature;

use App\Clinical\ClinicalDocumentAccess;
use App\Clinical\ClinicalDraftService;
use App\Clinical\UatClinicalTemplateCatalog;
use App\ClinicalForms\FormSchemaValidator;
use App\Models\Operations\Appointment;
use App\Models\User;
use App\Operations\AdministrativeSessionHistoryRecorder;
use App\Operations\AppointmentAccess;
use App\Operations\AppointmentLifecycle;
use App\Operations\AppointmentScheduler;
use App\Operations\AttendanceRecorder;
use App\Operations\PatientServiceEnrollmentService;
use App\Operations\PractitionerAssignmentService;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class ProvisionalClinicalOperationsTest extends TestCase
{
    private int $actorId;

    private int $patientId;

    private int $serviceId;

    private int $profileId;

    private int $assignmentId;

    private int $templateVersionId;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'pgsql'
            || ! str_ends_with((string) config('database.connections.pgsql.database'), '_provisional')
            || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)) {
            $this->markTestSkipped('Requires the opted-in disposable PostgreSQL *_provisional database.');
        }
        config(['provisional_operations.availability.configured' => false, 'provisional_operations.capacity.configured' => false]);
        DB::beginTransaction();
        $actor = new User;
        $actor->forceFill(['email' => bin2hex(random_bytes(8)).'@example.invalid', 'name' => 'Synthetic practitioner', 'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        $this->actorId = $actor->id;
        DB::table('technical_user_roles')->insertOrIgnore(['user_id' => $this->actorId, 'role_code' => 'terapis']);
        $this->patientId = (int) DB::table('patients')->insertGetId([]);
        DB::table('uat_patient_profiles')->insert(['patient_id' => $this->patientId, 'demo_code' => 'DEMO-UAT-CLIN-'.bin2hex(random_bytes(3)),
            'full_name' => 'Synthetic clinical UAT patient', 'created_at' => now(), 'updated_at' => now()]);
        $this->serviceId = (int) DB::table('service_catalog')->insertGetId([
            'code' => 'SYN-UAT-CLIN-'.bin2hex(random_bytes(3)), 'name' => 'Synthetic clinical UAT service',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->profileId = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $this->actorId, 'display_name' => 'Synthetic therapist', 'profession_code' => 'OT', 'credential_reference' => 'SYNTHETIC-UAT-ONLY',
            'verification_status' => 'verified', 'verified_at' => now(), 'verified_by' => $this->actorId,
            'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('uat_practitioner_services')->insert([
            'practitioner_profile_id' => $this->profileId, 'service_id' => $this->serviceId,
            'qualification_label' => 'Synthetic clinical qualification', 'evidence_reference' => 'SYNTHETIC-UAT-ONLY',
            'status' => 'active', 'effective_from' => now()->subYear()->toDateString(), 'effective_to' => null,
            'recorded_by' => $this->actorId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (range(1, 7) as $weekday) {
            DB::table('uat_practitioner_availability')->insert([
                'practitioner_profile_id' => $this->profileId, 'weekday' => $weekday, 'start_minute' => 0,
                'end_minute' => 1440, 'effective_from' => now()->subYear()->toDateString(), 'is_active' => true,
                'recorded_by' => $this->actorId, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->assignmentId = (int) DB::table('patient_practitioner_assignments')->insertGetId([
            'patient_id' => $this->patientId, 'practitioner_profile_id' => $this->profileId, 'service_id' => $this->serviceId,
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'assigned_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('patient_service_enrollments')->insert([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'status' => 'active',
            'effective_from' => now()->subDay()->toDateString(), 'created_by' => $this->actorId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $template = DB::table('clinical_document_templates')->where('code', 'UAT-THERAPY-NOTE')->first();
        $templateId = $template?->id ?? DB::table('clinical_document_templates')->insertGetId([
            'code' => 'UAT-THERAPY-NOTE', 'name' => 'Synthetic approved therapy note', 'mapping_status' => 'confirmed',
            'approval_status' => 'approved', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $version = DB::table('template_versions')
            ->where('clinical_document_template_id', $templateId)
            ->whereIn('version', ['uat-1', 'synthetic-1'])
            ->orderByDesc('version')
            ->first();
        if (! $version) {
            $definition = json_encode(['sections' => ['Session'], 'field_order' => ['session_summary', 'next_step'],
                'field_schema' => [
                    'session_summary' => ['label' => 'Synthetic session summary', 'type' => 'clinical_notes', 'required' => true, 'max_length' => 2000],
                    'next_step' => ['label' => 'Synthetic next step', 'type' => 'clinical_notes', 'required' => false, 'max_length' => 1000],
                ]]);
            $this->templateVersionId = (int) DB::table('template_versions')->insertGetId([
                'clinical_document_template_id' => $templateId, 'version' => 'synthetic-1', 'definition' => $definition,
                'validation_schema' => '{}', 'source_reference' => 'synthetic fixture', 'source_sha256' => str_repeat('a', 64),
                'approval_status' => 'approved', 'status' => 'active', 'approved_by_user_id' => $this->actorId,
                'approved_at' => now(), 'created_at' => now(),
            ]);
        } else {
            $this->templateVersionId = (int) $version->id;
        }
    }

    protected function tearDown(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql' && DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function slot(string $at): array
    {
        return ['patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'assignment_id' => $this->assignmentId,
            'starts_at' => $at, 'duration_minutes' => 45, 'buffer_minutes' => 15];
    }

    public function test_synthetic_clinical_template_catalog_is_valid_versioned_and_idempotent(): void
    {
        $catalog = app(UatClinicalTemplateCatalog::class);
        $definitions = UatClinicalTemplateCatalog::definitions();
        $this->assertCount(6, $definitions);
        foreach ($definitions as $definition) {
            $this->assertTrue(FormSchemaValidator::isValidSchema($definition['field_schema']), $definition['code'].' schema must validate');
            $this->assertStringNotContainsString('ASRS', json_encode($definition['field_schema'], JSON_THROW_ON_ERROR));
        }

        $catalog->sync($this->actorId);
        $this->assertSame(0, $catalog->sync($this->actorId));
        foreach ($definitions as $definition) {
            $template = DB::table('clinical_document_templates')->where('code', $definition['code'])->first();
            $this->assertNotNull($template);
            $version = DB::table('template_versions')->where('clinical_document_template_id', $template->id)->where('version', 'uat-1')->first();
            $this->assertNotNull($version);
            $this->assertSame('active', $version->status);
            $storedDefinition = json_decode((string) $version->definition, true, flags: JSON_THROW_ON_ERROR);
            unset($storedDefinition['field_order']);
            DB::table('template_versions')->where('id', $version->id)->update([
                'definition' => json_encode($storedDefinition, JSON_THROW_ON_ERROR),
            ]);
        }

        $templates = $this->actingAs(User::query()->findOrFail($this->actorId), 'sanctum')
            ->getJson('/api/provisional-uat/clinical/templates')->assertOk()->json('data');
        foreach (array_filter($definitions, fn (array $definition): bool => in_array($definition['code'], [
            'UAT-THERAPY-EVALUATION', 'UAT-THERAPY-PROGRESS',
        ], true)) as $definition) {
            $template = collect($templates)->firstWhere('code', $definition['code']);
            $this->assertNotNull($template);
            $this->assertSame(array_keys($definition['field_schema']), array_column($template['field_schema'], 'name'),
                $definition['code'].' API field order must follow its server catalog even when JSONB reordered object keys');
        }
    }

    public function test_clinical_template_catalog_is_scoped_to_practitioner_profession(): void
    {
        app(UatClinicalTemplateCatalog::class)->sync($this->actorId);
        $therapist = User::query()->findOrFail($this->actorId);
        $therapyCodes = collect($this->actingAs($therapist, 'sanctum')
            ->getJson('/api/provisional-uat/clinical/templates')->assertOk()->json('data'))
            ->pluck('code')->all();
        $this->assertEqualsCanonicalizing([
            'UAT-THERAPY-NOTE', 'UAT-THERAPY-EVALUATION', 'UAT-THERAPY-PROGRESS',
        ], $therapyCodes);

        $psychologist = new User;
        $psychologist->forceFill(['email' => bin2hex(random_bytes(8)).'@example.invalid', 'name' => 'Synthetic psychologist',
            'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        DB::table('technical_user_roles')->insert(['user_id' => $psychologist->id, 'role_code' => 'psikolog']);
        DB::table('practitioner_profiles')->insert([
            'user_id' => $psychologist->id, 'display_name' => 'Synthetic psychologist', 'profession_code' => 'PSY',
            'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified', 'verified_at' => now(),
            'verified_by' => $this->actorId, 'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $psychologyCodes = collect($this->actingAs($psychologist, 'sanctum')
            ->getJson('/api/provisional-uat/clinical/templates')->assertOk()->json('data'))
            ->pluck('code')->all();
        $this->assertEqualsCanonicalizing([
            'UAT-PSYCHOLOGY-OBSERVATION', 'UAT-PSYCHOLOGY-PROGRESS', 'UAT-PSYCHOLOGY-CASE', 'UAT-PSYCHOLOGY-REFERRAL',
        ], $psychologyCodes);

        $mismatched = new User;
        $mismatched->forceFill(['email' => bin2hex(random_bytes(8)).'@example.invalid', 'name' => 'Mismatched profession role',
            'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        DB::table('technical_user_roles')->insert(['user_id' => $mismatched->id, 'role_code' => 'terapis']);
        DB::table('practitioner_profiles')->insert([
            'user_id' => $mismatched->id, 'display_name' => 'Synthetic mismatched role', 'profession_code' => 'PSY',
            'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified', 'verified_at' => now(),
            'verified_by' => $this->actorId, 'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($mismatched, 'sanctum')->getJson('/api/provisional-uat/clinical/templates')->assertForbidden();
    }

    public function test_clinical_api_rejects_cross_profession_and_wrong_kind_templates(): void
    {
        app(UatClinicalTemplateCatalog::class)->sync($this->actorId);
        $appointmentId = (int) DB::table('appointments')->insertGetId([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'practitioner_profile_id' => $this->profileId,
            'assignment_id' => $this->assignmentId, 'starts_at' => now()->subHour(), 'duration_minutes' => 45,
            'buffer_minutes' => 0, 'status' => 'scheduled', 'created_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('appointment_attendance')->insert([
            'appointment_id' => $appointmentId, 'status' => 'present', 'recorded_by' => $this->actorId,
            'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('patient_consents')->insert([
            'patient_id' => $this->patientId, 'scope_code' => 'synthetic_uat_document_draft', 'status' => 'granted',
            'evidence_reference' => 'synthetic-u-at-consent', 'effective_at' => now(), 'recorded_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $therapyEvaluationVersionId = (int) DB::table('template_versions as version')
            ->join('clinical_document_templates as template', 'template.id', '=', 'version.clinical_document_template_id')
            ->where('template.code', 'UAT-THERAPY-EVALUATION')->where('version.status', 'active')->value('version.id');
        $psychologyObservationVersionId = (int) DB::table('template_versions as version')
            ->join('clinical_document_templates as template', 'template.id', '=', 'version.clinical_document_template_id')
            ->where('template.code', 'UAT-PSYCHOLOGY-OBSERVATION')->where('version.status', 'active')->value('version.id');
        $this->actingAs(User::query()->findOrFail($this->actorId), 'sanctum');
        $this->postJson('/api/provisional-uat/clinical/documents', [
            'appointment_id' => $appointmentId, 'template_version_id' => $this->templateVersionId,
            'document_kind' => 'therapy_evaluation', 'content' => ['session_summary' => 'Wrong template kind', 'next_step' => 'Synthetic follow-up'],
        ])->assertUnprocessable();
        $this->postJson('/api/provisional-uat/clinical/documents', [
            'appointment_id' => $appointmentId, 'template_version_id' => $therapyEvaluationVersionId,
            'document_kind' => 'therapy_session_note', 'content' => ['session_summary' => 'Wrong therapy template', 'next_step' => 'Synthetic follow-up'],
        ])->assertUnprocessable();
        $this->postJson('/api/provisional-uat/clinical/documents', [
            'appointment_id' => $appointmentId, 'template_version_id' => $psychologyObservationVersionId,
            'document_kind' => 'psychology_observation', 'content' => ['session_summary' => 'Wrong profession', 'next_step' => 'Synthetic follow-up'],
        ])->assertForbidden();
        $this->assertSame(0, DB::table('clinical_documents')->where('patient_id', $this->patientId)->count());
    }

    public function test_verified_active_scope_booking_conflict_reschedule_and_idor_denial(): void
    {
        $start = now()->addDay()->startOfDay()->addHours(10)->startOfMinute();
        $scheduler = app(AppointmentScheduler::class);
        $appointment = $scheduler->schedule($this->slot($start->toIso8601String()), $this->actorId);
        $this->assertSame('scheduled', $appointment->status);
        try {
            $scheduler->schedule($this->slot($start->addMinutes(30)->toIso8601String()), $this->actorId);
            $this->fail('Expected overlapping booking to be rejected.');
        } catch (ValidationException) {
            $this->assertSame(1, DB::table('appointments')->where('patient_id', $this->patientId)->count());
        }

        $other = new User;
        $other->forceFill(['email' => bin2hex(random_bytes(8)).'@example.invalid', 'name' => 'Other synthetic user', 'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        $this->assertFalse(app(AppointmentAccess::class)->mayView($other, $appointment));
        $moved = app(AppointmentLifecycle::class)->reschedule($appointment->id, ['starts_at' => $start->addHours(2)->toIso8601String()], $this->actorId, 'Synthetic correction');
        $this->assertSame('rescheduled', $appointment->fresh()->status);
        $this->assertSame((int) $appointment->id, (int) $moved->rescheduled_from_id);
        $this->assertDatabaseHas('appointment_events', ['appointment_id' => $appointment->id, 'event_type' => 'rescheduled', 'new_status' => 'rescheduled']);
        $this->assertDatabaseHas('appointment_events', ['appointment_id' => $moved->id, 'event_type' => 'created_by_reschedule', 'new_status' => 'scheduled']);
    }

    public function test_attendance_requires_reason_for_correction_and_history_is_append_only(): void
    {
        $start = now()->subHour()->startOfMinute();
        $appointment = Appointment::query()->create([...$this->slot($start->toIso8601String()), 'status' => 'scheduled', 'created_by' => $this->actorId]);
        $recorder = app(AttendanceRecorder::class);
        $attendance = $recorder->record($appointment->id, 'present', $this->actorId);
        $this->assertSame('present', $attendance->status);
        try {
            $recorder->record($appointment->id, 'absent', $this->actorId);
            $this->fail('Expected correction reason to be required.');
        } catch (ValidationException) {
            $this->assertSame('present', $attendance->fresh()->status);
        }
        $recorder->record($appointment->id, 'absent', $this->actorId, 'Synthetic correction');
        $this->assertSame(2, DB::table('appointment_attendance_events')->where('appointment_id', $appointment->id)->count());
        try {
            DB::transaction(fn () => DB::table('appointment_attendance_events')->where('appointment_id', $appointment->id)->delete());
            $this->fail('Expected PostgreSQL append-only trigger to deny delete.');
        } catch (QueryException) {
            $this->assertSame(2, DB::table('appointment_attendance_events')->where('appointment_id', $appointment->id)->count());
        }
    }

    public function test_clinical_draft_requires_consent_template_and_assignment_and_scopes_reader(): void
    {
        try {
            app(ClinicalDraftService::class)->create($this->patientId, null, $this->profileId, $this->templateVersionId, 'therapy_note', ['session_summary' => 'synthetic', 'next_step' => 'synthetic follow-up'], $this->actorId, 'therapy-note');
            $this->fail('Expected current consent to be required.');
        } catch (ValidationException) {
            $this->assertSame(0, DB::table('clinical_documents')->where('patient_id', $this->patientId)->count());
        }
        $consentId = DB::table('patient_consents')->insertGetId([
            'patient_id' => $this->patientId, 'scope_code' => 'therapy-note', 'status' => 'granted',
            'evidence_reference' => 'synthetic-consent-v1', 'effective_at' => now(), 'recorded_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $appointment = Appointment::query()->create([...$this->slot(now()->subHour()->toIso8601String()), 'status' => 'scheduled', 'created_by' => $this->actorId]);
        $document = app(ClinicalDraftService::class)->create($this->patientId, $appointment->id, $this->profileId,
            $this->templateVersionId, 'therapy_note', ['session_summary' => 'synthetic', 'next_step' => 'synthetic follow-up'], $this->actorId, 'therapy-note');
        $this->assertSame($consentId, (int) $document->consent_id);
        $version = DB::table('clinical_document_versions')->where('clinical_document_id', $document->id)->first();
        $this->assertSame(hash('sha256', '{"session_summary":"synthetic","next_step":"synthetic follow-up"}'), $version->content_sha256);
        $this->assertSame(1, DB::table('clinical_document_audit_events')->where('clinical_document_id', $document->id)->count());
        $revised = app(ClinicalDraftService::class)->updateDraft($document->id, $this->actorId, ['session_summary' => 'synthetic revision', 'next_step' => 'synthetic follow-up']);
        $this->assertSame(2, (int) $revised->current_version);
        $this->assertSame(2, DB::table('clinical_document_versions')->where('clinical_document_id', $document->id)->count());
        $this->assertEqualsCanonicalizing(['session_summary' => 'synthetic', 'next_step' => 'synthetic follow-up'], json_decode(DB::table('clinical_document_versions')->where('id', $version->id)->value('content'), true));
        $this->assertSame(2, DB::table('clinical_document_audit_events')->where('clinical_document_id', $document->id)->count());
        try {
            app(ClinicalDraftService::class)->create($this->patientId, null, $this->profileId, $this->templateVersionId,
                'therapy_note', ['unapproved_field' => 'synthetic'], $this->actorId, 'therapy-note');
            $this->fail('Expected unknown clinical fields to be rejected by the approved template schema.');
        } catch (ValidationException) {
            $this->assertSame(1, DB::table('clinical_documents')->where('patient_id', $this->patientId)->count());
        }
        $owner = User::query()->findOrFail($this->actorId);
        $this->assertTrue(app(ClinicalDocumentAccess::class)->mayRead($owner, $document));

        $other = new User;
        $other->forceFill(['email' => bin2hex(random_bytes(8)).'@example.invalid', 'name' => 'Unassigned synthetic user', 'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        $this->assertFalse(app(ClinicalDocumentAccess::class)->mayRead($other, $document));
        try {
            app(ClinicalDraftService::class)->updateDraft($document->id, $other->id, ['session_summary' => 'cross practitioner attack', 'next_step' => 'synthetic follow-up']);
            $this->fail('Expected another practitioner to be denied draft editing.');
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame(404, $exception->getStatusCode());
        }
        app(PractitionerAssignmentService::class)->revoke($this->assignmentId, $this->actorId, 'Synthetic end of assignment');
        $this->assertFalse(app(ClinicalDocumentAccess::class)->mayRead($owner, $document));
        $this->assertSame(1, DB::table('patient_assignment_events')->where('assignment_id', $this->assignmentId)->count());
    }

    public function test_clinical_draft_rejects_appointment_assignment_service_mismatch(): void
    {
        $appointment = Appointment::query()->create([...$this->slot(now()->subHour()->toIso8601String()),
            'status' => 'scheduled', 'created_by' => $this->actorId]);
        $otherServiceId = (int) DB::table('service_catalog')->insertGetId([
            'code' => 'SYN-UAT-OTHER-'.bin2hex(random_bytes(3)), 'name' => 'Other synthetic service',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $appointment->forceFill(['service_id' => $otherServiceId])->save();
        DB::table('patient_consents')->insert([
            'patient_id' => $this->patientId, 'scope_code' => 'therapy-note', 'status' => 'granted',
            'evidence_reference' => 'synthetic-service-mismatch-consent', 'effective_at' => now(), 'recorded_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        try {
            app(ClinicalDraftService::class)->create($this->patientId, $appointment->id, $this->profileId,
                $this->templateVersionId, 'therapy_note', ['session_summary' => 'Must not attach to mismatched service', 'next_step' => 'synthetic follow-up'], $this->actorId, 'therapy-note');
            $this->fail('Expected a mismatched appointment and assignment service to be denied.');
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame(403, $exception->getStatusCode());
            $this->assertSame(0, DB::table('clinical_documents')->where('patient_id', $this->patientId)->count());
        }
    }

    public function test_clinical_api_creates_and_appends_draft_versions_with_practitioner_scope(): void
    {
        $appointmentId = (int) DB::table('appointments')->insertGetId([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'practitioner_profile_id' => $this->profileId,
            'assignment_id' => $this->assignmentId, 'starts_at' => now()->subHour(), 'duration_minutes' => 45,
            'buffer_minutes' => 0, 'status' => 'scheduled', 'created_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('appointment_attendance')->insert([
            'appointment_id' => $appointmentId, 'status' => 'present', 'recorded_by' => $this->actorId,
            'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('patient_consents')->insert([
            'patient_id' => $this->patientId, 'scope_code' => 'synthetic_uat_document_draft', 'status' => 'granted',
            'evidence_reference' => 'synthetic-u-at-consent', 'effective_at' => now(), 'recorded_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $document = $this->actingAs(User::query()->findOrFail($this->actorId), 'sanctum')
            ->postJson('/api/provisional-uat/clinical/documents', [
                'appointment_id' => $appointmentId, 'template_version_id' => $this->templateVersionId,
                'document_kind' => 'therapy_session_note', 'content' => ['session_summary' => 'Synthetic initial note', 'next_step' => 'Synthetic follow-up'],
            ])->assertCreated()->assertJsonPath('data.current_version', 1)->json('data.id');
        $this->patchJson('/api/provisional-uat/clinical/documents/'.$document, [
            'content' => ['session_summary' => 'Synthetic revised note', 'next_step' => 'Synthetic follow-up'],
        ])->assertOk()->assertJsonPath('data.current_version', 2);
        $this->getJson('/api/provisional-uat/clinical/documents')->assertOk()
            ->assertJsonPath('data.0.content.session_summary', 'Synthetic revised note')
            ->assertJsonPath('data.0.versions.0.content.session_summary', 'Synthetic initial note');
        $this->postJson('/api/provisional-uat/clinical/documents/'.$document.'/restore', ['version_number' => 1])
            ->assertOk()->assertJsonPath('data.current_version', 3);
        $this->getJson('/api/provisional-uat/clinical/documents')->assertOk()
            ->assertJsonPath('data.0.content.session_summary', 'Synthetic initial note')
            ->assertJsonPath('data.0.versions.2.content.session_summary', 'Synthetic initial note');
        $this->assertSame(3, DB::table('clinical_document_versions')->where('clinical_document_id', $document)->count());
        $this->assertDatabaseHas('clinical_document_audit_events', ['clinical_document_id' => $document, 'event_type' => 'draft_version_restored']);
        $this->assertDatabaseHas('clinical_document_audit_events', ['clinical_document_id' => $document, 'event_type' => 'draft_version_created']);

        $other = new User;
        $other->forceFill(['email' => bin2hex(random_bytes(8)).'@example.invalid', 'name' => 'Other synthetic therapist', 'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        DB::table('technical_user_roles')->insert(['user_id' => $other->id, 'role_code' => 'terapis']);
        DB::table('practitioner_profiles')->insert([
            'user_id' => $other->id, 'display_name' => 'Other synthetic therapist', 'profession_code' => 'OT',
            'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified',
            'verified_at' => now(), 'verified_by' => $this->actorId, 'operational_enabled' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($other, 'sanctum')->getJson('/api/provisional-uat/clinical/documents')->assertOk()
            ->assertJsonMissing(['id' => $document]);
        $this->patchJson('/api/provisional-uat/clinical/documents/'.$document, [
            'content' => ['session_summary' => 'cross practitioner attempt', 'next_step' => 'synthetic follow-up'],
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/clinical/documents/'.$document.'/restore', ['version_number' => 1])->assertNotFound();
        $this->postJson('/api/provisional-uat/clinical/documents/'.$document.'/sign', [
            'expected_version' => 3, 'confirmation' => true,
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/clinical/documents/'.$document.'/amend', [
            'expected_version' => 3, 'reason' => 'Cross practitioner synthetic attempt',
            'content' => ['session_summary' => 'Unauthorized amendment', 'next_step' => 'synthetic follow-up'],
        ])->assertNotFound();
        $this->actingAs(User::query()->findOrFail($this->actorId), 'sanctum')
            ->postJson('/api/provisional-uat/clinical/documents/'.$document.'/restore', ['version_number' => 999])->assertNotFound();
        $this->assertSame(3, DB::table('clinical_document_versions')->where('clinical_document_id', $document)->count());

        app(PractitionerAssignmentService::class)->revoke(
            $this->assignmentId, $this->actorId, 'End synthetic practitioner assignment before another draft',
        );
        $this->postJson('/api/provisional-uat/clinical/documents', [
            'appointment_id' => $appointmentId, 'template_version_id' => $this->templateVersionId,
            'document_kind' => 'therapy_session_note', 'content' => ['session_summary' => 'Must not be created after assignment ends', 'next_step' => 'synthetic follow-up'],
        ])->assertForbidden();
        $this->assertSame(1, DB::table('clinical_documents')->where('appointment_id', $appointmentId)->count());
        $this->assertSame(3, DB::table('clinical_document_versions')->where('clinical_document_id', $document)->count());
    }

    public function test_clinical_appointment_feed_is_scoped_to_current_practitioner_assignment(): void
    {
        $ownAppointmentId = (int) DB::table('appointments')->insertGetId([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'practitioner_profile_id' => $this->profileId,
            'assignment_id' => $this->assignmentId, 'starts_at' => now()->addDay(), 'duration_minutes' => 45,
            'buffer_minutes' => 0, 'status' => 'scheduled', 'created_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $otherUser = new User;
        $otherUser->forceFill(['email' => bin2hex(random_bytes(8)).'@example.invalid', 'name' => 'Other synthetic therapist',
            'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        DB::table('technical_user_roles')->insert(['user_id' => $otherUser->id, 'role_code' => 'terapis']);
        $otherPatientId = (int) DB::table('patients')->insertGetId([]);
        DB::table('uat_patient_profiles')->insert(['patient_id' => $otherPatientId,
            'demo_code' => 'DEMO-UAT-CLIN-'.bin2hex(random_bytes(3)), 'full_name' => 'Other synthetic patient',
            'created_at' => now(), 'updated_at' => now()]);
        $otherProfileId = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $otherUser->id, 'display_name' => 'Other synthetic therapist', 'profession_code' => 'OT',
            'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified',
            'verified_at' => now(), 'verified_by' => $this->actorId, 'operational_enabled' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherAssignmentId = (int) DB::table('patient_practitioner_assignments')->insertGetId([
            'patient_id' => $otherPatientId, 'practitioner_profile_id' => $otherProfileId, 'service_id' => $this->serviceId,
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'assigned_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherAppointmentId = (int) DB::table('appointments')->insertGetId([
            'patient_id' => $otherPatientId, 'service_id' => $this->serviceId, 'practitioner_profile_id' => $otherProfileId,
            'assignment_id' => $otherAssignmentId, 'starts_at' => now()->addDay()->addHour(), 'duration_minutes' => 45,
            'buffer_minutes' => 0, 'status' => 'scheduled', 'created_by' => $otherUser->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs(User::query()->findOrFail($this->actorId), 'sanctum')
            ->getJson('/api/provisional-uat/clinical/appointments')->assertOk()
            ->assertJsonFragment(['id' => $ownAppointmentId])
            ->assertJsonMissing(['id' => $otherAppointmentId])
            ->assertJsonMissing(['full_name' => 'Other synthetic patient']);

        app(UatClinicalTemplateCatalog::class)->sync($this->actorId);
        $otherAppointmentCount = DB::table('clinical_documents')->where('appointment_id', $otherAppointmentId)->count();
        $this->postJson('/api/provisional-uat/clinical/documents', [
            'appointment_id' => $otherAppointmentId, 'template_version_id' => $this->templateVersionId,
            'document_kind' => 'therapy_session_note',
            'content' => ['session_summary' => 'Cross-practitioner appointment must be denied', 'next_step' => 'Synthetic follow-up'],
        ])->assertNotFound();
        $this->assertSame($otherAppointmentCount, DB::table('clinical_documents')->where('appointment_id', $otherAppointmentId)->count());
    }

    public function test_clinical_feed_and_document_creation_reject_non_synthetic_service_cross_reference(): void
    {
        $externalServiceId = (int) DB::table('service_catalog')->insertGetId([
            'code' => 'EXT-CLIN-'.bin2hex(random_bytes(3)), 'name' => 'External service cross reference',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $externalAssignmentId = (int) DB::table('patient_practitioner_assignments')->insertGetId([
            'patient_id' => $this->patientId, 'practitioner_profile_id' => $this->profileId, 'service_id' => $externalServiceId,
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'assigned_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $externalAppointmentId = (int) DB::table('appointments')->insertGetId([
            'patient_id' => $this->patientId, 'service_id' => $externalServiceId, 'practitioner_profile_id' => $this->profileId,
            'assignment_id' => $externalAssignmentId, 'starts_at' => now()->subHour(), 'duration_minutes' => 45,
            'buffer_minutes' => 0, 'status' => 'scheduled', 'created_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('appointment_attendance')->insert([
            'appointment_id' => $externalAppointmentId, 'status' => 'present', 'recorded_by' => $this->actorId,
            'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs(User::query()->findOrFail($this->actorId), 'sanctum')
            ->getJson('/api/provisional-uat/clinical/appointments')->assertOk()
            ->assertJsonMissing(['id' => $externalAppointmentId]);
        DB::table('patient_consents')->insert([
            'patient_id' => $this->patientId, 'scope_code' => 'therapy-note', 'status' => 'granted',
            'evidence_reference' => 'synthetic-cross-service-consent', 'effective_at' => now(), 'recorded_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->postJson('/api/provisional-uat/clinical/documents', [
            'appointment_id' => $externalAppointmentId, 'template_version_id' => $this->templateVersionId,
            'document_kind' => 'therapy_session_note', 'content' => ['session_summary' => 'Must reject external service reference', 'next_step' => 'synthetic follow-up'],
        ])->assertNotFound();
        $this->assertDatabaseMissing('clinical_documents', ['appointment_id' => $externalAppointmentId]);
    }

    public function test_synthetic_signature_and_amendment_are_versioned_audited_and_idempotently_state_checked(): void
    {
        $appointmentId = (int) DB::table('appointments')->insertGetId([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'practitioner_profile_id' => $this->profileId,
            'assignment_id' => $this->assignmentId, 'starts_at' => now()->subHour(), 'duration_minutes' => 45,
            'buffer_minutes' => 0, 'status' => 'scheduled', 'created_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('appointment_attendance')->insert([
            'appointment_id' => $appointmentId, 'status' => 'present', 'recorded_by' => $this->actorId,
            'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('patient_consents')->insert([
            'patient_id' => $this->patientId, 'scope_code' => 'synthetic_uat_document_draft', 'status' => 'granted',
            'evidence_reference' => 'synthetic-u-at-sign-consent', 'effective_at' => now(), 'recorded_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs(User::query()->findOrFail($this->actorId), 'sanctum');
        $document = $this->postJson('/api/provisional-uat/clinical/documents', [
            'appointment_id' => $appointmentId, 'template_version_id' => $this->templateVersionId,
            'document_kind' => 'therapy_session_note', 'content' => ['session_summary' => 'Synthetic initial note', 'next_step' => 'Synthetic follow-up'],
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/provisional-uat/clinical/documents/{$document}/sign", [
            'expected_version' => 1, 'confirmation' => true,
        ])->assertOk()->assertJsonPath('data.status', 'signed')->assertJsonPath('data.current_version', 2)
            ->assertJsonPath('data.simulated', true);
        $this->postJson("/api/provisional-uat/clinical/documents/{$document}/sign", [
            'expected_version' => 1, 'confirmation' => true,
        ])->assertStatus(409);

        $other = new User;
        $other->forceFill(['email' => bin2hex(random_bytes(8)).'@example.invalid', 'name' => 'Out of scope synthetic therapist',
            'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        DB::table('technical_user_roles')->insert(['user_id' => $other->id, 'role_code' => 'terapis']);
        DB::table('practitioner_profiles')->insert([
            'user_id' => $other->id, 'display_name' => 'Out of scope synthetic therapist', 'profession_code' => 'OT',
            'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified',
            'verified_at' => now(), 'verified_by' => $this->actorId, 'operational_enabled' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($other, 'sanctum')->postJson("/api/provisional-uat/clinical/documents/{$document}/sign", [
            'expected_version' => 2, 'confirmation' => true,
        ])->assertNotFound();
        $this->postJson("/api/provisional-uat/clinical/documents/{$document}/amend", [
            'expected_version' => 2, 'reason' => 'Attempted amendment across practitioner scope',
            'content' => ['session_summary' => 'Unauthorized amendment', 'next_step' => 'synthetic follow-up'],
        ])->assertNotFound();
        $this->actingAs(User::query()->findOrFail($this->actorId), 'sanctum')
            ->postJson("/api/provisional-uat/clinical/documents/{$document}/amend", [
                'expected_version' => 2, 'reason' => 'bad', 'content' => ['session_summary' => 'Invalid amendment', 'next_step' => 'synthetic follow-up'],
            ])->assertUnprocessable();

        $this->postJson("/api/provisional-uat/clinical/documents/{$document}/amend", [
            'expected_version' => 2, 'reason' => 'Correct synthetic session summary',
            'content' => ['session_summary' => 'Synthetic corrected note', 'next_step' => 'synthetic follow-up'],
        ])->assertCreated()->assertJsonPath('data.status', 'draft')->assertJsonPath('data.current_version', 3);
        $this->assertDatabaseHas('clinical_document_versions', [
            'clinical_document_id' => $document, 'version_number' => 3, 'lifecycle_state' => 'draft',
            'amends_version' => 2, 'amendment_reason' => 'Correct synthetic session summary',
        ]);
        $this->patchJson("/api/provisional-uat/clinical/documents/{$document}", [
            'content' => ['session_summary' => 'Synthetic corrected note with detail', 'next_step' => 'synthetic follow-up'],
        ])->assertOk()->assertJsonPath('data.current_version', 4);
        $this->assertDatabaseHas('clinical_document_versions', [
            'clinical_document_id' => $document, 'version_number' => 4, 'amends_version' => 2,
        ]);
        $this->postJson("/api/provisional-uat/clinical/documents/{$document}/sign", [
            'expected_version' => 4, 'confirmation' => true,
        ])->assertOk()->assertJsonPath('data.status', 'signed')->assertJsonPath('data.current_version', 5);

        $this->getJson('/api/provisional-uat/clinical/documents')->assertOk()
            ->assertJsonPath('data.0.status', 'signed')
            ->assertJsonPath('data.0.versions.1.lifecycle_state', 'uat_signed')
            ->assertJsonPath('data.0.versions.2.amends_version', 2)
            ->assertJsonPath('data.0.versions.4.amends_version', 2);
        $this->assertDatabaseHas('clinical_document_audit_events', [
            'clinical_document_id' => $document, 'event_type' => 'uat_signature_simulated', 'result' => 'success',
        ]);
        $this->assertDatabaseHas('clinical_document_audit_events', [
            'clinical_document_id' => $document, 'event_type' => 'amendment_draft_created',
            'reason' => 'Correct synthetic session summary',
        ]);
        $this->assertSame(5, DB::table('clinical_document_versions')->where('clinical_document_id', $document)->count());
    }

    public function test_administrative_history_rejects_clinical_payload_and_is_append_only(): void
    {
        $recorder = app(AdministrativeSessionHistoryRecorder::class);
        try {
            $recorder->record($this->patientId, null, $this->serviceId, $this->profileId, $this->actorId,
                'attendance_recorded', 'success', ['clinical_note' => 'synthetic should never enter here']);
            $this->fail('Expected non-allowlisted clinical metadata to be rejected.');
        } catch (ValidationException) {
            $this->assertSame(0, DB::table('administrative_session_history')->where('patient_id', $this->patientId)->count());
        }
        $history = $recorder->record($this->patientId, null, $this->serviceId, $this->profileId, $this->actorId,
            'assignment_created', 'success', ['status' => 'active', 'service_code' => 'OT']);
        $this->assertSame(['status' => 'active', 'service_code' => 'OT'], $history->metadata);
        try {
            DB::transaction(fn () => DB::table('administrative_session_history')->where('id', $history->id)->delete());
            $this->fail('Expected append-only history trigger to reject delete.');
        } catch (QueryException) {
            $this->assertSame(1, DB::table('administrative_session_history')->where('patient_id', $this->patientId)->count());
        }
    }

    public function test_concurrent_booking_allows_only_one_overlapping_request(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('The isolated parallel booking test requires process support.');
        }
        $start = now()->addDay()->startOfDay()->addHours(10)->startOfMinute();
        $slot = $this->slot($start->toIso8601String());
        DB::commit();
        DB::beginTransaction();
        $worker = base_path('tests/Support/concurrent-appointment-worker.php');
        $first = new Process([PHP_BINARY, $worker, json_encode($slot, JSON_THROW_ON_ERROR), (string) $this->actorId]);
        $second = new Process([PHP_BINARY, $worker, json_encode($slot, JSON_THROW_ON_ERROR), (string) $this->actorId]);
        $first->start();
        $second->start();
        $first->wait();
        $second->wait();
        $outcomes = [$first->getOutput(), $second->getOutput()];
        sort($outcomes);
        $this->assertSame(["BOOKED\n", "REJECTED\n"], $outcomes);
        $this->assertSame(1, Appointment::query()->where('practitioner_profile_id', $this->profileId)
            ->where('starts_at', $start)->count());
        DB::table('appointments')->where('starts_at', $start)->delete();
        DB::commit();
        DB::beginTransaction();
    }

    public function test_service_enrollment_has_effective_lifecycle_and_duplicate_active_guard(): void
    {
        $serviceId = (int) DB::table('service_catalog')->where('id', '<>', $this->serviceId)->value('id');
        $service = app(PatientServiceEnrollmentService::class);
        $id = $service->enroll($this->patientId, $serviceId, $this->actorId, now()->toDateString());
        try {
            DB::transaction(fn () => $service->enroll($this->patientId, $serviceId, $this->actorId, now()->toDateString()));
            $this->fail('Expected duplicate active enrollment to be rejected.');
        } catch (QueryException) {
            $this->assertSame(1, DB::table('patient_service_enrollments')->where('patient_id', $this->patientId)->where('service_id', $serviceId)->where('status', 'active')->count());
        }
        $service->close($id, $this->actorId, now()->toDateString(), 'Synthetic service closure');
        $this->assertSame('closed', DB::table('patient_service_enrollments')->where('id', $id)->value('status'));
        $this->assertSame(2, DB::table('patient_service_enrollment_events')->where('enrollment_id', $id)->count());
    }

    public function test_configured_availability_and_practitioner_capacity_are_enforced(): void
    {
        $start = now()->addHours(5)->startOfMinute();
        config([
            'provisional_operations.availability.configured' => true,
            'provisional_operations.availability.timezone' => 'Asia/Jakarta',
            'provisional_operations.availability.weekly_windows' => [[
                'day' => $start->copy()->setTimezone('Asia/Jakarta')->isoWeekday(), 'start' => '00:00', 'end' => '23:59',
            ]],
            'provisional_operations.capacity.configured' => true,
            'provisional_operations.capacity.per_practitioner_slot' => 2,
        ]);
        $scheduler = app(AppointmentScheduler::class);
        $scheduler->schedule($this->slot($start->toIso8601String()), $this->actorId);
        $secondPatientId = $this->createAnotherAssignedPatient();
        $secondSlot = $this->slot($start->toIso8601String());
        $secondSlot['patient_id'] = $secondPatientId;
        $secondSlot['assignment_id'] = $this->assignmentFor($secondPatientId);
        $scheduler->schedule($secondSlot, $this->actorId);

        $thirdPatientId = $this->createAnotherAssignedPatient();
        $thirdSlot = $this->slot($start->toIso8601String());
        $thirdSlot['patient_id'] = $thirdPatientId;
        $thirdSlot['assignment_id'] = $this->assignmentFor($thirdPatientId);
        try {
            $scheduler->schedule($thirdSlot, $this->actorId);
            $this->fail('Expected configured practitioner capacity to reject the third concurrent appointment.');
        } catch (ValidationException) {
            $this->assertSame(2, Appointment::query()->where('practitioner_profile_id', $this->profileId)->where('starts_at', $start)->count());
        }

        config(['provisional_operations.availability.weekly_windows' => [[
            'day' => $start->copy()->setTimezone('Asia/Jakarta')->isoWeekday(), 'start' => '00:00', 'end' => '00:01',
        ]]]);
        $outsideSlot = $this->slot($start->addHours(2)->toIso8601String());
        $outsideSlot['patient_id'] = $thirdPatientId;
        $outsideSlot['assignment_id'] = $this->assignmentFor($thirdPatientId);
        try {
            $scheduler->schedule($outsideSlot, $this->actorId);
            $this->fail('Expected configured availability to reject the out-of-window appointment.');
        } catch (ValidationException) {
            $this->assertSame(2, Appointment::query()->where('practitioner_profile_id', $this->profileId)->count());
        }
    }

    private function createAnotherAssignedPatient(): int
    {
        $patientId = (int) DB::table('patients')->insertGetId([]);
        DB::table('uat_patient_profiles')->insert([
            'patient_id' => $patientId, 'demo_code' => 'DEMO-UAT-CLIN-'.bin2hex(random_bytes(3)),
            'full_name' => 'Additional synthetic clinical UAT patient', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('patient_service_enrollments')->insert([
            'patient_id' => $patientId, 'service_id' => $this->serviceId, 'status' => 'active',
            'effective_from' => now()->subDay()->toDateString(), 'created_by' => $this->actorId, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('patient_practitioner_assignments')->insert([
            'patient_id' => $patientId, 'practitioner_profile_id' => $this->profileId, 'service_id' => $this->serviceId,
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'assigned_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $patientId;
    }

    private function assignmentFor(int $patientId): int
    {
        return (int) DB::table('patient_practitioner_assignments')->where('patient_id', $patientId)->value('id');
    }

    public function test_provisional_migration_guard_refuses_non_test_environment_and_wrong_database_name(): void
    {
        $migration = require database_path('migrations/provisional/2026_11_09_000001_create_provisional_operations_and_clinical_foundation.php');
        $originalEnvironment = app()->environment();
        $originalDefault = config('database.default');
        $originalDatabase = config('database.connections.pgsql.database');
        config(['database.default' => 'pgsql']);
        try {
            $this->app['env'] = 'production';
            try {
                $migration->up();
                $this->fail('Expected production environment to be refused.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('Provisional domain schema requires', $exception->getMessage());
            }
            $this->app['env'] = 'testing';
            config(['database.connections.pgsql.database' => 'sitara_near_provisional_prod']);
            try {
                $migration->up();
                $this->fail('Expected non-suffix database name to be refused.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('Provisional domain schema requires', $exception->getMessage());
            }
        } finally {
            $this->app['env'] = $originalEnvironment;
            config(['database.default' => $originalDefault, 'database.connections.pgsql.database' => $originalDatabase]);
        }
    }

    public function test_synthetic_patient_to_scheduled_attended_session_and_clinical_draft(): void
    {
        // A fixed daytime slot avoids crossing midnight in Asia/Jakarta when
        // this journey runs late in the UTC day.
        $start = now('UTC')->addDay()->startOfDay()->addHours(10)->startOfMinute();
        $appointment = app(AppointmentScheduler::class)->schedule($this->slot($start->toIso8601String()), $this->actorId);
        CarbonImmutable::setTestNow($start->addHours(2));
        $attendance = app(AttendanceRecorder::class)->record($appointment->id, 'present', $this->actorId);
        DB::table('patient_consents')->insert([
            'patient_id' => $this->patientId, 'scope_code' => 'therapy-note', 'status' => 'granted',
            'evidence_reference' => 'synthetic-flow-consent-v1', 'effective_at' => now(), 'recorded_by' => $this->actorId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $document = app(ClinicalDraftService::class)->create($this->patientId, $appointment->id, $this->profileId,
            $this->templateVersionId, 'therapy_note', ['session_summary' => 'Synthetic session summary', 'next_step' => 'synthetic follow-up'], $this->actorId, 'therapy-note');
        $this->assertSame('present', $attendance->fresh()->status);
        $this->assertSame((int) $appointment->id, (int) $document->appointment_id);
        $this->assertSame(1, DB::table('clinical_document_versions')->where('clinical_document_id', $document->id)->count());
    }
}
