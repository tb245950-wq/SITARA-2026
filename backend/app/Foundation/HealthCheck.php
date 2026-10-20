<?php

namespace App\Foundation;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthCheck
{
    public function run(): HealthReport
    {
        $checks = [];
        foreach ([
            'postgres' => fn () => DB::select('SELECT 1'),
            'redis' => fn () => Redis::connection()->ping(),
        ] as $name => $probe) {
            try {
                $checks[$name] = (bool) $probe();
            } catch (Throwable) {
                $checks[$name] = false;
            }
            if (! $checks[$name]) {
                // Never log driver errors: they may include connection credentials.
                Log::warning('Foundation dependency unavailable', ['dependency' => $name]);
            }
        }

        return new HealthReport($checks);
    }
}
