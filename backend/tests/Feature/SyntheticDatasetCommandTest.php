<?php

namespace Tests\Feature;

use Tests\TestCase;

final class SyntheticDatasetCommandTest extends TestCase
{
    public function test_generator_requires_explicit_configuration_and_opt_in_before_database_access(): void
    {
        config(['synthetic_data.enabled' => false]);

        $this->artisan('sitara:generate-synthetic', ['--confirm-synthetic-only' => true])
            ->expectsOutput('Refused: SITARA_SYNTHETIC_DATA_ENABLED must be explicitly true.')
            ->assertFailed();

        config(['synthetic_data.enabled' => true]);
        $this->artisan('sitara:generate-synthetic')
            ->expectsOutput('Refused: explicit opt-in and a local/testing/staging environment are required.')
            ->assertFailed();
    }

    public function test_generator_refuses_production_even_with_explicit_opt_in(): void
    {
        config(['synthetic_data.enabled' => true]);
        $this->app['env'] = 'production';

        $this->artisan('sitara:generate-synthetic', ['--confirm-synthetic-only' => true])
            ->expectsOutput('Refused: explicit opt-in and a local/testing/staging environment are required.')
            ->assertFailed();
    }

    public function test_local_registration_import_requires_local_only_opt_in(): void
    {
        $this->artisan('sitara:import-synthetic-registrations', [
            'source' => 'synthetic-demo/fixture.json',
            '--confirm-local-only' => true,
        ])->expectsOutput('Synthetic import refused or failed: Explicit local-only or staging-only import gates are not satisfied.')
            ->assertFailed();
    }
}
