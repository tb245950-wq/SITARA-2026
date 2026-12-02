<?php

namespace Database\Seeders;

use Illuminate\Console\Command;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Seeds fictional intake examples without creating patients or clinical records. */
final class SyntheticDemoRegistrationsSeeder extends Seeder
{
    private const FIXTURE = 'synthetic-demo/patients-v2-12-seed-20261130.json';

    public function run(): void
    {
        $this->assertLocalSyntheticTarget();

        $generated = Artisan::call('sitara:generate-synthetic', [
            '--count' => 12,
            '--seed' => 20261130,
            '--output' => self::FIXTURE,
            '--confirm-synthetic-only' => true,
        ]);
        if ($generated !== Command::SUCCESS) {
            throw new RuntimeException('Synthetic fixture generation failed; no registration data was imported.');
        }

        $imported = Artisan::call('sitara:import-synthetic-registrations', [
            'source' => self::FIXTURE,
            '--confirm-local-only' => true,
        ]);
        if ($imported !== Command::SUCCESS) {
            throw new RuntimeException('Synthetic registration import was refused or failed.');
        }

        $this->command?->info('Seeded or verified 12 fictional intake registrations. No patients, RM records, appointments, payments, or clinical documents were created.');
    }

    private function assertLocalSyntheticTarget(): void
    {
        $connection = DB::connection();

        if (! app()->environment('local')
            || env('SITARA_DEPLOYMENT_TARGET') !== 'development'
            || ! filter_var(config('synthetic_data.enabled'), FILTER_VALIDATE_BOOL)
            || config('synthetic_data.expected_database') !== 'sitara_dev'
            || $connection->getDriverName() !== 'pgsql'
            || $connection->getConfig('host') !== 'postgres'
            || $connection->getDatabaseName() !== 'sitara_dev') {
            throw new RuntimeException('Refused: seeding requires explicit synthetic-data opt-in on the local SITARA development database.');
        }
    }
}
