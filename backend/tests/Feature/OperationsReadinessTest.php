<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class OperationsReadinessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32)), 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
        Cache::flush();
        RateLimiter::clear('127.0.0.1');
        DB::purge('sqlite');
        (require database_path('migrations/auth/2026_10_20_000002_create_auth_foundation.php'))->up();
        (require database_path('migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php'))->up();
        (require database_path('migrations/admin/2026_11_06_000004_add_admin_klinik_registration_permission.php'))->up();
        (require database_path('migrations/admin/2026_11_06_000005_add_therapist_and_psychologist_roles.php'))->up();
        (require database_path('migrations/admin/2026_11_06_000006_expand_admin_klinik_registration_permissions.php'))->up();
        (require database_path('migrations/admin/2026_11_08_000008_add_patient_directory_permission.php'))->up();
        (require database_path('migrations/admin/2026_11_08_000010_grant_service_catalog_read.php'))->up();
    }

    private function userFor(string $role): User
    {
        $user = new User;
        $user->forceFill(['email' => bin2hex(random_bytes(6)).'@example.invalid', 'name' => 'Synthetic readiness actor', 'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        DB::table('technical_user_roles')->insert(['user_id' => $user->id, 'role_code' => $role]);
        RateLimiter::clear(sha1((string) $user->id));

        return $user;
    }

    public function test_readiness_is_authenticated_role_limited_and_contains_no_records_or_mutations(): void
    {
        $this->getJson('/api/operations/readiness')->assertUnauthorized();

        foreach (['admin_klinik', 'terapis', 'psikolog'] as $role) {
            $actor = $this->userFor($role);
            $response = $this->actingAs($actor)->getJson('/api/operations/readiness')
                ->assertOk()
                ->assertJsonPath('data.workspace_role', $role)
                ->assertJsonPath('data.timezone', 'Asia/Jakarta')
                ->assertJsonPath('data.mutations_enabled', false)
                ->assertJsonPath('data.patient_data_included', false)
                ->assertJsonPath('data.modules.0.status', 'blocked')
                ->assertJsonPath('data.modules.0.available', false);
            $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
            $this->assertArrayNotHasKey('patients', $response->json('data'));
            $this->assertArrayNotHasKey('appointments', $response->json('data'));
        }

        $this->actingAs($this->userFor('admin'))->getJson('/api/operations/readiness')->assertForbidden();
        $this->postJson('/api/appointments', [])->assertNotFound();
    }
}
