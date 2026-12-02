<?php

namespace App\Patients;

use App\Foundation\Admin\TechnicalAccess;
use App\Models\User;

final class PatientDirectoryAccess
{
    public static function authorize(User $user): void
    {
        abort_unless(in_array('admin_klinik', TechnicalAccess::roles($user), true)
            && TechnicalAccess::allows($user, 'patients.read'), 403);
    }
}
