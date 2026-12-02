<?php

namespace App\Operations;

use App\Models\Operations\Appointment;
use App\Models\Operations\PatientPractitionerAssignment;
use App\Models\Operations\PractitionerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AppointmentAccess
{
    public function mayView(User $user, Appointment $appointment): bool
    {
        if (! app()->environment(['testing', 'local'])) {
            return false;
        }
        $profile = PractitionerProfile::query()->where('user_id', $user->id)->first();

        if ($profile === null || (int) $appointment->practitioner_profile_id !== (int) $profile->id
            || $profile->verification_status !== 'verified' || ! $profile->operational_enabled) {
            return false;
        }

        return PatientPractitionerAssignment::query()->whereKey($appointment->assignment_id)
            ->where('patient_id', $appointment->patient_id)->where('practitioner_profile_id', $profile->id)
            ->where('service_id', $appointment->service_id)->where('status', 'active')
            ->where('effective_from', '<=', $appointment->starts_at->toDateString())
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $appointment->starts_at->toDateString()))
            ->exists() && DB::table('uat_practitioner_services')->where('practitioner_profile_id', $profile->id)
            ->where('service_id', $appointment->service_id)->where('status', 'active')
            ->where('effective_from', '<=', $appointment->starts_at->toDateString())
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', $appointment->starts_at->toDateString()))
            ->exists();
    }
}
