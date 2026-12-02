<?php

namespace App\Models\Operations;

use Illuminate\Database\Eloquent\Model;

final class PatientServiceEnrollment extends Model
{
    protected $table = 'patient_service_enrollments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }
}
