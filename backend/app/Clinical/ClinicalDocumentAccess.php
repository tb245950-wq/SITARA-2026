<?php

namespace App\Clinical;

use App\Models\Clinical\ClinicalDocument;
use App\Models\Operations\PatientPractitionerAssignment;
use App\Models\Operations\PractitionerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ClinicalDocumentAccess
{
    public function mayRead(User $user, ClinicalDocument $document): bool
    {
        if (! app()->environment(['testing', 'local'])) {
            return false;
        }
        $profile = PractitionerProfile::query()->where('user_id', $user->id)->first();

        if ($profile === null || $profile->credential_reference !== 'SYNTHETIC-UAT-ONLY' || (int) $document->practitioner_profile_id !== (int) $profile->id
            || $profile->verification_status !== 'verified' || ! $profile->operational_enabled) {
            return false;
        }

        $syntheticPatient = DB::table('uat_patient_profiles')->where('patient_id', $document->patient_id)
            ->where('demo_code', 'like', 'DEMO-UAT-%')->exists();
        $appointment = $document->appointment_id ? DB::table('appointments as a')
            ->join('service_catalog as service', 'service.id', '=', 'a.service_id')
            ->where('a.id', $document->appointment_id)->where('a.patient_id', $document->patient_id)
            ->where('a.practitioner_profile_id', $profile->id)->where('service.code', 'like', 'SYN-UAT-%')->first('a.*') : null;
        if (! $syntheticPatient || ! $appointment) {
            return false;
        }

        return PatientPractitionerAssignment::query()->whereKey($appointment->assignment_id)->where('patient_id', $document->patient_id)
            ->where('practitioner_profile_id', $profile->id)->where('status', 'active')
            ->where('service_id', $appointment->service_id)
            ->whereDate('effective_from', '<=', now()->toDateString())
            ->where(fn ($query) => $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', now()->toDateString()))
            ->exists();
    }
}
