<?php

namespace App\ClinicalForms;

use App\Models\ClinicalDocumentTemplate;
use App\Models\TemplateVersion;
use DomainException;
use InvalidArgumentException;

/** Validates payloads against an approved, server-owned registry entry. */
final class FormSchemaValidator
{
    private const TYPES = [
        'text', 'textarea', 'date', 'number', 'select', 'radio', 'checkbox',
        'boolean', 'repeatable_group', 'structured_table', 'clinical_notes',
    ];

    /** @param array<string, mixed> $template @param array<string, mixed> $payload @return array<string, list<string>> */
    public function validate(array $template, array $payload): array
    {
        if (! FormRegistry::isActivatable($template)) {
            throw new DomainException('Clinical form template is not approved and active.');
        }

        return $this->validateSchema($template['field_schema'], $payload);
    }

    /**
     * Validate against one persisted, published template version. This performs no persistence
     * and does not grant patient/document access; clinical endpoints remain separately gated.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, list<string>>
     */
    public function validatePublishedVersion(ClinicalDocumentTemplate $template, TemplateVersion $version, array $payload): array
    {
        $published = $template->status === 'active'
            && $template->approval_status === 'approved'
            && $template->mapping_status === 'confirmed'
            && (int) $version->clinical_document_template_id === (int) $template->id
            && $version->status === 'active'
            && $version->approval_status === 'approved'
            && $template->activeVersion()->whereKey($version->id)->exists();

        if (! $published) {
            throw new DomainException('Clinical template version is not the published version.');
        }

        $definition = $version->definition;
        $schema = is_array($definition) ? ($definition['field_schema'] ?? null) : null;
        if (! is_array($schema)) {
            throw new InvalidArgumentException('Published template version has no field schema.');
        }

        return $this->validateSchema($schema, $payload);
    }

    /** @param array<string, mixed> $schema @param array<string, mixed> $payload @return array<string, list<string>> */
    private function validateSchema(array $schema, array $payload): array
    {
        if (! self::isValidSchema($schema)) {
            throw new InvalidArgumentException('Trusted clinical form schema is invalid.');
        }

        $errors = [];
        foreach (array_diff(array_keys($payload), array_keys($schema)) as $unknown) {
            $errors[(string) $unknown][] = 'Unknown field.';
        }

        foreach ($schema as $field => $definition) {
            $present = array_key_exists($field, $payload);
            $value = $present ? $payload[$field] : null;
            if (! $present || $value === null || $value === '') {
                if ($definition['required']) {
                    $errors[$field][] = 'This field is required.';
                }

                continue;
            }

            $this->validateValue($field, $value, $definition, $errors);
        }

        return $errors;
    }

    /** @param array<string, mixed> $schema */
    public static function isValidSchema(array $schema): bool
    {
        if ($schema === []) {
            return false;
        }

        foreach ($schema as $field => $definition) {
            if (! is_string($field) || ! preg_match('/^[a-z][a-z0-9_]*$/', $field)
                || ! is_array($definition) || ! in_array($definition['type'] ?? null, self::TYPES, true)
                || ! is_bool($definition['required'] ?? null)) {
                return false;
            }

            $type = $definition['type'];
            $allowedKeys = ['label', 'type', 'required', 'options', 'max_length', 'min', 'max', 'items', 'section'];
            if (array_diff(array_keys($definition), $allowedKeys) !== []) {
                return false;
            }
            if (! is_string($definition['label'] ?? null) || trim($definition['label']) === '') {
                return false;
            }
            if (isset($definition['section']) && (! is_string($definition['section']) || trim($definition['section']) === '')) {
                return false;
            }
            if (in_array($type, ['select', 'radio', 'checkbox'], true)
                && (! is_array($definition['options'] ?? null) || $definition['options'] === [])) {
                return false;
            }
            if (isset($definition['options']) && (! is_array($definition['options'])
                || ! array_is_list($definition['options'])
                || array_filter($definition['options'], fn ($option): bool => ! is_string($option)) !== []
                || count(array_unique($definition['options'], SORT_REGULAR)) !== count($definition['options']))) {
                return false;
            }
            if (isset($definition['options']) && ! in_array($type, ['select', 'radio', 'checkbox'], true)) {
                return false;
            }
            if (isset($definition['max_length']) && (! is_int($definition['max_length']) || $definition['max_length'] < 1)) {
                return false;
            }
            if (isset($definition['max_length']) && ! in_array($type, ['text', 'textarea', 'clinical_notes'], true)) {
                return false;
            }
            if (isset($definition['min']) && ! is_numeric($definition['min'])) {
                return false;
            }
            if (isset($definition['max']) && ! is_numeric($definition['max'])) {
                return false;
            }
            if (isset($definition['min'], $definition['max']) && $definition['min'] > $definition['max']) {
                return false;
            }
            if ((isset($definition['min']) || isset($definition['max'])) && $type !== 'number') {
                return false;
            }
            if (isset($definition['items']) && ! in_array($type, ['repeatable_group', 'structured_table'], true)) {
                return false;
            }
            if (in_array($type, ['repeatable_group', 'structured_table'], true)
                && (! is_array($definition['items'] ?? null) || ! self::isValidSchema($definition['items']))) {
                return false;
            }
        }

        return true;
    }

