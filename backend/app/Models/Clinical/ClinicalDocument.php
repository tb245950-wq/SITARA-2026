<?php

namespace App\Models\Clinical;

use Illuminate\Database\Eloquent\Model;

final class ClinicalDocument extends Model
{
    protected $table = 'clinical_documents';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'current_version' => 'integer',
        ];
    }
}
