<?php

namespace App\Operations;

use App\Models\Operations\Appointment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AppointmentLifecycle
{
    public function cancel(int $appointmentId, int $actorId, string $reason): Appointment
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Cancellation reason is required.']);
        }

        return DB::transaction(function () use ($appointmentId, $actorId, $reason): Appointment {
            $appointment = Appointment::query()->whereKey($appointmentId)->lockForUpdate()->firstOrFail();
            app(SyntheticUatAppointmentScope::class)->assert($appointment);
            if (! in_array($appointment->status, ['scheduled'], true)) {
                throw ValidationException::withMessages(['status' => 'Appointment is not cancellable.']);
            }
            if (DB::table('appointment_attendance')->where('appointment_id', $appointment->id)->exists()) {
                throw ValidationException::withMessages(['status' => 'An appointment with recorded attendance cannot be cancelled.']);
            }
            $old = $appointment->status;
            $appointment->forceFill(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $actorId, 'cancellation_reason' => $reason])->save();
            $this->event($appointment, $actorId, 'cancelled', $old, 'cancelled', $reason);

            return $appointment;
        });
    }

    public function reschedule(int $appointmentId, array $newSlot, int $actorId, string $reason): Appointment
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Reschedule reason is required.']);
        }

        return DB::transaction(function () use ($appointmentId, $newSlot, $actorId, $reason): Appointment {
            $old = Appointment::query()->whereKey($appointmentId)->lockForUpdate()->firstOrFail();
            app(SyntheticUatAppointmentScope::class)->assert($old);
            if (! in_array($old->status, ['scheduled'], true)) {
                throw ValidationException::withMessages(['status' => 'Appointment is not reschedulable.']);
            }
            if (DB::table('appointment_attendance')->where('appointment_id', $old->id)->exists()) {
                throw ValidationException::withMessages(['status' => 'An appointment with recorded attendance cannot be rescheduled.']);
            }
            $new = app(AppointmentScheduler::class)->schedule([
                'patient_id' => $old->patient_id, 'service_id' => $old->service_id,
                'practitioner_profile_id' => $old->practitioner_profile_id, 'assignment_id' => $old->assignment_id,
                'starts_at' => $newSlot['starts_at'], 'duration_minutes' => $newSlot['duration_minutes'] ?? $old->duration_minutes,
                'buffer_minutes' => $newSlot['buffer_minutes'] ?? $old->buffer_minutes,
                'rescheduled_from_id' => $old->id,
            ], $actorId);
            $prior = $old->status;
            $old->forceFill(['status' => 'rescheduled'])->save();
            $this->event($old, $actorId, 'rescheduled', $prior, 'rescheduled', $reason);
            $this->event($new, $actorId, 'created_by_reschedule', null, 'scheduled', $reason);

            return $new;
        });
    }

    private function event(Appointment $appointment, int $actorId, string $type, ?string $from, string $to, string $reason): void
    {
        DB::table('appointment_events')->insert([
            'appointment_id' => $appointment->id, 'actor_id' => $actorId, 'event_type' => $type,
            'previous_status' => $from, 'new_status' => $to, 'reason' => $reason,
            'occurred_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
