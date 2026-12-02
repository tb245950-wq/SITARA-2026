<?php

namespace App\Patients;

use App\Foundation\Admin\TechnicalAccess;
use App\Models\Patient;
use App\Models\PatientRegistration;
use App\Models\RmRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class RegistrationConfirmationService
{
    public const IDENTITY_FIELDS = ['patient_name', 'preferred_name', 'birth_place_date', 'sex', 'religion', 'nationality', 'education', 'occupation', 'address', 'phone', 'marital_status'];

    public function __construct(private readonly MedicalRecordNumberGenerator $numbers) {}

    public static function availability(): array
    {
        $required = config('patient_registration.required_identity_fields', []);
        $blockers = [];
        if (! config('patient_registration.confirmation_enabled')) {
            $blockers[] = 'confirmation_disabled';
        }
        if (! config('patient_registration.identity_fields_approved')) {
            $blockers[] = 'identity_fields_not_approved';
        }
        if (! is_array($required) || $required === [] || array_diff($required, self::IDENTITY_FIELDS) !== []) {
            $blockers[] = 'required_identity_fields_not_configured';
        }
        if (! config('patient_registration.rm_format_approved')
            || ! ConfiguredRmNumberFormatter::patternIsValid((string) config('patient_registration.rm_format', ''))) {
            $blockers[] = 'rm_format_not_approved_or_configured';
        }

        return ['enabled' => $blockers === [], 'blockers' => $blockers];
    }

    public function confirm(int $registrationId, User $actor): array
    {
        if (! in_array('admin_klinik', TechnicalAccess::roles($actor), true)
            || ! TechnicalAccess::allows($actor, 'patients.registration.confirm')) {
            abort(403);
        }
        if (! self::availability()['enabled']) {
            abort(503, 'Registration confirmation is awaiting approved identity requirements and RM format configuration.');
        }
        $required = config('patient_registration.required_identity_fields', []);
        if (! is_array($required) || $required === [] || array_diff($required, self::IDENTITY_FIELDS) !== []) {
            abort(503, 'Approved mandatory patient identity fields are not configured.');
        }

        return DB::transaction(function () use ($registrationId, $actor, $required): array {
            /** @var PatientRegistration $registration */
            $registration = PatientRegistration::query()->lockForUpdate()->findOrFail($registrationId);
            if ($registration->status === 'CONFIRMED') {
                $patient = Patient::query()->with('rmRecord')->findOrFail($registration->patient_id);
                if (! $patient->rmRecord) {
                    throw new RuntimeException('Confirmed registration has no RM record; manual review required.');
                }

                return ['registration' => $registration, 'patient' => $patient, 'rm_record' => $patient->rmRecord, 'replayed' => true];
            }
            if ($registration->status !== 'PENDING_VERIFICATION') {
                abort(409, 'Only pending registrations can be confirmed.');
            }
            $identity = $registration->identity_data ?? [];
            foreach ($required as $field) {
                if (! isset($identity[$field]) || trim((string) $identity[$field]) === '') {
                    abort(422, "Required identity field is missing: {$field}.");
                }
            }
            if (array_diff(array_keys($identity), self::IDENTITY_FIELDS) !== []) {
                abort(422, 'Registration contains fields outside the verified identity allowlist.');
            }
            if ($registration->verified_patient_id) {
                $patient = Patient::query()->lockForUpdate()->findOrFail($registration->verified_patient_id);
                $rm = RmRecord::query()->where('patient_id', $patient->id)->first();
                if (! $rm) {
                    throw new RuntimeException('Verified existing patient has no RM; manual review required.');
                }
            } else {
                $patient = new Patient;
                $patient->forceFill(array_intersect_key($identity, array_flip(self::IDENTITY_FIELDS)))->save();
                $rm = new RmRecord;
                $rm->forceFill(['patient_id' => $patient->id, 'rm_number' => $this->numbers->next()])->save();
            }
            $registration->forceFill(['status' => 'CONFIRMED', 'patient_id' => $patient->id,
                'confirmed_by_user_id' => $actor->id, 'confirmed_at' => now()])->save();
            DB::table('application_audit_events')->insert(['actor_id' => $actor->id, 'event_type' => 'patient_registration.confirmed',
                'registration_id' => $registration->id, 'patient_id' => $patient->id, 'rm_record_id' => $rm->id, 'created_at' => now()]);

            return ['registration' => $registration->refresh(), 'patient' => $patient->load('rmRecord'), 'rm_record' => $rm, 'replayed' => false];
        }, attempts: 3);
    }
}
