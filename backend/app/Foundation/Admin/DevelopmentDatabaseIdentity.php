<?php

namespace App\Foundation\Admin;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class DevelopmentDatabaseIdentity
{
    public function verify(): void
    {
        $expected = (string) config('admin_deployment.postgres_system_identifier');
        $connection = config('database.connections.pgsql', []);
        if (! app()->environment('local') || config('database.default') !== 'pgsql'
            || config('admin_deployment.target') !== 'development'
            || config('admin_deployment.compose_project') !== 'sitara-independent'
            || ! preg_match('/^[1-9][0-9]{0,19}$/D', $expected)
            || ! empty($connection['url']) || ! empty($connection['read']) || ! empty($connection['write'])
            || ($connection['host'] ?? null) !== 'postgres' || (string) ($connection['port'] ?? '') !== '5432'
            || ($connection['database'] ?? null) !== 'sitara_dev' || empty($connection['username'])) {
            throw new RuntimeException('Refused: unambiguous development database identity is required.');
        }
        try {
            $database = DB::connection('pgsql');
            // Query the write connection, never a read replica. Qualify catalog functions.
            $actual = $database->selectOne(<<<'SQL'
                SELECT pg_catalog.current_database() AS database_name,
                       current_user AS database_user,
                       pg_catalog.current_setting('server_version_num') AS version,
                       pg_catalog.pg_is_in_recovery() AS in_recovery,
                       system_identifier::text AS system_identifier
                FROM pg_catalog.pg_control_system()
                SQL, [], false);
            if ($database->getDriverName() !== 'pgsql' || $database->getDatabaseName() !== 'sitara_dev'
                || ! $actual || $actual->database_name !== 'sitara_dev'
                || $actual->database_user !== $connection['username']
                || (int) $actual->version < 170000 || (int) $actual->version >= 180000
                || ! in_array($actual->in_recovery, [false, 0, '0', 'f'], true)
                || ! hash_equals($expected, (string) $actual->system_identifier)) {
                throw new RuntimeException('Identity mismatch');
            }
        } catch (Throwable) {
            // Do not expose driver exceptions, DSNs, usernames, or credentials.
            throw new RuntimeException('Refused: development PostgreSQL identity could not be verified.');
        }
    }
}
