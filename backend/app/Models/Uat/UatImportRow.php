<?php

namespace App\Models\Uat;

use Illuminate\Database\Eloquent\Model;

final class UatImportRow extends Model
{
    protected $table = 'uat_import_rows';

    protected $guarded = ['*'];

    protected $casts = ['synthetic_payload' => 'array', 'validation_errors' => 'array'];
}
