<?php

namespace Tests\Feature;

use App\ClinicalForms\FormSchemaValidator;
use App\ClinicalForms\FormTemplateService;
use App\Models\ClinicalDocumentTemplate;
use App\Models\TemplateVersion;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('database')]
final class ClinicalTemplateRegistryDatabaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        self::assertSame('pgsql', DB::connection()->getDriverName());
        if (! preg_match('/^sitara_batch2_[a-f0-9]{12}$/', DB::connection()->getDatabaseName())) {
            $this->markTestSkipped('Requires its explicitly named disposable clinical registry database.');
        }
        self::assertTrue(DB::getSchemaBuilder()->hasTable('clinical_document_templates'));
        self::assertTrue(DB::getSchemaBuilder()->hasTable('template_versions'));
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    public function test_only_confirmed_approved_templates_with_approved_versions_are_published(): void
    {
        $user = User::create(['email' => 'synthetic-approver@example.invalid', 'password' => 'synthetic-only-password']);
        $template = ClinicalDocumentTemplate::create([
            'code' => 'FORM-SYNTHETIC-B2',
            'name' => 'Synthetic template only',
            'patient_category' => 'adult',
            'service_category' => 'synthetic',
            'mapping_status' => 'confirmed',
            'approval_status' => 'approved',
            'status' => 'active',
            'source_reference' => 'synthetic://clinical-template-test',
        ]);
        $version = TemplateVersion::create([
            'clinical_document_template_id' => $template->id,
            'version' => 'synthetic-v1',
            'definition' => ['sections' => ['Synthetic'], 'field_schema' => ['note' => ['label' => 'Note', 'type' => 'text', 'required' => true, 'section' => 'Synthetic']]],
            'validation_schema' => ['server_owned' => true],
            'source_reference' => 'synthetic://clinical-template-test',
            'source_sha256' => str_repeat('a', 64),
            'approval_status' => 'approved',
            'status' => 'active',
            'approved_by_user_id' => $user->id,
            'approved_at' => now(),
        ]);

        ClinicalDocumentTemplate::create([
            'code' => 'FORM-SYNTHETIC-PENDING',
            'name' => 'Synthetic pending template',
        ]);
        $service = new FormTemplateService;
        $published = $service->published();

        self::assertCount(1, $published);
        self::assertSame('FORM-SYNTHETIC-B2', $published->sole()->code);
        self::assertSame(['server_owned' => true], $published->sole()->activeVersion->validation_schema);
        self::assertSame('FORM-SYNTHETIC-B2', $service->findPublished('FORM-SYNTHETIC-B2')->code);
        self::assertNull($service->findPublished('FORM-SYNTHETIC-PENDING'));
        self::assertSame($template->id, $version->template->id);

        $validator = new FormSchemaValidator;
        self::assertSame([], $validator->validatePublishedVersion($template, $version, ['note' => 'Synthetic content only']));
        self::assertArrayHasKey('note', $validator->validatePublishedVersion($template, $version, ['note' => ['not text']]));

        $pendingVersion = TemplateVersion::create([
            'clinical_document_template_id' => $published->sole()->id,
            'version' => 'synthetic-draft',
            'definition' => ['sections' => ['Synthetic'], 'field_schema' => ['note' => ['label' => 'Note', 'type' => 'text', 'required' => true, 'section' => 'Synthetic']]],
            'validation_schema' => ['server_owned' => true],
        ]);
        try {
            $validator->validatePublishedVersion($published->sole(), $pendingVersion, ['note' => 'Synthetic content only']);
            self::fail('A non-published version must not validate clinical content.');
        } catch (\DomainException) {
            // Draft or unapproved persisted versions are never accepted.
        }

        $version->definition = ['sections' => ['Synthetic'], 'field_schema' => ['note' => ['label' => 'Changed', 'type' => 'text', 'required' => true, 'section' => 'Synthetic']]];
        $this->expectException(LogicException::class);
        $version->save();
    }

    public function test_database_rejects_activation_before_mapping_and_approval_are_confirmed(): void
    {
        $this->expectException(QueryException::class);

        ClinicalDocumentTemplate::create([
            'name' => 'Synthetic unapproved template',
            'mapping_status' => 'candidate',
            'approval_status' => 'unapproved',
            'status' => 'active',
        ]);
    }

    public function test_version_uniqueness_is_enforced(): void
    {
        $template = ClinicalDocumentTemplate::create(['name' => 'Synthetic draft template']);
        $base = [
            'clinical_document_template_id' => $template->id,
            'version' => 'draft-v1',
            'definition' => ['sections' => ['Synthetic'], 'field_schema' => ['note' => ['label' => 'Note', 'type' => 'text', 'required' => false, 'section' => 'Synthetic']]],
            'validation_schema' => ['server_owned' => true],
        ];
        TemplateVersion::create($base);

        try {
            TemplateVersion::create($base);
            self::fail('Duplicate version should violate the unique constraint.');
        } catch (QueryException) {
            // The disposable database enforces one row per template/version pair.
        }

    }

    public function test_template_delete_is_restricted_when_a_version_exists(): void
    {
        $template = ClinicalDocumentTemplate::create(['name' => 'Synthetic retained template']);
        TemplateVersion::create([
            'clinical_document_template_id' => $template->id,
            'version' => 'draft-v1',
            'definition' => ['sections' => ['Synthetic'], 'field_schema' => ['note' => ['label' => 'Note', 'type' => 'text', 'required' => false, 'section' => 'Synthetic']]],
            'validation_schema' => ['server_owned' => true],
        ]);

        $this->expectException(QueryException::class);
        $template->delete();
    }

    public function test_model_rejects_malformed_template_schema_before_database_insert(): void
    {
        $template = ClinicalDocumentTemplate::create(['name' => 'Synthetic schema guard template']);

        $this->expectException(InvalidArgumentException::class);
        TemplateVersion::create([
            'clinical_document_template_id' => $template->id,
            'version' => 'invalid-v1',
            'definition' => ['field_schema' => ['field' => ['label' => 'Field', 'type' => 'unapproved', 'required' => true]]],
            'validation_schema' => ['server_owned' => true],
        ]);
    }
}
