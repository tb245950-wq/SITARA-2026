<?php

namespace App\Models\Operations;

use Illuminate\Database\Eloquent\Model;

final class Appointment extends Model
{
    protected $table = 'appointments';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'cancelled_at' => 'datetime',
            'duration_minutes' => 'integer',
            'buffer_minutes' => 'integer',
        ];
    }
}
