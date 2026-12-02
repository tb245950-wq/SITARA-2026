<?php

namespace App\Models\Uat;

use Illuminate\Database\Eloquent\Model;

final class UatImportBatch extends Model
{
    protected $table = 'uat_import_batches';

    protected $guarded = ['*'];

    protected $casts = ['column_mapping' => 'array', 'committed_at' => 'immutable_datetime', 'reverted_at' => 'immutable_datetime'];
}
