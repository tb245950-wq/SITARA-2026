<?php

namespace App\Models;

use App\ClinicalForms\FormSchemaValidator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;
use LogicException;

final class TemplateVersion extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'clinical_document_template_id', 'version', 'definition', 'validation_schema',
        'source_reference', 'source_sha256', 'approval_status', 'status',
        'approved_by_user_id', 'approved_at', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'definition' => 'array',
            'validation_schema' => 'array',
            'approved_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        self::saving(function (self $version): void {
            $definition = $version->definition;
            $schema = is_array($definition) ? ($definition['field_schema'] ?? null) : null;
            $sections = is_array($definition) ? ($definition['sections'] ?? null) : null;
            if (! is_array($schema) || ! FormSchemaValidator::isValidSchema($schema)
                || ! is_array($sections) || ! array_is_list($sections)
                || array_filter($sections, fn ($section): bool => ! is_string($section) || trim($section) === '') !== []
                || ! FormSchemaValidator::schemaMatchesSections($schema, $sections)
                || ! is_array($version->validation_schema) || $version->validation_schema === []) {
                throw new InvalidArgumentException('Template version requires a valid server-owned field and validation schema.');
            }
        });

        self::updating(function (self $version): void {
            $immutable = ['clinical_document_template_id', 'version', 'definition', 'validation_schema', 'source_reference', 'source_sha256', 'approved_by_user_id', 'approved_at'];
            if ($version->getOriginal('approval_status') === 'approved' && $version->isDirty($immutable)) {
                throw new LogicException('Approved template version content and provenance are immutable.');
            }
        });
    }

    /** @return BelongsTo<ClinicalDocumentTemplate, $this> */
    public function template(): BelongsTo
    {
        return $this->belongsTo(ClinicalDocumentTemplate::class, 'clinical_document_template_id');
    }

    /** @return BelongsTo<User, $this> */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }
}
