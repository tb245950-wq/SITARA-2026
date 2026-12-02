<?php

namespace App\Models\Operations;

use Illuminate\Database\Eloquent\Model;

final class AppointmentAttendance extends Model
{
    protected $table = 'appointment_attendance';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'immutable_datetime',
        ];
    }
}
