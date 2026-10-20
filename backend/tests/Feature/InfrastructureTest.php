<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('integration')]
final class InfrastructureTest extends TestCase
{
    public function test_real_postgres_redis_and_http_health(): void
    {
        if (getenv('FOUNDATION_INTEGRATION') !== '1') {
            $this->markTestSkipped('Run with FOUNDATION_INTEGRATION=1 inside Compose.');
        }
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->assertNotEmpty(DB::select('SELECT 1'));
        $this->assertTrue((bool) Redis::connection()->ping());
        // Foundation must have no schema or migration-created tables.
        $tables = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'");
        $this->assertSame([], $tables);
        $this->getJson('/api/health')->assertOk()->assertJsonPath('status', 'ok');
    }
}
