<?php

namespace App\Console\Commands;

use App\Clinical\UatClinicalTemplateCatalog;
use App\Foundation\Admin\TechnicalAccess;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/** Creates a small synthetic-only fixture and private local UAT credentials. */
final class SeedProvisionalUat extends Command
{
    protected $signature = 'sitara:seed-provisional-uat {--confirm-synthetic-only}';

    protected $description = 'Seed a fresh isolated PostgreSQL database with synthetic operations UAT users and fixture';

    public function handle(): int
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        if (! $this->option('confirm-synthetic-only') || ! app()->environment('local')
            || config("database.connections.{$connection}.driver") !== 'pgsql'
            || config("database.connections.{$connection}.host") !== 'postgres'
            || ! (bool) config('provisional_operations.uat.enabled')
            || ! (bool) config('provisional_operations.uat.synthetic_only')
            || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)
            || ! str_ends_with($database, '_provisional')) {
            $this->error('Refused: requires explicit confirmation and an opted-in local PostgreSQL *_provisional synthetic UAT database.');

            return self::FAILURE;
        }
        if (DB::table('patients')->count() !== 0 || DB::table('practitioner_profiles')->count() !== 0
            || DB::table('appointments')->count() !== 0 || DB::table('patient_service_enrollments')->count() !== 0) {
            $this->error('Refused: the provisional database is not empty; this seed never mixes fixtures with existing data.');

            return self::FAILURE;
        }
        if (DB::table('users')->whereIn('email', ['admin@sitara.test', 'terapis@sitara.test'])->exists()
            || DB::table('service_catalog')->where('code', 'SYN-UAT-OT')->exists()) {
            $this->error('Refused: a synthetic UAT account or service already exists.');

            return self::FAILURE;
        }
        $adminRole = DB::table('technical_roles')->where('code', 'admin_klinik')->first();
        $therapistRole = DB::table('technical_roles')->where('code', 'terapis')->first();
        $psychologistRole = DB::table('technical_roles')->where('code', 'psikolog')->first();
        if (! $adminRole || ! $therapistRole || ! $psychologistRole
            || ! in_array('patients.read', json_decode($adminRole->permissions, true, 512, JSON_THROW_ON_ERROR), true)) {
            $this->error('Refused: required application roles/permissions are not present after migrations.');

            return self::FAILURE;
        }

        $privateDirectory = storage_path('app/private');
        File::ensureDirectoryExists($privateDirectory, 0700, true);
        $credentialPath = $privateDirectory.'/provisional-uat-credentials.json';
        if (File::exists($credentialPath)) {
            $this->error('Refused: private credential file already exists; it will not be overwritten.');

            return self::FAILURE;
        }

        $adminPassword = Str::password(40);
        $therapistPassword = Str::password(40);
        $psychologistPassword = Str::password(40);
        $temporary = $credentialPath.'.'.bin2hex(random_bytes(6)).'.tmp';
        try {
            $fixture = DB::transaction(function () use ($adminPassword, $therapistPassword, $psychologistPassword): array {
                $adminId = DB::table('users')->insertGetId([
                    'name' => 'Synthetic UAT Admin Klinik', 'email' => 'admin@sitara.test',
                    'password' => Hash::make($adminPassword), 'permissions' => json_encode([], JSON_THROW_ON_ERROR),
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $therapistId = DB::table('users')->insertGetId([
                    'name' => 'Synthetic UAT Terapis', 'email' => 'terapis@sitara.test',
                    'password' => Hash::make($therapistPassword), 'permissions' => json_encode([], JSON_THROW_ON_ERROR),
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $psychologistId = DB::table('users')->insertGetId([
                    'name' => 'Synthetic UAT Psychologist', 'email' => 'psikolog@sitara.test',
                    'password' => Hash::make($psychologistPassword), 'permissions' => json_encode([], JSON_THROW_ON_ERROR),
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('technical_user_roles')->insert([
                    ['user_id' => $adminId, 'role_code' => 'admin_klinik'],
                    ['user_id' => $therapistId, 'role_code' => 'terapis'],
                    ['user_id' => $psychologistId, 'role_code' => 'psikolog'],
                ]);

                $patientId = (int) DB::table('patients')->insertGetId([]);
                DB::table('uat_patient_profiles')->insert([
                    'patient_id' => $patientId, 'demo_code' => 'DEMO-UAT-0001',
                    'full_name' => 'Ananda Contoh UAT', 'date_of_birth' => '2018-06-14',
                    'sex' => 'female', 'contact_phone' => '+6281200000001',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('uat_patient_guardians')->insert([
                    'patient_id' => $patientId, 'full_name' => 'Wali Sintetis UAT',
                    'relationship_code' => 'parent', 'contact_phone' => '+6281200000002',
                    'is_primary' => true, 'reminder_consent' => 'synthetic_opt_in', 'reminder_consent_updated_at' => now(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $serviceId = (int) DB::table('service_catalog')->insertGetId([
                    'code' => 'SYN-UAT-OT', 'name' => 'Synthetic UAT Occupational Therapy',
                    'description' => 'Synthetic-only disposable UAT fixture.', 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $profileId = (int) DB::table('practitioner_profiles')->insertGetId([
                    'user_id' => $therapistId, 'display_name' => 'Synthetic UAT Therapist', 'profession_code' => 'OT',
                    'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified',
                    'verified_at' => now(), 'verified_by' => $adminId, 'operational_enabled' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $psychologistProfileId = (int) DB::table('practitioner_profiles')->insertGetId([
                    'user_id' => $psychologistId, 'display_name' => 'Synthetic UAT Psychologist', 'profession_code' => 'PSY',
                    'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'verified',
                    'verified_at' => now(), 'verified_by' => $adminId, 'operational_enabled' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('uat_practitioner_services')->insert([
                    ['practitioner_profile_id' => $profileId, 'service_id' => $serviceId,
                        'qualification_label' => 'Synthetic OT qualification', 'evidence_reference' => 'SYNTHETIC-UAT-ONLY',
                        'status' => 'active', 'effective_from' => now()->subMonth()->toDateString(), 'effective_to' => null,
                        'recorded_by' => $adminId, 'created_at' => now(), 'updated_at' => now()],
                    ['practitioner_profile_id' => $psychologistProfileId, 'service_id' => $serviceId,
                        'qualification_label' => 'Synthetic psychology qualification', 'evidence_reference' => 'SYNTHETIC-UAT-ONLY',
                        'status' => 'active', 'effective_from' => now()->subMonth()->toDateString(), 'effective_to' => null,
                        'recorded_by' => $adminId, 'created_at' => now(), 'updated_at' => now()],
                ]);
                foreach ([$profileId, $psychologistProfileId] as $availabilityProfileId) {
                    foreach (range(1, 5) as $weekday) {
                        DB::table('uat_practitioner_availability')->insert([
                            'practitioner_profile_id' => $availabilityProfileId, 'weekday' => $weekday,
                            'start_minute' => 9 * 60, 'end_minute' => 17 * 60,
                            'effective_from' => now()->subMonth()->toDateString(), 'is_active' => true,
                            'recorded_by' => $adminId, 'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                }
                $enrollmentId = (int) DB::table('patient_service_enrollments')->insertGetId([
                    'patient_id' => $patientId, 'service_id' => $serviceId, 'status' => 'active',
                    'effective_from' => now()->subDay()->toDateString(), 'created_by' => $adminId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $assignmentId = (int) DB::table('patient_practitioner_assignments')->insertGetId([
                    'patient_id' => $patientId, 'practitioner_profile_id' => $profileId, 'service_id' => $serviceId,
                    'status' => 'active', 'effective_from' => now()->subDay()->toDateString(),
                    'assigned_by' => $adminId, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $psychologistAssignmentId = (int) DB::table('patient_practitioner_assignments')->insertGetId([
                    'patient_id' => $patientId, 'practitioner_profile_id' => $psychologistProfileId, 'service_id' => $serviceId,
                    'status' => 'active', 'effective_from' => now()->subDay()->toDateString(),
                    'assigned_by' => $adminId, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('patient_consents')->insert([
                    'patient_id' => $patientId, 'scope_code' => 'synthetic_uat_document_draft',
                    'status' => 'granted', 'evidence_reference' => 'SYNTHETIC-UAT-CONSENT-FIXTURE-NOT-LEGAL-CONSENT',
                    'effective_at' => now(), 'recorded_by' => $adminId, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $templateId = (int) DB::table('clinical_document_templates')->insertGetId([
                    'code' => 'UAT-THERAPY-NOTE', 'name' => 'Synthetic UAT Session Note',
                    'description' => 'Synthetic, non-restricted exploratory UAT template; not a canonical clinical form.',
                    'patient_category' => 'any', 'service_category' => 'SYN-UAT-OT', 'mapping_status' => 'confirmed',
                    'approval_status' => 'approved', 'status' => 'active',
                    'source_reference' => 'Synthetic UAT fixture; not approved for clinical use.',
                    'owner_candidate' => 'Synthetic UAT fixture', 'created_at' => now(), 'updated_at' => now(),
                ]);
                $definition = [
                    'sections' => ['Session'],
                    'field_order' => ['session_summary', 'next_step'],
                    'field_schema' => [
                        'session_summary' => ['label' => 'Ringkasan sesi sintetis', 'type' => 'clinical_notes', 'required' => true, 'section' => 'Session', 'max_length' => 2000],
                        'next_step' => ['label' => 'Rencana tindak lanjut sintetis', 'type' => 'textarea', 'required' => false, 'section' => 'Session', 'max_length' => 1000],
                    ],
                ];
                DB::table('template_versions')->insert([
                    'clinical_document_template_id' => $templateId, 'version' => 'uat-1',
                    'definition' => json_encode($definition, JSON_THROW_ON_ERROR),
                    'validation_schema' => json_encode(['synthetic_uat_only' => true], JSON_THROW_ON_ERROR),
                    'source_reference' => 'Synthetic UAT fixture; not approved for clinical use.',
                    'source_sha256' => hash('sha256', json_encode($definition, JSON_THROW_ON_ERROR)),
                    'approval_status' => 'approved', 'status' => 'active', 'approved_by_user_id' => $adminId,
                    'approved_at' => now(), 'created_at' => now(),
                ]);
                app(UatClinicalTemplateCatalog::class)->sync($adminId);
                DB::table('patient_service_enrollment_events')->insert([
                    'enrollment_id' => $enrollmentId, 'actor_id' => $adminId, 'event_type' => 'created',
                    'new_status' => 'active', 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('patient_assignment_events')->insert([
                    'assignment_id' => $assignmentId, 'actor_id' => $adminId, 'event_type' => 'created',
                    'new_status' => 'active', 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('patient_assignment_events')->insert([
                    'assignment_id' => $psychologistAssignmentId, 'actor_id' => $adminId, 'event_type' => 'created',
                    'new_status' => 'active', 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $attendanceAppointmentId = (int) DB::table('appointments')->insertGetId([
                    'patient_id' => $patientId, 'service_id' => $serviceId, 'practitioner_profile_id' => $profileId,
                    'assignment_id' => $assignmentId, 'starts_at' => now()->subHour(), 'duration_minutes' => 45,
                    'buffer_minutes' => 15, 'status' => 'scheduled', 'created_by' => $adminId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('appointment_events')->insert([
                    'appointment_id' => $attendanceAppointmentId, 'actor_id' => $adminId, 'event_type' => 'created',
                    'new_status' => 'scheduled', 'occurred_at' => now()->subHour(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('administrative_session_history')->insert([
                    'patient_id' => $patientId, 'appointment_id' => $attendanceAppointmentId, 'service_id' => $serviceId,
                    'practitioner_profile_id' => $profileId, 'actor_id' => $adminId, 'event_type' => 'appointment_created',
                    'result' => 'success', 'occurred_at' => now()->subHour(),
                    'metadata' => json_encode(['status' => 'scheduled', 'service_code' => 'SYN-UAT-OT', 'practitioner_display' => 'Synthetic UAT Therapist'], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $psychologistAppointmentId = (int) DB::table('appointments')->insertGetId([
                    'patient_id' => $patientId, 'service_id' => $serviceId, 'practitioner_profile_id' => $psychologistProfileId,
                    'assignment_id' => $psychologistAssignmentId, 'starts_at' => now()->subHours(2), 'duration_minutes' => 50,
                    'buffer_minutes' => 10, 'status' => 'scheduled', 'created_by' => $adminId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('appointment_events')->insert([
                    'appointment_id' => $psychologistAppointmentId, 'actor_id' => $adminId, 'event_type' => 'created',
                    'new_status' => 'scheduled', 'occurred_at' => now()->subHours(2), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $psychologistAttendanceId = (int) DB::table('appointment_attendance')->insertGetId([
                    'appointment_id' => $psychologistAppointmentId, 'status' => 'present', 'recorded_by' => $adminId,
                    'recorded_at' => now()->subHour(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('appointment_attendance_events')->insert([
                    'appointment_id' => $psychologistAppointmentId, 'attendance_id' => $psychologistAttendanceId, 'actor_id' => $adminId,
                    'event_type' => 'recorded', 'new_status' => 'present', 'occurred_at' => now()->subHour(),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('administrative_session_history')->insert([
                    'patient_id' => $patientId, 'appointment_id' => $psychologistAppointmentId, 'service_id' => $serviceId,
                    'practitioner_profile_id' => $psychologistProfileId, 'actor_id' => $adminId, 'event_type' => 'appointment_created',
                    'result' => 'success', 'occurred_at' => now()->subHours(2),
                    'metadata' => json_encode(['status' => 'scheduled', 'service_code' => 'SYN-UAT-OT', 'practitioner_display' => 'Synthetic UAT Psychologist'], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                // Keep enough separate attended fixtures for repeatable package-consumption UAT runs.
                // A consumed appointment remains consumed even after its ledger event is reversed.
                foreach (range(0, 29) as $fixtureIndex) {
                    $appointmentTime = now()->subHours(3 + ($fixtureIndex * 3));
                    $attendanceTime = $appointmentTime->addHour();
                    $packageAppointmentId = (int) DB::table('appointments')->insertGetId([
                        'patient_id' => $patientId, 'service_id' => $serviceId, 'practitioner_profile_id' => $profileId,
                        'assignment_id' => $assignmentId, 'starts_at' => $appointmentTime, 'duration_minutes' => 45,
                        'buffer_minutes' => 15, 'status' => 'scheduled', 'created_by' => $adminId,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    DB::table('appointment_events')->insert([
                        'appointment_id' => $packageAppointmentId, 'actor_id' => $adminId, 'event_type' => 'created',
                        'new_status' => 'scheduled', 'occurred_at' => $appointmentTime, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $packageAttendanceId = (int) DB::table('appointment_attendance')->insertGetId([
                        'appointment_id' => $packageAppointmentId, 'status' => 'present', 'recorded_by' => $adminId,
                        'recorded_at' => $attendanceTime, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    DB::table('appointment_attendance_events')->insert([
                        'appointment_id' => $packageAppointmentId, 'attendance_id' => $packageAttendanceId, 'actor_id' => $adminId,
                        'event_type' => 'recorded', 'new_status' => 'present', 'occurred_at' => $attendanceTime,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                $packageId = (int) DB::table('uat_therapy_packages')->insertGetId([
                    'patient_id' => $patientId, 'service_id' => $serviceId, 'package_code' => 'DEMO-PKG-UAT-0001',
                    'sessions_allocated' => 8, 'effective_from' => now()->subDay()->toDateString(),
                    'expires_on' => now()->addMonths(6)->toDateString(), 'status' => 'active', 'created_by' => $adminId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('uat_package_ledger_events')->insert([
                    'package_id' => $packageId, 'event_type' => 'allocation', 'session_delta' => 8,
                    'reason' => 'Synthetic UAT starter allocation.', 'idempotency_key' => 'seed-package-'.$packageId,
                    'actor_id' => $adminId, 'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $invoiceId = (int) DB::table('uat_invoices')->insertGetId([
                    'patient_id' => $patientId, 'service_id' => $serviceId, 'invoice_code' => 'DEMO-INV-UAT-0001',
                    'total_amount_minor' => 15000000, 'currency' => 'IDR', 'status' => 'open', 'created_by' => $adminId,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('uat_payment_simulations')->insert([
                    'invoice_id' => $invoiceId, 'amount_minor' => 5000000, 'method_code' => 'synthetic_transfer',
                    'status' => 'pending_verification', 'simulation_reference' => 'SIM-PAY-UAT-0001',
                    'entered_by' => $adminId, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('uat_reminder_simulations')->insert([
                    'appointment_id' => $attendanceAppointmentId, 'recipient_label' => 'Wali Sintetis UAT',
                    'recipient_phone' => '+6281200000002', 'consent_state' => 'synthetic_opt_in',
                    'template_code' => 'UAT_APPOINTMENT_REMINDER',
                    'message_preview' => 'SIMULASI UAT: pengingat janji sintetis, bukan pesan untuk dikirim.',
                    'status' => 'queued', 'created_by' => $adminId, 'created_at' => now(), 'updated_at' => now(),
                ]);
                TechnicalAccess::audit(null, 'user.created', 'user', $adminId, [
                    'after' => ['email' => 'admin@sitara.test', 'is_active' => true, 'roles' => ['admin_klinik']],
                    'password_changed' => true,
                ]);
                TechnicalAccess::audit(null, 'user.created', 'user', $therapistId, [
                    'after' => ['email' => 'terapis@sitara.test', 'is_active' => true, 'roles' => ['terapis']],
                    'password_changed' => true,
                ]);
                TechnicalAccess::audit(null, 'user.created', 'user', $psychologistId, [
                    'after' => ['email' => 'psikolog@sitara.test', 'is_active' => true, 'roles' => ['psikolog']],
                    'password_changed' => true,
                ]);

                return compact('patientId', 'serviceId', 'profileId', 'assignmentId', 'psychologistProfileId', 'psychologistAssignmentId', 'attendanceAppointmentId');
            });

            File::put($temporary, json_encode([
                'environment' => 'local-uat', 'base_url' => 'http://127.0.0.1:5174',
                'accounts' => [
                    ['email' => 'admin@sitara.test', 'role' => 'admin_klinik', 'password' => $adminPassword],
                    ['email' => 'terapis@sitara.test', 'role' => 'terapis', 'password' => $therapistPassword],
                    ['email' => 'psikolog@sitara.test', 'role' => 'psikolog', 'password' => $psychologistPassword],
                ],
                'synthetic_fixture' => $fixture,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
            chmod($temporary, 0600);
            if (! rename($temporary, $credentialPath)) {
                throw new RuntimeException('Fixture created but private credentials could not be finalized.');
            }
            chmod($credentialPath, 0600);
            $this->info('Synthetic UAT fixture created. Passwords were not printed.');
            $this->line('Admin and therapist credential file: '.$credentialPath);
            $this->line('Fixture IDs (synthetic): '.json_encode($fixture, JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            if (File::exists($temporary)) {
                File::delete($temporary);
            }
            $this->error('Synthetic UAT fixture creation failed: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
