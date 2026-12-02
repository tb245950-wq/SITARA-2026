<?php

namespace App\Operations;

use App\Models\Operations\Appointment;
use App\Models\Operations\PatientPractitionerAssignment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** Provisional service; callable only in explicitly isolated environments. */
final class AppointmentScheduler
{
    public function schedule(array $data, int $actorId): Appointment
    {
        $this->assertProvisionalRuntime();
        $startsAt = CarbonImmutable::parse($data['starts_at']);
        $policy = null;
        if (DB::getSchemaBuilder()->hasTable('uat_settings')
            && DB::table('practitioner_profiles')->where('id', $data['practitioner_profile_id'] ?? null)
                ->where('credential_reference', 'SYNTHETIC-UAT-ONLY')->exists()) {
            $policy = DB::table('uat_settings')->where('setting_key', 'scheduling_policy')->value('setting_value');
            $policy = is_array($policy) ? $policy : (is_string($policy) ? json_decode($policy, true) : null);
        }
        $duration = (int) ($data['duration_minutes'] ?? $policy['duration_minutes'] ?? config('provisional_operations.booking.default_duration_minutes', 0));
        $buffer = (int) ($data['buffer_minutes'] ?? $policy['buffer_minutes'] ?? config('provisional_operations.booking.default_buffer_minutes', 0));
        $maximumDuration = (int) config('provisional_operations.booking.maximum_duration_minutes', 1440);
        $maximumBuffer = (int) config('provisional_operations.booking.maximum_buffer_minutes', 1440);
        if ($startsAt->lessThanOrEqualTo(now()) || $duration < 1 || $duration > $maximumDuration || $buffer < 0 || $buffer > $maximumBuffer) {
            throw ValidationException::withMessages(['schedule' => 'Invalid provisional appointment time, duration, or buffer.']);
        }

        return DB::transaction(function () use ($data, $actorId, $startsAt, $duration, $buffer): Appointment {
            // All bookings lock patient first, then practitioner, in this fixed order.
            DB::select('select pg_advisory_xact_lock(hashtext(?))', ['sitara-appointment-patient:'.$data['patient_id']]);
            DB::select('select pg_advisory_xact_lock(hashtext(?))', ['sitara-appointment-practitioner:'.$data['practitioner_profile_id']]);
            $assignment = PatientPractitionerAssignment::query()
                ->whereKey($data['assignment_id'])->lockForUpdate()->firstOrFail();
            abort_unless(DB::table('uat_patient_profiles')->where('patient_id', $data['patient_id'])->exists()
                && ($assignment->practitioner?->credential_reference ?? null) === 'SYNTHETIC-UAT-ONLY'
                && DB::table('service_catalog')->where('id', $data['service_id'])->where('code', 'like', 'SYN-UAT-%')->exists(), 404);
            abort_unless($assignment->status === 'active'
                && (int) $assignment->patient_id === (int) $data['patient_id']
                && (int) $assignment->service_id === (int) $data['service_id']
                && (int) $assignment->practitioner_profile_id === (int) $data['practitioner_profile_id']
                && $assignment->effective_from <= $startsAt->toDateString()
                && (! $assignment->effective_to || $assignment->effective_to >= $startsAt->toDateString()), 403);

            $profile = $assignment->practitioner;
            abort_unless($profile && $profile->verification_status === 'verified' && $profile->operational_enabled, 403);
            abort_unless(DB::table('uat_practitioner_services')->where('practitioner_profile_id', $profile->id)
                ->where('service_id', $data['service_id'])->where('status', 'active')
                ->where('effective_from', '<=', $startsAt->toDateString())
                ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $startsAt->toDateString()))
                ->exists(), 403, 'Practitioner qualification is not valid on the appointment date.');
            $enrollment = DB::table('patient_service_enrollments')->where('patient_id', $data['patient_id'])
                ->where('service_id', $data['service_id'])->where('status', 'active')
                ->where('effective_from', '<=', $startsAt->toDateString())
                ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $startsAt->toDateString()))
                ->exists();
            abort_unless($enrollment, 403);

            $requestedEnd = $startsAt->addMinutes($duration + $buffer);
            $this->assertPractitionerAvailability($profile, $startsAt, $requestedEnd);
            $this->assertWithinConfiguredAvailability($startsAt, $requestedEnd);
            $patientConflict = Appointment::query()->where('patient_id', $data['patient_id'])
                ->where('status', 'scheduled')->where('starts_at', '<', $requestedEnd)
                ->whereRaw("starts_at + ((duration_minutes + buffer_minutes) * interval '1 minute') > ?", [$startsAt])->exists();
            if ($patientConflict) {
                throw ValidationException::withMessages(['starts_at' => 'Patient already has an overlapping appointment.']);
            }
            $practitionerBookings = Appointment::query()->where('practitioner_profile_id', $profile->id)
                ->where('status', 'scheduled')->where('starts_at', '<', $requestedEnd)
                ->whereRaw("starts_at + ((duration_minutes + buffer_minutes) * interval '1 minute') > ?", [$startsAt])->count();
            $capacityConfigured = (bool) config('provisional_operations.capacity.configured', false);
            $capacity = $capacityConfigured ? (int) config('provisional_operations.capacity.per_practitioner_slot', 1) : 1;
            if ($capacity < 1 || $practitionerBookings + 1 > $capacity) {
                throw ValidationException::withMessages(['starts_at' => 'Practitioner schedule capacity is full.']);
            }

            return Appointment::query()->create([
                ...$data,
                'starts_at' => $startsAt,
                'duration_minutes' => $duration,
                'buffer_minutes' => $buffer,
                'status' => 'scheduled',
                'created_by' => $actorId,
            ]);
        });
    }

    private function assertWithinConfiguredAvailability(CarbonImmutable $startsAt, CarbonImmutable $endsAt): void
    {
        if (! (bool) config('provisional_operations.availability.configured', false)) {
            return;
        }
        $timezone = config('provisional_operations.availability.timezone');
        $windows = config('provisional_operations.availability.weekly_windows', []);
        if (! is_string($timezone) || $timezone === '' || ! is_array($windows) || $windows === []) {
            throw ValidationException::withMessages(['availability' => 'Availability is marked configured without valid weekly windows and timezone.']);
        }
        $localStart = $startsAt->setTimezone($timezone);
        $localEnd = $endsAt->setTimezone($timezone);
        foreach ($windows as $window) {
            if (! is_array($window) || ! isset($window['day'], $window['start'], $window['end'])
                || (int) $window['day'] !== $localStart->isoWeekday()) {
                continue;
            }
            $open = CarbonImmutable::parse($localStart->toDateString().' '.$window['start'], $timezone);
            $close = CarbonImmutable::parse($localStart->toDateString().' '.$window['end'], $timezone);
            if ($localStart->greaterThanOrEqualTo($open) && $localEnd->lessThanOrEqualTo($close)) {
                return;
            }
        }
        throw ValidationException::withMessages(['starts_at' => 'Appointment falls outside configured availability.']);
    }

    private function assertPractitionerAvailability(object $profile, CarbonImmutable $startsAt, CarbonImmutable $endsAt): void
    {
        if (($profile->credential_reference ?? null) !== 'SYNTHETIC-UAT-ONLY' || ! Schema::hasTable('uat_practitioner_availability')) {
            return;
        }
        $setting = DB::table('uat_settings')->where('setting_key', 'scheduling_policy')->value('setting_value');
        $setting = is_array($setting) ? $setting : (is_string($setting) ? json_decode($setting, true) : null);
        $timezone = is_array($setting) && is_string($setting['timezone'] ?? null)
            ? $setting['timezone'] : 'Asia/Jakarta';
        $localStart = $startsAt->setTimezone($timezone);
        $localEnd = $endsAt->setTimezone($timezone);
        $startMinute = ((int) $localStart->format('H')) * 60 + (int) $localStart->format('i');
        $endMinute = ((int) $localEnd->format('H')) * 60 + (int) $localEnd->format('i');
        $available = DB::table('uat_practitioner_availability')->where('practitioner_profile_id', $profile->id)
            ->where('weekday', $localStart->isoWeekday())->where('is_active', true)
            ->where('effective_from', '<=', $localStart->toDateString())
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $localStart->toDateString()))
            ->where('start_minute', '<=', $startMinute)->where('end_minute', '>=', $endMinute)
            ->exists();
        if (! $available || $localStart->toDateString() !== $localEnd->toDateString()) {
            throw ValidationException::withMessages(['availability' => 'Appointment falls outside the practitioner synthetic availability window.']);
        }
    }

    private function assertProvisionalRuntime(): void
    {
        $database = (string) config('database.connections.'.config('database.default').'.database');
        if (! app()->environment(['testing', 'local']) || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false) || ! str_ends_with($database, '_provisional')) {
            abort(404);
        }
    }
}
