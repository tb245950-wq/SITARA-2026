<?php

namespace App\Operations;

use App\Models\Operations\PatientPractitionerAssignment;
use App\Models\Operations\PractitionerProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PractitionerAssignmentService
{
    public function assign(int $patientId, int $profileId, int $serviceId, int $actorId, string $startsOn): PatientPractitionerAssignment
    {
        $this->assertProvisionalRuntime();
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startsOn)) {
            throw ValidationException::withMessages(['effective_from' => 'Effective date must use YYYY-MM-DD.']);
        }
        $profile = PractitionerProfile::query()->findOrFail($profileId);
        abort_unless($profile->verification_status === 'verified' && $profile->operational_enabled, 403);

        return DB::transaction(function () use ($patientId, $profileId, $serviceId, $actorId, $startsOn): PatientPractitionerAssignment {
            $assignment = PatientPractitionerAssignment::query()->create([
                'patient_id' => $patientId, 'practitioner_profile_id' => $profileId, 'service_id' => $serviceId,
                'status' => 'active', 'effective_from' => $startsOn, 'assigned_by' => $actorId,
            ]);
            $this->event($assignment->id, $actorId, 'assigned', null, 'active', null);

            return $assignment;
        });
    }

    public function revoke(int $assignmentId, int $actorId, string $reason): PatientPractitionerAssignment
    {
        $this->assertProvisionalRuntime();
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Revocation reason is required.']);
        }

        return DB::transaction(function () use ($assignmentId, $actorId, $reason): PatientPractitionerAssignment {
            $assignment = PatientPractitionerAssignment::query()->whereKey($assignmentId)->lockForUpdate()->firstOrFail();
            if ($assignment->status !== 'active') {
                throw ValidationException::withMessages(['status' => 'Only an active assignment can be revoked.']);
            }
            $assignment->forceFill(['status' => 'revoked', 'effective_to' => now()->toDateString(), 'revoked_by' => $actorId,
                'revoked_at' => now(), 'revocation_reason' => $reason])->save();
            $this->event($assignment->id, $actorId, 'revoked', 'active', 'revoked', $reason);

            return $assignment;
        });
    }

    private function event(int $id, int $actorId, string $type, ?string $from, string $to, ?string $reason): void
    {
        DB::table('patient_assignment_events')->insert([
            'assignment_id' => $id, 'actor_id' => $actorId, 'event_type' => $type,
            'previous_status' => $from, 'new_status' => $to, 'reason' => $reason,
            'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function assertProvisionalRuntime(): void
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! app()->environment(['testing', 'local']) || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false) || ! str_ends_with($database, '_provisional')) {
            abort(404);
        }
    }
}
