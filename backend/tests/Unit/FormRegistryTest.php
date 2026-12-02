<?php

namespace Tests\Unit;

use App\ClinicalForms\FormRegistry;
use App\ClinicalForms\FormTemplateService;
use PHPUnit\Framework\TestCase;

final class FormRegistryTest extends TestCase
{
    public function test_provisional_registry_contains_the_requested_form_codes_and_complete_metadata(): void
    {
        $registry = FormRegistry::all();

        self::assertSame([
            'FORM-001', 'FORM-002', 'FORM-003', 'FORM-004', 'FORM-005', 'FORM-006',
            'FORM-007', 'FORM-008', 'FORM-009', 'FORM-010', 'FORM-011', 'FORM-012',
            'FORM-013', 'FORM-014', 'FORM-015', 'FORM-016', 'FORM-017A', 'FORM-017B',
        ], array_keys($registry));

        foreach ($registry as $code => $entry) {
            self::assertSame($code, $entry['code']);
            foreach ([
                'name', 'description', 'patient_category', 'service_category', 'sections',
                'version', 'status', 'allowed_roles', 'required_appointment_context',
                'signature_requirement', 'field_schema', 'validation_schema',
                'source_reference', 'source_sha256', 'source_revision_status',
                'draft_schema_reference', 'draft_schema_sha256', 'draft_schema_status',
                'mapping_status', 'approval_status',
            ] as $key) {
                self::assertArrayHasKey($key, $entry, "{$code} is missing {$key}");
            }
            self::assertSame('unapproved', $entry['approval_status']);
            self::assertSame('DRAFT / NOT CLINICALLY APPROVED', $entry['draft_schema_status']);
            self::assertSame('backup copy; canonical JMC revision and approval unverified', $entry['source_revision_status']);
            self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $entry['source_sha256']);
            self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $entry['draft_schema_sha256']);
            self::assertSame([], $entry['field_schema']);
            self::assertSame([], $entry['validation_schema']);
            self::assertFalse(FormRegistry::isActivatable($entry));
        }
    }

    public function test_blocked_form_and_daily_report_context_are_explicit(): void
    {
        self::assertSame('blocked', FormRegistry::find('FORM-015')['status']);
        self::assertNull(FormRegistry::find('FORM-013')['required_appointment_context']);
        self::assertSame('candidate', FormRegistry::find('FORM-013')['mapping_status']);
        self::assertSame('blocked', FormRegistry::find('FORM-015')['mapping_status']);
        self::assertNull(FormRegistry::find('FORM-009')['required_appointment_context']);
    }

    public function test_registry_source_metadata_covers_the_jmc_proposals_without_activating_them(): void
    {
        foreach (FormRegistry::all() as $entry) {
            self::assertStringStartsWith('docs/references/jmc/originals/', $entry['source_reference']);
            self::assertStringStartsWith('docs/mapping/schemas/', $entry['draft_schema_reference']);
            self::assertFalse(FormRegistry::isActivatable($entry));
        }
    }

    public function test_unknown_code_is_not_resolved(): void
    {
        self::assertNull(FormRegistry::find('FORM-999'));
    }

    public function test_registry_service_exposes_no_unapproved_template_as_active(): void
    {
        $service = new FormTemplateService;

        self::assertSame([], $service->active());
        self::assertNull($service->findActive('FORM-009'));
        self::assertNull($service->findActive('FORM-015'));
    }
}
