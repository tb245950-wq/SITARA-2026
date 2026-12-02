<?php

namespace App\Operations;

use App\Models\Operations\Appointment;
use Illuminate\Support\Facades\DB;

/** Ensures provisional appointment operations cannot target foundation records. */
final class SyntheticUatAppointmentScope
{
    public function allows(Appointment $appointment): bool
    {
        return DB::table('uat_patient_profiles')->where('patient_id', $appointment->patient_id)->exists()
            && DB::table('practitioner_profiles')->where('id', $appointment->practitioner_profile_id)
                ->where('credential_reference', 'SYNTHETIC-UAT-ONLY')->exists()
            && DB::table('service_catalog')->where('id', $appointment->service_id)->where('code', 'like', 'SYN-UAT-%')->exists()
            && DB::table('patient_practitioner_assignments')->where('id', $appointment->assignment_id)
                ->where('patient_id', $appointment->patient_id)
                ->where('practitioner_profile_id', $appointment->practitioner_profile_id)
                ->where('service_id', $appointment->service_id)->exists();
    }

    public function assert(Appointment $appointment): void
    {
        abort_unless($this->allows($appointment), 404);
    }
}
