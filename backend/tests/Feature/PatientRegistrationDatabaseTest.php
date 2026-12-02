<?php

namespace Tests\Feature;

use App\Foundation\Admin\TechnicalAccess;
use App\Models\User;
use App\Patients\RegistrationConfirmationService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('database')]
final class PatientRegistrationDatabaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32)), 'session.driver' => 'array', 'cache.default' => 'array']);
        $database = getenv('SITARA_REGISTRATION_DISPOSABLE_DATABASE');
        $systemIdentifier = getenv('SITARA_DISPOSABLE_PG_SYSTEM_IDENTIFIER');
        if (getenv('PATIENT_REGISTRATION_DATABASE') !== '1' || ! is_string($database)
            || ! preg_match('/^sitara_32d_[a-f0-9]{12}$/', $database)
            || ! is_string($systemIdentifier) || ! preg_match('/^[0-9]{10,25}$/', $systemIdentifier)) {
            $this->markTestSkipped('Requires the named Batch 3.2D disposable PostgreSQL database and cluster identity.');
        }
        self::assertSame('pgsql', DB::connection()->getDriverName());
        self::assertSame($database, DB::selectOne('SELECT current_database() AS name')->name);
        self::assertSame($systemIdentifier, (string) DB::selectOne('SELECT system_identifier::text FROM pg_control_system()')->system_identifier);
        self::assertGreaterThanOrEqual(170000, (int) DB::selectOne("SELECT current_setting('server_version_num') AS version")->version);
        self::assertLessThan(180000, (int) DB::selectOne("SELECT current_setting('server_version_num') AS version")->version);
        DB::beginTransaction();
        config(['patient_registration.confirmation_enabled' => true, 'patient_registration.identity_fields_approved' => true,
            'patient_registration.required_identity_fields' => ['patient_name'], 'patient_registration.rm_format_approved' => true,
            'patient_registration.rm_format' => 'SYN-DEMO-001-{sequence}-TEST']);
    }

    protected function tearDown(): void
    {
        if (isset($this->app) && DB::transactionLevel() > 0) {
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        }
        parent::tearDown();
    }

    private function actor(string $role): User
    {
        $user = new User;
        $user->forceFill(['email' => bin2hex(random_bytes(6)).'@example.invalid', 'name' => 'Synthetic '.$role,
            'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        DB::table('technical_user_roles')->insert(['user_id' => $user->id, 'role_code' => $role]);

        return $user;
    }

    private function registration(array $identity = ['patient_name' => 'Synthetic Patient'], ?int $verifiedPatientId = null): int
    {
        return (int) DB::table('patient_registrations')->insertGetId(['status' => 'PENDING_VERIFICATION',
            'identity_data' => json_encode($identity === [] ? (object) [] : $identity, JSON_THROW_ON_ERROR), 'verified_patient_id' => $verifiedPatientId,
            'created_at' => now(), 'updated_at' => now()]);
    }

    /** @param list<string> $tables */
    private function assertNoIntegrationRows(array $tables): void
    {
        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                self::assertSame(0, DB::table($table)->count(), "Intake unexpectedly created rows in {$table}.");
            }
        }
    }

    public function test_confirmation_is_admin_klinik_only_and_intake_alone_creates_no_rm(): void
    {
        $registration = $this->registration();
        $this->assertSame(0, DB::table('rm_records')->count());
        $this->postJson("/api/admin/patient-registrations/{$registration}/confirm")->assertUnauthorized();
        $this->actingAs($this->actor('system-administrator'))
            ->postJson("/api/admin/patient-registrations/{$registration}/confirm")->assertForbidden();
        $this->assertSame(0, DB::table('rm_records')->count());
        $this->assertSame([...TechnicalAccess::REGISTRATION_PERMISSIONS, ...TechnicalAccess::PATIENT_PERMISSIONS, ...TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION], TechnicalAccess::defaults('admin_klinik'));
        self::assertSame([], array_values(array_intersect(TechnicalAccess::REGISTRATION_PERMISSIONS, TechnicalAccess::defaults('system-administrator'))));
        self::assertSame([], array_values(array_intersect(TechnicalAccess::REGISTRATION_PERMISSIONS, TechnicalAccess::defaults('admin'))));
    }

    public function test_intake_creates_pending_registration_without_patient_or_rm_and_is_idempotent(): void
    {
        $this->actingAs($this->actor('admin_klinik'));
        $payload = ['form_code' => 'FORM-002', 'answers' => ['patient_name' => 'Synthetic Adult', 'sex' => 'P', 'education' => 'S1']];
        $first = $this->withHeader('Idempotency-Key', 'synthetic-intake-001')->postJson('/api/admin/patient-registrations', $payload)
            ->assertCreated()->assertJsonPath('data.status', 'PENDING_VERIFICATION')->assertJsonPath('data.form_code', 'FORM-002')->assertJsonPath('replayed', false);
        $registrationId = $first->json('data.id');
        $retry = $this->withHeader('Idempotency-Key', 'synthetic-intake-001')->postJson('/api/admin/patient-registrations', $payload)
            ->assertOk()->assertJsonPath('data.id', $registrationId)->assertJsonPath('replayed', true);
        $this->withHeader('Idempotency-Key', 'synthetic-intake-001')->postJson('/api/admin/patient-registrations', [
            'form_code' => 'FORM-002', 'answers' => ['patient_name' => 'Different Synthetic Adult'],
        ])->assertStatus(409);

        self::assertSame(0, DB::table('patients')->count());
        self::assertSame(0, DB::table('rm_records')->count());
        self::assertSame('PENDING_VERIFICATION', DB::table('patient_registrations')->where('id', $registrationId)->value('status'));
        self::assertSame(1, DB::table('registration_intake_events')->where('registration_id', $registrationId)->count());
        $this->assertNoIntegrationRows(['appointments', 'payments', 'clinical_documents']);
    }

    public function test_admin_registration_list_filters_status_and_paginates_synthetic_records(): void
    {
        $this->actingAs($this->actor('admin_klinik'));
        $pendingId = $this->registration(['patient_name' => 'Synthetic Pending']);
        $rejectedId = $this->registration(['patient_name' => 'Synthetic Rejected']);
        DB::table('patient_registrations')->where('id', $rejectedId)->update(['status' => 'REJECTED']);

        $this->getJson('/api/admin/patient-registrations?status=ALL&per_page=1&page=1')
            ->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/admin/patient-registrations?status=REJECTED')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $rejectedId);
        $this->getJson('/api/admin/patient-registrations?status=UNRECOGNIZED')->assertUnprocessable();
        self::assertGreaterThan(0, $pendingId);
    }

    public function test_form_registry_lists_only_source_supported_administrative_fields_and_rejects_sensitive_or_clinical_inputs(): void
    {
        $this->actingAs($this->actor('admin_klinik'));
        $forms = $this->getJson('/api/admin/patient-registrations/forms')->assertOk()->json('data');
        self::assertSame(['FORM-001', 'FORM-002'], array_column($forms, 'code'));
        self::assertSame('fa07c9b8c8649504a8b542fc3f6149be827643b281e31ae2af5cae6a7b6063a7', $forms[0]['source_sha256']);
        self::assertStringContainsString('SOURCE VERIFIED', $forms[0]['approval_status']);
        self::assertNotContains('child_identity_number', array_column($forms[0]['fields'], 'key'));
        self::assertNotContains('main_concern', array_column($forms[0]['fields'], 'key'));

        $this->withHeader('Idempotency-Key', 'synthetic-intake-002')->postJson('/api/admin/patient-registrations', [
            'form_code' => 'FORM-002', 'answers' => ['identity_number' => 'synthetic-sensitive'],
        ])->assertUnprocessable();
        $this->withHeader('Idempotency-Key', 'synthetic-intake-003')->postJson('/api/admin/patient-registrations', [
            'form_code' => 'FORM-001', 'answers' => ['main_concern' => 'synthetic clinical text'],
        ])->assertUnprocessable();
        $this->withHeader('Idempotency-Key', 'synthetic-intake-006')->postJson('/api/admin/patient-registrations', [
            'form_code' => 'FORM-002', 'answers' => ['sex' => 'X', 'education' => 'doctorate'],
        ])->assertUnprocessable();
        self::assertSame(0, DB::table('patient_registrations')->count());
    }

    public function test_admin_klinik_can_list_view_and_update_only_pending_registration_answers(): void
    {
        $admin = $this->actor('admin_klinik');
        $this->actingAs($admin);
        $id = $this->withHeader('Idempotency-Key', 'synthetic-intake-004')->postJson('/api/admin/patient-registrations', [
            'form_code' => 'FORM-001', 'answers' => ['child_full_name' => 'Synthetic Child', 'closest_contact_phone' => '00000000'],
        ])->assertCreated()->json('data.id');
        $this->getJson('/api/admin/patient-registrations')->assertOk()->assertJsonPath('data.0.id', $id)->assertJsonPath('data.0.patient_name', 'Synthetic Child');
        config(['patient_registration.confirmation_enabled' => false]);
        $this->getJson("/api/admin/patient-registrations/{$id}")->assertOk()->assertJsonPath('data.answers.child_full_name', 'Synthetic Child')
            ->assertJsonPath('confirmation.enabled', false);
        $this->patchJson("/api/admin/patient-registrations/{$id}", ['answers' => ['child_full_name' => 'Updated Synthetic Child']])
            ->assertOk()->assertJsonPath('data.identity.patient_name', 'Updated Synthetic Child');
        $this->patchJson("/api/admin/patient-registrations/{$id}", ['status' => 'CONFIRMED', 'answers' => []])->assertUnprocessable();
        self::assertSame(2, DB::table('registration_intake_events')->where('registration_id', $id)->count());
        self::assertSame(0, DB::table('patients')->count());
        self::assertSame(0, DB::table('rm_records')->count());
    }

    public function test_therapist_psychologist_and_technical_admin_cannot_read_or_create_registrations(): void
    {
        $registration = $this->registration(['patient_name' => 'Synthetic Isolated']);
        foreach (['terapis', 'psikolog', 'system-administrator'] as $role) {
            $this->actingAs($this->actor($role));
            $this->getJson('/api/admin/patient-registrations/forms')->assertForbidden();
            $this->getJson('/api/admin/patient-registrations')->assertForbidden();
            $this->postJson('/api/admin/patient-registrations', ['form_code' => 'FORM-002', 'answers' => []])->assertForbidden();
            $this->getJson("/api/admin/patient-registrations/{$registration}")->assertForbidden();
            $this->patchJson("/api/admin/patient-registrations/{$registration}", ['answers' => ['patient_name' => 'Tampered']])->assertForbidden();
        }
        self::assertSame(1, DB::table('patient_registrations')->count());
        self::assertSame('Synthetic Isolated', json_decode(DB::table('patient_registrations')->where('id', $registration)->value('identity_data'), true)['patient_name']);
    }

    public function test_closed_confirmation_gate_leaves_pending_intake_without_patient_or_rm(): void
    {
        $admin = $this->actor('admin_klinik');
        $this->actingAs($admin);
        $id = $this->withHeader('Idempotency-Key', 'synthetic-intake-005')->postJson('/api/admin/patient-registrations', [
            'form_code' => 'FORM-002', 'answers' => ['patient_name' => 'Synthetic Pending'],
        ])->assertCreated()->json('data.id');
        config(['patient_registration.confirmation_enabled' => false]);
        $this->postJson("/api/admin/patient-registrations/{$id}/confirm")->assertStatus(503);
        self::assertSame(0, DB::table('patients')->count());
        self::assertSame(0, DB::table('rm_records')->count());
        self::assertSame('PENDING_VERIFICATION', DB::table('patient_registrations')->where('id', $id)->value('status'));
    }

    public function test_pending_confirmation_issues_one_rm_and_retry_returns_original_result(): void
    {
        $registration = $this->registration();
        $this->actingAs($this->actor('admin_klinik'));
        $first = $this->postJson("/api/admin/patient-registrations/{$registration}/confirm")->assertCreated()->json('data');
        $retry = $this->postJson("/api/admin/patient-registrations/{$registration}/confirm")->assertOk()->json('data');
        self::assertSame('CONFIRMED', $first['status']);
        self::assertSame($first['patient_id'], $retry['patient_id']);
        self::assertSame($first['rm_number'], $retry['rm_number']);
        self::assertFalse($first['replayed']);
        self::assertTrue($retry['replayed']);
        self::assertSame(1, DB::table('patients')->count());
        self::assertSame(1, DB::table('rm_records')->count());
        self::assertSame(1, DB::table('application_audit_events')->count());
        self::assertDatabaseHas('patients', ['id' => $first['patient_id'], 'patient_name' => 'Synthetic Patient']);
        $this->assertNoIntegrationRows(['appointments', 'clinical_documents']);
    }

    public function test_verified_existing_patient_reuses_rm_without_merging_or_issuing_another(): void
    {
        $patientId = (int) DB::table('patients')->insertGetId(['patient_name' => 'Synthetic Existing', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('rm_records')->insert(['patient_id' => $patientId, 'rm_number' => 'SYN-EXISTING', 'created_at' => now(), 'updated_at' => now()]);
        $registration = $this->registration(['patient_name' => 'Synthetic Existing'], $patientId);
        $this->actingAs($this->actor('admin_klinik'))->postJson("/api/admin/patient-registrations/{$registration}/confirm")
            ->assertCreated()->assertJsonPath('data.patient_id', $patientId)->assertJsonPath('data.rm_number', 'SYN-EXISTING');
        self::assertSame(1, DB::table('patients')->count());
        self::assertSame(1, DB::table('rm_records')->count());
    }

    public function test_disabled_gate_and_invalid_identity_or_state_are_rejected(): void
    {
        $registration = $this->registration();
        $this->actingAs($this->actor('admin_klinik'));
        foreach ([
            'patient_registration.confirmation_enabled' => false,
            'patient_registration.identity_fields_approved' => false,
            'patient_registration.rm_format_approved' => false,
        ] as $gate => $value) {
            config([$gate => $value]);
            $this->postJson("/api/admin/patient-registrations/{$registration}/confirm")->assertStatus(503);
        }
        config(['patient_registration.confirmation_enabled' => true, 'patient_registration.identity_fields_approved' => true,
            'patient_registration.rm_format_approved' => true]);
        $missing = $this->registration([]);
        $this->postJson("/api/admin/patient-registrations/{$missing}/confirm")->assertUnprocessable();
        DB::table('patient_registrations')->where('id', $registration)->update(['status' => 'REJECTED']);
        $this->postJson("/api/admin/patient-registrations/{$registration}/confirm")->assertStatus(409);
        self::assertSame(0, DB::table('rm_records')->count());
    }

    public function test_registration_rejects_fields_outside_the_verified_identity_allowlist(): void
    {
        try {
            DB::table('patient_registrations')->insert(['status' => 'PENDING_VERIFICATION',
                'identity_data' => json_encode(['identity_number' => 'synthetic-sensitive'], JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now()]);
            self::fail('Unapproved identity field should be rejected by the database.');
        } catch (QueryException $exception) {
            self::assertSame('23514', $exception->errorInfo[0]);
        }
    }

    public function test_migration_rollback_refuses_to_drop_registration_data(): void
    {
        $this->registration();
        $migration = require database_path('migrations/patient/2026_11_06_000003_create_patient_registration_foundation.php');
        try {
            $migration->down();
            self::fail('Rollback must refuse to discard registration records.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('Refusing to roll back', $exception->getMessage());
        }
        self::assertTrue(Schema::hasTable('patient_registrations'));
        self::assertTrue(Schema::hasTable('application_audit_events'));
    }

    public function test_audit_is_append_only_and_transaction_failure_rolls_back_domain_rows(): void
    {
        $registration = $this->registration();
        $this->actingAs($this->actor('admin_klinik'));
        DB::unprepared("CREATE FUNCTION test_fail_audit_insert() RETURNS trigger AS $$ BEGIN RAISE EXCEPTION 'synthetic audit failure'; END; $$ LANGUAGE plpgsql; CREATE TRIGGER test_fail_audit BEFORE INSERT ON application_audit_events FOR EACH ROW EXECUTE FUNCTION test_fail_audit_insert();");
        try {
            $this->withoutExceptionHandling();
            try {
                $this->postJson("/api/admin/patient-registrations/{$registration}/confirm");
                self::fail('Expected audit insert failure.');
            } catch (QueryException) {
                self::assertSame(0, DB::table('patients')->count());
                self::assertSame(0, DB::table('rm_records')->count());
            }
        } finally {
            DB::unprepared('DROP TRIGGER test_fail_audit ON application_audit_events');
            DB::unprepared('DROP FUNCTION test_fail_audit_insert()');
        }
        $this->assertSame(0, DB::table('application_audit_events')->count());
    }

    public function test_successful_confirmation_audit_rejects_update_and_delete(): void
    {
        $registration = $this->registration();
        $this->actingAs($this->actor('admin_klinik'))
            ->postJson("/api/admin/patient-registrations/{$registration}/confirm")->assertCreated();
        $event = DB::table('application_audit_events')->where('registration_id', $registration)->first();
        foreach ([
            fn () => DB::table('application_audit_events')->where('id', $event->id)->update(['event_type' => 'tampered']),
            fn () => DB::table('application_audit_events')->where('id', $event->id)->delete(),
        ] as $mutation) {
            try {
                DB::transaction($mutation);
                self::fail('Append-only audit mutation should be rejected.');
            } catch (QueryException $exception) {
                self::assertSame('55000', $exception->errorInfo[0]);
            }
        }
        self::assertSame('patient_registration.confirmed', DB::table('application_audit_events')->where('id', $event->id)->value('event_type'));
    }

    public function test_concurrent_confirmation_returns_one_patient_rm_and_audit(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('pcntl is required for the PostgreSQL concurrency check.');
        }
        $actor = $this->actor('admin_klinik');
        $registration = $this->registration();
        $actorId = $actor->id;
        DB::commit(); // Child processes must see the synthetic fixture.
        DB::unprepared("CREATE FUNCTION test_delay_registration_confirmation() RETURNS trigger AS $$ BEGIN IF OLD.status = 'PENDING_VERIFICATION' AND NEW.status = 'CONFIRMED' THEN PERFORM pg_sleep(0.6); END IF; RETURN NEW; END; $$ LANGUAGE plpgsql; CREATE TRIGGER test_delay_registration BEFORE UPDATE ON patient_registrations FOR EACH ROW EXECUTE FUNCTION test_delay_registration_confirmation();");
        $resultFiles = [tempnam(sys_get_temp_dir(), 'sitara-rm-a-'), tempnam(sys_get_temp_dir(), 'sitara-rm-b-')];
        $children = [];
        try {
            foreach ($resultFiles as $file) {
                $pid = pcntl_fork();
                if ($pid === -1) {
                    self::fail('Could not fork a PostgreSQL concurrency worker.');
                }
                if ($pid === 0) {
                    try {
                        DB::purge('pgsql');
                        $worker = User::query()->findOrFail($actorId);
                        $result = app(RegistrationConfirmationService::class)->confirm($registration, $worker);
                        file_put_contents($file, json_encode(['patient' => $result['patient']->id, 'rm' => $result['rm_record']->rm_number], JSON_THROW_ON_ERROR));
                        exit(0);
                    } catch (\Throwable $exception) {
                        file_put_contents($file, json_encode(['error' => $exception->getMessage()]));
                        exit(1);
                    }
                }
                $children[] = $pid;
            }
            foreach ($children as $pid) {
                pcntl_waitpid($pid, $status);
                self::assertTrue(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0, 'Concurrent confirmation worker failed.');
            }
            $results = array_map(fn ($file) => json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR), $resultFiles);
            self::assertSame($results[0], $results[1]);
            self::assertSame(1, DB::table('patients')->count());
            self::assertSame(1, DB::table('rm_records')->count());
            self::assertSame(1, DB::table('application_audit_events')->count());
        } finally {
            foreach ($resultFiles as $file) {
                @unlink($file);
            }
            DB::purge('pgsql');
            DB::unprepared('DROP TRIGGER IF EXISTS test_delay_registration ON patient_registrations');
            DB::unprepared('DROP FUNCTION IF EXISTS test_delay_registration_confirmation()');
            DB::unprepared('DROP TRIGGER IF EXISTS application_audit_events_immutable ON application_audit_events');
            DB::table('application_audit_events')->where('registration_id', $registration)->delete();
            DB::unprepared('CREATE TRIGGER application_audit_events_immutable BEFORE UPDATE OR DELETE ON application_audit_events FOR EACH ROW EXECUTE FUNCTION sitara_reject_application_audit_mutation()');
            DB::table('patient_registrations')->where('id', $registration)->delete();
            DB::table('rm_records')->where('patient_id', DB::table('patients')->value('id'))->delete();
            DB::table('patients')->where('id', DB::table('patients')->value('id'))->delete();
            DB::table('technical_user_roles')->where('user_id', $actorId)->delete();
            DB::table('users')->where('id', $actorId)->delete();
        }
    }
}
