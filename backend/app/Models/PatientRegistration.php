<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PatientRegistration extends Model
{
    protected $table = 'patient_registrations';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['identity_data' => 'array', 'form_answers' => 'array', 'confirmed_at' => 'immutable_datetime'];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function verifiedPatient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'verified_patient_id');
    }
}
