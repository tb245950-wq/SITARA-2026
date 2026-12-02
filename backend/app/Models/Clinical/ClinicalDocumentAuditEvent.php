<?php

namespace App\Models\Clinical;

use Illuminate\Database\Eloquent\Model;

final class ClinicalDocumentAuditEvent extends Model
{
    protected $table = 'clinical_document_audit_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
        ];
    }
}
