<?php

namespace App\Console\Commands;

use App\Patients\PatientIntakeFormRegistry;
use App\Patients\SyntheticRegistrationFactory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

final class ImportSyntheticRegistrations extends Command
{
    protected $signature = 'sitara:import-synthetic-registrations {source : Fixture path relative to storage/app} {--confirm-staging-only} {--confirm-local-only}';

    protected $description = 'Idempotently import fictional profiles as pending/rejected intake registrations in the isolated staging database';

    public function handle(SyntheticRegistrationFactory $factory, PatientIntakeFormRegistry $forms): int
    {
        try {
            $this->assertTarget();
            $source = $this->resolveSource((string) $this->argument('source'));
            $dataset = json_decode((string) File::get($source), true, 512, JSON_THROW_ON_ERROR);
            if (($dataset['dataset_type'] ?? null) !== 'SITARA_SYNTHETIC_DEMO_FIXTURE'
                || ($dataset['schema_version'] ?? null) !== 2
                || ($dataset['official_rm_numbers'] ?? true) !== false
                || ! is_array($dataset['patients'] ?? null)
                || count($dataset['patients']) !== ($dataset['count'] ?? null)) {
                throw new RuntimeException('Unsupported or malformed synthetic dataset.');
            }

            $this->assertNoOperationalPatientData();
            $fixtureHash = hash_file('sha256', $source);
            $records = [];
            foreach ($dataset['patients'] as $profile) {
                $record = $factory->make($profile);
                $answers = $forms->validateAnswers($record['form_code'], $record['answers']);
                $identity = $forms->identityProjection($record['form_code'], $answers);
                $requestHash = hash('sha256', json_encode(['form_code' => $record['form_code'], 'answers' => $answers], JSON_THROW_ON_ERROR));
                $records[] = [
                    'synthetic_id' => $profile['synthetic_id'], 'request_hash' => $requestHash,
                    'status' => $record['status'], 'created_at' => $record['created_at'],
                    'form_code' => $record['form_code'], 'answers' => $answers, 'identity' => $identity,
                ];
            }

            DB::transaction(function () use ($records, $fixtureHash, $dataset): void {
                $existing = DB::table('patient_registrations')->get(['idempotency_key', 'request_hash', 'status']);
                foreach ($existing as $row) {
                    if (! str_starts_with((string) $row->idempotency_key, 'synthetic-demo-v2:')) {
                        throw new RuntimeException('Refused to mix synthetic fixtures with existing real or unrelated registrations.');
                    }
                }

                foreach ($records as $record) {
                    $key = 'synthetic-demo-v2:'.hash('sha256', $record['synthetic_id']);
                    $inserted = DB::table('patient_registrations')->insertOrIgnore([
                        'status' => $record['status'],
                        'identity_data' => json_encode($record['identity'] === [] ? (object) [] : $record['identity'], JSON_THROW_ON_ERROR),
                        'form_code' => $record['form_code'], 'form_answers' => json_encode($record['answers'], JSON_THROW_ON_ERROR),
                        'idempotency_key' => $key, 'request_hash' => $record['request_hash'],
                        'created_by_user_id' => null, 'created_at' => $record['created_at'], 'updated_at' => $record['created_at'],
                    ]);
                    $stored = DB::table('patient_registrations')->where('idempotency_key', $key)->first();
                    if (! $stored || ! hash_equals((string) $stored->request_hash, $record['request_hash'])
                        || $stored->status !== $record['status']) {
                        throw new RuntimeException('An existing synthetic registration differs from the fixture; no rows were changed.');
                    }
                }

                $ownedCount = DB::table('patient_registrations')->where('idempotency_key', 'like', 'synthetic-demo-v2:%')->count();
                if ($ownedCount !== count($records)) {
                    throw new RuntimeException('Synthetic fixture row count does not match the source file.');
                }
                $alreadyAudited = DB::table('administrative_audit_events')->where('action', 'synthetic.imported')
                    ->where('entity', 'synthetic-fixture')->whereRaw("changes->>'fixture_sha256' = ?", [$fixtureHash])->exists();
                if (! $alreadyAudited) {
                    DB::table('administrative_audit_events')->insert([
                        'actor_id' => null, 'action' => 'synthetic.imported', 'entity' => 'synthetic-fixture', 'entity_id' => 1,
                        'changes' => json_encode([
                            'fixture_sha256' => $fixtureHash, 'source_seed' => $dataset['seed'],
                            'registration_count' => count($records), 'patients_created' => 0, 'rm_records_created' => 0,
                        ], JSON_THROW_ON_ERROR), 'created_at' => now(),
                    ]);
                }
            }, attempts: 3);

            $statuses = array_count_values(array_column($records, 'status'));
            $formsCount = array_count_values(array_column($records, 'form_code'));
            $this->info('Synthetic registrations imported/verified. No Patient, RM, appointment, payment, or clinical document was created.');
            $this->line('Records: '.count($records));
            $this->line('Statuses: '.json_encode($statuses));
            $this->line('Intake forms: '.json_encode($formsCount));
            $this->line('Fixture SHA-256: '.$fixtureHash);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Synthetic import refused or failed: '.$exception->getMessage());

            return self::FAILURE;
        }
    }

    private function assertTarget(): void
    {
        $staging = $this->option('confirm-staging-only')
            && app()->environment('staging')
            && env('SITARA_DEPLOYMENT_TARGET') === 'staging';
        $local = $this->option('confirm-local-only')
            && app()->environment('local')
            && env('SITARA_DEPLOYMENT_TARGET') === 'development';

        if ($staging === $local
            || ! filter_var(config('synthetic_data.enabled'), FILTER_VALIDATE_BOOL)
            || DB::connection()->getDriverName() !== 'pgsql'
            || DB::connection()->getConfig('host') !== 'postgres'
            || DB::connection()->getDatabaseName() !== 'sitara_dev'
            || config('synthetic_data.expected_database') !== 'sitara_dev') {
            throw new RuntimeException('Explicit local-only or staging-only import gates are not satisfied.');
        }
    }

    private function assertNoOperationalPatientData(): void
    {
        foreach (['patients', 'rm_records', 'appointments', 'payments', 'clinical_documents'] as $table) {
            if (DB::getSchemaBuilder()->hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException('Refused because operational table '.$table.' contains records.');
            }
        }
    }

    private function resolveSource(string $requested): string
    {
        $base = realpath(storage_path('app'));
        if ($base === false || $requested === '' || str_starts_with($requested, DIRECTORY_SEPARATOR)
            || str_contains('/'.str_replace('\\', '/', $requested).'/', '/../') || str_contains($requested, "\0")) {
            throw new RuntimeException('Fixture path must be relative to storage/app.');
        }
        $path = realpath($base.'/'.$requested);
        if ($path === false || ! str_starts_with($path, $base.DIRECTORY_SEPARATOR) || ! is_file($path)) {
            throw new RuntimeException('Synthetic fixture file was not found inside storage/app.');
        }

        return $path;
    }
}
