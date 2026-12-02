<?php

namespace App\Models\Uat;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class UatPatientProfile extends Model
{
    protected $table = 'uat_patient_profiles';

    protected $guarded = ['*'];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }
}
