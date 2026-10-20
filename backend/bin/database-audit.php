<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
echo json_encode([
    'environment' => $app->environment(),
    'driver' => DB::connection()->getDriverName(),
    'host' => DB::connection()->getConfig('host'),
    'configured_database' => DB::connection()->getConfig('database'),
    'actual' => DB::selectOne("SELECT current_database() AS database, current_user AS role, current_setting('TimeZone') AS timezone, current_setting('server_encoding') AS encoding"),
    'cache' => config('cache.default'),
    'session' => config('session.driver'),
    'queue' => config('queue.default'),
    'failed_queue' => config('queue.failed.driver'),
    'tables' => DB::select("SELECT schemaname, tablename FROM pg_tables WHERE schemaname NOT LIKE 'pg_%' AND schemaname <> 'information_schema' ORDER BY 1, 2"),
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
