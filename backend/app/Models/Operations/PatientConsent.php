<?php

namespace App\Models\Operations;

use Illuminate\Database\Eloquent\Model;

final class PatientConsent extends Model
{
    protected $table = 'patient_consents';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'effective_at' => 'datetime',
            'withdrawn_at' => 'datetime',
        ];
    }
}
