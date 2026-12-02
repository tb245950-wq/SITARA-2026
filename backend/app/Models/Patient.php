<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class Patient extends Model
{
    protected $guarded = ['*'];

    /** @return HasOne<RmRecord, $this> */
    public function rmRecord(): HasOne
    {
        return $this->hasOne(RmRecord::class, 'patient_id');
    }
}
