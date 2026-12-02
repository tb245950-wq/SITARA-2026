<?php

namespace App\Http\Controllers\Provisional;

use App\Foundation\Admin\TechnicalAccess;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Operations\PatientServiceEnrollmentService;
use App\Operations\PractitionerAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class UatPatientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($this->isAdmin($user)) {
            $query = DB::table('uat_patient_profiles')->join('patients', 'patients.id', '=', 'uat_patient_profiles.patient_id')
                ->where('uat_patient_profiles.demo_code', 'like', 'DEMO-UAT-%')
                ->select('patients.id', 'uat_patient_profiles.demo_code', 'uat_patient_profiles.full_name',
                    'uat_patient_profiles.date_of_birth', 'uat_patient_profiles.sex', 'uat_patient_profiles.contact_phone')
                ->orderBy('uat_patient_profiles.full_name');
            if ($search = trim((string) $request->query('q', ''))) {
                $query->where(fn ($builder) => $builder->where('uat_patient_profiles.full_name', 'ilike', '%'.$search.'%')
                    ->orWhere('uat_patient_profiles.demo_code', 'ilike', '%'.$search.'%'));
            }

            return response()->json(['data' => $query->paginate(min(max((int) $request->query('per_page', 20), 1), 100))])
                ->header('Cache-Control', 'no-store');
        }

        $profile = $this->activeProfileFor($user);
        abort_unless($profile, 403);
        $patients = DB::table('uat_patient_profiles')->join('patient_practitioner_assignments as a', 'a.patient_id', '=', 'uat_patient_profiles.patient_id')
            ->join('service_catalog as service', 'service.id', '=', 'a.service_id')
            ->join('patients', 'patients.id', '=', 'uat_patient_profiles.patient_id')
            ->where('uat_patient_profiles.demo_code', 'like', 'DEMO-UAT-%')
            ->where('service.code', 'like', 'SYN-UAT-%')
            ->where('a.practitioner_profile_id', $profile->id)->where('a.status', 'active')
            ->where('a.effective_from', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('a.effective_to')->orWhere('a.effective_to', '>=', now()->toDateString()))
            ->select('patients.id', 'uat_patient_profiles.demo_code', 'uat_patient_profiles.full_name', 'uat_patient_profiles.date_of_birth')
            ->distinct()->orderBy('uat_patient_profiles.full_name')->paginate(20);

        return response()->json(['data' => $patients])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, int $patient): JsonResponse
    {
        abort_unless($this->mayReadPatient($request->user(), $patient), 404);
        $profile = DB::table('uat_patient_profiles')->where('patient_id', $patient)->first();
        abort_unless($profile, 404);
        $guardians = DB::table('uat_patient_guardians')->where('patient_id', $patient)->orderByDesc('is_primary')->get();
        $enrollments = DB::table('patient_service_enrollments as e')->join('service_catalog as s', 's.id', '=', 'e.service_id')
            ->where('s.code', 'like', 'SYN-UAT-%')
            ->where('e.patient_id', $patient)->select('e.id', 'e.status', 'e.effective_from', 'e.effective_to', 's.code as service_code', 's.name as service_name')->get();
        $assignmentQuery = DB::table('patient_practitioner_assignments as a')
            ->join('practitioner_profiles as p', 'p.id', '=', 'a.practitioner_profile_id')
            ->join('service_catalog as s', 's.id', '=', 'a.service_id')->where('a.patient_id', $patient)
            ->where('p.credential_reference', 'SYNTHETIC-UAT-ONLY')->where('s.code', 'like', 'SYN-UAT-%');
        $eventQuery = DB::table('patient_assignment_events as event')
            ->join('patient_practitioner_assignments as a', 'a.id', '=', 'event.assignment_id')
            ->join('practitioner_profiles as p', 'p.id', '=', 'a.practitioner_profile_id')
            ->join('service_catalog as s', 's.id', '=', 'a.service_id')
            ->join('users as actor', 'actor.id', '=', 'event.actor_id')
            ->where('a.patient_id', $patient)->where('p.credential_reference', 'SYNTHETIC-UAT-ONLY')
            ->where('s.code', 'like', 'SYN-UAT-%');
        $historyProfileId = null;
        if (! $this->isAdmin($request->user())) {
            $profileScope = $this->activeProfileFor($request->user());
            abort_unless($profileScope, 404);
            $assignmentQuery->where('a.practitioner_profile_id', $profileScope->id);
            $eventQuery->where('a.practitioner_profile_id', $profileScope->id);
            $historyProfileId = $profileScope->id;
        }
        $assignments = $assignmentQuery
            ->select('a.id', 'a.status', 'a.effective_from', 'a.effective_to', 'p.display_name as practitioner', 's.code as service_code')->get();
        $assignmentHistory = $eventQuery->orderByDesc('event.occurred_at')->orderByDesc('event.id')->limit(100)
            ->get(['event.id', 'event.assignment_id', 'event.event_type', 'event.previous_status', 'event.new_status',
                'event.reason', 'event.occurred_at', 'actor.name as actor', 'p.display_name as practitioner', 's.code as service_code']);
        $historyQuery = DB::table('administrative_session_history as history')
            ->join('users as actor', 'actor.id', '=', 'history.actor_id')
            ->join('service_catalog as service', 'service.id', '=', 'history.service_id')
            ->join('practitioner_profiles as practitioner', 'practitioner.id', '=', 'history.practitioner_profile_id')
            ->join('patient_practitioner_assignments as assignment', function ($join): void {
                $join->on('assignment.patient_id', '=', 'history.patient_id')
                    ->on('assignment.practitioner_profile_id', '=', 'history.practitioner_profile_id')
                    ->on('assignment.service_id', '=', 'history.service_id');
            })
            ->where('history.patient_id', $patient)->where('service.code', 'like', 'SYN-UAT-%')
            ->where('practitioner.credential_reference', 'SYNTHETIC-UAT-ONLY')
            ->whereExists(fn ($scope) => $scope->selectRaw('1')->from('uat_patient_profiles as demo')
                ->whereColumn('demo.patient_id', 'history.patient_id')->where('demo.demo_code', 'like', 'DEMO-UAT-%'))
            ->where(function ($query): void {
                $query->whereNull('history.appointment_id')->orWhereExists(function ($appointment): void {
                    $appointment->selectRaw('1')->from('appointments as a')
                        ->whereColumn('a.id', 'history.appointment_id')->whereColumn('a.patient_id', 'history.patient_id')
                        ->whereColumn('a.service_id', 'history.service_id')->whereColumn('a.practitioner_profile_id', 'history.practitioner_profile_id')
                        ->whereColumn('a.assignment_id', 'assignment.id');
                });
            });
        if ($historyProfileId !== null) {
            $historyQuery->where('history.practitioner_profile_id', $historyProfileId);
        }
        $history = $historyQuery->orderByDesc('history.occurred_at')->limit(50)
            ->get(['history.id', 'history.appointment_id', 'history.service_id', 'history.practitioner_profile_id',
                'history.event_type', 'history.result', 'history.occurred_at', 'history.metadata',
                'actor.name as actor', 'service.code as service_code', 'practitioner.display_name as practitioner'])
            ->map(function ($event) {
                $metadata = is_array($event->metadata) ? $event->metadata : json_decode((string) $event->metadata, true);
                $event->metadata = is_array($metadata)
                    ? array_intersect_key($metadata, array_flip(['status', 'starts_at', 'service_code', 'practitioner_display', 'reason_code']))
                    : [];

                return $event;
            });

        return response()->json(['data' => [
            'id' => $patient, 'demo_code' => $profile->demo_code, 'full_name' => $profile->full_name,
            'date_of_birth' => $profile->date_of_birth, 'sex' => $profile->sex, 'contact_phone' => $profile->contact_phone,
            'guardians' => $guardians, 'service_enrollments' => $enrollments, 'practitioner_assignments' => $assignments,
            'assignment_history' => $assignmentHistory, 'administrative_history' => $history,
        ]])->header('Cache-Control', 'no-store');
    }

    public function updateContacts(Request $request, int $patient): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        $data = $request->validate([
            'contact_phone' => ['present', 'nullable', 'string', 'max:32'],
            'guardian_name' => ['nullable', 'string', 'max:160'],
            'guardian_relationship' => ['nullable', 'string', 'max:40'],
            'guardian_phone' => ['nullable', 'string', 'max:32'],
        ]);
        $contactPhone = trim((string) ($data['contact_phone'] ?? '')) ?: null;
        $guardianName = trim((string) ($data['guardian_name'] ?? ''));
        $guardianRelationship = trim((string) ($data['guardian_relationship'] ?? ''));
        $guardianPhone = trim((string) ($data['guardian_phone'] ?? ''));
        $hasGuardianData = $guardianName !== '' || $guardianRelationship !== '' || $guardianPhone !== '';
        if ($hasGuardianData && ($guardianName === '' || $guardianRelationship === '' || $guardianPhone === '')) {
            throw ValidationException::withMessages(['guardian_name' => 'Nama, hubungan, dan telepon wali harus diisi bersama.']);
        }

        $result = DB::transaction(function () use ($patient, $request, $contactPhone, $guardianName, $guardianRelationship, $guardianPhone, $hasGuardianData): array {
            $profile = DB::table('uat_patient_profiles')->where('patient_id', $patient)
                ->where('demo_code', 'like', 'DEMO-UAT-%')->lockForUpdate()->first();
            abort_unless($profile, 404);
            $patientRecord = DB::table('patients')->where('id', $patient)->lockForUpdate()->first();
            abort_unless($patientRecord, 404);
            $guardian = DB::table('uat_patient_guardians')->where('patient_id', $patient)->where('is_primary', true)
                ->lockForUpdate()->first();
            $before = ['contact_phone' => $profile->contact_phone, 'patient_phone' => $patientRecord->phone, 'guardian' => $guardian ? [
                'full_name' => $guardian->full_name, 'relationship_code' => $guardian->relationship_code,
                'contact_phone' => $guardian->contact_phone,
            ] : null];
            DB::table('uat_patient_profiles')->where('patient_id', $patient)->update([
                'contact_phone' => $contactPhone, 'updated_at' => now(),
            ]);
            DB::table('patients')->where('id', $patient)->update([
                'phone' => $contactPhone, 'updated_at' => now(),
            ]);
            if ($hasGuardianData) {
                $guardianValues = ['full_name' => $guardianName, 'relationship_code' => $guardianRelationship,
                    'contact_phone' => $guardianPhone, 'is_primary' => true, 'updated_at' => now()];
                if ($guardian) {
                    DB::table('uat_patient_guardians')->where('id', $guardian->id)->update($guardianValues);
                } else {
                    DB::table('uat_patient_guardians')->insert([
                        'patient_id' => $patient, ...$guardianValues, 'created_at' => now(),
                    ]);
                }
            }
            $updatedGuardian = DB::table('uat_patient_guardians')->where('patient_id', $patient)->where('is_primary', true)->first();
            $after = ['contact_phone' => $contactPhone, 'patient_phone' => $contactPhone, 'guardian' => $updatedGuardian ? [
                'full_name' => $updatedGuardian->full_name, 'relationship_code' => $updatedGuardian->relationship_code,
                'contact_phone' => $updatedGuardian->contact_phone,
            ] : null];
            DB::table('administrative_audit_events')->insert([
                'actor_id' => $request->user()->id, 'action' => 'uat.patient.contacts.updated', 'entity' => 'patient',
                'entity_id' => $patient, 'changes' => json_encode(['before' => $before, 'after' => $after], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);

            return $after;
        });

        return response()->json(['data' => $result, 'synthetic_only' => true]);
    }

    public function confirmRegistration(Request $request, int $registration): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        $data = $request->validate(['guardian_name' => ['nullable', 'string', 'max:160'],
            'guardian_relationship' => ['nullable', 'string', 'max:40'], 'guardian_phone' => ['nullable', 'string', 'max:32']]);
        $result = DB::transaction(function () use ($registration, $request, $data): array {
            $intake = DB::table('patient_registrations')->where('id', $registration)->lockForUpdate()->first();
            abort_unless($intake, 404);
            abort_unless($intake->status === 'PENDING_VERIFICATION', 409, 'Only pending registration can be confirmed in UAT.');
            $identity = is_array($intake->identity_data) ? $intake->identity_data : json_decode($intake->identity_data, true, 512, JSON_THROW_ON_ERROR);
            $answers = is_array($intake->form_answers) ? $intake->form_answers : (json_decode((string) $intake->form_answers, true) ?: []);
            $uatDetails = DB::table('uat_registration_details')->where('registration_id', $registration)->first();
            abort_unless($uatDetails, 404, 'Only registrations created through the synthetic UAT intake can be confirmed here.');
            $name = trim((string) ($identity['patient_name'] ?? ''));
            if ($name === '') {
                throw ValidationException::withMessages(['patient_name' => 'Nama pasien wajib ada sebelum konfirmasi UAT.']);
            }
            $birthDate = $this->birthDate($identity['birth_place_date'] ?? null);
            $duplicate = DB::table('uat_patient_profiles')->whereRaw('lower(full_name) = lower(?)', [$name])
                ->when($birthDate, fn ($query) => $query->where('date_of_birth', $birthDate))->first();
            if ($duplicate) {
                throw ValidationException::withMessages(['duplicate_candidate' => 'Kandidat DEMO yang mirip ditemukan; review dan tautkan secara manual sebelum membuat pasien baru.']);
            }
            $patientId = (int) DB::table('patients')->insertGetId([
                'patient_name' => $name,
                'birth_place_date' => $identity['birth_place_date'] ?? null, 'sex' => $identity['sex'] ?? null,
                'religion' => $identity['religion'] ?? null, 'nationality' => $identity['nationality'] ?? null,
                'education' => $identity['education'] ?? null, 'occupation' => $identity['occupation'] ?? null,
                'address' => $identity['address'] ?? null, 'phone' => $identity['phone'] ?? null,
                'marital_status' => $identity['marital_status'] ?? null, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $demoCode = 'DEMO-UAT-'.Str::padLeft((string) $patientId, 6, '0');
            DB::table('uat_patient_profiles')->insert([
                'patient_id' => $patientId, 'demo_code' => $demoCode, 'full_name' => $name,
                'date_of_birth' => $birthDate, 'sex' => $identity['sex'] ?? null,
                'contact_phone' => $identity['phone'] ?? null, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $guardianName = trim((string) ($data['guardian_name'] ?? $answers['guardian_name'] ?? $answers['closest_contact_name'] ?? ''));
            $guardianPhone = trim((string) ($data['guardian_phone'] ?? $answers['guardian_phone'] ?? $answers['closest_contact_phone'] ?? ''));
            if ($guardianName !== '' && $guardianPhone !== '') {
                DB::table('uat_patient_guardians')->insert([
                    'patient_id' => $patientId, 'full_name' => $guardianName,
                    'relationship_code' => $data['guardian_relationship'] ?? $answers['guardian_relationship'] ?? 'guardian', 'contact_phone' => $guardianPhone,
                    'reminder_consent' => $uatDetails?->reminder_consent === 'synthetic_opt_in' ? 'synthetic_opt_in' : 'unknown',
                    'is_primary' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('patient_registrations')->where('id', $registration)->update([
                'status' => 'CONFIRMED', 'patient_id' => $patientId, 'confirmed_by_user_id' => $request->user()->id,
                'confirmed_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('registration_intake_events')->insert([
                'actor_id' => $request->user()->id, 'registration_id' => $registration,
                'event_type' => 'uat_synthetic_patient_created',
                'created_at' => now(),
            ]);

            return ['patient_id' => $patientId, 'demo_code' => $demoCode, 'registration_id' => $registration];
        });

        return response()->json(['data' => $result, 'simulation' => 'synthetic_uat_no_official_rm'], 201)
            ->header('Cache-Control', 'no-store');
    }

    public function associateRegistration(Request $request, int $registration): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        $data = $request->validate([
            'patient_id' => ['required', 'integer', 'min:1'],
            'identity_confirmed' => ['required', 'accepted'],
        ]);
        $result = DB::transaction(function () use ($registration, $request, $data): array {
            $intake = DB::table('patient_registrations')->where('id', $registration)->lockForUpdate()->first();
            abort_unless($intake, 404);
            abort_unless($intake->status === 'PENDING_VERIFICATION', 409, 'Only pending registration can be associated in UAT.');
            abort_unless(DB::table('uat_registration_details')->where('registration_id', $registration)->exists(), 404,
                'Only registrations created through the synthetic UAT intake can be associated here.');
            $candidate = DB::table('uat_patient_profiles')->where('patient_id', $data['patient_id'])
                ->where('demo_code', 'like', 'DEMO-UAT-%')->lockForUpdate()->first();
            abort_unless($candidate, 404, 'Only an existing synthetic UAT patient can be selected.');

            DB::table('patient_registrations')->where('id', $registration)->update([
                'status' => 'CONFIRMED', 'patient_id' => $candidate->patient_id,
                'confirmed_by_user_id' => $request->user()->id, 'confirmed_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('registration_intake_events')->insert([
                'actor_id' => $request->user()->id, 'registration_id' => $registration,
                'event_type' => 'uat_synthetic_patient_associated', 'created_at' => now(),
            ]);

            return [
                'registration_id' => $registration, 'patient_id' => (int) $candidate->patient_id,
                'demo_code' => $candidate->demo_code, 'association' => 'existing_synthetic_patient',
            ];
        });

        return response()->json(['data' => $result, 'simulation' => 'synthetic_uat_no_patient_merge'], 200)
            ->header('Cache-Control', 'no-store');
    }

    public function enroll(Request $request, int $patient, PatientServiceEnrollmentService $enrollments): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $patient)->where('demo_code', 'like', 'DEMO-UAT-%')->exists(), 404);
        $data = $request->validate(['service_id' => ['required', 'integer', 'exists:service_catalog,id'],
            'effective_from' => ['required', 'date_format:Y-m-d']]);
        abort_unless(DB::table('service_catalog')->where('id', $data['service_id'])
            ->where('code', 'like', 'SYN-UAT-%')->where('is_active', true)->exists(), 422,
            'Only active synthetic UAT services can be enrolled through this endpoint.');
        $id = DB::transaction(function () use ($patient, $data, $request, $enrollments): int {
            DB::table('patients')->where('id', $patient)->lockForUpdate()->firstOrFail();
            $alreadyEnrolled = DB::table('patient_service_enrollments')->where('patient_id', $patient)
                ->where('service_id', $data['service_id'])->where('status', 'active')->exists();
            abort_if($alreadyEnrolled, 409, 'Patient already has an active enrollment for this service.');

            return $enrollments->enroll($patient, $data['service_id'], (int) $request->user()->id, $data['effective_from']);
        });

        return response()->json(['data' => ['id' => $id, 'patient_id' => $patient, 'status' => 'active', 'effective_from' => $data['effective_from']]], 201);
    }

    public function closeEnrollment(Request $request, int $patient, int $enrollment,
        PatientServiceEnrollmentService $enrollments): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $patient)
            ->where('demo_code', 'like', 'DEMO-UAT-%')->exists(), 404);
        $data = $request->validate([
            'effective_to' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);
        $row = DB::table('patient_service_enrollments as enrollment')
            ->join('service_catalog as service', 'service.id', '=', 'enrollment.service_id')
            ->where('enrollment.id', $enrollment)->where('enrollment.patient_id', $patient)
            ->where('service.code', 'like', 'SYN-UAT-%')->first(['enrollment.id', 'enrollment.status', 'enrollment.effective_from']);
        abort_unless($row, 404);
        $enrollments->close($enrollment, (int) $request->user()->id, $data['effective_to'], $data['reason']);

        return response()->json(['data' => ['id' => $enrollment, 'patient_id' => $patient,
            'status' => 'closed', 'effective_from' => $row->effective_from, 'effective_to' => $data['effective_to'],
            'reason' => $data['reason']]]);
    }

    public function assign(Request $request, int $patient, PractitionerAssignmentService $assignments): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $patient)->where('demo_code', 'like', 'DEMO-UAT-%')->exists(), 404);
        $data = $request->validate(['service_id' => ['required', 'integer', 'exists:service_catalog,id'],
            'practitioner_profile_id' => ['required', 'integer', 'exists:practitioner_profiles,id'],
            'effective_from' => ['required', 'date_format:Y-m-d']]);
        abort_unless(DB::table('service_catalog')->where('id', $data['service_id'])
            ->where('code', 'like', 'SYN-UAT-%')->where('is_active', true)->exists(), 422,
            'Only active synthetic UAT services can be assigned through this endpoint.');
        abort_unless(DB::table('practitioner_profiles as profile')->join('users as user', 'user.id', '=', 'profile.user_id')
            ->where('profile.id', $data['practitioner_profile_id'])->where('user.is_active', true)
            ->where('profile.credential_reference', 'SYNTHETIC-UAT-ONLY')->where('profile.verification_status', 'verified')
            ->where('profile.operational_enabled', true)->exists(), 422,
            'Only verified synthetic UAT practitioners can receive assignments through this endpoint.');
        $enrolled = DB::table('patient_service_enrollments')->where('patient_id', $patient)->where('service_id', $data['service_id'])
            ->where('status', 'active')->where('effective_from', '<=', $data['effective_from'])
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $data['effective_from']))
            ->exists();
        abort_unless($enrolled, 422, 'An active service enrollment is required before assignment.');
        abort_unless(DB::table('uat_practitioner_services')->where('practitioner_profile_id', $data['practitioner_profile_id'])
            ->where('service_id', $data['service_id'])->where('evidence_reference', 'SYNTHETIC-UAT-ONLY')->where('status', 'active')
            ->where('effective_from', '<=', $data['effective_from'])
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $data['effective_from']))->exists(), 422,
            'Practitioner needs a synthetic service qualification valid on the assignment date.');
        $assignment = $assignments->assign($patient, $data['practitioner_profile_id'], $data['service_id'],
            (int) $request->user()->id, $data['effective_from']);

        return response()->json(['data' => ['id' => $assignment->id, 'patient_id' => $patient,
            'practitioner_profile_id' => $assignment->practitioner_profile_id, 'service_id' => $assignment->service_id,
            'status' => $assignment->status, 'effective_from' => $assignment->effective_from]], 201);
    }

    public function revoke(Request $request, int $assignment, PractitionerAssignmentService $assignments): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        $syntheticAssignment = DB::table('patient_practitioner_assignments as a')
            ->join('uat_patient_profiles as patient', 'patient.patient_id', '=', 'a.patient_id')
            ->join('practitioner_profiles as practitioner', 'practitioner.id', '=', 'a.practitioner_profile_id')
            ->join('service_catalog as service', 'service.id', '=', 'a.service_id')
            ->where('a.id', $assignment)
            ->where('patient.demo_code', 'like', 'DEMO-UAT-%')
            ->where('practitioner.credential_reference', 'SYNTHETIC-UAT-ONLY')
            ->where('service.code', 'like', 'SYN-UAT-%')
            ->exists();
        abort_unless($syntheticAssignment, 404);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $row = $assignments->revoke($assignment, (int) $request->user()->id, $data['reason']);

        return response()->json(['data' => ['id' => $row->id, 'status' => $row->status, 'effective_to' => $row->effective_to]]);
    }

    public function reminderConsent(Request $request, int $patient): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $patient)->where('demo_code', 'like', 'DEMO-UAT-%')->exists(), 404);
        $data = $request->validate(['guardian_id' => ['required', 'integer', 'exists:uat_patient_guardians,id'],
            'state' => ['required', 'in:synthetic_opt_in,synthetic_opt_out,unknown']]);
        $actor = $request->user();
        DB::transaction(function () use ($data, $patient, $actor): void {
            $guardian = DB::table('uat_patient_guardians')->where('id', $data['guardian_id'])
                ->where('patient_id', $patient)->lockForUpdate()->first();
            abort_unless($guardian, 404);
            DB::table('uat_patient_guardians')->where('id', $guardian->id)->update([
                'reminder_consent' => $data['state'], 'reminder_consent_updated_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('administrative_audit_events')->insert([
                'actor_id' => $actor->id, 'action' => 'uat.patient.reminder_consent.updated',
                'entity' => 'patient_guardian', 'entity_id' => $guardian->id,
                'changes' => json_encode([
                    'patient_id' => $patient, 'guardian_id' => (int) $guardian->id,
                    'before' => ['reminder_consent' => $guardian->reminder_consent],
                    'after' => ['reminder_consent' => $data['state']],
                ], JSON_THROW_ON_ERROR), 'created_at' => now(),
            ]);
        });

        return response()->json(['data' => ['guardian_id' => $data['guardian_id'], 'reminder_consent' => $data['state'], 'synthetic_only' => true]]);
    }

    public function options(Request $request): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);

        $date = $request->query('effective_on', now()->toDateString());
        validator(['effective_on' => $date], ['effective_on' => ['required', 'date_format:Y-m-d']])->validate();

        return response()->json(['data' => [
            'services' => DB::table('service_catalog')->where('is_active', true)->where('code', 'like', 'SYN-UAT-%')->orderBy('name')->get(['id', 'code', 'name']),
            'practitioners' => DB::table('uat_practitioner_services as q')->join('practitioner_profiles as p', 'p.id', '=', 'q.practitioner_profile_id')
                ->join('users as u', 'u.id', '=', 'p.user_id')->where('u.is_active', true)
                ->where('q.status', 'active')->where('p.verification_status', 'verified')->where('p.operational_enabled', true)
                ->where('q.effective_from', '<=', $date)->where(fn ($query) => $query->whereNull('q.effective_to')->orWhere('q.effective_to', '>=', $date))
                ->where('p.credential_reference', 'SYNTHETIC-UAT-ONLY')->orderBy('p.display_name')
                ->get(['p.id', 'p.display_name', 'p.profession_code', 'q.service_id']),
        ]])->header('Cache-Control', 'no-store');
    }

    private function isAdmin(?User $user): bool
    {
        return $user && $user->is_active && in_array('admin_klinik', TechnicalAccess::roles($user), true)
            && TechnicalAccess::allows($user, 'patients.read');
    }

    private function mayReadPatient(?User $user, int $patient): bool
    {
        if ($this->isAdmin($user)) {
            return DB::table('uat_patient_profiles')->where('patient_id', $patient)->where('demo_code', 'like', 'DEMO-UAT-%')->exists();
        }
        $profile = $this->activeProfileFor($user);

        return $profile && DB::table('uat_patient_profiles')->where('patient_id', $patient)->where('demo_code', 'like', 'DEMO-UAT-%')->exists()
            && DB::table('patient_practitioner_assignments as assignment')->join('service_catalog as service', 'service.id', '=', 'assignment.service_id')
                ->where('assignment.patient_id', $patient)->where('assignment.practitioner_profile_id', $profile->id)
                ->where('assignment.status', 'active')->where('service.code', 'like', 'SYN-UAT-%')
                ->where('assignment.effective_from', '<=', now()->toDateString())
                ->where(fn ($query) => $query->whereNull('assignment.effective_to')->orWhere('assignment.effective_to', '>=', now()->toDateString()))
                ->exists();
    }

    private function activeProfileFor(?User $user): ?object
    {
        if (! $user || ! $user->is_active || array_intersect(['terapis', 'psikolog'], TechnicalAccess::roles($user)) === []) {
            return null;
        }

        return DB::table('practitioner_profiles')->where('user_id', $user->id)->where('credential_reference', 'SYNTHETIC-UAT-ONLY')
            ->where('verification_status', 'verified')->where('operational_enabled', true)->first();
    }

    private function birthDate(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        preg_match('/(\d{4}-\d{2}-\d{2})$/', $value, $match);

        return $match[1] ?? null;
    }
}
