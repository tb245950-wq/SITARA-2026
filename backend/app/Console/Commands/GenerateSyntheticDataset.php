<?php

namespace App\Console\Commands;

use App\Demo\SyntheticDatasetFactory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

final class GenerateSyntheticDataset extends Command
{
    protected $signature = 'sitara:generate-synthetic
        {--count=1000 : Number of fictional profiles to generate (maximum 10000)}
        {--seed=20261107 : Deterministic random seed}
        {--output= : Optional safe relative output path within storage/app}
        {--confirm-synthetic-only : Explicitly opt in to generating a private synthetic fixture}';

    protected $description = 'Generate a private fictional fixture without writing operational patient or clinical tables';

    public function handle(SyntheticDatasetFactory $factory): int
    {
        if (! $this->option('confirm-synthetic-only') || ! app()->environment(['local', 'testing', 'staging'])) {
            $this->error('Refused: explicit opt-in and a local/testing/staging environment are required.');

            return self::FAILURE;
        }

        if (! filter_var(config('synthetic_data.enabled'), FILTER_VALIDATE_BOOL)) {
            $this->error('Refused: SITARA_SYNTHETIC_DATA_ENABLED must be explicitly true.');

            return self::FAILURE;
        }

        $count = filter_var($this->option('count'), FILTER_VALIDATE_INT);
        $seed = filter_var($this->option('seed'), FILTER_VALIDATE_INT);
        if ($count === false || $seed === false) {
            $this->error('Refused: count and seed must be integers.');

            return self::FAILURE;
        }

        try {
            $this->assertIsolatedEmptyDatabase();
            $dataset = $factory->generate($count, $seed);
            $output = $this->resolveOutputPath((string) $this->option('output'), $count, $seed, $dataset['schema_version']);
            $directory = dirname($output);
            File::ensureDirectoryExists($directory, 0700, true);

            if (File::exists($output)) {
                $existing = json_decode((string) File::get($output), true);
                if (($existing['dataset_type'] ?? null) === 'SITARA_SYNTHETIC_DEMO_FIXTURE'
                    && ($existing['count'] ?? null) === $count
                    && ($existing['seed'] ?? null) === $seed
                    && ($existing['schema_version'] ?? null) === $dataset['schema_version']
                    && is_array($existing['patients'] ?? null)
                    && count($existing['patients']) === $count
                    && is_array($existing['examination_scenarios'] ?? null)
                    && count($existing['examination_scenarios']) === $count) {
                    $this->info('Existing matching synthetic fixture verified; no changes made.');
                    $this->line('Profiles: '.$count);

                    return self::SUCCESS;
                }
                throw new RuntimeException('Refused to overwrite an existing non-matching output file.');
            }

            $temporary = $output.'.'.bin2hex(random_bytes(6)).'.tmp';
            File::put($temporary, json_encode($dataset, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
            chmod($temporary, 0600);
            if (! rename($temporary, $output)) {
                @unlink($temporary);
                throw new RuntimeException('Could not atomically write the synthetic fixture.');
            }

            $this->info('Synthetic fixture generated; operational tables were not written.');
            $this->line('Profiles: '.$count);
            $this->line('Seed: '.$seed);
            $this->line('Registration states: '.json_encode($dataset['distribution_report']['registration_status'], JSON_UNESCAPED_SLASHES));
            $this->line('Scenario categories: '.json_encode($dataset['distribution_report']['scenario_form_code'], JSON_UNESCAPED_SLASHES));
            $this->line('Scenario states: '.json_encode($dataset['distribution_report']['scenario_status'], JSON_UNESCAPED_SLASHES));
            $this->line('Artifact: '.$output);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Synthetic generation refused or failed: '.$exception->getMessage());

            return self::FAILURE;
        }
    }

    private function assertIsolatedEmptyDatabase(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'pgsql' || $connection->getConfig('host') !== 'postgres') {
            throw new RuntimeException('Database target must be the isolated PostgreSQL Compose service.');
        }

        $database = (string) $connection->getDatabaseName();
        $expected = (string) config('synthetic_data.expected_database', '');
        if ($expected === '' || ! hash_equals($expected, $database)) {
            throw new RuntimeException('Database name does not match the explicit synthetic-data target allowlist.');
        }

        foreach (['patients', 'patient_registrations', 'rm_records', 'appointments', 'clinical_documents', 'payments'] as $table) {
            if (DB::getSchemaBuilder()->hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException('Refused because operational table '.$table.' already contains records.');
            }
        }
    }

    private function resolveOutputPath(string $requested, int $count, int $seed, int $schemaVersion): string
    {
        $base = realpath(storage_path('app'));
        if ($base === false) {
            throw new RuntimeException('Private storage directory is unavailable.');
        }

        if ($requested !== '' && (str_starts_with($requested, DIRECTORY_SEPARATOR)
            || str_contains('/'.str_replace('\\', '/', $requested).'/', '/../')
            || str_contains($requested, "\0"))) {
            throw new RuntimeException('Output path must be a safe relative path within storage/app.');
        }
        $path = $requested === ''
            ? $base.'/synthetic-demo/patients-v'.$schemaVersion.'-'.$count.'-seed-'.$seed.'.json'
            : $base.'/'.$requested;
        $parent = dirname($path);
        File::ensureDirectoryExists($parent, 0700, true);
        $realParent = realpath($parent);
        if ($realParent === false || ! str_starts_with($realParent.DIRECTORY_SEPARATOR, $base.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Output path must remain inside private storage/app.');
        }

        return $realParent.DIRECTORY_SEPARATOR.basename($path);
    }
}
