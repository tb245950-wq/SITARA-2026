<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

final class MigrateFoundation extends Command
{
    protected $signature = 'foundation:migrate';

    protected $description = 'Apply only approved framework migrations to an empty local development database';

    public function handle(): int
    {
        if (! app()->environment('local') || config('database.default') !== 'pgsql'
            || ! empty(config('database.connections.pgsql.url'))
            || config('database.connections.pgsql.host') !== 'postgres'
            || config('database.connections.pgsql.database') !== 'sitara_dev') {
            $this->error('Refused: requires local Compose PostgreSQL database sitara_dev.');

            return self::FAILURE;
        }
        $manifest = json_decode(file_get_contents(database_path('framework-migrations.json')), true, flags: JSON_THROW_ON_ERROR);
        $files = glob(database_path('migrations/framework/*.php'));
        if (count($files) !== 1 || count($manifest) !== 1) {
            $this->error('Refused: framework migration manifest mismatch.');

            return self::FAILURE;
        }
        foreach ($manifest as $path => $hash) {
            if (! in_array(base_path($path), $files, true) || hash_file('sha256', base_path($path)) !== $hash) {
                $this->error('Refused: unreviewed migration content.');

                return self::FAILURE;
            }
        }
        $locked = false;
        try {
            if (DB::selectOne('SELECT current_database() AS name')->name !== 'sitara_dev') {
                $this->error('Refused: actual database does not match.');

                return self::FAILURE;
            }
            $locked = (bool) DB::selectOne('SELECT pg_try_advisory_lock(20261020, 2) AS locked')->locked;
            if (! $locked) {
                $this->error('Refused: another foundation migration holds the lock.');

                return self::FAILURE;
            }
            $objects = DB::selectOne(<<<'SQL'
                SELECT (
                    (SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace
                     WHERE n.nspname NOT LIKE 'pg_%' AND n.nspname <> 'information_schema') +
                    (SELECT count(*) FROM pg_proc p JOIN pg_namespace n ON n.oid=p.pronamespace
                     WHERE n.nspname NOT LIKE 'pg_%' AND n.nspname <> 'information_schema') +
                    (SELECT count(*) FROM pg_type t JOIN pg_namespace n ON n.oid=t.typnamespace
                     WHERE n.nspname NOT LIKE 'pg_%' AND n.nspname <> 'information_schema') +
                    (SELECT count(*) FROM pg_namespace WHERE nspname NOT LIKE 'pg_%'
                     AND nspname NOT IN ('information_schema', 'public'))
                ) AS total
                SQL);
            if ((int) $objects->total !== 0) {
                $this->error('Refused: development database is not empty. No migration applied.');

                return self::FAILURE;
            }

            return $this->call('migrate', ['--path' => 'database/migrations/framework', '--force' => true, '--no-interaction' => true]);
        } catch (Throwable) {
            $this->error('Foundation migration failed; inspect local database state. No automatic rollback performed.');

            return self::FAILURE;
        } finally {
            if ($locked) {
                DB::select('SELECT pg_advisory_unlock(20261020, 2)');
            }
        }
    }
}
