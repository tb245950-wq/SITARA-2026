<?php

namespace App\Models\Uat;

use Illuminate\Database\Eloquent\Model;

final class UatPatientGuardian extends Model
{
    protected $table = 'uat_patient_guardians';

    protected $guarded = ['*'];
}
