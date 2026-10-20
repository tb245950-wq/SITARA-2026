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
        // Empty before Phase 2; afterwards allow exactly the reviewed framework tables.
        $tables = array_map(fn ($row) => $row->tablename,
            DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename"));
        $this->assertTrue($tables === [] || $tables === ['failed_jobs', 'migrations'] || $tables === ['failed_jobs', 'migrations', 'security_audit_events', 'users']);
        if ($tables !== []) {
            $this->assertSame(0, DB::table('failed_jobs')->count());
            $this->assertSame(count($tables) === 4 ? 2 : 1, DB::table('migrations')->count());
        }
        $this->getJson('/api/health')->assertOk()->assertJsonPath('status', 'ok');
    }
}
