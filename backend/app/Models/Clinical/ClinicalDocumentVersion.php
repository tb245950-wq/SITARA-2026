<?php

namespace App\Models\Clinical;

use Illuminate\Database\Eloquent\Model;

final class ClinicalDocumentVersion extends Model
{
    protected $table = 'clinical_document_versions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'amends_version' => 'integer',
            'content' => 'array',
            'signed_at' => 'datetime',
        ];
    }
}
