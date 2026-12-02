<?php

namespace App\Models\Operations;

use Illuminate\Database\Eloquent\Model;

final class AdministrativeSessionHistory extends Model
{
    protected $table = 'administrative_session_history';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
            'metadata' => 'array',
        ];
    }
}
