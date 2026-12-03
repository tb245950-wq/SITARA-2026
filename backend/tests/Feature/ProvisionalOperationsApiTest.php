<?php

namespace Tests\Feature;

use App\Foundation\Admin\TechnicalAccess;
use App\Models\Operations\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class ProvisionalOperationsApiTest extends TestCase
{
    private User $admin;

    private User $therapist;

    private User $psychologist;

    private int $patientId;

    private int $serviceId;

    private int $profileId;

    private int $assignmentId;

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDriverName() !== 'pgsql'
            || ! str_ends_with((string) config('database.connections.pgsql.database'), '_provisional')
            || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)) {
            $this->markTestSkipped('Requires an opted-in disposable PostgreSQL *_provisional database.');
        }
        config(['provisional_operations.uat.enabled' => true, 'provisional_operations.uat.synthetic_only' => true]);
        DB::beginTransaction();

        $this->admin = $this->user('synthetic-admin');
        $this->therapist = $this->user('synthetic-therapist');
        $this->psychologist = $this->user('synthetic-psychologist');
        DB::table('technical_roles')->where('code', 'admin_klinik')->update([
            'permissions' => json_encode(TechnicalAccess::defaults('admin_klinik'), JSON_THROW_ON_ERROR),
        ]);
        DB::table('technical_user_roles')->insert(['user_id' => $this->admin->id, 'role_code' => 'admin_klinik']);
        DB::table('technical_user_roles')->insert(['user_id' => $this->therapist->id, 'role_code' => 'terapis']);
        DB::table('technical_user_roles')->insert(['user_id' => $this->psychologist->id, 'role_code' => 'psikolog']);
        foreach ([$this->admin, $this->therapist, $this->psychologist] as $actor) {
            RateLimiter::clear(sha1((string) $actor->id));
        }
        RateLimiter::clear(sha1('|127.0.0.1'));
        $this->patientId = (int) DB::table('patients')->insertGetId([]);
        DB::table('uat_patient_profiles')->insert(['patient_id' => $this->patientId, 'demo_code' => 'DEMO-UAT-TEST-'.str_pad((string) $this->patientId, 4, '0', STR_PAD_LEFT),
            'full_name' => 'Synthetic UAT Test Patient', 'date_of_birth' => '2018-01-02', 'sex' => 'female', 'created_at' => now(), 'updated_at' => now()]);
        $this->serviceId = (int) DB::table('service_catalog')->insertGetId([
            'code' => 'SYN-UAT-TEST-'.bin2hex(random_bytes(3)), 'name' => 'Synthetic UAT Test Service',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->profileId = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $this->therapist->id, 'display_name' => 'Synthetic therapist', 'profession_code' => 'OT',
            'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified', 'verified_at' => now(), 'verified_by' => $this->admin->id,
            'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('uat_practitioner_services')->insert([
            'practitioner_profile_id' => $this->profileId, 'service_id' => $this->serviceId,
            'qualification_label' => 'Synthetic test qualification', 'evidence_reference' => 'SYNTHETIC-UAT-ONLY',
            'status' => 'active', 'effective_from' => now()->subYear()->toDateString(), 'effective_to' => null,
            'recorded_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (range(1, 7) as $weekday) {
            DB::table('uat_practitioner_availability')->insert([
                'practitioner_profile_id' => $this->profileId, 'weekday' => $weekday, 'start_minute' => 0, 'end_minute' => 1440,
                'effective_from' => now()->subYear()->toDateString(), 'is_active' => true, 'recorded_by' => $this->admin->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->assignmentId = (int) DB::table('patient_practitioner_assignments')->insertGetId([
            'patient_id' => $this->patientId, 'practitioner_profile_id' => $this->profileId, 'service_id' => $this->serviceId,
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'assigned_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('patient_service_enrollments')->insert([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'status' => 'active',
            'effective_from' => now()->subDay()->toDateString(), 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql' && DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    private function user(string $prefix): User
    {
        $user = new User;
        $user->forceFill(['email' => $prefix.'-'.bin2hex(random_bytes(5)).'@example.invalid',
            'name' => ucfirst($prefix), 'password' => 'Synthetic-only!123', 'is_active' => true])->save();

        return $user;
    }

    private function appointment(string $at): Appointment
    {
        DB::table('uat_practitioner_services')->updateOrInsert(
            ['practitioner_profile_id' => $this->profileId, 'service_id' => $this->serviceId],
            ['qualification_label' => 'Synthetic test qualification', 'evidence_reference' => 'SYNTHETIC-UAT-ONLY',
                'status' => 'active', 'effective_from' => now()->subYear()->toDateString(), 'effective_to' => null,
                'recorded_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now()]
        );

        return Appointment::query()->create([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'assignment_id' => $this->assignmentId,
            'starts_at' => $at, 'duration_minutes' => 45, 'buffer_minutes' => 15,
            'status' => 'scheduled', 'created_by' => $this->admin->id,
        ]);
    }

    public function test_api_is_closed_when_synthetic_gate_is_off(): void
    {
        config(['provisional_operations.uat.enabled' => false]);
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/operations/appointments')->assertNotFound();
    }

    public function test_profile_password_change_requires_current_password_and_confirmation(): void
    {
        $this->actingAs($this->admin, 'sanctum')->putJson('/api/provisional-uat/profile', [
            'name' => $this->admin->name,
            'current_password' => 'wrong-synthetic-password',
            'new_password' => 'New-Synthetic-Password-123',
            'new_password_confirmation' => 'New-Synthetic-Password-123',
        ])->assertUnprocessable();
        $this->assertTrue(Hash::check('Synthetic-only!123', $this->admin->fresh()->password));

        $this->putJson('/api/provisional-uat/profile', [
            'name' => 'Synthetic admin updated',
            'current_password' => 'Synthetic-only!123',
            'new_password' => 'New-Synthetic-Password-123',
            'new_password_confirmation' => 'New-Synthetic-Password-123',
        ])->assertOk()->assertJsonPath('data.name', 'Synthetic admin updated');
        $this->assertTrue(Hash::check('New-Synthetic-Password-123', $this->admin->fresh()->password));
    }

    public function test_notification_center_tracks_private_reads_and_in_app_preference(): void
    {
        $eventId = (int) DB::table('administrative_session_history')->insertGetId([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'actor_id' => $this->admin->id,
            'event_type' => 'synthetic_notification_test', 'result' => 'success', 'occurred_at' => now(),
            'metadata' => json_encode(['synthetic' => true], JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/notifications')->assertOk()
            ->assertJsonPath('unread_count', 1)->assertJsonPath('preferences.in_app_enabled', true)
            ->assertJsonPath('preferences.categories.administration', true)
            ->assertJsonPath('preferences.external_channels_enabled', false)->assertJsonPath('data.0.id', $eventId)
            ->assertJsonPath('data.0.read_at', null);

        $this->putJson('/api/provisional-uat/notifications/preferences', ['categories' => [
            'appointments' => true, 'clinical' => false, 'patients' => false, 'administration' => false,
        ]])->assertOk()->assertJsonPath('data.categories.appointments', true);
        $this->getJson('/api/provisional-uat/notifications')->assertOk()->assertJsonCount(0, 'data')
            ->assertJsonPath('preferences.in_app_enabled', true);
        $this->putJson('/api/provisional-uat/notifications/preferences', ['categories' => [
            'appointments' => true, 'clinical' => true, 'patients' => true, 'administration' => true,
        ]])->assertOk();
        $this->getJson('/api/provisional-uat/notifications')->assertOk()->assertJsonPath('data.0.id', $eventId);

        $this->postJson('/api/provisional-uat/notifications/'.$eventId.'/read')->assertOk()
            ->assertJsonPath('data.history_event_id', $eventId);
        $firstReadAt = DB::table('uat_notification_reads')->where('user_id', $this->admin->id)
            ->where('history_event_id', $eventId)->value('read_at');
        $this->postJson('/api/provisional-uat/notifications/'.$eventId.'/read')->assertOk();
        $this->assertSame($firstReadAt, DB::table('uat_notification_reads')->where('user_id', $this->admin->id)
            ->where('history_event_id', $eventId)->value('read_at'));
        $this->getJson('/api/provisional-uat/notifications')->assertOk()->assertJsonPath('unread_count', 0)
            ->assertJsonPath('data.0.read_at', $firstReadAt);

        $other = $this->user('other-notification-user');
        $this->actingAs($other, 'sanctum')->getJson('/api/provisional-uat/notifications')->assertOk()
            ->assertJsonCount(0, 'data')->assertJsonPath('unread_count', 0);
        $this->postJson('/api/provisional-uat/notifications/'.$eventId.'/read')->assertNotFound();

        $this->actingAs($this->admin, 'sanctum')->putJson('/api/provisional-uat/notifications/preferences', ['in_app_enabled' => false])
            ->assertOk()->assertJsonPath('data.in_app_enabled', false)->assertJsonPath('data.external_channels_enabled', false);
        $this->getJson('/api/provisional-uat/notifications')->assertOk()->assertJsonCount(0, 'data')
            ->assertJsonPath('unread_count', 0)->assertJsonPath('preferences.in_app_enabled', false);
        $this->putJson('/api/provisional-uat/notifications/preferences', ['in_app_enabled' => 'sometimes'])->assertUnprocessable();
        $this->putJson('/api/provisional-uat/notifications/preferences', ['in_app_enabled' => true])->assertOk();
        $this->getJson('/api/provisional-uat/notifications')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.read_at', $firstReadAt);

        $secondEventId = (int) DB::table('administrative_session_history')->insertGetId([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'actor_id' => $this->admin->id,
            'event_type' => 'synthetic_notification_test_second', 'result' => 'success', 'occurred_at' => now()->addSecond(),
            'metadata' => json_encode(['synthetic' => true], JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->postJson('/api/provisional-uat/notifications/read-all')->assertOk()->assertJsonPath('data.marked_count', 1);
        $this->getJson('/api/provisional-uat/notifications')->assertOk()->assertJsonPath('unread_count', 0)
            ->assertJsonPath('data.0.id', $secondEventId);
    }

    public function test_administrative_endpoints_reject_practitioner_roles_across_module_boundaries(): void
    {
        $invoiceCount = DB::table('uat_invoices')->count();
        $packageCount = DB::table('uat_therapy_packages')->count();
        $enrollmentCount = DB::table('patient_service_enrollments')->where('patient_id', $this->patientId)->count();
        $practitionerRoles = [$this->therapist, $this->psychologist];
        $adminReads = [
            '/api/provisional-uat/dashboard', '/api/provisional-uat/operations/appointments/options',
            '/api/provisional-uat/patients/options', '/api/provisional-uat/practitioners',
            '/api/provisional-uat/packages', '/api/provisional-uat/package-catalog',
            '/api/provisional-uat/invoices', '/api/provisional-uat/reminders',
            '/api/provisional-uat/reminder-templates',
            '/api/provisional-uat/payments/reconciliation?from='.now()->toDateString().'&to='.now()->toDateString(),
            '/api/provisional-uat/reports/operations?from='.now()->toDateString().'&to='.now()->toDateString(),
            '/api/provisional-uat/reports/operations.csv?from='.now()->toDateString().'&to='.now()->toDateString(),
            '/api/provisional-uat/imports', '/api/provisional-uat/imports/999', '/api/provisional-uat/settings/scheduling',
        ];
        foreach ($practitionerRoles as $practitioner) {
            foreach ($adminReads as $url) {
                $this->actingAs($practitioner, 'sanctum')->getJson($url)->assertForbidden();
            }
        }

        $adminWrites = [
            ['POST', '/api/provisional-uat/operations/appointments', [
                'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
                'practitioner_profile_id' => $this->profileId, 'assignment_id' => $this->assignmentId,
                'starts_at' => now()->addDay()->setTime(10, 0)->toIso8601String(),
                'duration_minutes' => 45, 'buffer_minutes' => 15,
            ]],
            ['POST', '/api/provisional-uat/operations/appointments/999/reschedule', [
                'starts_at' => now()->addDays(2)->startOfDay()->addHours(10)->toIso8601String(),
                'reason' => 'Synthetic role boundary check',
            ]],
            ['POST', '/api/provisional-uat/operations/appointments/999/cancel', [
                'reason' => 'Synthetic role boundary check',
            ]],
            ['POST', '/api/provisional-uat/invoices', []],
            ['POST', '/api/provisional-uat/invoices/999/payments', []],
            ['POST', '/api/provisional-uat/payments/999/decision', []],
            ['POST', '/api/provisional-uat/payments/1/refunds', []],
            ['POST', '/api/provisional-uat/packages', []],
            ['POST', '/api/provisional-uat/packages/999/consume', []],
            ['POST', '/api/provisional-uat/package-events/999/reverse', []],
            ['POST', '/api/provisional-uat/package-catalog', []],
            ['PATCH', '/api/provisional-uat/package-catalog/999', []],
            ['PATCH', '/api/provisional-uat/packages/999/expiry', []],
            ['POST', '/api/provisional-uat/reminders', []],
            ['POST', '/api/provisional-uat/reminders/999/simulate', []],
            ['POST', '/api/provisional-uat/reminder-templates', []],
            ['PATCH', '/api/provisional-uat/reminder-templates/999', []],
            ['POST', '/api/provisional-uat/imports/dry-run', []],
            ['POST', '/api/provisional-uat/imports/999/commit', []],
            ['POST', '/api/provisional-uat/imports/999/rollback', []],
            ['POST', '/api/provisional-uat/practitioners', []],
            ['PATCH', '/api/provisional-uat/practitioners/999/account', []],
            ['POST', '/api/provisional-uat/practitioners/999/credential-reset', []],
            ['PUT', '/api/provisional-uat/settings/scheduling', []],
            ['POST', '/api/provisional-uat/patients/'.$this->patientId.'/enrollments', []],
            ['POST', '/api/provisional-uat/patients/'.$this->patientId.'/enrollments/999/close', []],
            ['POST', '/api/provisional-uat/patients/'.$this->patientId.'/assignments', []],
            ['POST', '/api/provisional-uat/patients/'.$this->patientId.'/reminder-consent', []],
            ['POST', '/api/provisional-uat/registrations/999/associate', []],
            ['POST', '/api/provisional-uat/registrations/999/confirm', []],
            ['PATCH', '/api/provisional-uat/practitioners/999', []],
            ['PUT', '/api/provisional-uat/practitioners/999/qualification', []],
            ['POST', '/api/provisional-uat/assignments/999/revoke', []],
        ];
        foreach ($practitionerRoles as $practitioner) {
            foreach ($adminWrites as [$method, $url, $payload]) {
                $response = match ($method) {
                    'POST' => $this->actingAs($practitioner, 'sanctum')->postJson($url, $payload),
                    'PUT' => $this->actingAs($practitioner, 'sanctum')->putJson($url, $payload),
                    'PATCH' => $this->actingAs($practitioner, 'sanctum')->patchJson($url, $payload),
                };
                self::assertSame(403, $response->status(), "{$method} {$url} must be clinic-admin-only for {$practitioner->email}.");
            }
        }
        $this->assertSame($invoiceCount, DB::table('uat_invoices')->count());
        $this->assertSame($packageCount, DB::table('uat_therapy_packages')->count());
        $this->assertSame($enrollmentCount, DB::table('patient_service_enrollments')->where('patient_id', $this->patientId)->count());
    }

    public function test_concurrent_simulated_payments_cannot_overpay_one_invoice(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('The isolated parallel payment test requires process support.');
        }

        $invoice = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/invoices', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'amount_minor' => 10000,
        ])->assertCreated()->json('data');

        // The two independent workers must see the committed invoice and race
        // through the real controller transaction and invoice row lock.
        DB::commit();
        DB::beginTransaction();
        $worker = base_path('tests/Support/concurrent-payment-worker.php');
        $first = new Process([PHP_BINARY, $worker, (string) $invoice['id'], (string) $this->admin->id]);
        $second = new Process([PHP_BINARY, $worker, (string) $invoice['id'], (string) $this->admin->id]);
        $first->start();
        $second->start();
        $first->wait();
        $second->wait();
        $outcomes = [$first->getOutput(), $second->getOutput()];
        sort($outcomes);

        $this->assertSame(["ACCEPTED\n", "REJECTED\n"], $outcomes);
        $payments = DB::table('uat_payment_simulations')->where('invoice_id', $invoice['id']);
        $this->assertSame(1, (clone $payments)->count());
        $this->assertSame(10000, (int) (clone $payments)->sum('amount_minor'));

        DB::table('uat_payment_simulations')->where('invoice_id', $invoice['id'])->delete();
        DB::table('uat_invoices')->where('id', $invoice['id'])->delete();
        DB::commit();
        DB::beginTransaction();
    }

    public function test_concurrent_simulated_refunds_cannot_refund_more_than_a_payment(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('The isolated parallel refund test requires process support.');
        }

        $invoice = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/invoices', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'amount_minor' => 10000,
        ])->assertCreated()->json('data');
        $payment = $this->postJson('/api/provisional-uat/invoices/'.$invoice['id'].'/payments', [
            'amount_minor' => 10000, 'method_code' => 'synthetic_transfer',
        ])->assertCreated()->json('data');
        $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/decision', [
            'decision' => 'verify', 'reason' => 'Synthetic refund concurrency fixture verified',
        ])->assertOk();

        DB::commit();
        DB::beginTransaction();
        $worker = base_path('tests/Support/concurrent-refund-worker.php');
        $reason = 'Synthetic concurrent refund race';
        $first = new Process([PHP_BINARY, $worker, (string) $payment['id'], (string) $this->admin->id,
            '7000', $reason, (string) Str::uuid()]);
        $second = new Process([PHP_BINARY, $worker, (string) $payment['id'], (string) $this->admin->id,
            '7000', $reason, (string) Str::uuid()]);
        $first->start();
        $second->start();
        $first->wait();
        $second->wait();
        $outcomes = [$first->getOutput(), $second->getOutput()];
        sort($outcomes);

        $this->assertSame(["ACCEPTED\n", "REJECTED\n"], $outcomes);
        $refunds = DB::table('uat_payment_refund_simulations')->where('payment_id', $payment['id']);
        $this->assertSame(1, (clone $refunds)->count());
        $this->assertSame(7000, (int) (clone $refunds)->sum('amount_minor'));

        DB::table('uat_payment_refund_simulations')->where('payment_id', $payment['id'])->delete();
        DB::table('uat_payment_simulations')->where('id', $payment['id'])->delete();
        DB::table('uat_invoices')->where('id', $invoice['id'])->delete();
        DB::commit();
        DB::beginTransaction();
    }

    public function test_appointment_list_filters_and_never_returns_patients_without_demo_profiles(): void
    {
        $from = now()->subDay()->toDateString();
        $to = now()->addDay()->toDateString();
        $appointment = $this->appointment(now()->addHours(4)->startOfMinute()->toIso8601String());
        $nonDemoPatientId = (int) DB::table('patients')->insertGetId([]);
        $nonDemoAppointment = Appointment::query()->create([
            'patient_id' => $nonDemoPatientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'assignment_id' => $this->assignmentId,
            'starts_at' => now()->addHours(5)->startOfMinute(), 'duration_minutes' => 45,
            'buffer_minutes' => 15, 'status' => 'scheduled', 'created_by' => $this->admin->id,
        ]);
        $this->actingAs($this->admin, 'sanctum');
        $reportBeforeExternal = $this->getJson('/api/provisional-uat/reports/operations?from='.$from.'&to='.$to)
            ->assertOk()->json('data.appointments_total');

        $externalPractitioner = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $this->user('external-practitioner')->id, 'display_name' => 'External practitioner',
            'profession_code' => 'OT', 'credential_reference' => 'EXTERNAL-REF', 'verification_status' => 'verified',
            'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $externalAssignment = (int) DB::table('patient_practitioner_assignments')->insertGetId([
            'patient_id' => $this->patientId, 'practitioner_profile_id' => $externalPractitioner, 'service_id' => $this->serviceId,
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'assigned_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $externalAppointment = $this->appointment(now()->addHours(6)->startOfMinute()->toIso8601String());
        $externalAppointment->forceFill(['practitioner_profile_id' => $externalPractitioner, 'assignment_id' => $externalAssignment])->save();

        foreach ([$nonDemoAppointment, $externalAppointment] as $outOfScopeAppointment) {
            $id = $outOfScopeAppointment->id;
            $this->putJson("/api/provisional-uat/operations/appointments/{$id}/attendance", ['status' => 'present'])
                ->assertNotFound();
            $this->postJson("/api/provisional-uat/operations/appointments/{$id}/reschedule", [
                'starts_at' => now()->addDays(20)->toIso8601String(), 'reason' => 'Synthetic UAT boundary check',
            ])->assertNotFound();
            $this->postJson("/api/provisional-uat/operations/appointments/{$id}/cancel", [
                'reason' => 'Synthetic UAT boundary check',
            ])->assertNotFound();
            $this->assertDatabaseHas('appointments', ['id' => $id, 'status' => 'scheduled']);
            $this->assertDatabaseMissing('appointment_attendance', ['appointment_id' => $id]);
            $this->assertDatabaseMissing('administrative_session_history', ['appointment_id' => $id]);
        }

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/operations/appointments?'.http_build_query([
            'from' => $from, 'to' => $to, 'status' => 'scheduled', 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'q' => 'Synthetic UAT Test Patient',
        ]))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $appointment->id);

        $options = $this->getJson('/api/provisional-uat/operations/appointments/options')->assertOk();
        $this->assertContains($this->assignmentId, array_column($options->json('data'), 'assignment_id'));
        $this->assertNotContains($externalAssignment, array_column($options->json('data'), 'assignment_id'));
        $this->getJson('/api/provisional-uat/reports/operations?from='.$from.'&to='.$to)->assertOk()
            ->assertJsonPath('data.appointments_total', $reportBeforeExternal);

        $this->getJson('/api/provisional-uat/operations/appointments?from=2099-12-31&to=2000-01-01')->assertUnprocessable();
    }

    public function test_operational_report_validates_period_and_csv_export_uses_selected_dates(): void
    {
        $this->actingAs($this->admin, 'sanctum');
        $report = $this->getJson('/api/provisional-uat/reports/operations?from=2026-10-01&to=2026-10-31')
            ->assertOk()->json('data');
        $this->assertSame(['from' => '2026-10-01', 'to' => '2026-10-31'], $report['period']);
        $this->assertArrayHasKey('package_movements_in_period', $report);

        $this->getJson('/api/provisional-uat/reports/operations?from=not-a-date&to=2026-10-31')->assertStatus(422);
        $this->getJson('/api/provisional-uat/reports/operations?from=2026-11-01&to=2026-10-31')->assertStatus(422);

        $csv = $this->get('/api/provisional-uat/reports/operations.csv?from=2026-10-01&to=2026-10-31')
            ->assertOk()->streamedContent();
        $this->assertStringContainsString('demo_patient_code,service_code,starts_at,appointment_status,attendance_status', $csv);
        $this->assertStringNotContainsString((string) DB::table('uat_patient_profiles')->where('patient_id', $this->patientId)->value('demo_code'), $csv);
    }

    public function test_operational_report_aggregates_current_synthetic_appointment_package_and_payment_data(): void
    {
        // Fix the test clock at midday so the appointment and report period
        // share a date even when the suite runs near UTC midnight.
        CarbonImmutable::setTestNow(CarbonImmutable::now()->setTime(12, 0));
        $this->actingAs($this->admin, 'sanctum');
        $today = now()->toDateString();
        $before = $this->getJson('/api/provisional-uat/reports/operations?from='.$today.'&to='.$today)
            ->assertOk()->json('data');
        $appointment = $this->appointment(now()->subHour()->startOfMinute()->toIso8601String());
        $this->actingAs($this->therapist, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/attendance', [
            'status' => 'present',
        ])->assertOk();

        $this->actingAs($this->admin, 'sanctum');
        $package = $this->postJson('/api/provisional-uat/packages', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'sessions' => 5, 'effective_from' => $today,
        ])->assertCreated()->json('data');
        $this->postJson('/api/provisional-uat/packages/'.$package['id'].'/consume', [
            'appointment_id' => $appointment->id, 'reason' => 'Consume one synthetic attended session for report QA',
        ])->assertOk()->assertJsonPath('remaining_sessions', 4);
        $invoice = $this->postJson('/api/provisional-uat/invoices', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'amount_minor' => 125000,
        ])->assertCreated()->json('data');
        $payment = $this->postJson('/api/provisional-uat/invoices/'.$invoice['id'].'/payments', [
            'amount_minor' => 75000, 'method_code' => 'synthetic_transfer',
        ])->assertCreated()->json('data');
        $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/decision', [
            'decision' => 'verify', 'reason' => 'Verify synthetic report aggregate fixture',
        ])->assertOk();

        $after = $this->getJson('/api/provisional-uat/reports/operations?from='.$today.'&to='.$today)
            ->assertOk()->assertJsonPath('data.synthetic_only', true)->json('data');
        $this->assertSame($before['appointments_total'] + 1, $after['appointments_total']);
        $countFor = static fn (array $rows, string $key, string $value, string $count): int => (int) (collect($rows)->firstWhere($key, $value)[$count] ?? 0);
        $this->assertSame(
            $countFor($before['attendance_by_status'], 'status', 'present', 'total') + 1,
            $countFor($after['attendance_by_status'], 'status', 'present', 'total'),
        );
        $this->assertSame(
            $countFor($before['service_utilization'], 'code', DB::table('service_catalog')->where('id', $this->serviceId)->value('code'), 'appointments') + 1,
            $countFor($after['service_utilization'], 'code', DB::table('service_catalog')->where('id', $this->serviceId)->value('code'), 'appointments'),
        );
        $this->assertSame(4, (int) collect($after['package_balances'])->firstWhere('package_code', $package['package_code'])['balance']);
        foreach (['allocation', 'consumption'] as $eventType) {
            $this->assertSame(
                $countFor($before['package_movements_in_period'], 'event_type', $eventType, 'events') + 1,
                $countFor($after['package_movements_in_period'], 'event_type', $eventType, 'events'),
            );
        }
        $this->assertSame($before['simulated_payment_total_minor'] + 75000, $after['simulated_payment_total_minor']);

        $csv = $this->get('/api/provisional-uat/reports/operations.csv?from='.$today.'&to='.$today)->assertOk()->streamedContent();
        $this->assertStringContainsString((string) DB::table('uat_patient_profiles')->where('patient_id', $this->patientId)->value('demo_code'), $csv);
        $this->assertStringContainsString('present', $csv);
    }

    public function test_admin_can_manage_synthetic_practitioner_profile_and_service_qualification(): void
    {
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/practitioners?per_page=100&q='.urlencode($this->therapist->email))
            ->assertOk()->assertJsonPath('synthetic_only', true)
            ->assertJsonFragment(['id' => $this->profileId, 'display_name' => 'Synthetic therapist']);

        $this->patchJson('/api/provisional-uat/practitioners/'.$this->profileId, [
            'display_name' => 'Synthetic therapist updated', 'profession_code' => 'terapis',
        ])->assertOk()->assertJsonPath('data.display_name', 'Synthetic therapist updated');

        $this->putJson('/api/provisional-uat/practitioners/'.$this->profileId.'/qualification', [
            'service_id' => $this->serviceId, 'qualification_label' => 'Synthetic OT qualification', 'status' => 'active',
            'effective_from' => now()->toDateString(), 'effective_to' => now()->addDays(20)->toDateString(),
        ])->assertOk()->assertJsonPath('data.evidence_reference', 'SYNTHETIC-UAT-ONLY')
            ->assertJsonPath('data.effective_to', now()->addDays(20)->toDateString());
        $this->assertDatabaseHas('uat_practitioner_services', [
            'practitioner_profile_id' => $this->profileId, 'service_id' => $this->serviceId, 'status' => 'active',
        ]);
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/patients/'.$this->patientId.'/assignments', [
            'service_id' => $this->serviceId, 'practitioner_profile_id' => $this->profileId,
            'effective_from' => now()->addDays(21)->toDateString(),
        ])->assertUnprocessable();
        $this->putJson('/api/provisional-uat/practitioners/'.$this->profileId.'/qualification', [
            'service_id' => $this->serviceId, 'qualification_label' => 'Invalid window', 'status' => 'active',
            'effective_from' => now()->addDays(2)->toDateString(), 'effective_to' => now()->toDateString(),
        ])->assertUnprocessable();
        $options = $this->getJson('/api/provisional-uat/patients/options?effective_on='.now()->addDays(21)->toDateString())
            ->assertOk()->json('data.practitioners');
        $this->assertNotContains(
            ['id' => $this->profileId, 'service_id' => $this->serviceId],
            array_map(fn (array $practitioner): array => [
                'id' => $practitioner['id'], 'service_id' => $practitioner['service_id'],
            ], $options),
            'An expired synthetic qualification must not appear in practitioner options.',
        );
        $this->getJson('/api/provisional-uat/patients/options?effective_on=not-a-date')->assertUnprocessable();
        $this->putJson('/api/provisional-uat/practitioners/'.$this->profileId.'/qualification', [
            'service_id' => $this->serviceId, 'qualification_label' => 'Synthetic OT qualification', 'status' => 'inactive',
            'effective_from' => now()->toDateString(), 'effective_to' => now()->addDays(20)->toDateString(),
        ])->assertOk()->assertJsonPath('data.status', 'inactive');
        $this->assertDatabaseHas('administrative_audit_events', ['entity' => 'practitioner', 'entity_id' => $this->profileId]);
        $this->assertDatabaseHas('administrative_audit_events', ['entity' => 'uat_qualification']);
    }

    public function test_practitioner_management_is_admin_only_and_never_mutates_non_synthetic_profiles(): void
    {
        $this->actingAs($this->therapist, 'sanctum')->getJson('/api/provisional-uat/practitioners')->assertForbidden();
        $externalUser = $this->user('non-synthetic-practitioner');
        $realish = DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $externalUser->id, 'display_name' => 'Non synthetic profile',
            'profession_code' => 'OT', 'credential_reference' => 'EXTERNAL-REF', 'verification_status' => 'unverified',
            'operational_enabled' => false, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->admin, 'sanctum')->patchJson('/api/provisional-uat/practitioners/'.$realish, [
            'operational_enabled' => true,
        ])->assertNotFound();
        $this->patchJson('/api/provisional-uat/practitioners/'.$realish.'/account', ['active' => false])->assertNotFound();
        $this->postJson('/api/provisional-uat/practitioners/'.$realish.'/credential-reset', [
            'password' => 'Synthetic-UAT-Reset-2026!', 'password_confirmation' => 'Synthetic-UAT-Reset-2026!',
        ])->assertNotFound();
        $this->putJson('/api/provisional-uat/practitioners/'.$realish.'/qualification', [
            'service_id' => $this->serviceId, 'qualification_label' => 'Synthetic-only qualification attempt',
            'status' => 'active', 'effective_from' => now()->toDateString(),
        ])->assertNotFound();
        $this->assertTrue((bool) DB::table('users')->where('id', $externalUser->id)->value('is_active'));
        $this->assertDatabaseHas('practitioner_profiles', [
            'id' => $realish, 'credential_reference' => 'EXTERNAL-REF', 'verification_status' => 'unverified',
            'operational_enabled' => false,
        ]);
        $this->assertDatabaseMissing('uat_practitioner_services', ['practitioner_profile_id' => $realish]);

        $nonSyntheticPatientId = (int) DB::table('patients')->insertGetId([]);
        $nonSyntheticAssignmentId = (int) DB::table('patient_practitioner_assignments')->insertGetId([
            'patient_id' => $nonSyntheticPatientId, 'practitioner_profile_id' => $realish, 'service_id' => $this->serviceId,
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'assigned_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->postJson('/api/provisional-uat/assignments/'.$nonSyntheticAssignmentId.'/revoke', [
            'reason' => 'Synthetic UAT should not change this record',
        ])->assertNotFound();
        $this->assertDatabaseHas('patient_practitioner_assignments', ['id' => $nonSyntheticAssignmentId, 'status' => 'active']);
        $this->assertDatabaseMissing('patient_assignment_events', ['assignment_id' => $nonSyntheticAssignmentId]);
    }

    public function test_admin_can_transfer_patient_assignment_with_reasoned_history(): void
    {
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/assignments/'.$this->assignmentId.'/revoke', [
            'reason' => 'Transfer to another synthetic therapist',
        ])->assertOk()->assertJsonPath('data.status', 'revoked');
        $replacementUser = $this->user('replacement-practitioner');
        $replacementProfile = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $replacementUser->id, 'display_name' => 'Replacement synthetic therapist', 'profession_code' => 'OT',
            'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified',
            'verified_at' => now(), 'verified_by' => $this->admin->id, 'operational_enabled' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('uat_practitioner_services')->insert([
            'practitioner_profile_id' => $replacementProfile, 'service_id' => $this->serviceId,
            'qualification_label' => 'Synthetic transfer qualification', 'evidence_reference' => 'SYNTHETIC-UAT-ONLY',
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'effective_to' => null,
            'recorded_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->postJson('/api/provisional-uat/patients/'.$this->patientId.'/assignments', [
            'service_id' => $this->serviceId, 'practitioner_profile_id' => $replacementProfile,
            'effective_from' => now()->toDateString(),
        ])->assertCreated()->assertJsonPath('data.practitioner_profile_id', $replacementProfile);
        $this->assertDatabaseHas('patient_assignment_events', [
            'assignment_id' => $this->assignmentId, 'event_type' => 'revoked', 'reason' => 'Transfer to another synthetic therapist',
        ]);
        $this->getJson('/api/provisional-uat/patients/'.$this->patientId)->assertOk()
            ->assertJsonCount(2, 'data.assignment_history')
            ->assertJsonFragment(['event_type' => 'revoked', 'reason' => 'Transfer to another synthetic therapist'])
            ->assertJsonFragment(['event_type' => 'assigned', 'practitioner' => 'Replacement synthetic therapist']);
    }

    public function test_admin_can_create_and_list_only_synthetic_references(): void
    {
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/operations/appointments/options')
            ->assertOk()->assertJsonFragment([
                'assignment_id' => $this->assignmentId, 'patient_reference' => 'SYN-PAT-'.$this->patientId,
            ]);

        $created = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/operations/appointments', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'assignment_id' => $this->assignmentId,
            'starts_at' => now()->addDay()->setTime(10, 0)->toIso8601String(),
            'duration_minutes' => 45, 'buffer_minutes' => 15,
        ]);
        $this->assertSame(201, $created->status(), $created->getContent());
        $created->assertJsonPath('data.patient_reference', 'SYN-PAT-'.$this->patientId);

        DB::table('uat_practitioner_services')->where('practitioner_profile_id', $this->profileId)
            ->where('service_id', $this->serviceId)->update(['effective_to' => now()->addDay()->toDateString()]);
        $this->postJson('/api/provisional-uat/operations/appointments', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'assignment_id' => $this->assignmentId,
            'starts_at' => now()->addDays(2)->setTime(10, 0)->toIso8601String(),
            'duration_minutes' => 45, 'buffer_minutes' => 15,
        ])->assertForbidden();

        $response = $this->getJson('/api/provisional-uat/operations/appointments')->assertOk();
        $this->assertStringNotContainsString('name', strtolower($response->getContent()));
        $this->assertArrayNotHasKey('patient_name', $response->json('data.0'));
        $this->assertDatabaseHas('administrative_session_history', ['patient_id' => $this->patientId, 'event_type' => 'appointment_created']);
    }

    public function test_practitioner_directory_does_not_expose_external_qualification_cross_references(): void
    {
        $externalServiceId = (int) DB::table('service_catalog')->insertGetId([
            'code' => 'EXTERNAL-'.bin2hex(random_bytes(4)), 'name' => 'External service must stay hidden',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('uat_practitioner_services')->insert([
            'practitioner_profile_id' => $this->profileId, 'service_id' => $externalServiceId,
            'qualification_label' => 'External qualification must stay hidden', 'evidence_reference' => 'EXTERNAL-REF',
            'status' => 'active', 'effective_from' => now()->subYear()->toDateString(), 'recorded_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/practitioners?per_page=100&q='.urlencode($this->therapist->email))->assertOk();
        $practitioner = collect($response->json('data.data'))->firstWhere('id', $this->profileId);
        $this->assertNotNull($practitioner, $response->getContent());
        $this->assertSame([$this->serviceId], array_column($practitioner['qualifications'], 'service_id'));
        $this->assertStringNotContainsString('External service must stay hidden', $response->getContent());
        $this->assertStringNotContainsString('External qualification must stay hidden', $response->getContent());
    }

    public function test_practitioner_directory_paginates_synthetic_records_from_postgresql(): void
    {
        $token = 'UAT-PAGE-'.strtoupper(bin2hex(random_bytes(4)));
        foreach (range(1, 21) as $number) {
            $user = $this->user('pagination-'.$number);
            DB::table('practitioner_profiles')->insert([
                'user_id' => $user->id,
                'display_name' => $token.' Practitioner '.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'profession_code' => 'OT',
                'credential_reference' => 'SYNTHETIC-UAT-ONLY',
                'verification_status' => 'unverified',
                'operational_enabled' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $firstPage = $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/practitioners?per_page=20&q='.$token)
            ->assertOk()->json('data');
        $this->assertSame(20, count($firstPage['data']));
        $this->assertSame(1, $firstPage['current_page']);
        $this->assertSame(2, $firstPage['last_page']);
        $this->assertSame(21, $firstPage['total']);

        $secondPage = $this->getJson('/api/provisional-uat/practitioners?per_page=20&page=2&q='.$token)
            ->assertOk()->json('data');
        $this->assertSame(1, count($secondPage['data']));
        $this->assertSame(2, $secondPage['current_page']);
        $this->assertSame($token.' Practitioner 21', $secondPage['data'][0]['display_name']);
    }

    public function test_practitioner_list_is_assignment_scoped_and_cross_practitioner_denied(): void
    {
        $appointment = $this->appointment(now()->addHours(4)->startOfMinute()->toIso8601String());
        $this->actingAs($this->therapist, 'sanctum')->getJson('/api/provisional-uat/operations/appointments')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $appointment->id);

        $other = $this->user('other-practitioner');
        $profile = DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $other->id, 'display_name' => 'Other synthetic therapist', 'profession_code' => 'OT',
            'verification_status' => 'verified', 'verified_at' => now(), 'verified_by' => $this->admin->id,
            'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->getJson('/api/provisional-uat/operations/appointments/options')->assertForbidden();
        $this->actingAs($other, 'sanctum')->getJson('/api/provisional-uat/operations/appointments')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($other, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/attendance', ['status' => 'present'])->assertForbidden();
        $this->assertGreaterThan(0, $profile);
    }

    public function test_patient_contact_edit_is_audited_admin_only_and_demo_scoped(): void
    {
        $guardianId = (int) DB::table('uat_patient_guardians')->insertGetId([
            'patient_id' => $this->patientId, 'full_name' => 'Guardian before edit', 'relationship_code' => 'mother',
            'contact_phone' => '+6281100000001', 'is_primary' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $payload = ['contact_phone' => '+6281200000002', 'guardian_name' => 'Synthetic guardian updated',
            'guardian_relationship' => 'mother', 'guardian_phone' => '+6281200000003'];
        $this->actingAs($this->admin, 'sanctum')->putJson("/api/provisional-uat/patients/{$this->patientId}/contacts", $payload)
            ->assertOk()->assertJsonPath('data.guardian.full_name', 'Synthetic guardian updated');
        $this->assertSame('+6281200000002', DB::table('uat_patient_profiles')->where('patient_id', $this->patientId)->value('contact_phone'));
        $this->assertSame('+6281200000002', DB::table('patients')->where('id', $this->patientId)->value('phone'));
        $this->assertSame('+6281200000003', DB::table('uat_patient_guardians')->where('id', $guardianId)->value('contact_phone'));
        $audit = DB::table('administrative_audit_events')->where('action', 'uat.patient.contacts.updated')
            ->where('entity_id', $this->patientId)->first();
        $this->assertNotNull($audit);
        $this->assertSame($this->admin->id, (int) $audit->actor_id);

        $outsidePatient = (int) DB::table('patients')->insertGetId([]);
        DB::table('uat_patient_profiles')->insert(['patient_id' => $outsidePatient, 'demo_code' => 'LEGACY-CONTACT-'.bin2hex(random_bytes(3)),
            'full_name' => 'Outside synthetic scope', 'created_at' => now(), 'updated_at' => now()]);
        $auditCount = DB::table('administrative_audit_events')->where('action', 'uat.patient.contacts.updated')->count();
        $this->putJson("/api/provisional-uat/patients/{$outsidePatient}/contacts", $payload)->assertNotFound();
        $this->assertSame($auditCount, DB::table('administrative_audit_events')->where('action', 'uat.patient.contacts.updated')->count());

        $this->actingAs($this->therapist, 'sanctum')
            ->putJson("/api/provisional-uat/patients/{$this->patientId}/contacts", $payload)->assertForbidden();
    }

    public function test_patient_detail_requires_active_verified_practitioner_and_current_assignment(): void
    {
        $url = '/api/provisional-uat/patients/'.$this->patientId;
        DB::table('administrative_session_history')->insert([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'actor_id' => $this->admin->id,
            'event_type' => 'synthetic_patient_history_test', 'result' => 'success', 'occurred_at' => now(),
            'metadata' => json_encode(['status' => 'scheduled', 'reason_code' => 'test-only', 'private_note' => 'must not be exposed'], JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->admin, 'sanctum')->getJson($url)->assertOk()
            ->assertJsonPath('data.demo_code', 'DEMO-UAT-TEST-'.str_pad((string) $this->patientId, 4, '0', STR_PAD_LEFT))
            ->assertJsonPath('data.administrative_history.0.event_type', 'synthetic_patient_history_test')
            ->assertJsonPath('data.administrative_history.0.actor', $this->admin->name)
            ->assertJsonPath('data.administrative_history.0.service_code', DB::table('service_catalog')->where('id', $this->serviceId)->value('code'))
            ->assertJsonPath('data.administrative_history.0.practitioner', 'Synthetic therapist')
            ->assertJsonPath('data.administrative_history.0.metadata.status', 'scheduled')
            ->assertJsonMissingPath('data.administrative_history.0.metadata.private_note');
        $this->actingAs($this->therapist, 'sanctum')->getJson('/api/provisional-uat/patients')->assertOk()
            ->assertJsonFragment(['id' => $this->patientId]);
        $this->getJson($url)->assertOk()->assertJsonPath('data.id', $this->patientId);

        $externalPatientId = (int) DB::table('patients')->insertGetId([]);
        DB::table('uat_patient_profiles')->insert(['patient_id' => $externalPatientId,
            'demo_code' => 'DEMO-UAT-EXT-'.str_pad((string) $externalPatientId, 4, '0', STR_PAD_LEFT),
            'full_name' => 'Synthetic patient with external service only', 'date_of_birth' => '2017-03-04',
            'sex' => 'female', 'created_at' => now(), 'updated_at' => now()]);
        $externalServiceId = (int) DB::table('service_catalog')->insertGetId([
            'code' => 'EXT-SERVICE-'.bin2hex(random_bytes(3)), 'name' => 'Non UAT service', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('patient_practitioner_assignments')->insert([
            'patient_id' => $externalPatientId, 'practitioner_profile_id' => $this->profileId,
            'service_id' => $externalServiceId, 'status' => 'active', 'effective_from' => now()->subDay()->toDateString(),
            'assigned_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $visiblePatients = $this->getJson('/api/provisional-uat/patients')->assertOk()->json('data.data');
        $this->assertNotContains($externalPatientId, array_column($visiblePatients, 'id'));
        $this->getJson('/api/provisional-uat/patients/'.$externalPatientId)->assertNotFound();

        $other = $this->user('other-assigned-practitioner');
        DB::table('technical_user_roles')->insert(['user_id' => $other->id, 'role_code' => 'terapis']);
        DB::table('practitioner_profiles')->insert([
            'user_id' => $other->id, 'display_name' => 'Other assigned therapist', 'profession_code' => 'OT',
            'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified', 'verified_at' => now(),
            'verified_by' => $this->admin->id, 'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($other, 'sanctum')->getJson($url)->assertNotFound();

        $psychologistProfileId = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $this->psychologist->id, 'display_name' => 'Synthetic psychologist', 'profession_code' => 'PSY',
            'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified', 'verified_at' => now(),
            'verified_by' => $this->admin->id, 'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->psychologist, 'sanctum')->getJson('/api/provisional-uat/patients')->assertOk()
            ->assertJsonMissing(['id' => $this->patientId]);
        $this->getJson($url)->assertNotFound();
        DB::table('patient_practitioner_assignments')->insert([
            'patient_id' => $this->patientId, 'practitioner_profile_id' => $psychologistProfileId, 'service_id' => $this->serviceId,
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'assigned_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->psychologist, 'sanctum')->getJson('/api/provisional-uat/patients')->assertOk()
            ->assertJsonFragment(['id' => $this->patientId]);
        $this->getJson($url)->assertOk()->assertJsonPath('data.id', $this->patientId);

        DB::table('patient_practitioner_assignments')->where('id', $this->assignmentId)
            ->update(['effective_to' => now()->subDay()->toDateString()]);
        $this->actingAs($this->therapist, 'sanctum')->getJson('/api/provisional-uat/patients')->assertOk()
            ->assertJsonMissing(['id' => $this->patientId]);
        $this->getJson($url)->assertNotFound();
        $this->actingAs($this->admin, 'sanctum')->getJson($url)->assertOk();
        DB::table('patient_practitioner_assignments')->where('practitioner_profile_id', $psychologistProfileId)
            ->update(['effective_to' => now()->subDay()->toDateString()]);
        $this->actingAs($this->psychologist, 'sanctum')->getJson('/api/provisional-uat/patients')->assertOk()
            ->assertJsonMissing(['id' => $this->patientId]);
        $this->getJson($url)->assertNotFound();
    }

    public function test_assignment_history_is_audited_and_practitioner_scoped(): void
    {
        DB::table('patient_assignment_events')->insert([
            'assignment_id' => $this->assignmentId, 'actor_id' => $this->admin->id, 'event_type' => 'assigned',
            'previous_status' => null, 'new_status' => 'active', 'reason' => 'Own synthetic assignment',
            'occurred_at' => now()->subMinute(), 'created_at' => now()->subMinute(), 'updated_at' => now()->subMinute(),
        ]);
        $otherUser = $this->user('other-history-practitioner');
        $otherProfile = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $otherUser->id, 'display_name' => 'Other synthetic therapist', 'profession_code' => 'OT',
            'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified', 'verified_at' => now(),
            'verified_by' => $this->admin->id, 'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherAssignment = (int) DB::table('patient_practitioner_assignments')->insertGetId([
            'patient_id' => $this->patientId, 'practitioner_profile_id' => $otherProfile, 'service_id' => $this->serviceId,
            'status' => 'revoked', 'effective_from' => now()->subDays(3)->toDateString(),
            'effective_to' => now()->subDay()->toDateString(), 'assigned_by' => $this->admin->id,
            'revoked_by' => $this->admin->id, 'revoked_at' => now()->subDay(), 'revocation_reason' => 'Other assignment history',
            'created_at' => now()->subDays(3), 'updated_at' => now()->subDay(),
        ]);
        DB::table('patient_assignment_events')->insert([
            'assignment_id' => $otherAssignment, 'actor_id' => $this->admin->id, 'event_type' => 'revoked',
            'previous_status' => 'active', 'new_status' => 'revoked', 'reason' => 'Other synthetic assignment reason',
            'occurred_at' => now()->subDay(), 'created_at' => now()->subDay(), 'updated_at' => now()->subDay(),
        ]);
        DB::table('administrative_session_history')->insert([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $otherProfile, 'actor_id' => $this->admin->id,
            'event_type' => 'other_practitioner_private_history', 'result' => 'success', 'occurred_at' => now()->subDay(),
            'metadata' => json_encode(['synthetic' => true], JSON_THROW_ON_ERROR), 'created_at' => now()->subDay(), 'updated_at' => now()->subDay(),
        ]);
        $url = '/api/provisional-uat/patients/'.$this->patientId;
        $this->actingAs($this->therapist, 'sanctum')->getJson($url)->assertOk()
            ->assertJsonCount(1, 'data.practitioner_assignments')->assertJsonCount(1, 'data.assignment_history')
            ->assertJsonPath('data.assignment_history.0.reason', 'Own synthetic assignment')
            ->assertJsonMissing(['reason' => 'Other synthetic assignment reason'])
            ->assertJsonMissing(['event_type' => 'other_practitioner_private_history']);
        $this->actingAs($this->admin, 'sanctum')->getJson($url)->assertOk()
            ->assertJsonCount(2, 'data.practitioner_assignments')->assertJsonCount(2, 'data.assignment_history')
            ->assertJsonFragment(['reason' => 'Other synthetic assignment reason'])
            ->assertJsonFragment(['event_type' => 'other_practitioner_private_history']);
    }

    public function test_reminder_consent_cannot_be_changed_through_another_patients_guardian_id(): void
    {
        $ownGuardianId = (int) DB::table('uat_patient_guardians')->insertGetId([
            'patient_id' => $this->patientId, 'full_name' => 'Own synthetic guardian',
            'relationship_code' => 'parent', 'contact_phone' => '+6281200000098', 'is_primary' => true,
            'reminder_consent' => 'synthetic_opt_out', 'reminder_consent_updated_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/provisional-uat/patients/'.$this->patientId.'/reminder-consent',
            ['guardian_id' => $ownGuardianId, 'state' => 'synthetic_opt_in'],
        )->assertOk()->assertJsonPath('data.reminder_consent', 'synthetic_opt_in');
        $audit = DB::table('administrative_audit_events')->where('action', 'uat.patient.reminder_consent.updated')
            ->where('entity_id', $ownGuardianId)->first();
        $this->assertNotNull($audit);
        $this->assertSame($this->admin->id, (int) $audit->actor_id);
        $changes = json_decode($audit->changes, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('synthetic_opt_out', $changes['before']['reminder_consent']);
        $this->assertSame('synthetic_opt_in', $changes['after']['reminder_consent']);
        $this->assertArrayNotHasKey('contact_phone', $changes);

        DB::unprepared("CREATE FUNCTION test_fail_reminder_consent_audit() RETURNS trigger AS $$ BEGIN RAISE EXCEPTION 'synthetic audit failure'; END; $$ LANGUAGE plpgsql");
        DB::unprepared('CREATE TRIGGER fail_reminder_consent_audit BEFORE INSERT ON administrative_audit_events FOR EACH ROW EXECUTE FUNCTION test_fail_reminder_consent_audit()');
        $this->postJson('/api/provisional-uat/patients/'.$this->patientId.'/reminder-consent', [
            'guardian_id' => $ownGuardianId, 'state' => 'synthetic_opt_out',
        ])->assertStatus(500);
        $this->assertSame('synthetic_opt_in', DB::table('uat_patient_guardians')->where('id', $ownGuardianId)->value('reminder_consent'));

        $otherPatientId = (int) DB::table('patients')->insertGetId([]);
        DB::table('uat_patient_profiles')->insert([
            'patient_id' => $otherPatientId,
            'demo_code' => 'DEMO-UAT-GUARDIAN-'.str_pad((string) $otherPatientId, 5, '0', STR_PAD_LEFT),
            'full_name' => 'Another synthetic guardian patient', 'date_of_birth' => '2019-04-05', 'sex' => 'male',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherGuardianId = (int) DB::table('uat_patient_guardians')->insertGetId([
            'patient_id' => $otherPatientId, 'full_name' => 'Private synthetic guardian',
            'relationship_code' => 'parent', 'contact_phone' => '+6281200000099', 'is_primary' => true,
            'reminder_consent' => 'synthetic_opt_out', 'reminder_consent_updated_at' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/provisional-uat/patients/'.$this->patientId.'/reminder-consent',
            ['guardian_id' => $otherGuardianId, 'state' => 'synthetic_opt_in'],
        )->assertNotFound();

        $this->assertSame('synthetic_opt_out', DB::table('uat_patient_guardians')->where('id', $otherGuardianId)->value('reminder_consent'));
    }

    public function test_admin_can_create_suspend_reactivate_and_reset_a_synthetic_practitioner_account(): void
    {
        $email = 'uat-practitioner-'.bin2hex(random_bytes(4)).'@example.invalid';
        $password = 'Synthetic-UAT!123';
        $this->actingAs($this->therapist, 'sanctum')->postJson('/api/provisional-uat/practitioners', [
            'display_name' => 'Unauthorized Practitioner', 'email' => 'unauthorized@example.invalid',
            'profession_code' => 'OT', 'password' => $password, 'password_confirmation' => $password,
        ])->assertForbidden();
        $created = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/practitioners', [
            'display_name' => 'Synthetic New Therapist', 'email' => $email,
            'profession_code' => 'OT', 'password' => $password, 'password_confirmation' => $password,
        ])->assertCreated()->assertJsonPath('data.email', $email)
            ->assertJsonPath('data.account_active', true)->assertJsonPath('data.operational_enabled', false)
            ->assertJsonPath('data.verification_status', 'unverified')->assertJsonMissingPath('data.password');
        $profileId = (int) $created->json('data.id');
        $userId = (int) $created->json('data.user_id');
        $user = User::findOrFail($userId);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertSame(['terapis'], TechnicalAccess::roles($user));
        $this->assertDatabaseHas('practitioner_profiles', [
            'id' => $profileId, 'user_id' => $userId, 'credential_reference' => 'SYNTHETIC-UAT-ONLY',
            'verification_status' => 'unverified', 'operational_enabled' => false,
        ]);
        $this->patchJson("/api/provisional-uat/practitioners/{$profileId}", ['operational_enabled' => true])->assertUnprocessable();
        $this->patchJson("/api/provisional-uat/practitioners/{$profileId}", ['verification_status' => 'verified'])
            ->assertOk()->assertJsonPath('data.verification_status', 'verified');
        $this->assertDatabaseHas('practitioner_profiles', [
            'id' => $profileId, 'verification_status' => 'verified', 'verified_by' => $this->admin->id,
        ]);
        $this->patchJson("/api/provisional-uat/practitioners/{$profileId}", ['operational_enabled' => true])
            ->assertOk()->assertJsonPath('data.operational_enabled', true);
        $this->postJson('/api/provisional-uat/practitioners', [
            'display_name' => 'Duplicate synthetic account', 'email' => strtoupper($email),
            'profession_code' => 'OT', 'password' => $password, 'password_confirmation' => $password,
        ])->assertUnprocessable();

        $this->patchJson("/api/provisional-uat/practitioners/{$profileId}/account", ['active' => false])
            ->assertOk()->assertJsonPath('data.account_active', false)->assertJsonPath('data.operational_enabled', false);
        $this->assertDatabaseHas('users', ['id' => $userId, 'is_active' => false]);
        $this->patchJson("/api/provisional-uat/practitioners/{$profileId}/account", ['active' => true])
            ->assertOk()->assertJsonPath('data.account_active', true);

        $replacement = 'Replacement-UAT!456';
        $this->postJson("/api/provisional-uat/practitioners/{$profileId}/credential-reset", [
            'password' => $replacement, 'password_confirmation' => $replacement,
        ])->assertOk()->assertJsonPath('data.credential_reset', true)->assertJsonPath('data.account_active', false)
            ->assertJsonPath('data.reactivation_required', true)->assertJsonMissingPath('data.password');
        $this->assertTrue(Hash::check($replacement, User::findOrFail($userId)->password));
        $this->assertDatabaseHas('users', ['id' => $userId, 'is_active' => false]);
        $this->assertDatabaseHas('practitioner_profiles', ['id' => $profileId, 'operational_enabled' => false]);
        $this->actingAs(User::findOrFail($userId), 'web')->getJson('/api/auth/user')->assertUnauthorized();
        $this->assertGuest('web');
        $this->actingAs($this->admin, 'sanctum');
        $this->assertDatabaseHas('administrative_audit_events', [
            'entity' => 'practitioner', 'entity_id' => $profileId, 'action' => 'uat.practitioner.credential_reset',
        ]);
        $auditChanges = DB::table('administrative_audit_events')->where('entity', 'practitioner')
            ->where('entity_id', $profileId)->where('action', 'uat.practitioner.credential_reset')->value('changes');
        $this->assertStringNotContainsString($replacement, json_encode($auditChanges, JSON_THROW_ON_ERROR));
    }

    public function test_attendance_create_and_reasoned_correction_are_audited(): void
    {
        $appointment = $this->appointment(now()->subHour()->startOfMinute()->toIso8601String());
        $this->actingAs($this->therapist, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/attendance', [
            'status' => 'present',
        ])->assertOk()->assertJsonPath('data.status', 'present');
        $this->putJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/attendance', [
            'status' => 'absent',
        ])->assertUnprocessable();
        $this->putJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/attendance', [
            'status' => 'absent', 'correction_reason' => 'Synthetic correction for UAT',
        ])->assertOk()->assertJsonPath('data.status', 'absent');
        $this->assertSame(2, DB::table('appointment_attendance_events')->where('appointment_id', $appointment->id)->count());
        $this->assertSame(2, DB::table('administrative_session_history')->where('appointment_id', $appointment->id)->count());
    }

    public function test_attendance_transition_matrix_records_every_status_change_with_reason(): void
    {
        $statuses = ['present', 'absent', 'late', 'excused', 'no_show'];
        foreach ($statuses as $initialIndex => $initialStatus) {
            $appointment = $this->appointment(now()->subHours(5)->addMinutes($initialIndex * 50)->toIso8601String());
            $this->actingAs($this->therapist, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/attendance', [
                'status' => $initialStatus,
            ])->assertOk()->assertJsonPath('data.status', $initialStatus);

            foreach ($statuses as $nextStatus) {
                $this->putJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/attendance', [
                    'status' => $nextStatus, 'correction_reason' => 'Synthetic transition '.$initialStatus.' to '.$nextStatus,
                ])->assertOk()->assertJsonPath('data.status', $nextStatus);
            }

            $events = DB::table('appointment_attendance_events')->where('appointment_id', $appointment->id)->orderBy('id')->get();
            $this->assertCount(count($statuses) + 1, $events);
            $this->assertSame('recorded', $events[0]->event_type);
            $this->assertNull($events[0]->previous_status);
            $this->assertSame($initialStatus, $events[0]->new_status);
            foreach ($statuses as $index => $nextStatus) {
                $event = $events[$index + 1];
                $previousStatus = $index === 0 ? $initialStatus : $statuses[$index - 1];
                $this->assertSame('corrected', $event->event_type);
                $this->assertSame($previousStatus, $event->previous_status);
                $this->assertSame($nextStatus, $event->new_status);
                $this->assertNotEmpty($event->reason);
            }
        }
    }

    public function test_attendance_rejects_future_cancelled_and_rescheduled_appointments(): void
    {
        $future = $this->appointment(now()->addHours(2)->startOfMinute()->toIso8601String());
        $this->actingAs($this->therapist, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$future->id.'/attendance', [
            'status' => 'present',
        ])->assertUnprocessable();

        $cancelled = $this->appointment(now()->subHour()->startOfMinute()->toIso8601String());
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/operations/appointments/'.$cancelled->id.'/cancel', [
            'reason' => 'Synthetic attendance boundary cancellation',
        ])->assertOk();
        $this->actingAs($this->therapist, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$cancelled->id.'/attendance', [
            'status' => 'present',
        ])->assertUnprocessable();

        $rescheduled = $this->appointment(now()->subHours(2)->startOfMinute()->toIso8601String());
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/operations/appointments/'.$rescheduled->id.'/reschedule', [
            'starts_at' => now()->addDays(2)->setTime(10, 0)->toIso8601String(),
            'reason' => 'Synthetic attendance boundary reschedule',
        ])->assertCreated();
        $this->actingAs($this->therapist, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$rescheduled->id.'/attendance', [
            'status' => 'present',
        ])->assertUnprocessable();

        $recordedCancel = $this->appointment(now()->subHours(4)->startOfMinute()->toIso8601String());
        $this->actingAs($this->therapist, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$recordedCancel->id.'/attendance', [
            'status' => 'present',
        ])->assertOk();
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/operations/appointments/'.$recordedCancel->id.'/cancel', [
            'reason' => 'Synthetic cancellation after attendance should fail',
        ])->assertUnprocessable();

        $recordedReschedule = $this->appointment(now()->subHours(6)->startOfMinute()->toIso8601String());
        $this->actingAs($this->therapist, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$recordedReschedule->id.'/attendance', [
            'status' => 'present',
        ])->assertOk();
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/operations/appointments/'.$recordedReschedule->id.'/reschedule', [
            'starts_at' => now()->addDays(3)->setTime(10, 0)->toIso8601String(),
            'reason' => 'Synthetic reschedule after attendance should fail',
        ])->assertUnprocessable();

        $this->assertSame(0, DB::table('appointment_attendance_events')->whereIn('appointment_id', [$future->id, $cancelled->id, $rescheduled->id])->count());
        $this->assertSame(2, DB::table('appointment_attendance_events')->whereIn('appointment_id', [$recordedCancel->id, $recordedReschedule->id])->count());
    }

    public function test_admin_can_reasonably_cancel_but_unreasoned_request_is_rejected(): void
    {
        $appointment = $this->appointment(now()->addHours(4)->startOfMinute()->toIso8601String());
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/cancel', [])->assertUnprocessable();
        $this->postJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/cancel', ['reason' => 'Synthetic UAT cancellation'])
            ->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertDatabaseHas('appointment_events', ['appointment_id' => $appointment->id, 'event_type' => 'cancelled']);
    }

    public function test_admin_reschedule_preserves_old_row_and_records_reason(): void
    {
        $appointment = $this->appointment(now()->addHours(4)->startOfMinute()->toIso8601String());
        $response = $this->actingAs($this->admin, 'sanctum')->postJson(
            '/api/provisional-uat/operations/appointments/'.$appointment->id.'/reschedule', [
                'starts_at' => now()->addHours(8)->startOfMinute()->toIso8601String(),
                'reason' => 'Synthetic reschedule for UAT',
            ])->assertCreated()->assertJsonPath('data.status', 'scheduled');
        $replacementId = $response->json('data.id');
        $this->assertNotSame($appointment->id, $replacementId);
        $this->assertSame('rescheduled', $appointment->fresh()->status);
        $this->assertDatabaseHas('appointments', ['id' => $replacementId, 'rescheduled_from_id' => $appointment->id]);
        $this->assertDatabaseHas('appointment_events', ['appointment_id' => $appointment->id, 'reason' => 'Synthetic reschedule for UAT']);
    }

    public function test_appointment_history_is_available_only_inside_synthetic_access_scope(): void
    {
        $appointment = $this->appointment(now()->addHours(4)->startOfMinute()->toIso8601String());
        DB::table('appointment_events')->insert(['appointment_id' => $appointment->id, 'actor_id' => $this->admin->id,
            'event_type' => 'created', 'previous_status' => null, 'new_status' => 'scheduled',
            'reason' => 'Synthetic history test', 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now()]);

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/history')
            ->assertOk()->assertJsonPath('data.0.type', 'created')->assertJsonPath('data.0.actor', $this->admin->name)
            ->assertJsonPath('data.0.reason', 'Synthetic history test');
        $this->actingAs($this->therapist, 'sanctum')->getJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/history')
            ->assertOk()->assertJsonPath('data.0.type', 'created');
        $other = $this->user('unassigned-history-practitioner');
        DB::table('technical_user_roles')->insert(['user_id' => $other->id, 'role_code' => 'terapis']);
        DB::table('practitioner_profiles')->insert(['user_id' => $other->id, 'display_name' => 'Unassigned synthetic therapist',
            'profession_code' => 'OT', 'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified',
            'verified_at' => now(), 'verified_by' => $this->admin->id, 'operational_enabled' => true,
            'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($other, 'sanctum')->getJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/history')->assertForbidden();
        $this->getJson('/api/provisional-uat/operations/appointments/999999/history')->assertNotFound();
    }

    public function test_synthetic_package_invoice_and_reminder_lists_are_pageable(): void
    {
        $this->actingAs($this->admin, 'sanctum');
        $packageTotalBefore = $this->getJson('/api/provisional-uat/packages')->assertOk()->json('data.total');
        $invoiceTotalBefore = $this->getJson('/api/provisional-uat/invoices')->assertOk()->json('data.total');
        $reminderTotalBefore = $this->getJson('/api/provisional-uat/reminders')->assertOk()->json('data.total');
        $appointment = $this->appointment(now()->addDay()->startOfMinute()->toIso8601String());
        foreach (range(1, 21) as $index) {
            $packageId = (int) DB::table('uat_therapy_packages')->insertGetId([
                'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
                'package_code' => 'PAGINATED-PKG-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'sessions_allocated' => 4, 'effective_from' => now()->toDateString(), 'status' => 'active',
                'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('uat_package_ledger_events')->insert([
                'package_id' => $packageId, 'event_type' => 'allocation', 'session_delta' => 4,
                'reason' => 'Synthetic pagination fixture', 'idempotency_key' => 'allocation-'.$packageId,
                'actor_id' => $this->admin->id, 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('uat_invoices')->insert([
                'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
                'invoice_code' => 'PAGINATED-INV-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'total_amount_minor' => 100000, 'status' => 'open', 'created_by' => $this->admin->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('uat_reminder_simulations')->insert([
                'appointment_id' => $appointment->id, 'recipient_label' => 'Synthetic guardian '.$index,
                'recipient_phone' => '+6281200000001', 'consent_state' => 'synthetic_opt_in',
                'template_code' => 'UAT_PAGINATION', 'message_preview' => 'Synthetic pagination reminder '.$index,
                'status' => 'queued', 'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->getJson('/api/provisional-uat/packages?page=2')->assertOk()
            ->assertJsonPath('data.current_page', 2)->assertJsonPath('data.total', $packageTotalBefore + 21)
            ->assertJsonFragment(['package_code' => 'PAGINATED-PKG-001']);
        $this->getJson('/api/provisional-uat/invoices?page=2')->assertOk()
            ->assertJsonPath('data.current_page', 2)->assertJsonPath('data.total', $invoiceTotalBefore + 21)
            ->assertJsonFragment(['invoice_code' => 'PAGINATED-INV-001']);
        $this->getJson('/api/provisional-uat/reminders?page=2')->assertOk()
            ->assertJsonPath('data.current_page', 2)->assertJsonPath('data.total', $reminderTotalBefore + 21)
            ->assertJsonFragment(['recipient_label' => 'Synthetic guardian 1']);
    }

    public function test_uat_appointment_routes_cannot_change_non_synthetic_appointments(): void
    {
        $patientId = (int) DB::table('patients')->insertGetId([]);
        $externalProfileId = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $this->user('external-appointment-practitioner')->id, 'display_name' => 'Non UAT practitioner',
            'profession_code' => 'OT', 'credential_reference' => 'EXTERNAL-REF', 'verification_status' => 'verified',
            'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $assignmentId = (int) DB::table('patient_practitioner_assignments')->insertGetId([
            'patient_id' => $patientId, 'practitioner_profile_id' => $externalProfileId, 'service_id' => $this->serviceId,
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'assigned_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $past = Appointment::query()->create([
            'patient_id' => $patientId, 'service_id' => $this->serviceId, 'practitioner_profile_id' => $externalProfileId,
            'assignment_id' => $assignmentId, 'starts_at' => now()->subHour(), 'duration_minutes' => 45,
            'buffer_minutes' => 0, 'status' => 'scheduled', 'created_by' => $this->admin->id,
        ]);
        $future = Appointment::query()->create([
            'patient_id' => $patientId, 'service_id' => $this->serviceId, 'practitioner_profile_id' => $externalProfileId,
            'assignment_id' => $assignmentId, 'starts_at' => now()->addDay(), 'duration_minutes' => 45,
            'buffer_minutes' => 0, 'status' => 'scheduled', 'created_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$past->id.'/attendance', [
            'status' => 'present',
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/operations/appointments/'.$future->id.'/cancel', [
            'reason' => 'Synthetic UAT must not alter this appointment',
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/operations/appointments/'.$future->id.'/reschedule', [
            'starts_at' => now()->addDays(2)->toIso8601String(), 'reason' => 'Synthetic UAT must not alter this appointment',
        ])->assertNotFound();

        $this->assertSame('scheduled', $past->fresh()->status);
        $this->assertSame('scheduled', $future->fresh()->status);
        $this->assertDatabaseMissing('appointment_attendance', ['appointment_id' => $past->id]);
        $this->assertDatabaseMissing('appointment_events', ['appointment_id' => $future->id]);
    }

    public function test_payment_simulation_verifies_without_creating_real_payment_records(): void
    {
        $invoice = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/invoices', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'amount_minor' => 1000000,
        ])->assertCreated()->json('data');
        $payment = $this->postJson('/api/provisional-uat/invoices/'.$invoice['id'].'/payments', [
            'amount_minor' => 400000, 'method_code' => 'synthetic_transfer',
        ])->assertCreated()->assertJsonPath('simulation', 'no_real_money')->json('data');
        $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/decision', [
            'decision' => 'verify', 'reason' => 'Synthetic test verification',
        ])->assertOk()->assertJsonPath('data.status', 'verified');
        $this->assertDatabaseHas('uat_invoices', ['id' => $invoice['id'], 'status' => 'partial']);
        $pending = $this->postJson('/api/provisional-uat/invoices/'.$invoice['id'].'/payments', [
            'amount_minor' => 100000, 'method_code' => 'synthetic_cash',
        ])->assertCreated()->json('data');
        $reconciliation = $this->getJson('/api/provisional-uat/payments/reconciliation?from='.now()->toDateString().'&to='.now()->toDateString().'&service_id='.$this->serviceId)
            ->assertOk()->assertJsonPath('simulation', 'synthetic_uat_only')
            ->assertJsonPath('data.summary.invoice_count', 1)
            ->assertJsonPath('data.summary.billed_amount_minor', 1000000)
            ->assertJsonPath('data.summary.verified_amount_minor', 400000)
            ->assertJsonPath('data.summary.pending_amount_minor', 100000)
            ->assertJsonPath('data.invoices.0.reconciliation_status', 'partial');
        $this->getJson('/api/provisional-uat/payments/reconciliation?service_id='.$this->serviceId)
            ->assertOk()->assertJsonPath('data.invoices.0.id', $invoice['id']);
        $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/decision', [
            'decision' => 'reverse', 'reason' => 'Synthetic reconciliation correction',
        ])->assertOk()->assertJsonPath('data.status', 'reversed');
        $this->getJson('/api/provisional-uat/payments/reconciliation?from='.now()->toDateString().'&to='.now()->toDateString().'&service_id='.$this->serviceId)
            ->assertOk()->assertJsonPath('data.summary.verified_amount_minor', 0)
            ->assertJsonPath('data.summary.reversed_amount_minor', 400000)
            ->assertJsonPath('data.invoices.0.reconciliation_status', 'pending_verification');
        $this->getJson('/api/provisional-uat/payments/reconciliation?from=2026-11-12&to=2026-11-11')->assertStatus(422);
        $this->assertFalse(Schema::hasTable('payments'));
    }

    public function test_invoice_simulation_rejects_non_synthetic_service(): void
    {
        $externalService = (int) DB::table('service_catalog')->insertGetId([
            'code' => 'EXT-UAT-'.bin2hex(random_bytes(3)), 'name' => 'External service',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $before = DB::table('uat_invoices')->count();
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/invoices', [
            'patient_id' => $this->patientId, 'service_id' => $externalService, 'amount_minor' => 100000,
        ])->assertUnprocessable();
        $this->assertSame($before, DB::table('uat_invoices')->count());
    }

    public function test_patient_enrollment_and_assignment_reject_external_services_and_practitioners(): void
    {
        $externalService = (int) DB::table('service_catalog')->insertGetId([
            'code' => 'EXT-UAT-'.bin2hex(random_bytes(3)), 'name' => 'External service',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/patients/'.$this->patientId.'/enrollments', [
            'service_id' => $externalService, 'effective_from' => now()->toDateString(),
        ])->assertUnprocessable();

        $externalPractitioner = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $this->user('external-assignment-practitioner')->id,
            'display_name' => 'External assignment practitioner', 'profession_code' => 'OT',
            'credential_reference' => 'EXTERNAL-REF', 'verification_status' => 'verified',
            'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('patient_service_enrollments')->insert([
            'patient_id' => $this->patientId, 'service_id' => $externalService, 'status' => 'active',
            'effective_from' => now()->subDay()->toDateString(), 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ([[$externalPractitioner, $externalService], [$externalPractitioner, $this->serviceId]] as [$profileId, $serviceId]) {
            DB::table('uat_practitioner_services')->insert([
                'practitioner_profile_id' => $profileId, 'service_id' => $serviceId,
                'qualification_label' => 'Synthetic boundary fixture', 'evidence_reference' => 'SYNTHETIC-UAT-ONLY',
                'status' => 'active', 'effective_from' => now()->subYear()->toDateString(), 'effective_to' => null,
                'recorded_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $inactiveUser = $this->user('inactive-assignment-practitioner');
        $inactiveUser->forceFill(['is_active' => false])->save();
        $inactivePractitioner = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $inactiveUser->id, 'display_name' => 'Inactive synthetic practitioner', 'profession_code' => 'OT',
            'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified',
            'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('uat_practitioner_services')->insert([
            'practitioner_profile_id' => $inactivePractitioner, 'service_id' => $this->serviceId,
            'qualification_label' => 'Synthetic boundary fixture', 'evidence_reference' => 'SYNTHETIC-UAT-ONLY',
            'status' => 'active', 'effective_from' => now()->subYear()->toDateString(), 'effective_to' => null,
            'recorded_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $assignmentCount = DB::table('patient_practitioner_assignments')->count();
        $eventCount = DB::table('patient_assignment_events')->count();
        $this->postJson('/api/provisional-uat/patients/'.$this->patientId.'/assignments', [
            'service_id' => $externalService, 'practitioner_profile_id' => $externalPractitioner,
            'effective_from' => now()->toDateString(),
        ])->assertUnprocessable();
        $this->postJson('/api/provisional-uat/patients/'.$this->patientId.'/assignments', [
            'service_id' => $this->serviceId, 'practitioner_profile_id' => $externalPractitioner,
            'effective_from' => now()->toDateString(),
        ])->assertUnprocessable();
        $this->postJson('/api/provisional-uat/patients/'.$this->patientId.'/assignments', [
            'service_id' => $this->serviceId, 'practitioner_profile_id' => $inactivePractitioner,
            'effective_from' => now()->toDateString(),
        ])->assertUnprocessable();
        $this->assertSame($assignmentCount, DB::table('patient_practitioner_assignments')->count());
        $this->assertSame($eventCount, DB::table('patient_assignment_events')->count());
    }

    public function test_assignment_requires_service_enrollment_valid_through_assignment_start_date(): void
    {
        $replacementUser = $this->user('future-enrollment-assignment-practitioner');
        $replacementProfile = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $replacementUser->id, 'display_name' => 'Future enrollment synthetic practitioner',
            'profession_code' => 'OT', 'credential_reference' => 'SYNTHETIC-UAT-ONLY',
            'verification_status' => 'verified', 'verified_at' => now(), 'verified_by' => $this->admin->id,
            'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('uat_practitioner_services')->insert([
            'practitioner_profile_id' => $replacementProfile, 'service_id' => $this->serviceId,
            'qualification_label' => 'Synthetic future assignment qualification', 'evidence_reference' => 'SYNTHETIC-UAT-ONLY',
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'effective_to' => null,
            'recorded_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('patient_service_enrollments')->where('patient_id', $this->patientId)
            ->where('service_id', $this->serviceId)->update(['effective_to' => now()->toDateString()]);

        $assignmentsBefore = DB::table('patient_practitioner_assignments')->where('patient_id', $this->patientId)->count();
        $eventsBefore = DB::table('patient_assignment_events')->count();
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/patients/'.$this->patientId.'/assignments', [
            'service_id' => $this->serviceId, 'practitioner_profile_id' => $replacementProfile,
            'effective_from' => now()->addDay()->toDateString(),
        ])->assertUnprocessable();
        $this->assertSame($assignmentsBefore, DB::table('patient_practitioner_assignments')->where('patient_id', $this->patientId)->count());
        $this->assertSame($eventsBefore, DB::table('patient_assignment_events')->count());
    }

    public function test_duplicate_active_service_enrollment_returns_conflict_without_writing_rows(): void
    {
        $enrollmentsBefore = DB::table('patient_service_enrollments')->where('patient_id', $this->patientId)
            ->where('service_id', $this->serviceId)->count();
        $eventsBefore = DB::table('patient_service_enrollment_events')->count();

        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/patients/'.$this->patientId.'/enrollments', [
            'service_id' => $this->serviceId, 'effective_from' => now()->toDateString(),
        ])->assertConflict();

        $this->assertSame($enrollmentsBefore, DB::table('patient_service_enrollments')->where('patient_id', $this->patientId)
            ->where('service_id', $this->serviceId)->count());
        $this->assertSame($eventsBefore, DB::table('patient_service_enrollment_events')->count());
    }

    public function test_admin_can_close_synthetic_enrollment_with_reason_and_route_is_patient_bound(): void
    {
        $enrollment = DB::table('patient_service_enrollments')->where('patient_id', $this->patientId)
            ->where('service_id', $this->serviceId)->where('status', 'active')->firstOrFail();
        $url = "/api/provisional-uat/patients/{$this->patientId}/enrollments/{$enrollment->id}/close";
        $payload = ['effective_to' => now()->toDateString(), 'reason' => 'Layanan sintetis dihentikan untuk UAT'];

        $otherPatient = (int) DB::table('patients')->insertGetId([]);
        DB::table('uat_patient_profiles')->insert(['patient_id' => $otherPatient,
            'demo_code' => 'DEMO-UAT-CLOSE-'.str_pad((string) $otherPatient, 4, '0', STR_PAD_LEFT),
            'full_name' => 'Other synthetic enrollment owner', 'created_at' => now(), 'updated_at' => now()]);
        $otherEnrollment = (int) DB::table('patient_service_enrollments')->insertGetId([
            'patient_id' => $otherPatient, 'service_id' => $this->serviceId, 'status' => 'active',
            'effective_from' => now()->subDay()->toDateString(), 'created_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($this->therapist, 'sanctum')->postJson($url, $payload)->assertForbidden();
        $this->actingAs($this->admin, 'sanctum')->postJson($url, [])->assertUnprocessable();
        $this->postJson("/api/provisional-uat/patients/{$this->patientId}/enrollments/{$otherEnrollment}/close", $payload)->assertNotFound();
        $this->assertDatabaseHas('patient_service_enrollments', ['id' => $otherEnrollment, 'patient_id' => $otherPatient, 'status' => 'active']);
        $this->postJson("/api/provisional-uat/patients/{$this->patientId}/enrollments/".((int) $enrollment->id + 999999).'/close', $payload)
            ->assertNotFound();

        $this->postJson($url, $payload)->assertOk()->assertJsonPath('data.status', 'closed')
            ->assertJsonPath('data.effective_to', $payload['effective_to']);
        $this->assertDatabaseHas('patient_service_enrollments', [
            'id' => $enrollment->id, 'patient_id' => $this->patientId, 'status' => 'closed', 'effective_to' => $payload['effective_to'],
        ]);
        $this->assertDatabaseHas('patient_service_enrollment_events', [
            'enrollment_id' => $enrollment->id, 'actor_id' => $this->admin->id,
            'event_type' => 'closed', 'previous_status' => 'active', 'new_status' => 'closed', 'reason' => $payload['reason'],
        ]);
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/operations/appointments/options')
            ->assertOk()->assertJsonMissing(['assignment_id' => $this->assignmentId]);
        $this->postJson('/api/provisional-uat/operations/appointments', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'assignment_id' => $this->assignmentId,
            'starts_at' => now()->addDays(2)->setTime(10, 0)->toIso8601String(),
            'duration_minutes' => 45, 'buffer_minutes' => 15,
        ])->assertForbidden();
    }

    public function test_payment_mutations_reject_invoice_after_its_service_leaves_synthetic_scope(): void
    {
        $invoice = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/invoices', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'amount_minor' => 100000,
        ])->assertCreated()->json('data');
        $payment = $this->postJson('/api/provisional-uat/invoices/'.$invoice['id'].'/payments', [
            'amount_minor' => 50000, 'method_code' => 'synthetic_transfer',
        ])->assertCreated()->json('data');
        $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/decision', [
            'decision' => 'verify', 'reason' => 'Prepare synthetic scope boundary test',
        ])->assertOk();

        DB::table('service_catalog')->where('id', $this->serviceId)->update(['code' => 'EXT-UAT-'.bin2hex(random_bytes(3))]);
        $this->postJson('/api/provisional-uat/invoices/'.$invoice['id'].'/payments', [
            'amount_minor' => 10000, 'method_code' => 'synthetic_cash',
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/decision', [
            'decision' => 'reverse', 'reason' => 'Reject invoice outside synthetic scope',
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/refunds', [
            'amount_minor' => 10000, 'reason' => 'Reject refund outside synthetic scope',
            'idempotency_key' => '6bf73e45-6d06-46d1-bfb6-cb6e39e0220f',
        ])->assertNotFound();
        $this->assertDatabaseHas('uat_payment_simulations', ['id' => $payment['id'], 'status' => 'verified']);
        $this->assertDatabaseMissing('uat_payment_refund_simulations', ['payment_id' => $payment['id']]);
    }

    public function test_patient_directory_and_invoice_creation_exclude_profiles_outside_demo_scope(): void
    {
        DB::table('uat_patient_profiles')->where('patient_id', $this->patientId)->update(['demo_code' => 'EXT-IDENTITY-001']);
        $enrollmentsBefore = DB::table('patient_service_enrollments')->where('patient_id', $this->patientId)->count();
        $assignmentsBefore = DB::table('patient_practitioner_assignments')->where('patient_id', $this->patientId)->count();
        $eventsBefore = DB::table('patient_assignment_events')->count();
        $consentsBefore = DB::table('patient_consents')->where('patient_id', $this->patientId)->count();
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/patients')->assertOk()
            ->assertJsonMissing(['id' => $this->patientId]);
        $this->getJson('/api/provisional-uat/patients/'.$this->patientId)->assertNotFound();
        $this->postJson('/api/provisional-uat/invoices', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'amount_minor' => 10000,
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/patients/'.$this->patientId.'/enrollments', [
            'service_id' => $this->serviceId, 'effective_from' => now()->toDateString(),
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/patients/'.$this->patientId.'/assignments', [
            'service_id' => $this->serviceId, 'practitioner_profile_id' => $this->profileId,
            'effective_from' => now()->toDateString(),
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/patients/'.$this->patientId.'/reminder-consent', [
            'guardian_id' => 1, 'state' => 'synthetic_opt_out',
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/assignments/'.$this->assignmentId.'/revoke', [
            'reason' => 'Reject assignment linked to an out-of-scope identity',
        ])->assertNotFound();
        $this->assertSame($enrollmentsBefore, DB::table('patient_service_enrollments')->where('patient_id', $this->patientId)->count());
        $this->assertSame($assignmentsBefore, DB::table('patient_practitioner_assignments')->where('patient_id', $this->patientId)->count());
        $this->assertSame($eventsBefore, DB::table('patient_assignment_events')->count());
        $this->assertSame($consentsBefore, DB::table('patient_consents')->where('patient_id', $this->patientId)->count());
    }

    public function test_partial_refund_is_synthetic_append_only_idempotent_and_bounded_by_verified_amount(): void
    {
        $invoice = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/invoices', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'amount_minor' => 100000,
        ])->assertCreated()->json('data');
        $payment = $this->postJson('/api/provisional-uat/invoices/'.$invoice['id'].'/payments', [
            'amount_minor' => 75000, 'method_code' => 'synthetic_transfer',
        ])->assertCreated()->json('data');
        $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/decision', [
            'decision' => 'verify', 'reason' => 'Synthetic UAT refund setup',
        ])->assertOk();

        $refundData = [
            'amount_minor' => 25000, 'reason' => 'Synthetic partial refund test',
            'idempotency_key' => '2bf73e45-6d06-46d1-bfb6-cb6e39e0220f',
        ];
        $refund = $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/refunds', $refundData)
            ->assertOk()->assertJsonPath('simulation', 'no_real_money')->assertJsonPath('append_only', true)->json('data');
        $retry = $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/refunds', $refundData)
            ->assertOk()->json('data');
        self::assertSame($refund['id'], $retry['id']);
        self::assertSame(1, DB::table('uat_payment_refund_simulations')->where('payment_id', $payment['id'])->count());
        $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/refunds', [
            ...$refundData, 'amount_minor' => 50001, 'idempotency_key' => '3bf73e45-6d06-46d1-bfb6-cb6e39e0220f',
        ])->assertStatus(422);
        $this->postJson('/api/provisional-uat/payments/'.$payment['id'].'/decision', [
            'decision' => 'reverse', 'reason' => 'Synthetic full reversal after refund',
        ])->assertStatus(409);
        $this->actingAs($this->therapist, 'sanctum')->postJson('/api/provisional-uat/payments/'.$payment['id'].'/refunds', [
            ...$refundData, 'idempotency_key' => '4bf73e45-6d06-46d1-bfb6-cb6e39e0220f',
        ])->assertForbidden();

        $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/invoices')->assertOk()
            ->assertJsonPath('data.data.0.verified_amount_minor', 50000)
            ->assertJsonPath('data.data.0.payments.0.refundable_amount_minor', 50000)
            ->assertJsonPath('data.data.0.payments.0.refunds.0.id', $refund['id']);
        $this->getJson('/api/provisional-uat/payments/reconciliation?from='.now()->toDateString().'&to='.now()->toDateString().'&service_id='.$this->serviceId)
            ->assertOk()->assertJsonPath('data.summary.verified_amount_minor', 50000)
            ->assertJsonPath('data.summary.refunded_amount_minor', 25000)
            ->assertJsonPath('data.invoices.0.reconciliation_status', 'partial');
        $this->assertDatabaseHas('uat_invoices', ['id' => $invoice['id'], 'status' => 'partial']);
        $this->postJson('/api/provisional-uat/invoices/'.$invoice['id'].'/payments', [
            'amount_minor' => 50000, 'method_code' => 'synthetic_cash',
        ])->assertCreated();
        $this->assertFalse(Schema::hasTable('payments'));
    }

    public function test_package_consumption_and_reasoned_reversal_are_append_only_and_idempotent(): void
    {
        $appointment = $this->appointment(now()->subHour()->startOfMinute()->toIso8601String());
        $this->actingAs($this->therapist, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/attendance', [
            'status' => 'present',
        ])->assertOk();

        $this->actingAs($this->admin, 'sanctum');
        $package = $this->postJson('/api/provisional-uat/packages', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'sessions' => 4,
            'effective_from' => now()->subDay()->toDateString(),
        ])->assertCreated()->json('data');
        $consumed = $this->postJson('/api/provisional-uat/packages/'.$package['id'].'/consume', [
            'appointment_id' => $appointment->id, 'reason' => 'Synthetic attended session',
        ])->assertOk()->assertJsonPath('remaining_sessions', 3)->json('data');

        $this->postJson('/api/provisional-uat/package-events/'.$consumed['id'].'/reverse', [
            'reason' => 'Correct synthetic session ledger',
        ])->assertOk()->assertJsonPath('data.remaining_sessions', 4);
        $this->postJson('/api/provisional-uat/package-events/'.$consumed['id'].'/reverse', [
            'reason' => 'Duplicate reversal attempt',
        ])->assertStatus(409);
        $packages = $this->getJson('/api/provisional-uat/packages')->assertOk()->json('data.data');
        $packageRow = collect($packages)->firstWhere('id', $package['id']);
        $consumedEvent = collect($packageRow['ledger'])->firstWhere('id', $consumed['id']);
        $this->assertSame(4, $packageRow['remaining_sessions']);
        $this->assertTrue($consumedEvent['reversed']);
        $this->assertSame(3, DB::table('uat_package_ledger_events')->where('package_id', $package['id'])->count());
    }

    public function test_concurrent_package_consumption_cannot_spend_one_appointment_twice(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('The isolated concurrent package test requires process support.');
        }

        $appointment = $this->appointment(now()->subHours(2)->startOfMinute()->toIso8601String());
        $this->actingAs($this->therapist, 'sanctum')->putJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/attendance', [
            'status' => 'present',
        ])->assertOk();
        $package = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/packages', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'sessions' => 1,
            'effective_from' => now()->subDay()->toDateString(),
        ])->assertCreated()->json('data');

        DB::commit();
        DB::beginTransaction();
        $worker = base_path('tests/Support/concurrent-package-consumption-worker.php');
        $first = new Process([PHP_BINARY, $worker, (string) $package['id'], (string) $appointment->id, (string) $this->admin->id]);
        $second = new Process([PHP_BINARY, $worker, (string) $package['id'], (string) $appointment->id, (string) $this->admin->id]);
        $first->start();
        $second->start();
        $first->wait();
        $second->wait();
        $outcomes = [$first->getOutput(), $second->getOutput()];
        sort($outcomes);

        $this->assertSame(["ACCEPTED\n", "REJECTED\n"], $outcomes);
        $events = DB::table('uat_package_ledger_events')->where('package_id', $package['id']);
        $this->assertSame(2, (clone $events)->count());
        $this->assertSame(0, (int) (clone $events)->sum('session_delta'));
        $this->assertSame(1, (clone $events)->where('event_type', 'consumption')->where('appointment_id', $appointment->id)->count());

        DB::table('uat_package_ledger_events')->where('package_id', $package['id'])->delete();
        DB::table('uat_therapy_packages')->where('id', $package['id'])->delete();
        // Attendance history is append-only and intentionally remains as an
        // isolated synthetic audit fixture in the disposable test database.
        DB::commit();
        DB::beginTransaction();
    }

    public function test_package_consumption_rejects_non_synthetic_appointment_cross_reference(): void
    {
        $externalUser = $this->user('external-package-practitioner');
        $externalProfile = (int) DB::table('practitioner_profiles')->insertGetId([
            'user_id' => $externalUser->id, 'display_name' => 'External practitioner fixture', 'profession_code' => 'OT',
            'credential_reference' => 'EXTERNAL-REF', 'verification_status' => 'verified', 'verified_at' => now(),
            'verified_by' => $this->admin->id, 'operational_enabled' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $externalAssignment = (int) DB::table('patient_practitioner_assignments')->insertGetId([
            'patient_id' => $this->patientId, 'practitioner_profile_id' => $externalProfile, 'service_id' => $this->serviceId,
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'assigned_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $appointment = Appointment::query()->create([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $externalProfile, 'assignment_id' => $externalAssignment,
            'starts_at' => now()->subHour()->startOfMinute(), 'duration_minutes' => 45, 'buffer_minutes' => 15,
            'status' => 'scheduled', 'created_by' => $this->admin->id,
        ]);
        DB::table('appointment_attendance')->insert([
            'appointment_id' => $appointment->id, 'status' => 'present', 'recorded_by' => $this->admin->id,
            'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $package = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/packages', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'sessions' => 3,
            'effective_from' => now()->subDay()->toDateString(),
        ])->assertCreated()->json('data');

        $this->postJson('/api/provisional-uat/packages/'.$package['id'].'/consume', [
            'appointment_id' => $appointment->id, 'reason' => 'Reject non synthetic appointment reference',
        ])->assertNotFound();
        $this->assertSame(1, DB::table('uat_package_ledger_events')->where('package_id', $package['id'])->count());
    }

    public function test_package_cannot_consume_another_synthetic_patients_attended_appointment(): void
    {
        $otherPatientId = (int) DB::table('patients')->insertGetId([]);
        DB::table('uat_patient_profiles')->insert([
            'patient_id' => $otherPatientId, 'demo_code' => 'DEMO-UAT-OTHER-'.str_pad((string) $otherPatientId, 5, '0', STR_PAD_LEFT),
            'full_name' => 'Other synthetic package patient', 'date_of_birth' => '2019-02-03', 'sex' => 'male',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherAssignmentId = (int) DB::table('patient_practitioner_assignments')->insertGetId([
            'patient_id' => $otherPatientId, 'practitioner_profile_id' => $this->profileId, 'service_id' => $this->serviceId,
            'status' => 'active', 'effective_from' => now()->subDay()->toDateString(), 'assigned_by' => $this->admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherAppointment = Appointment::query()->create([
            'patient_id' => $otherPatientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'assignment_id' => $otherAssignmentId,
            'starts_at' => now()->subHours(2)->startOfMinute(), 'duration_minutes' => 45, 'buffer_minutes' => 15,
            'status' => 'scheduled', 'created_by' => $this->admin->id,
        ]);
        DB::table('appointment_attendance')->insert([
            'appointment_id' => $otherAppointment->id, 'status' => 'present', 'recorded_by' => $this->therapist->id,
            'recorded_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $package = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/packages', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'sessions' => 3,
            'effective_from' => now()->subDay()->toDateString(),
        ])->assertCreated()->json('data');

        $this->postJson('/api/provisional-uat/packages/'.$package['id'].'/consume', [
            'appointment_id' => $otherAppointment->id, 'reason' => 'Reject another synthetic patients appointment',
        ])->assertUnprocessable();
        $this->assertSame(1, DB::table('uat_package_ledger_events')->where('package_id', $package['id'])->count());
        $this->assertDatabaseMissing('uat_package_ledger_events', ['package_id' => $package['id'], 'appointment_id' => $otherAppointment->id]);
    }

    public function test_package_expiry_consumption_and_reversal_reject_patient_outside_synthetic_scope(): void
    {
        $firstAppointment = $this->appointment(now()->subHours(3)->startOfMinute()->toIso8601String());
        $secondAppointment = $this->appointment(now()->subHours(2)->startOfMinute()->toIso8601String());
        $this->actingAs($this->therapist, 'sanctum');
        foreach ([$firstAppointment, $secondAppointment] as $appointment) {
            $this->putJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/attendance', [
                'status' => 'present',
            ])->assertOk();
        }

        $this->actingAs($this->admin, 'sanctum');
        $package = $this->postJson('/api/provisional-uat/packages', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'sessions' => 3,
            'effective_from' => now()->subDay()->toDateString(),
        ])->assertCreated()->json('data');
        $consumed = $this->postJson('/api/provisional-uat/packages/'.$package['id'].'/consume', [
            'appointment_id' => $firstAppointment->id, 'reason' => 'Synthetic package scope fixture',
        ])->assertOk()->json('data');

        DB::table('uat_patient_profiles')->where('patient_id', $this->patientId)->update(['demo_code' => 'EXT-PATIENT-001']);
        $this->patchJson('/api/provisional-uat/packages/'.$package['id'].'/expiry', [
            'expires_on' => now()->addDays(10)->toDateString(), 'reason' => 'Reject out-of-scope expiry edit',
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/packages/'.$package['id'].'/consume', [
            'appointment_id' => $secondAppointment->id, 'reason' => 'Reject out-of-scope package use',
        ])->assertNotFound();
        $this->postJson('/api/provisional-uat/package-events/'.$consumed['id'].'/reverse', [
            'reason' => 'Reject out-of-scope package reversal',
        ])->assertNotFound();

        $this->assertSame(2, DB::table('uat_package_ledger_events')->where('package_id', $package['id'])->count());
        $this->assertDatabaseMissing('uat_package_ledger_events', ['idempotency_key' => 'reverse-'.$consumed['id']]);
        $this->assertDatabaseMissing('uat_package_admin_events', ['entity_type' => 'package', 'entity_id' => $package['id'], 'event_type' => 'expiry_changed']);
    }

    public function test_package_catalog_controls_allocation_expiry_and_audited_catalog_lifecycle(): void
    {
        $this->actingAs($this->admin, 'sanctum');
        $catalog = $this->postJson('/api/provisional-uat/package-catalog', [
            'code' => 'SYN-CAT-'.strtoupper(bin2hex(random_bytes(3))), 'name' => 'Synthetic therapy block',
            'service_id' => $this->serviceId, 'sessions' => 6, 'validity_days' => 1,
        ])->assertCreated()->json('data');
        $this->assertDatabaseHas('uat_package_admin_events', ['entity_type' => 'catalog', 'entity_id' => $catalog['id'], 'event_type' => 'created']);

        $package = $this->postJson('/api/provisional-uat/packages', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'catalog_id' => $catalog['id'],
            'effective_from' => now()->subDays(2)->toDateString(),
        ])->assertCreated()->assertJsonPath('data.sessions_allocated', 6)->json('data');
        $this->getJson('/api/provisional-uat/packages')->assertOk()
            ->assertJsonPath('data.data.0.catalog_name', 'Synthetic therapy block')
            ->assertJsonPath('data.data.0.status', 'expired');

        $extendedExpiry = now()->addDays(14)->toDateString();
        $this->patchJson('/api/provisional-uat/packages/'.$package['id'].'/expiry', [
            'expires_on' => $extendedExpiry, 'reason' => 'Synthetic UAT expiry correction',
        ])->assertOk()->assertJsonPath('data.expires_on', $extendedExpiry);
        $this->assertDatabaseHas('uat_package_admin_events', [
            'entity_type' => 'package', 'entity_id' => $package['id'], 'event_type' => 'expiry_changed',
        ]);

        $this->patchJson('/api/provisional-uat/package-catalog/'.$catalog['id'], [
            'name' => 'Updated synthetic therapy block', 'sessions' => 8, 'validity_days' => 14,
            'reason' => 'Synthetic UAT catalog correction',
        ])->assertOk()->assertJsonPath('data.sessions', 8);
        $this->patchJson('/api/provisional-uat/package-catalog/'.$catalog['id'], [
            'is_active' => false, 'reason' => 'Synthetic template deactivation',
        ])->assertOk()->assertJsonPath('data.is_active', false);
        $this->postJson('/api/provisional-uat/packages', [
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'catalog_id' => $catalog['id'],
            'effective_from' => now()->toDateString(),
        ])->assertNotFound();
        $this->assertSame(3, DB::table('uat_package_admin_events')->where('entity_type', 'catalog')->where('entity_id', $catalog['id'])->count());
    }

    public function test_package_expiry_date_is_inclusive_and_consumption_closes_the_following_day(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::now()->setTime(12, 0));

        try {
            $todayAppointment = $this->appointment(now()->subHours(3)->startOfMinute()->toIso8601String());
            $tomorrowAppointment = $this->appointment(now()->subHours(2)->startOfMinute()->toIso8601String());
            $this->actingAs($this->therapist, 'sanctum');
            foreach ([$todayAppointment, $tomorrowAppointment] as $appointment) {
                $this->putJson('/api/provisional-uat/operations/appointments/'.$appointment->id.'/attendance', [
                    'status' => 'present',
                ])->assertOk();
            }

            $this->actingAs($this->admin, 'sanctum');
            $validToday = $this->postJson('/api/provisional-uat/packages', [
                'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'sessions' => 2,
                'effective_from' => now()->toDateString(), 'expires_on' => now()->toDateString(),
            ])->assertCreated()->json('data');
            $expiredYesterday = $this->postJson('/api/provisional-uat/packages', [
                'patient_id' => $this->patientId, 'service_id' => $this->serviceId, 'sessions' => 2,
                'effective_from' => now()->subDays(2)->toDateString(), 'expires_on' => now()->subDay()->toDateString(),
            ])->assertCreated()->json('data');

            $this->postJson('/api/provisional-uat/packages/'.$validToday['id'].'/consume', [
                'appointment_id' => $todayAppointment->id, 'reason' => 'Use package on final valid date',
            ])->assertOk()->assertJsonPath('remaining_sessions', 1);
            $this->postJson('/api/provisional-uat/packages/'.$expiredYesterday['id'].'/consume', [
                'appointment_id' => $tomorrowAppointment->id, 'reason' => 'Reject package after expiry date',
            ])->assertUnprocessable();

            $packages = $this->getJson('/api/provisional-uat/packages')->assertOk()->json('data.data');
            $this->assertSame('active', collect($packages)->firstWhere('id', $validToday['id'])['status']);
            $this->assertSame('expired', collect($packages)->firstWhere('id', $expiredYesterday['id'])['status']);
            $this->assertSame(1, DB::table('uat_package_ledger_events')->where('package_id', $validToday['id'])->where('event_type', 'consumption')->count());
            $this->assertSame(0, DB::table('uat_package_ledger_events')->where('package_id', $expiredYesterday['id'])->where('event_type', 'consumption')->count());
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_catalog_and_reminder_template_creation_roll_back_when_audit_write_fails(): void
    {
        DB::unprepared("CREATE FUNCTION test_fail_uat_creation_audit() RETURNS trigger AS $$ BEGIN RAISE EXCEPTION 'synthetic audit failure'; END; $$ LANGUAGE plpgsql");
        DB::unprepared('CREATE TRIGGER fail_uat_package_catalog_audit BEFORE INSERT ON uat_package_admin_events FOR EACH ROW EXECUTE FUNCTION test_fail_uat_creation_audit()');
        DB::unprepared('CREATE TRIGGER fail_uat_reminder_template_audit BEFORE INSERT ON administrative_audit_events FOR EACH ROW EXECUTE FUNCTION test_fail_uat_creation_audit()');
        $this->actingAs($this->admin, 'sanctum');

        $catalogCode = 'SYN-ATOMIC-'.strtoupper(bin2hex(random_bytes(3)));
        $this->postJson('/api/provisional-uat/package-catalog', [
            'code' => $catalogCode, 'name' => 'Atomic synthetic package', 'service_id' => $this->serviceId,
            'sessions' => 4, 'validity_days' => 30,
        ])->assertStatus(500);
        $this->assertDatabaseMissing('uat_package_catalog', ['code' => $catalogCode]);

        $templateCode = 'UAT_ATOMIC_'.strtoupper(bin2hex(random_bytes(3)));
        $this->postJson('/api/provisional-uat/reminder-templates', [
            'code' => $templateCode, 'name' => 'Atomic synthetic reminder',
            'body' => 'Hello {{guardian_name}}; reminder for {{patient_name}} at {{appointment_time}}.',
        ])->assertStatus(500);
        $this->assertDatabaseMissing('uat_reminder_templates', ['code' => $templateCode]);
    }

    public function test_practitioner_profile_and_qualification_roll_back_when_audit_write_fails(): void
    {
        DB::unprepared("CREATE FUNCTION test_fail_practitioner_audit() RETURNS trigger AS $$ BEGIN RAISE EXCEPTION 'synthetic audit failure'; END; $$ LANGUAGE plpgsql");
        DB::unprepared('CREATE TRIGGER fail_practitioner_audit BEFORE INSERT ON administrative_audit_events FOR EACH ROW EXECUTE FUNCTION test_fail_practitioner_audit()');
        $this->actingAs($this->admin, 'sanctum');

        $this->patchJson('/api/provisional-uat/practitioners/'.$this->profileId, [
            'display_name' => 'Must roll back',
        ])->assertStatus(500);
        $this->assertDatabaseHas('practitioner_profiles', ['id' => $this->profileId, 'display_name' => 'Synthetic therapist']);

        $this->putJson('/api/provisional-uat/practitioners/'.$this->profileId.'/qualification', [
            'service_id' => $this->serviceId, 'qualification_label' => 'Must roll back', 'status' => 'inactive',
            'effective_from' => now()->toDateString(),
        ])->assertStatus(500);
        $this->assertDatabaseHas('uat_practitioner_services', [
            'practitioner_profile_id' => $this->profileId, 'service_id' => $this->serviceId,
            'qualification_label' => 'Synthetic test qualification', 'status' => 'active',
        ]);
    }

    public function test_import_requires_valid_dry_run_then_supports_synthetic_commit_and_rollback(): void
    {
        $profilesBefore = DB::table('uat_patient_profiles')->count();
        $batch = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/imports/dry-run', [
            'filename' => 'synthetic-alias-headers.csv', 'mapping' => [
                'name' => 'Nama Pasien', 'date_of_birth' => 'Tanggal Lahir', 'sex' => 'Gender', 'phone' => 'Kontak',
            ],
            'rows' => [['Nama Pasien' => 'Imported Demo Patient', 'Tanggal Lahir' => '2019-02-03', 'Gender' => 'female', 'Kontak' => '+6281200000000']],
        ])->assertCreated()->assertJsonPath('data.valid_count', 1)->assertJsonPath('data.created_by_name', $this->admin->name)->json('data');
        $committed = $this->postJson('/api/provisional-uat/imports/'.$batch['id'].'/commit', [])->assertOk()
            ->assertJsonPath('data.batch.status', 'committed')->json('data.patients.0.demo_code');
        $this->assertMatchesRegularExpression('/^DEMO-UAT-[0-9]{6}$/', $committed);
        $this->getJson('/api/provisional-uat/imports/'.$batch['id'])->assertOk()
            ->assertJsonPath('data.committed_by_name', $this->admin->name)
            ->assertJsonPath('data.rows.0.patient_demo_code', $committed)
            ->assertJsonPath('data.rows.0.status', 'committed');
        $this->postJson('/api/provisional-uat/imports/'.$batch['id'].'/rollback', ['reason' => 'Synthetic import duplicate cleanup'])
            ->assertOk()->assertJsonPath('data.rollback_reason', 'Synthetic import duplicate cleanup')
            ->assertJsonPath('data.status', 'reverted')
            ->assertJsonPath('data.committed_by_name', $this->admin->name)
            ->assertJsonPath('data.reverted_by_name', $this->admin->name);
        $this->assertDatabaseCount('uat_patient_profiles', $profilesBefore);
    }

    public function test_import_rollback_requires_a_reason(): void
    {
        $batch = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/imports/dry-run', [
            'filename' => 'reason-required.csv', 'mapping' => ['name' => 'name'],
            'rows' => [['name' => 'Reason Required Synthetic Patient']],
        ])->assertCreated()->json('data');
        $this->postJson('/api/provisional-uat/imports/'.$batch['id'].'/commit', [])->assertOk();
        $this->postJson('/api/provisional-uat/imports/'.$batch['id'].'/rollback', [])->assertUnprocessable();
        $this->assertDatabaseHas('uat_import_batches', ['id' => $batch['id'], 'status' => 'committed', 'rollback_reason' => null]);
    }

    public function test_import_rollback_refuses_patients_with_linked_package_or_invoice_and_keeps_batch_atomic(): void
    {
        $batch = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/imports/dry-run', [
            'filename' => 'linked-patients.csv', 'mapping' => ['name' => 'name'],
            'rows' => [['name' => 'Linked Package Patient'], ['name' => 'Linked Invoice Patient']],
        ])->assertCreated()->json('data');
        $this->postJson('/api/provisional-uat/imports/'.$batch['id'].'/commit', [])->assertOk();
        $rows = DB::table('uat_import_rows')->where('batch_id', $batch['id'])->orderBy('row_number')->get();
        $packagePatient = (int) $rows[0]->patient_id;
        $invoicePatient = (int) $rows[1]->patient_id;

        $this->postJson('/api/provisional-uat/packages', [
            'patient_id' => $packagePatient, 'service_id' => $this->serviceId,
            'sessions' => 4, 'effective_from' => now()->toDateString(),
        ])->assertCreated();
        $this->postJson('/api/provisional-uat/invoices', [
            'patient_id' => $invoicePatient, 'service_id' => $this->serviceId, 'amount_minor' => 250000,
        ])->assertCreated();

        $this->postJson('/api/provisional-uat/imports/'.$batch['id'].'/rollback', [
            'reason' => 'Linked data requires keeping both synthetic patients',
        ])->assertStatus(409);

        $this->assertDatabaseHas('uat_import_batches', ['id' => $batch['id'], 'status' => 'committed', 'reverted_at' => null]);
        $this->assertDatabaseHas('patients', ['id' => $packagePatient]);
        $this->assertDatabaseHas('patients', ['id' => $invoicePatient]);
        $this->assertDatabaseHas('uat_patient_profiles', ['patient_id' => $packagePatient]);
        $this->assertDatabaseHas('uat_patient_profiles', ['patient_id' => $invoicePatient]);
    }

    public function test_import_batch_list_searches_and_paginates(): void
    {
        $marker = 'batch-search-'.bin2hex(random_bytes(4));
        $ids = [];
        foreach (range(1, 2) as $number) {
            $ids[] = (int) DB::table('uat_import_batches')->insertGetId([
                'batch_code' => 'DEMO-IMP-'.strtoupper($marker).'-'.$number,
                'source_filename' => $marker.'-'.$number.'.csv', 'status' => 'dry_run',
                'column_mapping' => json_encode(['name' => 'full_name'], JSON_THROW_ON_ERROR),
                'row_count' => 1, 'valid_count' => 1, 'invalid_count' => 0, 'created_by' => $this->admin->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->actingAs($this->admin, 'sanctum');
        $first = $this->getJson('/api/provisional-uat/imports?'.http_build_query(['q' => $marker, 'status' => 'dry_run', 'per_page' => 1, 'page' => 1]))
            ->assertOk()->assertJsonPath('data.total', 2)->assertJsonPath('data.last_page', 2)
            ->assertJsonPath('data.current_page', 1)->json('data.data.0.id');
        $second = $this->getJson('/api/provisional-uat/imports?'.http_build_query(['q' => $marker, 'per_page' => 1, 'page' => 2]))
            ->assertOk()->assertJsonPath('data.total', 2)->assertJsonPath('data.current_page', 2)->json('data.data.0.id');
        $this->assertNotSame($first, $second);
        $this->assertEqualsCanonicalizing($ids, [$first, $second]);
        $this->getJson('/api/provisional-uat/imports?per_page=101')->assertUnprocessable();
    }

    public function test_import_rejects_invalid_rows_before_commit(): void
    {
        $patientsBefore = DB::table('patients')->count();
        $batch = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/imports/dry-run', [
            'filename' => 'synthetic-invalid.csv', 'mapping' => ['name' => 'full_name', 'date_of_birth' => 'date_of_birth'],
            'rows' => [['full_name' => '', 'date_of_birth' => 'not-a-date']],
        ])->assertCreated()->assertJsonPath('data.valid_count', 0)->json('data');
        $this->actingAs($this->admin, 'sanctum')->getJson('/api/provisional-uat/imports/'.$batch['id'])
            ->assertOk()->assertJsonPath('data.rows.0.row_number', 1)
            ->assertJsonPath('data.rows.0.status', 'invalid')
            ->assertJsonPath('data.rows.0.validation_errors.0', 'Nama wajib diisi (maksimal 160 karakter).');
        $this->postJson('/api/provisional-uat/imports/'.$batch['id'].'/commit', [])->assertStatus(409);
        $this->assertSame($patientsBefore, DB::table('patients')->count());
    }

    public function test_import_dry_run_flags_duplicate_names_inside_the_same_batch_and_invalid_birth_dates(): void
    {
        $batch = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/imports/dry-run', [
            'filename' => 'synthetic-duplicate-rows.csv',
            'mapping' => ['name' => 'name', 'date_of_birth' => 'dob'],
            'rows' => [
                ['name' => '  Same   Synthetic Patient ', 'dob' => '2018-02-30'],
                ['name' => 'same synthetic patient', 'dob' => '2018-02-03'],
                ['name' => 'Future Synthetic Patient', 'dob' => now()->addDay()->toDateString()],
            ],
        ])->assertCreated()->assertJsonPath('data.valid_count', 0)->json('data');

        $this->getJson('/api/provisional-uat/imports/'.$batch['id'])
            ->assertOk()
            ->assertJsonPath('data.rows.0.status', 'invalid')
            ->assertJsonPath('data.rows.1.status', 'invalid')
            ->assertJsonPath('data.rows.2.status', 'invalid')
            ->assertJsonPath('data.invalid_count', 3);
        $this->postJson('/api/provisional-uat/imports/'.$batch['id'].'/commit', [])->assertStatus(409);
    }

    public function test_public_synthetic_registration_confirms_to_demo_patient_without_official_rm(): void
    {
        $headers = ['Idempotency-Key' => 'uat-public-registration-001'];
        $payload = [
            'form_code' => 'FORM-001',
            'answers' => [
                'child_full_name' => 'Synthetic New UAT Child', 'child_sex' => 'P',
                'child_birth_place_date' => 'Kota UAT, 2019-04-05', 'child_address' => 'Synthetic UAT address',
                'closest_contact_name' => 'Synthetic UAT Guardian', 'closest_contact_phone' => '+6281200000222',
            ],
            'service_requested' => 'Synthetic UAT Speech Therapy', 'reminder_consent' => true,
            'request_summary' => 'Synthetic service request for UAT only.',
        ];
        $submission = $this->postJson('/api/provisional-uat/public-registrations', $payload, $headers)
            ->assertCreated()->assertJsonPath('official_rm_issued', false)->json('data');
        $replay = $this->postJson('/api/provisional-uat/public-registrations', $payload, $headers)->assertCreated()->json('data');
        $this->assertSame($submission['id'], $replay['id']);
        $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/registrations/'.$submission['id'].'/confirm', [])
            ->assertCreated()->assertJsonPath('simulation', 'synthetic_uat_no_official_rm');
        $profile = DB::table('uat_patient_profiles')->where('full_name', 'Synthetic New UAT Child')->first();
        $this->assertNotNull($profile);
        $this->assertStringStartsWith('DEMO-UAT-', $profile->demo_code);
        $this->assertSame('synthetic_opt_in', DB::table('uat_patient_guardians')->where('patient_id', $profile->patient_id)->value('reminder_consent'));
        $this->assertFalse(DB::table('rm_records')->where('patient_id', $profile->patient_id)->exists());
        $this->assertDatabaseHas('patient_registrations', ['id' => $submission['id'], 'status' => 'CONFIRMED', 'patient_id' => $profile->patient_id]);
    }

    public function test_public_registration_draft_is_resumable_allowlisted_expires_and_does_not_create_patient(): void
    {
        $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $path = '/api/provisional-uat/public-registration-drafts';
        $headers = ['X-UAT-Draft-Token' => $token];
        $registrationCount = DB::table('patient_registrations')->count();
        $patientCount = DB::table('patients')->count();
        $body = ['form_code' => 'FORM-001', 'draft_token' => $token,
            'answers' => ['child_full_name' => 'Synthetic Draft Child', 'child_birth_place_date' => 'Kota UAT, 2019-04-05'],
            'service_requested' => 'Synthetic UAT Speech Therapy', 'reminder_consent' => false,
            'request_summary' => 'Synthetic draft summary.'];

        $saved = $this->postJson($path, $body)->assertCreated()->assertJsonPath('synthetic_only', true)
            ->assertJsonMissingPath('data.draft_token')->json('data');
        $draft = DB::table('uat_registration_drafts')->where('token_hash', hash('sha256', $token))->first();
        $this->assertNotNull($draft);
        $this->assertNotSame($token, $draft->token_hash);
        $this->assertSame('FORM-001', $saved['form_code']);
        $this->assertGreaterThan(now()->addHours(71)->timestamp, strtotime($saved['expires_at']));
        $this->assertSame($registrationCount, DB::table('patient_registrations')->count());
        $this->assertSame($patientCount, DB::table('patients')->count());

        $this->getJson($path, $headers)->assertOk()->assertJsonPath('data.answers.child_full_name', 'Synthetic Draft Child');
        $updated = [...$body, 'answers' => ['child_full_name' => 'Synthetic Draft Child Updated'], 'request_summary' => 'Updated synthetic draft.'];
        unset($updated['draft_token']);
        $this->putJson($path, $updated, $headers)->assertOk()->assertJsonPath('data.answers.child_full_name', 'Synthetic Draft Child Updated');
        $this->putJson($path, [...$updated, 'form_code' => 'FORM-002'], $headers)->assertUnprocessable();
        $this->putJson($path, [...$updated, 'answers' => ['identity_number' => 'must not be accepted']], $headers)->assertUnprocessable();

        DB::table('uat_registration_drafts')->where('token_hash', hash('sha256', $token))->update(['expires_at' => now()->subSecond()]);
        $this->getJson($path, $headers)->assertNotFound();
        $this->assertDatabaseMissing('uat_registration_drafts', ['token_hash' => hash('sha256', $token)]);
    }

    public function test_public_registration_draft_tokens_cannot_read_update_or_delete_another_draft(): void
    {
        $firstToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $secondToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $path = '/api/provisional-uat/public-registration-drafts';
        $payload = [
            'form_code' => 'FORM-001', 'answers' => ['child_full_name' => 'First synthetic draft'],
            'service_requested' => 'Synthetic UAT service', 'reminder_consent' => false,
            'request_summary' => 'First isolated draft.',
        ];
        $this->postJson($path, [...$payload, 'draft_token' => $firstToken])->assertCreated();
        $this->postJson($path, [...$payload, 'answers' => ['child_full_name' => 'Second synthetic draft'],
            'draft_token' => $secondToken])->assertCreated();

        $firstHash = hash('sha256', $firstToken);
        $secondHash = hash('sha256', $secondToken);
        $this->getJson($path, ['X-UAT-Draft-Token' => $firstToken])->assertOk()
            ->assertJsonPath('data.answers.child_full_name', 'First synthetic draft');
        $this->putJson($path, ['form_code' => 'FORM-001', 'answers' => ['child_full_name' => 'Unauthorized overwrite'],
            'service_requested' => 'Synthetic UAT service', 'reminder_consent' => true,
            'request_summary' => 'Attempt to overwrite another token.'], ['X-UAT-Draft-Token' => $firstToken.'x'])->assertNotFound();
        $this->getJson($path, ['X-UAT-Draft-Token' => $firstToken.'x'])->assertNotFound();
        $this->deleteJson($path, [], ['X-UAT-Draft-Token' => $firstToken.'x'])->assertOk();

        $this->assertDatabaseHas('uat_registration_drafts', [
            'token_hash' => $firstHash, 'answers->child_full_name' => 'First synthetic draft',
        ]);
        $this->assertDatabaseHas('uat_registration_drafts', [
            'token_hash' => $secondHash, 'answers->child_full_name' => 'Second synthetic draft',
        ]);
        $this->deleteJson($path, [], ['X-UAT-Draft-Token' => $secondToken])->assertOk();
        $this->assertDatabaseHas('uat_registration_drafts', ['token_hash' => $firstHash]);
        $this->assertDatabaseMissing('uat_registration_drafts', ['token_hash' => $secondHash]);
    }

    public function test_duplicate_registration_can_be_explicitly_associated_to_existing_synthetic_patient(): void
    {
        $submission = $this->postJson('/api/provisional-uat/public-registrations', [
            'form_code' => 'FORM-001',
            'answers' => [
                'child_full_name' => 'Synthetic UAT Test Patient', 'child_sex' => 'P',
                'child_birth_place_date' => 'Kota UAT, 2018-01-02', 'child_address' => 'Synthetic test address',
                'closest_contact_name' => 'Synthetic UAT Guardian', 'closest_contact_phone' => '+6281200000222',
            ],
            'service_requested' => 'Synthetic UAT Test Service', 'reminder_consent' => false,
            'request_summary' => 'Duplicate association test only.',
        ], ['Idempotency-Key' => 'associate-'.bin2hex(random_bytes(8))])->assertCreated()->json('data');
        $this->actingAs($this->admin, 'sanctum');
        $profilesBefore = DB::table('uat_patient_profiles')->count();
        $nonUatRegistration = (int) DB::table('patient_registrations')->insertGetId([
            'status' => 'PENDING_VERIFICATION', 'identity_data' => json_encode(['patient_name' => 'Outside UAT intake'], JSON_THROW_ON_ERROR),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->postJson('/api/provisional-uat/registrations/'.$nonUatRegistration.'/associate', [
            'patient_id' => $this->patientId, 'identity_confirmed' => true,
        ])->assertNotFound();
        $this->assertDatabaseHas('patient_registrations', [
            'id' => $nonUatRegistration, 'status' => 'PENDING_VERIFICATION', 'patient_id' => null,
        ]);
        $adminSubmission = $this->postJson('/api/admin/patient-registrations', [
            'form_code' => 'FORM-001', 'answers' => [
                'child_full_name' => 'Admin entered synthetic intake', 'child_sex' => 'P',
                'child_birth_place_date' => 'Kota UAT, 2017-12-05', 'child_address' => 'Synthetic address',
                'closest_contact_name' => 'Synthetic guardian', 'closest_contact_phone' => '+6281200000223',
            ],
        ], ['Idempotency-Key' => 'admin-associate-'.bin2hex(random_bytes(8))])->assertCreated()->json('data');
        $this->assertDatabaseHas('uat_registration_details', ['registration_id' => $adminSubmission['id']]);
        $this->postJson('/api/provisional-uat/registrations/'.$adminSubmission['id'].'/associate', [
            'patient_id' => $this->patientId, 'identity_confirmed' => true,
        ])->assertOk()->assertJsonPath('data.patient_id', $this->patientId);
        $this->assertDatabaseHas('patient_registrations', [
            'id' => $adminSubmission['id'], 'status' => 'CONFIRMED', 'patient_id' => $this->patientId,
        ]);
        $this->postJson('/api/provisional-uat/registrations/'.$submission['id'].'/confirm', [])->assertUnprocessable();

        $this->postJson('/api/provisional-uat/registrations/'.$submission['id'].'/associate', [
            'patient_id' => $this->patientId, 'identity_confirmed' => false,
        ])->assertUnprocessable();
        $nonDemoPatient = (int) DB::table('patients')->insertGetId([]);
        $this->postJson('/api/provisional-uat/registrations/'.$submission['id'].'/associate', [
            'patient_id' => $nonDemoPatient, 'identity_confirmed' => true,
        ])->assertNotFound();
        $legacyProfilePatient = (int) DB::table('patients')->insertGetId([]);
        DB::table('uat_patient_profiles')->insert([
            'patient_id' => $legacyProfilePatient, 'demo_code' => 'LEGACY-LOCAL-'.str_pad((string) $legacyProfilePatient, 6, '0', STR_PAD_LEFT),
            'full_name' => 'Non UAT local profile', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $profilesBefore = DB::table('uat_patient_profiles')->count();
        $this->postJson('/api/provisional-uat/registrations/'.$submission['id'].'/associate', [
            'patient_id' => $legacyProfilePatient, 'identity_confirmed' => true,
        ])->assertNotFound();

        $this->postJson('/api/provisional-uat/registrations/'.$submission['id'].'/associate', [
            'patient_id' => $this->patientId, 'identity_confirmed' => true,
        ])->assertOk()->assertJsonPath('data.patient_id', $this->patientId)
            ->assertJsonPath('data.association', 'existing_synthetic_patient')
            ->assertJsonPath('simulation', 'synthetic_uat_no_patient_merge');
        $this->assertSame($profilesBefore, DB::table('uat_patient_profiles')->count());
        $this->assertDatabaseHas('patient_registrations', [
            'id' => $submission['id'], 'status' => 'CONFIRMED', 'patient_id' => $this->patientId,
            'confirmed_by_user_id' => $this->admin->id,
        ]);
        $this->assertDatabaseHas('registration_intake_events', [
            'registration_id' => $submission['id'], 'actor_id' => $this->admin->id,
            'event_type' => 'uat_synthetic_patient_associated',
        ]);
        $this->assertFalse(DB::table('rm_records')->where('patient_id', $this->patientId)->exists());
    }

    public function test_reminder_simulation_rechecks_live_guardian_consent(): void
    {
        $appointmentId = (int) DB::table('appointments')->insertGetId([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'assignment_id' => $this->assignmentId,
            'starts_at' => now()->addDay()->startOfMinute(), 'duration_minutes' => 45, 'buffer_minutes' => 15,
            'status' => 'scheduled', 'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $guardianId = (int) DB::table('uat_patient_guardians')->insertGetId([
            'patient_id' => $this->patientId, 'full_name' => 'Synthetic UAT Guardian', 'relationship_code' => 'parent',
            'contact_phone' => '+6281200000222', 'is_primary' => true, 'reminder_consent' => 'synthetic_opt_in',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->admin, 'sanctum');

        $reminder = $this->postJson('/api/provisional-uat/reminders', ['appointment_id' => $appointmentId])
            ->assertCreated()->assertJsonPath('data.status', 'queued')->json('data');

        DB::table('uat_patient_guardians')->where('id', $guardianId)->update([
            'reminder_consent' => 'synthetic_opt_out', 'updated_at' => now(),
        ]);
        $this->postJson('/api/provisional-uat/reminders/'.$reminder['id'].'/simulate', ['result' => 'delivered'])
            ->assertStatus(409);
        $this->assertDatabaseHas('uat_reminder_simulations', ['id' => $reminder['id'], 'status' => 'queued']);

        DB::table('uat_patient_guardians')->where('id', $guardianId)->update([
            'reminder_consent' => 'synthetic_opt_in', 'updated_at' => now(),
        ]);
        $this->postJson('/api/provisional-uat/reminders/'.$reminder['id'].'/simulate', ['result' => 'delivered'])
            ->assertOk()->assertJsonPath('data.status', 'simulated_delivered')->assertJsonPath('external_provider', false)
            ->assertJsonPath('data.simulated_by', $this->admin->id)->assertJsonPath('data.consent_state', 'synthetic_opt_in');
        $this->assertDatabaseHas('uat_reminder_simulations', [
            'id' => $reminder['id'], 'status' => 'simulated_delivered', 'simulated_by' => $this->admin->id,
        ]);
    }

    public function test_reminder_simulation_waits_for_concurrent_consent_revocation(): void
    {
        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('The isolated concurrent reminder test requires process support.');
        }

        $appointmentId = (int) DB::table('appointments')->insertGetId([
            'patient_id' => $this->patientId, 'service_id' => $this->serviceId,
            'practitioner_profile_id' => $this->profileId, 'assignment_id' => $this->assignmentId,
            'starts_at' => now()->addDay()->startOfMinute(), 'duration_minutes' => 45, 'buffer_minutes' => 15,
            'status' => 'scheduled', 'created_by' => $this->admin->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $guardianId = (int) DB::table('uat_patient_guardians')->insertGetId([
            'patient_id' => $this->patientId, 'full_name' => 'Concurrent Synthetic Guardian', 'relationship_code' => 'parent',
            'contact_phone' => '+6281200000224', 'is_primary' => true, 'reminder_consent' => 'synthetic_opt_in',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAs($this->admin, 'sanctum');
        $reminder = $this->postJson('/api/provisional-uat/reminders', ['appointment_id' => $appointmentId])
            ->assertCreated()->json('data');

        // Commit the fixture so an independent worker can revoke consent while
        // the request under test waits for the same PostgreSQL row lock.
        DB::commit();
        DB::beginTransaction();
        $worker = new Process([PHP_BINARY, base_path('tests/Support/revoke-reminder-consent-worker.php'), (string) $guardianId]);
        $worker->start();
        $output = '';
        $deadline = microtime(true) + 5;
        while (! str_contains($output, "LOCKED\n") && microtime(true) < $deadline && $worker->isRunning()) {
            $output .= $worker->getIncrementalOutput();
            usleep(10_000);
        }
        self::assertStringContainsString("LOCKED\n", $output, $worker->getErrorOutput());

        $this->postJson('/api/provisional-uat/reminders/'.$reminder['id'].'/simulate', ['result' => 'delivered'])
            ->assertStatus(409);
        $worker->wait();
        $output .= $worker->getIncrementalOutput();
        self::assertSame(0, $worker->getExitCode(), $worker->getErrorOutput());
        self::assertStringContainsString("COMMITTED\n", $output);
        $this->assertSame('synthetic_opt_out', DB::table('uat_patient_guardians')->where('id', $guardianId)->value('reminder_consent'));
        $this->assertSame('queued', DB::table('uat_reminder_simulations')->where('id', $reminder['id'])->value('status'));

        DB::table('uat_reminder_simulations')->where('id', $reminder['id'])->delete();
        DB::table('appointments')->where('id', $appointmentId)->delete();
        DB::table('uat_patient_guardians')->where('id', $guardianId)->delete();
        DB::table('uat_practitioner_availability')->where('practitioner_profile_id', $this->profileId)->delete();
        DB::table('uat_practitioner_services')->where('practitioner_profile_id', $this->profileId)->delete();
        DB::table('patient_practitioner_assignments')->where('id', $this->assignmentId)->delete();
        DB::table('patient_service_enrollments')->where('patient_id', $this->patientId)->delete();
        DB::table('technical_user_roles')->whereIn('user_id', [$this->admin->id, $this->therapist->id, $this->psychologist->id])->delete();
        DB::table('practitioner_profiles')->where('user_id', $this->therapist->id)->delete();
        DB::table('practitioner_profiles')->where('user_id', $this->psychologist->id)->delete();
        DB::table('uat_patient_profiles')->where('patient_id', $this->patientId)->delete();
        DB::table('patients')->where('id', $this->patientId)->delete();
        DB::table('service_catalog')->where('id', $this->serviceId)->delete();
        User::query()->whereIn('id', [$this->admin->id, $this->therapist->id, $this->psychologist->id])->delete();
        DB::commit();
        DB::beginTransaction();
    }

    public function test_admin_can_author_render_and_deactivate_synthetic_reminder_templates(): void
    {
        $this->actingAs($this->admin, 'sanctum');
        $created = $this->postJson('/api/provisional-uat/reminder-templates', [
            'code' => 'UAT_TEST_CUSTOM_1', 'name' => 'Synthetic custom reminder',
            'body' => 'Hello {{guardian_name}}: {{patient_name}} has {{service_name}} on {{appointment_date}} at {{appointment_time}}.',
        ])->assertCreated()->assertJsonPath('data.code', 'UAT_TEST_CUSTOM_1')->json('data');
        $this->assertDatabaseHas('administrative_audit_events', [
            'action' => 'uat.reminder.template.created', 'entity' => 'reminder_template', 'entity_id' => $created['id'],
        ]);
        $this->postJson('/api/provisional-uat/reminder-templates', [
            'code' => 'UAT_TEST_BAD_1', 'name' => 'Invalid reminder', 'body' => 'Hello {{patient_address}}; this token is not available.',
        ])->assertUnprocessable()->assertJsonPath('error.status', 422);

        $appointment = $this->appointment(now()->addDay()->setTime(10, 15)->toIso8601String());
        DB::table('uat_patient_guardians')->insert([
            'patient_id' => $this->patientId, 'full_name' => 'Synthetic Guardian Preview', 'relationship_code' => 'parent',
            'contact_phone' => '+6281200000223', 'reminder_consent' => 'synthetic_opt_in', 'is_primary' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $queued = $this->postJson('/api/provisional-uat/reminders', [
            'appointment_id' => $appointment->id, 'template_id' => $created['id'],
        ])->assertCreated()->assertJsonPath('data.template_code', 'UAT_TEST_CUSTOM_1')->json('data');
        self::assertStringContainsString('Synthetic Guardian Preview', $queued['message_preview']);
        self::assertStringContainsString('Synthetic UAT Test Patient', $queued['message_preview']);
        self::assertStringContainsString('Synthetic UAT Test Service', $queued['message_preview']);
        self::assertStringNotContainsString('{{', $queued['message_preview']);

        $this->patchJson('/api/provisional-uat/reminder-templates/'.$created['id'], [
            'is_active' => false, 'reason' => 'Disable this synthetic reminder template',
        ])->assertOk()->assertJsonPath('data.is_active', false);
        $this->postJson('/api/provisional-uat/reminders', [
            'appointment_id' => $appointment->id, 'template_id' => $created['id'],
        ])->assertUnprocessable();
        $this->assertDatabaseHas('administrative_audit_events', [
            'action' => 'uat.reminder.template.updated', 'entity' => 'reminder_template', 'entity_id' => $created['id'],
        ]);
    }

    public function test_queued_reminder_cannot_be_simulated_after_appointment_patient_leaves_demo_scope(): void
    {
        $appointment = $this->appointment(now()->addDay()->setTime(10, 15)->toIso8601String());
        DB::table('uat_patient_guardians')->insert([
            'patient_id' => $this->patientId, 'full_name' => 'Synthetic Guardian Scope Check',
            'relationship_code' => 'parent', 'contact_phone' => '+6281200000224', 'reminder_consent' => 'synthetic_opt_in',
            'is_primary' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $template = $this->actingAs($this->admin, 'sanctum')->postJson('/api/provisional-uat/reminder-templates', [
            'code' => 'UAT_SCOPE_'.strtoupper(bin2hex(random_bytes(3))), 'name' => 'Synthetic scope reminder',
            'body' => 'Reminder for {{patient_name}} at {{appointment_time}}.',
        ])->assertCreated()->json('data');
        $reminder = $this->postJson('/api/provisional-uat/reminders', [
            'appointment_id' => $appointment->id, 'template_id' => $template['id'],
        ])->assertCreated()->json('data');

        DB::table('uat_patient_profiles')->where('patient_id', $this->patientId)->update(['demo_code' => 'OUT-OF-SCOPE-001']);
        $this->postJson('/api/provisional-uat/reminders/'.$reminder['id'].'/simulate', [
            'result' => 'delivered',
        ])->assertNotFound();

        $this->assertDatabaseHas('uat_reminder_simulations', [
            'id' => $reminder['id'], 'status' => 'queued', 'simulation_result' => null, 'simulated_by' => null,
        ]);
    }
}
