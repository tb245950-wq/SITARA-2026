<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Route;
use Mockery;
use RuntimeException;
use Tests\TestCase;

final class HealthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cors.allowed_origins' => ['http://localhost:18080']]);
    }

    private function healthyDependencies(): void
    {
        DB::shouldReceive('select')->once()->with('SELECT 1')->andReturn([(object) ['value' => 1]]);
        $redis = Mockery::mock();
        $redis->shouldReceive('ping')->once()->andReturn(true);
        Redis::shouldReceive('connection')->once()->andReturn($redis);
    }

    public function test_health_contract(): void
    {
        $this->healthyDependencies();
        $this->getJson('/api/health')->assertOk()->assertExactJson([
            'service' => 'sitara-api', 'status' => 'ok',
            'checks' => ['postgres' => 'ok', 'redis' => 'ok'],
        ])->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_dependency_failure_is_503_without_driver_details(): void
    {
        DB::shouldReceive('select')->once()->andThrow(new RuntimeException('password=DO_NOT_LEAK'));
        $redis = Mockery::mock();
        $redis->shouldReceive('ping')->once()->andReturn(true);
        Redis::shouldReceive('connection')->once()->andReturn($redis);
        $this->getJson('/api/health')->assertStatus(503)->assertExactJson([
            'service' => 'sitara-api', 'status' => 'degraded',
            'checks' => ['postgres' => 'failed', 'redis' => 'ok'],
        ])->assertDontSee('DO_NOT_LEAK');
    }

    public function test_redis_failure_is_503_even_when_database_is_healthy(): void
    {
        DB::shouldReceive('select')->once()->andReturn([(object) ['value' => 1]]);
        Redis::shouldReceive('connection')->once()->andThrow(new RuntimeException('redis-secret'));
        $this->getJson('/api/health')->assertStatus(503)
            ->assertJsonPath('checks.redis', 'failed')->assertDontSee('redis-secret');
    }

    public function test_unknown_api_path_is_json_even_without_accept_header(): void
    {
        $this->get('/api/missing')->assertNotFound()->assertExactJson([
            'error' => ['status' => 404, 'message' => 'Not Found'],
        ]);
    }

    public function test_unexpected_api_error_does_not_expose_exception(): void
    {
        Route::get('/api/test-error', fn () => throw new RuntimeException('DO_NOT_LEAK'));
        $this->get('/api/test-error')->assertStatus(500)->assertExactJson([
            'error' => ['status' => 500, 'message' => 'Internal Server Error'],
        ]);
    }

    public function test_method_not_allowed_preserves_allow_header(): void
    {
        $this->postJson('/api/health')->assertStatus(405)->assertHeader('Allow', 'GET, HEAD');
    }

    public function test_cors_allows_configured_origin(): void
    {
        $this->healthyDependencies();
        $this->withHeaders(['Origin' => 'http://localhost:18080'])->getJson('/api/health')
            ->assertOk()->assertHeader('Access-Control-Allow-Origin', 'http://localhost:18080')
            ->assertCookieMissing(config('session.cookie'));
    }

    public function test_cors_does_not_allow_unknown_origin(): void
    {
        $this->healthyDependencies();
        $response = $this->withHeaders(['Origin' => 'https://untrusted.invalid'])->getJson('/api/health');
        $response->assertOk();
        // A fixed allowlisted origin header is safe too: browsers compare origins exactly.
        $allowedOrigin = $response->headers->get('Access-Control-Allow-Origin');
        $this->assertNotSame('https://untrusted.invalid', $allowedOrigin);
        $this->assertNotSame('*', $allowedOrigin);
    }

    public function test_cors_preflight_is_supported(): void
    {
        $this->withHeaders([
            'Origin' => 'http://localhost:18080',
            'Access-Control-Request-Method' => 'GET',
        ])->options('/api/health')->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:18080');
    }
}