    /** @param array<string, mixed> $schema @param list<string> $sections */
    public static function schemaMatchesSections(array $schema, array $sections): bool
    {
        if ($sections === []) {
            return false;
        }
        foreach ($schema as $field) {
            if (isset($field['section']) && ! in_array($field['section'], $sections, true)) {
                return false;
            }
            if (isset($field['items']) && ! self::schemaMatchesSections($field['items'], $sections)) {
                return false;
            }
        }

        return true;
    }

    /** @param array<string, mixed> $definition @param array<string, list<string>> $errors */
    private function validateValue(string $path, mixed $value, array $definition, array &$errors): void
    {
        $type = $definition['type'];
        $valid = match ($type) {
            'text', 'textarea', 'clinical_notes' => is_string($value),
            'date' => $this->isDate($value),
            'number' => is_int($value) || is_float($value) || (is_string($value) && is_numeric($value)),
            'boolean' => is_bool($value),
            'select', 'radio' => is_string($value) && in_array($value, $definition['options'], true),
            'checkbox' => is_array($value) && array_is_list($value)
                && array_filter($value, fn ($option): bool => ! is_string($option)) === []
                && count(array_diff($value, $definition['options'])) === 0,
            'repeatable_group', 'structured_table' => is_array($value) && array_is_list($value),
            default => false,
        };

        if (! $valid) {
            $errors[$path][] = 'Value does not match the approved field type.';

            return;
        }

        if (in_array($type, ['text', 'textarea', 'clinical_notes'], true)
            && isset($definition['max_length']) && mb_strlen($value) > $definition['max_length']) {
            $errors[$path][] = 'Value exceeds the maximum length.';
        }
        if ($type === 'number' && isset($definition['min']) && $value < $definition['min']) {
            $errors[$path][] = 'Value is below the minimum.';
        }
        if ($type === 'number' && isset($definition['max']) && $value > $definition['max']) {
            $errors[$path][] = 'Value exceeds the maximum.';
        }

        if (in_array($type, ['repeatable_group', 'structured_table'], true)) {
            foreach ($value as $index => $row) {
                if (! is_array($row)) {
                    $errors["{$path}.{$index}"][] = 'Each row must be an object.';

                    continue;
                }
                foreach (array_diff(array_keys($row), array_keys($definition['items'])) as $unknown) {
                    $errors["{$path}.{$index}.{$unknown}"][] = 'Unknown field.';
                }
                foreach ($definition['items'] as $child => $childDefinition) {
                    if (! array_key_exists($child, $row) || $row[$child] === null || $row[$child] === '') {
                        if ($childDefinition['required']) {
                            $errors["{$path}.{$index}.{$child}"][] = 'This field is required.';
                        }

                        continue;
                    }
                    $this->validateValue("{$path}.{$index}.{$child}", $row[$child], $childDefinition, $errors);
                }
            }
        }
    }

    private function isDate(mixed $value): bool
    {
        if (! is_string($value)) {
            return false;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
