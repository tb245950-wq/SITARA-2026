<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\RmRecord;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('database')]
final class PatientRmDatabaseTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $expected = getenv('SITARA_DISPOSABLE_DATABASE');
        $expectedSystemIdentifier = getenv('SITARA_DISPOSABLE_PG_SYSTEM_IDENTIFIER');
        if (getenv('PATIENT_RM_DATABASE') !== '1' || ! is_string($expected)
            || ! preg_match('/^sitara_32c_[a-f0-9]{12}$/', $expected)
            || ! is_string($expectedSystemIdentifier) || ! preg_match('/^[0-9]{10,25}$/', $expectedSystemIdentifier)) {
            $this->markTestSkipped('Requires the explicitly named Batch 3.2C disposable PostgreSQL database and cluster identity.');
        }

        self::assertSame('pgsql', DB::connection()->getDriverName());
        self::assertSame($expected, config('database.connections.pgsql.database'));
        self::assertSame($expected, DB::selectOne('SELECT current_database() AS name')->name);
        self::assertSame($expectedSystemIdentifier, (string) DB::selectOne('SELECT system_identifier::text FROM pg_control_system()')->system_identifier);
        self::assertGreaterThanOrEqual(170000, (int) DB::selectOne("SELECT current_setting('server_version_num') AS version")->version);
        self::assertLessThan(180000, (int) DB::selectOne("SELECT current_setting('server_version_num') AS version")->version);
        self::assertTrue(DB::getSchemaBuilder()->hasTable('patients'));
        self::assertTrue(DB::getSchemaBuilder()->hasTable('rm_records'));

        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->app) && DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    private function patientId(): int
    {
        return (int) DB::table('patients')->insertGetId([
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function assertSqlState(string $state, callable $operation): void
    {
        try {
            DB::transaction($operation);
            self::fail('Expected database constraint violation.');
        } catch (QueryException $exception) {
            self::assertSame($state, $exception->errorInfo[0]);
        }
    }

    public function test_patient_has_at_most_one_rm_and_rm_number_is_unique(): void
    {
        $patientId = $this->patientId();
        $otherPatientId = $this->patientId();

        DB::table('rm_records')->insert([
            'patient_id' => $patientId,
            'rm_number' => 'SYNTHETIC-RM-001',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSqlState('23505', fn () => DB::table('rm_records')->insert([
            'patient_id' => $patientId,
            'rm_number' => 'SYNTHETIC-RM-002',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->assertSqlState('23505', fn () => DB::table('rm_records')->insert([
            'patient_id' => $otherPatientId,
            'rm_number' => 'SYNTHETIC-RM-001',
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    public function test_rm_requires_an_existing_patient(): void
    {
        $this->assertSqlState('23503', fn () => DB::table('rm_records')->insert([
            'patient_id' => 9223372036854770000,
            'rm_number' => 'SYNTHETIC-RM-ORPHAN',
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    public function test_patient_and_rm_columns_match_the_approved_physical_contract(): void
    {
        $columns = DB::select("SELECT table_name, column_name, data_type, character_maximum_length, is_nullable, column_default FROM information_schema.columns WHERE table_schema = current_schema() AND table_name IN ('patients', 'rm_records')");
        $byKey = collect($columns)->keyBy(fn (object $column): string => $column->table_name.'.'.$column->column_name);

        self::assertSame('bigint', $byKey['patients.id']->data_type);
        self::assertStringContainsString('nextval', $byKey['patients.id']->column_default);
        self::assertSame('bigint', $byKey['rm_records.patient_id']->data_type);
        self::assertSame('NO', $byKey['rm_records.patient_id']->is_nullable);
        self::assertSame('character varying', $byKey['rm_records.rm_number']->data_type);
        self::assertSame(30, (int) $byKey['rm_records.rm_number']->character_maximum_length);
        self::assertSame('NO', $byKey['rm_records.rm_number']->is_nullable);
        self::assertSame('YES', $byKey['patients.created_at']->is_nullable);
        self::assertSame('YES', $byKey['rm_records.updated_at']->is_nullable);
    }

    public function test_rm_number_is_required_and_limited_to_thirty_characters(): void
    {
        $patientId = $this->patientId();

        $this->assertSqlState('23502', fn () => DB::table('rm_records')->insert([
            'patient_id' => null,
            'rm_number' => 'SYNTHETIC-RM-NO-PATIENT',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->assertSqlState('23502', fn () => DB::table('rm_records')->insert([
            'patient_id' => $patientId,
            'rm_number' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->assertSqlState('22001', fn () => DB::table('rm_records')->insert([
            'patient_id' => $patientId,
            'rm_number' => str_repeat('X', 31),
            'created_at' => now(),
            'updated_at' => now(),
        ]));
    }

    public function test_patient_delete_and_key_update_are_restricted_when_rm_exists(): void
    {
        $patientId = $this->patientId();
        DB::table('rm_records')->insert([
            'patient_id' => $patientId,
            'rm_number' => 'SYNTHETIC-RM-RESTRICT',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSqlState('23503', fn () => DB::table('patients')->where('id', $patientId)->delete());
        $this->assertSqlState('23503', fn () => DB::table('patients')->where('id', $patientId)->update(['id' => $patientId + 1000]));

        self::assertDatabaseHas('patients', ['id' => $patientId]);
        self::assertDatabaseHas('rm_records', ['patient_id' => $patientId, 'rm_number' => 'SYNTHETIC-RM-RESTRICT']);
    }

    public function test_models_expose_patient_rm_relationships_without_mass_assignment(): void
    {
        $patientId = $this->patientId();
        DB::table('rm_records')->insert([
            'patient_id' => $patientId,
            'rm_number' => 'SYNTHETIC-RM-RELATION',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $patient = Patient::query()->with('rmRecord')->findOrFail($patientId);
        $rmRecord = RmRecord::query()->with('patient')->where('patient_id', $patientId)->firstOrFail();

        self::assertSame($patientId, $patient->rmRecord->patient_id);
        self::assertSame('SYNTHETIC-RM-RELATION', $patient->rmRecord->rm_number);
        self::assertSame($patientId, $rmRecord->patient->id);
        self::assertSame([], $patient->getFillable());
        self::assertSame([], $rmRecord->getFillable());
    }

    public function test_existing_foundation_tables_remain_present(): void
    {
        foreach (['users', 'security_audit_events', 'clinical_document_templates', 'template_versions'] as $table) {
            self::assertTrue(DB::getSchemaBuilder()->hasTable($table), "Expected existing foundation table {$table}.");
        }
    }
}
