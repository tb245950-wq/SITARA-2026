<?php

namespace App\Operations;

use App\Models\Operations\AdministrativeSessionHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AdministrativeSessionHistoryRecorder
{
    private const EVENTS = [
        'appointment_created', 'appointment_rescheduled', 'appointment_cancelled',
        'attendance_recorded', 'attendance_corrected', 'service_enrollment_created',
        'assignment_created', 'assignment_revoked',
    ];

    private const METADATA_KEYS = ['status', 'starts_at', 'service_code', 'practitioner_display', 'reason_code'];

    public function record(int $patientId, ?int $appointmentId, int $serviceId, int $profileId,
        int $actorId, string $event, string $result, array $metadata = []): AdministrativeSessionHistory
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! app()->environment(['testing', 'local']) || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false) || ! str_ends_with($database, '_provisional')) {
            abort(404);
        }
        if (! in_array($event, self::EVENTS, true) || array_diff(array_keys($metadata), self::METADATA_KEYS) !== []) {
            throw ValidationException::withMessages(['event' => 'Administrative history event or metadata fields are not allowlisted.']);
        }
        foreach ($metadata as $value) {
            if (! is_string($value) || strlen($value) > 160 || preg_match('/[\r\n]/', $value)) {
                throw ValidationException::withMessages(['metadata' => 'Administrative metadata must be short single-line text.']);
            }
        }
        $appointment = $appointmentId === null ? null : DB::table('appointments')->where('id', $appointmentId)
            ->where('patient_id', $patientId)->where('service_id', $serviceId)->where('practitioner_profile_id', $profileId)->first();
        if ($appointmentId !== null && ! $appointment) {
            abort(403);
        }

        return AdministrativeSessionHistory::query()->create([
            'patient_id' => $patientId, 'appointment_id' => $appointmentId, 'service_id' => $serviceId,
            'practitioner_profile_id' => $profileId, 'actor_id' => $actorId, 'event_type' => $event,
            'result' => $result, 'occurred_at' => now(), 'metadata' => $metadata,
        ]);
    }
}
