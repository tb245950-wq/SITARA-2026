<?php

namespace App\Patients;

use App\Foundation\Admin\TechnicalAccess;
use App\Models\User;

final class PatientRegistrationAccess
{
    public static function authorize(User $user, string $permission): void
    {
        abort_unless(in_array('admin_klinik', TechnicalAccess::roles($user), true)
            && TechnicalAccess::allows($user, $permission), 403);
    }
}
