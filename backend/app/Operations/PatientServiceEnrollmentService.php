<?php

namespace App\Operations;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PatientServiceEnrollmentService
{
    public function enroll(int $patientId, int $serviceId, int $actorId, string $startsOn): int
    {
        $this->assertProvisionalRuntime();
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $startsOn)) {
            throw ValidationException::withMessages(['effective_from' => 'Effective date must use YYYY-MM-DD.']);
        }

        return DB::transaction(function () use ($patientId, $serviceId, $actorId, $startsOn): int {
            abort_unless(DB::table('service_catalog')->where('id', $serviceId)->where('is_active', true)->exists(), 422);
            $id = DB::table('patient_service_enrollments')->insertGetId([
                'patient_id' => $patientId, 'service_id' => $serviceId, 'status' => 'active',
                'effective_from' => $startsOn, 'created_by' => $actorId, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->event($id, $actorId, 'created', null, 'active', null);

            return (int) $id;
        });
    }

    public function close(int $enrollmentId, int $actorId, string $effectiveTo, string $reason): void
    {
        $this->assertProvisionalRuntime();
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Closure reason is required.']);
        }
        DB::transaction(function () use ($enrollmentId, $actorId, $effectiveTo, $reason): void {
            $row = DB::table('patient_service_enrollments')->where('id', $enrollmentId)->lockForUpdate()->first();
            abort_unless($row && $row->status === 'active' && $effectiveTo >= $row->effective_from, 422);
            DB::table('patient_service_enrollments')->where('id', $enrollmentId)->update([
                'status' => 'closed', 'effective_to' => $effectiveTo, 'updated_at' => now(),
            ]);
            $this->event($enrollmentId, $actorId, 'closed', 'active', 'closed', $reason);
        });
    }

    private function event(int $id, int $actorId, string $type, ?string $from, string $to, ?string $reason): void
    {
        DB::table('patient_service_enrollment_events')->insert([
            'enrollment_id' => $id, 'actor_id' => $actorId, 'event_type' => $type,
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
