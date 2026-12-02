<?php

namespace Tests\Feature;

use App\Foundation\Admin\DevelopmentDatabaseIdentity;
use Illuminate\Support\Facades\DB;
use Mockery;
use RuntimeException;
use Tests\TestCase;

// Identity tests mock read-only catalog metadata. Never connect to a database or grant roles.
final class DevelopmentDatabaseIdentityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app['env'] = 'local';
        config(['database.default' => 'pgsql', 'database.connections.pgsql' => [
            'driver' => 'pgsql', 'host' => 'postgres', 'port' => 5432, 'database' => 'sitara_dev',
            'username' => 'synthetic_operator', 'url' => null,
        ], 'admin_deployment' => ['target' => 'development', 'compose_project' => 'sitara-independent',
            'postgres_system_identifier' => '1234567890123456789']]);
    }

    private function metadata(array $overrides = []): void
    {
        $connection = Mockery::mock();
        $connection->shouldReceive('selectOne')->once()->with(Mockery::on(fn ($sql) => str_contains($sql, 'pg_catalog.pg_control_system()')), [], false)
            ->andReturn((object) array_replace(['database_name' => 'sitara_dev', 'database_user' => 'synthetic_operator',
                'version' => '170001', 'in_recovery' => false, 'system_identifier' => '1234567890123456789'], $overrides));
        $connection->shouldReceive('getDriverName')->andReturn('pgsql');
        $connection->shouldReceive('getDatabaseName')->andReturn('sitara_dev');
        DB::shouldReceive('connection')->with('pgsql')->andReturn($connection);
    }

    public function test_verified_cluster_accepts_only_metadata_without_assigning_roles(): void
    {
        $this->metadata();
        (new DevelopmentDatabaseIdentity)->verify();
        $this->assertTrue(true);
    }

    public function test_same_database_name_on_wrong_cluster_is_refused(): void
    {
        $this->metadata(['system_identifier' => '9876543210987654321']);
        $this->expectException(RuntimeException::class);
        (new DevelopmentDatabaseIdentity)->verify();
    }

    public function test_markers_urls_aliases_and_read_write_overrides_fail_before_connection(): void
    {
        DB::shouldReceive('connection')->never();
        foreach ([
            'admin_deployment.target' => 'staging', 'admin_deployment.compose_project' => 'sitara-staging',
            'admin_deployment.postgres_system_identifier' => '', 'database.default' => 'other',
            'database.connections.pgsql.host' => 'staging-postgres', 'database.connections.pgsql.database' => 'other',
            'database.connections.pgsql.url' => 'synthetic-override', 'database.connections.pgsql.port' => 6543,
            'database.connections.pgsql.read' => ['host' => 'replica'], 'database.connections.pgsql.write' => ['host' => 'other'],
        ] as $key => $value) {
            $old = config($key);
            config([$key => $value]);
            try {
                (new DevelopmentDatabaseIdentity)->verify();
                $this->fail('Ambiguous target was accepted: '.$key);
            } catch (RuntimeException) {
                $this->addToAssertionCount(1);
            } finally {
                config([$key => $old]);
            }
        }
    }

    public function test_actual_wrong_database_is_refused(): void
    {
        $this->metadata(['database_name' => 'staging']);
        $this->expectException(RuntimeException::class);
        (new DevelopmentDatabaseIdentity)->verify();
    }

    public function test_actual_wrong_user_is_refused(): void
    {
        $this->metadata(['database_user' => 'other']);
        $this->expectException(RuntimeException::class);
        (new DevelopmentDatabaseIdentity)->verify();
    }

    public function test_replica_is_refused(): void
    {
        $this->metadata(['in_recovery' => true]);
        $this->expectException(RuntimeException::class);
        (new DevelopmentDatabaseIdentity)->verify();
    }

    public function test_wrong_major_version_is_refused(): void
    {
        $this->metadata(['version' => '180000']);
        $this->expectException(RuntimeException::class);
        (new DevelopmentDatabaseIdentity)->verify();
    }

    public function test_catalog_error_is_not_exposed(): void
    {
        $connection = Mockery::mock();
        $connection->shouldReceive('selectOne')->andThrow(new RuntimeException('synthetic-secret-DSN-do-not-expose'));
        DB::shouldReceive('connection')->andReturn($connection);
        try {
            (new DevelopmentDatabaseIdentity)->verify();
            $this->fail('Expected closed failure');
        } catch (RuntimeException $error) {
            $this->assertStringNotContainsString('synthetic-secret', $error->getMessage());
            $this->assertNull($error->getPrevious());
        }
    }

    public function test_cli_refuses_without_marker_and_does_not_touch_database(): void
    {
        config(['admin_deployment.target' => null]);
        DB::shouldReceive('connection')->never();
        DB::shouldReceive('transaction')->never();
        $this->artisan('foundation:grant-system-admin', ['email' => 'synthetic@example.invalid'])->assertExitCode(1);
    }

    public function test_cli_refuses_nonlocal_environment(): void
    {
        $this->app['env'] = 'production';
        DB::shouldReceive('connection')->never();
        $this->artisan('foundation:grant-system-admin', ['email' => 'synthetic@example.invalid'])->assertExitCode(1);
    }

    public function test_read_only_cli_verifies_without_mutating_database(): void
    {
        $this->metadata();
        DB::shouldReceive('transaction')->never();
        $this->artisan('foundation:verify-development')->assertExitCode(0);
    }
}
