<?php

namespace Tests\Feature;

use Tests\TestCase;

final class FoundationMigrationGuardTest extends TestCase
{
    public function test_migration_refuses_testing_environment(): void
    {
        $this->artisan('foundation:migrate')->expectsOutputToContain('Refused:')->assertFailed();
    }

    public function test_migration_refuses_other_database_and_host_before_connecting(): void
    {
        $this->app->instance('env', 'local');
        config(['database.connections.pgsql.host' => 'untrusted.invalid']);
        $this->artisan('foundation:migrate')->expectsOutputToContain('Refused:')->assertFailed();
        config(['database.connections.pgsql.host' => 'postgres', 'database.connections.pgsql.database' => 'another_project']);
        $this->artisan('foundation:migrate')->expectsOutputToContain('Refused:')->assertFailed();
    }

    public function test_migration_refuses_url_override_before_connecting(): void
    {
        $this->app->instance('env', 'local');
        config(['database.connections.pgsql.host' => 'postgres',
            'database.connections.pgsql.database' => 'sitara_dev',
            'database.connections.pgsql.url' => 'postgresql://untrusted.invalid/sitara_dev']);
        $this->artisan('foundation:migrate')->expectsOutputToContain('Refused:')->assertFailed();
    }
}
