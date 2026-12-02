<?php

namespace App\Models\Uat;

use Illuminate\Database\Eloquent\Model;

final class UatRegistrationDraft extends Model
{
    protected $table = 'uat_registration_drafts';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'reminder_consent' => 'boolean', 'expires_at' => 'immutable_datetime'];
    }
}
