<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class ClinicalDocumentTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'name', 'description', 'patient_category', 'service_category',
        'mapping_status', 'approval_status', 'status', 'source_reference', 'owner_candidate',
    ];

    /** @return HasMany<TemplateVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(TemplateVersion::class, 'clinical_document_template_id');
    }

    /** @return HasOne<TemplateVersion, $this> */
    public function activeVersion(): HasOne
    {
        return $this->hasOne(TemplateVersion::class, 'clinical_document_template_id')
            ->where('status', 'active')
            ->where('approval_status', 'approved');
    }

    /** @param Builder<static> $query @return Builder<static> */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->where('approval_status', 'approved')
            ->where('mapping_status', 'confirmed')
            ->whereHas('activeVersion');
    }
}
