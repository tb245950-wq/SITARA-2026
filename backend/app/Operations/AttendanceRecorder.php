<?php

namespace App\Operations;

use App\Models\Operations\Appointment;
use App\Models\Operations\AppointmentAttendance;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AttendanceRecorder
{
    private const STATUSES = ['present', 'absent', 'late', 'excused', 'no_show'];

    public function record(int $appointmentId, string $status, int $actorId, ?string $correctionReason = null): AppointmentAttendance
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! app()->environment(['testing', 'local']) || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false) || ! str_ends_with($database, '_provisional')) {
            abort(404);
        }
        if (! in_array($status, self::STATUSES, true)) {
            throw ValidationException::withMessages(['status' => 'Status is outside the provisional attendance vocabulary.']);
        }

        return DB::transaction(function () use ($appointmentId, $status, $actorId, $correctionReason): AppointmentAttendance {
            $appointment = Appointment::query()->whereKey($appointmentId)->lockForUpdate()->firstOrFail();
            app(SyntheticUatAppointmentScope::class)->assert($appointment);
            if ($appointment->status !== 'scheduled') {
                throw ValidationException::withMessages(['appointment' => 'Attendance can only be recorded for a scheduled appointment.']);
            }
            $existing = AppointmentAttendance::query()->where('appointment_id', $appointment->id)->lockForUpdate()->first();
            if ($existing && trim((string) $correctionReason) === '') {
                throw ValidationException::withMessages(['correction_reason' => 'A correction reason is required.']);
            }
            if (! $existing && $appointment->starts_at->isFuture()) {
                throw ValidationException::withMessages(['appointment' => 'Attendance can only be recorded after the scheduled start.']);
            }
            $now = now();
            if ($existing) {
                $previous = $existing->status;
                $existing->forceFill(['status' => $status, 'recorded_by' => $actorId, 'recorded_at' => $now, 'correction_reason' => $correctionReason])->save();
            } else {
                $previous = null;
                $existing = AppointmentAttendance::query()->create(['appointment_id' => $appointment->id, 'status' => $status, 'recorded_by' => $actorId, 'recorded_at' => $now]);
            }
            DB::table('appointment_attendance_events')->insert([
                'appointment_id' => $appointment->id, 'attendance_id' => $existing->id, 'actor_id' => $actorId,
                'event_type' => $previous === null ? 'recorded' : 'corrected', 'previous_status' => $previous,
                'new_status' => $status, 'reason' => $correctionReason, 'occurred_at' => $now,
                'created_at' => $now, 'updated_at' => $now,
            ]);

            return $existing;
        });
    }
}
