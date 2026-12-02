<?php

namespace Tests\Unit;

use App\ClinicalForms\FormRegistry;
use App\ClinicalForms\FormSchemaValidator;
use DomainException;
use PHPUnit\Framework\TestCase;

final class FormSchemaValidatorTest extends TestCase
{
    public function test_unapproved_registry_entry_cannot_be_used_to_validate_a_clinical_payload(): void
    {
        $this->expectException(DomainException::class);

        (new FormSchemaValidator)->validate(FormRegistry::find('FORM-009'), ['sensory' => true]);
    }

    public function test_server_owned_approved_schema_validates_fields_and_rejects_unknown_fields(): void
    {
        $template = $this->approvedTemplate([
            'assessment_date' => ['label' => 'Assessment date', 'type' => 'date', 'required' => true],
            'score' => ['label' => 'Score', 'type' => 'number', 'required' => true, 'min' => 0, 'max' => 10],
            'domain' => ['label' => 'Domain', 'type' => 'select', 'required' => true, 'options' => ['motor', 'sensory']],
            'notes' => ['label' => 'Notes', 'type' => 'clinical_notes', 'required' => false, 'max_length' => 30],
        ]);
        $validator = new FormSchemaValidator;

        self::assertSame([], $validator->validate($template, [
            'assessment_date' => '2026-11-05', 'score' => 7, 'domain' => 'sensory', 'notes' => 'Synthetic note',
        ]));

        $errors = $validator->validate($template, [
            'assessment_date' => '2026-02-30', 'score' => 11, 'domain' => 'unknown', 'extra' => 'ignored',
        ]);
        self::assertArrayHasKey('extra', $errors);
        self::assertArrayHasKey('assessment_date', $errors);
        self::assertArrayHasKey('score', $errors);
        self::assertArrayHasKey('domain', $errors);
        self::assertArrayNotHasKey('notes', $errors);
    }

    public function test_repeatable_groups_validate_nested_fields_and_boolean_values(): void
    {
        $template = $this->approvedTemplate([
            'observations' => [
                'label' => 'Observations', 'type' => 'repeatable_group', 'required' => true,
                'items' => ['domain' => ['label' => 'Domain', 'type' => 'text', 'required' => true], 'present' => ['label' => 'Present', 'type' => 'boolean', 'required' => true]],
            ],
        ]);

        $errors = (new FormSchemaValidator)->validate($template, [
            'observations' => [['domain' => 'motor', 'present' => 'yes', 'extra' => 'x']],
        ]);
        self::assertArrayHasKey('observations.0.present', $errors);
        self::assertArrayHasKey('observations.0.extra', $errors);
    }

    public function test_malformed_or_unapproved_field_types_are_rejected_as_schema(): void
    {
        $validator = new FormSchemaValidator;
        $invalid = $this->approvedTemplate(['value' => ['type' => 'unapproved_interpretation', 'required' => true]]);
        self::assertFalse(FormSchemaValidator::isValidSchema($invalid['field_schema']));
        self::assertFalse(FormRegistry::isActivatable($invalid));

        $this->expectException(DomainException::class);
        $validator->validate($invalid, ['value' => 'x']);
    }

    /** @param array<string, mixed> $schema @return array<string, mixed> */
    private function approvedTemplate(array $schema): array
    {
        return [
            'code' => 'FORM-SYNTHETIC',
            'name' => 'Synthetic reviewed form',
            'description' => 'Test-only schema for synthetic values.',
            'status' => 'active',
            'approval_status' => 'approved',
            'version' => 'reviewed-v1',
            'patient_category' => 'adult',
            'service_category' => 'synthetic',
            'sections' => ['Assessment'],
            'allowed_roles' => ['synthetic_reviewer'],
            'required_appointment_context' => false,
            'signature_requirement' => 'required',
            'source_reference' => 'synthetic unit test only',
            'field_schema' => $schema,
            'validation_schema' => ['server_owned' => true],
        ];
    }
}
