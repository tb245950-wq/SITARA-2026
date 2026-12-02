<?php

namespace App\Console\Commands;

use App\Clinical\UatClinicalTemplateCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class SeedUatClinicalTemplates extends Command
{
    protected $signature = 'sitara:seed-uat-clinical-templates {--confirm-synthetic-only}';

    protected $description = 'Add synthetic non-restricted clinical draft templates to the isolated local UAT database';

    public function handle(UatClinicalTemplateCatalog $catalog): int
    {
        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        $actorId = DB::table('users')->where('email', 'admin@sitara.test')->value('id');
        if (! $this->option('confirm-synthetic-only') || ! app()->environment('local')
            || config("database.connections.{$connection}.driver") !== 'pgsql'
            || config("database.connections.{$connection}.host") !== 'postgres'
            || ! (bool) config('provisional_operations.uat.enabled')
            || ! (bool) config('provisional_operations.uat.synthetic_only')
            || ! (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)
            || ! str_ends_with($database, '_provisional') || ! $actorId) {
            $this->error('Refused: requires explicit confirmation and the opted-in local PostgreSQL *_provisional synthetic UAT database with its synthetic admin.');

            return self::FAILURE;
        }

        $created = DB::transaction(fn (): int => $catalog->sync((int) $actorId));
        $this->info("Clinical UAT catalog synchronized; {$created} synthetic templates added. Existing documents were not modified.");

        return self::SUCCESS;
    }
}
