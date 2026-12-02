<?php

namespace Tests\Feature;

use App\Foundation\Admin\TechnicalAccess;
use App\Foundation\HealthCheck;
use App\Foundation\HealthReport;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

// SQLite memory by default; optional guarded empty PostgreSQL disposable database.
// Never resets or reads development/clinical tables.
final class TechnicalAdminTest extends TestCase
{
    private bool $postgresTransaction = false;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32)), 'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
        RateLimiter::clear('login:'.hash('sha256', '127.0.0.1'));
        $disposable = getenv('SITARA_ADMIN_DISPOSABLE_DATABASE');
        if ($disposable !== false) {
            if (! preg_match('/^sitara_p6_[a-f0-9]{12}$/', $disposable)
                || config('database.connections.pgsql.database') !== $disposable
                || ! empty(config('database.connections.pgsql.url'))
                || config('database.connections.pgsql.host') !== 'postgres') {
                throw new \RuntimeException('Requires an explicitly named empty Compose Phase 6 disposable database.');
            }
            config(['database.default' => 'pgsql']);
            DB::purge('pgsql');
            if (DB::selectOne('SELECT current_database() AS name')->name !== $disposable
                || DB::selectOne("SELECT count(*) AS total FROM pg_tables WHERE schemaname = 'public'")->total != 0) {
                throw new \RuntimeException('Refused: actual disposable database must match and contain no tables.');
            }
            DB::beginTransaction();
            $this->postgresTransaction = true;
        } else {
            DB::purge('sqlite');
        }
        (require database_path('migrations/auth/2026_10_20_000002_create_auth_foundation.php'))->up();
        (require database_path('migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php'))->up();
        $this->app->instance(HealthCheck::class, new class extends HealthCheck
        {
            public function run(): HealthReport
            {
                return new HealthReport(['postgres' => true, 'redis' => true]);
            }
        });
    }

    protected function tearDown(): void
    {
        try {
            if ($this->postgresTransaction) {
                while (DB::transactionLevel() > 0) {
                    DB::rollBack();
                }
            }
        } finally {
            parent::tearDown();
        }
    }

    private function staff(string $role = 'system-administrator'): User
    {
        $user = new User;
        $user->forceFill(['email' => bin2hex(random_bytes(6)).'@example.invalid', 'name' => 'Synthetic staff', 'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        DB::table('technical_user_roles')->insert(['user_id' => $user->id, 'role_code' => $role]);

        return $user;
    }

    private function payload(array $extra = []): array
    {
        return array_replace(['name' => 'Internal staff', 'email' => 'created@example.invalid', 'password' => 'Synthetic-only!123', 'is_active' => true, 'roles' => ['psychologist']], $extra);
    }

    public function test_guests_and_staff_are_denied(): void
    {
        foreach (['users', 'roles', 'services', 'dashboard', 'access'] as $path) {
            $this->getJson('/api/admin/'.$path)->assertUnauthorized();
        }
        $this->actingAs($this->staff('psychologist'));
        foreach (['users', 'roles', 'services', 'dashboard'] as $path) {
            $this->getJson('/api/admin/'.$path)->assertForbidden();
        }
        $this->postJson('/api/admin/users', $this->payload())->assertForbidden();
        $this->postJson('/api/admin/services', [])->assertForbidden();
        $this->putJson('/api/admin/users/1', [])->assertForbidden();
        $this->putJson('/api/admin/services/1', [])->assertForbidden();
        $this->putJson('/api/admin/roles/admin', ['permissions' => []])->assertForbidden();
        $this->getJson('/api/admin/access')->assertOk()->assertJsonPath('permissions', []);
        foreach (array_keys(TechnicalAccess::ROLES) as $role) {
            if ($role === 'admin_klinik') {
                $this->assertSame([...TechnicalAccess::REGISTRATION_PERMISSIONS, ...TechnicalAccess::PATIENT_PERMISSIONS, ...TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION], TechnicalAccess::defaults($role));
            } elseif (in_array($role, ['terapis', 'psikolog'], true)) {
                $this->assertSame(TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION, TechnicalAccess::defaults($role));
            } elseif (! in_array($role, ['admin', 'system-administrator'])) {
                $this->assertSame([], TechnicalAccess::defaults($role));
            }
        }
    }

    public function test_user_create_edit_filter_pagination_and_secret_free_audit(): void
    {
        $this->actingAs($this->staff());
        $id = $this->postJson('/api/admin/users', $this->payload())->assertCreated()->assertJsonPath('user.roles', ['psychologist'])->json('user.id');
        $this->assertTrue(Hash::check('Synthetic-only!123', User::find($id)->password));
        $this->postJson('/api/admin/users', $this->payload())->assertUnprocessable();
        $this->postJson('/api/admin/users', $this->payload(['email' => 'weak@example.invalid', 'password' => 'weak']))->assertUnprocessable();
        $this->getJson('/api/admin/users?search=created&role=psychologist&active=1&per_page=1')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('total', 1);
        $this->putJson('/api/admin/users/'.$id, $this->payload(['name' => 'Updated', 'is_active' => false, 'roles' => ['speech-therapist']]))->assertOk()->assertJsonPath('user.is_active', false);
        $this->getJson('/api/admin/users?active=0')->assertOk()->assertJsonPath('total', 1);
        $this->assertSame(2, DB::table('administrative_audit_events')->count());
        $json = json_encode(DB::table('administrative_audit_events')->get());
        $this->assertStringNotContainsString('Synthetic-only!123', $json);
        $this->assertStringNotContainsString('$2y$', $json);
        $this->getJson('/api/admin/users?per_page=1000')->assertUnprocessable();
    }

    public function test_admin_cannot_escalate_or_take_over_system_administrator(): void
    {
        $system = $this->staff();
        $this->actingAs($this->staff('admin'));
        foreach (['system-administrator', 'admin'] as $role) {
            $this->postJson('/api/admin/users', $this->payload(['roles' => [$role]]))->assertForbidden();
        }
        $this->putJson('/api/admin/users/'.$system->id, $this->payload(['email' => $system->email]))->assertForbidden();
        $this->putJson('/api/admin/roles/psychologist', ['permissions' => ['users.write']])->assertForbidden();
        $this->postJson('/api/admin/users', $this->payload(['permissions' => ['security.audit.read']]))->assertUnprocessable();
        $this->postJson('/api/admin/users', $this->payload())->assertCreated();
    }

    public function test_last_system_admin_and_clinical_permission_boundaries(): void
    {
        $system = $this->staff();
        $this->actingAs($system);
        $this->putJson('/api/admin/users/'.$system->id, $this->payload(['email' => $system->email, 'roles' => ['admin']]))->assertUnprocessable();
        $this->putJson('/api/admin/users/'.$system->id, $this->payload(['email' => $system->email, 'is_active' => false]))->assertUnprocessable();
        $this->putJson('/api/admin/roles/system-administrator', ['permissions' => []])->assertForbidden();
        $this->putJson('/api/admin/roles/psychologist', ['permissions' => ['clinical.read']])->assertUnprocessable();
        $this->putJson('/api/admin/roles/admin', ['permissions' => ['roles.manage']])->assertUnprocessable();
        $this->putJson('/api/admin/roles/psychologist', ['permissions' => ['services.read']])->assertNoContent();
        $this->assertSame(1, DB::table('administrative_audit_events')->count());
        $this->actingAs($this->staff('psychologist'))->getJson('/api/admin/services')->assertOk();
        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_service_crud_validation_and_dashboard_counts(): void
    {
        $this->actingAs($this->staff());
        $service = ['code' => 'DEV', 'name' => 'Development service', 'description' => 'Technical fixture', 'is_active' => true];
        $id = $this->postJson('/api/admin/services', $service)->assertCreated()->json('service.id');
        $this->postJson('/api/admin/services', $service)->assertUnprocessable();
        $this->postJson('/api/admin/services', array_replace($service, ['code' => 'bad code']))->assertUnprocessable();
        $this->putJson('/api/admin/services/'.$id, array_replace($service, ['is_active' => false]))->assertOk();
        $this->getJson('/api/admin/services?search=Development')->assertOk()->assertJsonPath('total', 1);
        $this->getJson('/api/admin/dashboard')->assertOk()->assertJsonPath('active_internal_users', 1)->assertJsonPath('active_services', 5)->assertJsonCount(2, 'recent_activity')->assertJsonPath('health.status', 'ok');
    }

    public function test_deactivated_account_cannot_login_or_keep_session(): void
    {
        $user = $this->staff('admin');
        $user->forceFill(['is_active' => false])->save();
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'Synthetic-only!123'])->assertUnprocessable();
        $this->assertGuest('web');
        $this->actingAs($user)->getJson('/api/admin/access')->assertUnauthorized();
        Auth::forgetGuards();
        $this->getJson('/api/auth/user')->assertUnauthorized();
    }

    public function test_existing_login_logout_works(): void
    {
        $user = $this->staff('admin');
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'Synthetic-only!123'])->assertOk()->assertJsonPath('user.id', $user->id);
        $this->getJson('/api/auth/user')->assertOk();
        $this->postJson('/api/auth/logout')->assertNoContent();
        Auth::forgetGuards();
        $this->getJson('/api/auth/user')->assertUnauthorized();
    }

    public function test_admin_writes_require_real_csrf(): void
    {
        $this->actingAs($this->staff());
        $this->app['env'] = 'csrf-testing';
        $this->postJson('/api/admin/users', $this->payload())->assertStatus(419);
        $this->withSession(['_token' => 'synthetic-csrf'])->withHeader('X-CSRF-TOKEN', 'synthetic-csrf');
        $this->postJson('/api/admin/users', $this->payload())->assertCreated();
    }

    public function test_audit_failure_rolls_back_user_creation(): void
    {
        $this->actingAs($this->staff());
        DB::statement('DROP TABLE administrative_audit_events');
        $this->postJson('/api/admin/users', $this->payload())->assertStatus(500);
        $this->assertFalse(User::where('email', 'created@example.invalid')->exists());
        $this->assertSame(1, DB::table('technical_user_roles')->count());
    }

    public function test_password_reset_invalidates_existing_login_session(): void
    {
        $user = $this->staff('admin');
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'Synthetic-only!123'])->assertOk();
        User::find($user->id)->forceFill(['password' => 'Replaced-synthetic!456'])->save();
        Auth::forgetGuards();
        $this->getJson('/api/auth/user')->assertUnauthorized();
    }

    public function test_admin_cannot_assign_custom_role_with_administrative_permissions(): void
    {
        DB::table('technical_roles')->where('code', 'psychologist')->update(['permissions' => json_encode(['users.write'])]);
        $this->actingAs($this->staff('admin'));
        $this->postJson('/api/admin/users', $this->payload())->assertForbidden();
        $this->assertSame(0, DB::table('administrative_audit_events')->count());
    }

    public function test_system_admin_may_deactivate_other_system_admin_and_zero_ids_never_create_accounts(): void
    {
        $target = $this->staff();
        $this->actingAs($this->staff());
        $this->putJson('/api/admin/users/'.$target->id, $this->payload(['email' => $target->email, 'is_active' => false, 'roles' => ['system-administrator']]))->assertOk();
        $this->putJson('/api/admin/users/0', $this->payload())->assertNotFound();
        $this->putJson('/api/admin/services/0', [])->assertNotFound();
        $this->assertSame(2, User::count());
    }

    public function test_delegated_user_writer_cannot_take_over_or_reactivate_privileged_account(): void
    {
        $target = $this->staff('admin');
        DB::table('technical_roles')->where('code', 'psychologist')->update(['permissions' => json_encode(['users.write'])]);
        $this->actingAs($this->staff('psychologist'));
        $this->putJson('/api/admin/users/'.$target->id, $this->payload(['email' => $target->email, 'roles' => ['admin']]))->assertForbidden();
        $target->forceFill(['is_active' => false])->save();
        $this->putJson('/api/admin/users/'.$target->id, $this->payload(['email' => $target->email, 'roles' => ['admin'], 'is_active' => true]))->assertForbidden();
        $this->assertFalse((bool) $target->fresh()->is_active);
        $this->assertSame(0, DB::table('administrative_audit_events')->count());
    }

    public function test_additive_migration_preserves_existing_auth_without_granting_roles(): void
    {
        $migration = require database_path('migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php');
        $migration->down();
        $legacy = new User;
        $legacy->forceFill(['email' => 'legacy@example.invalid', 'password' => 'Synthetic-only!123', 'permissions' => ['security.audit.read']])->save();
        $hash = $legacy->password;
        $migration->up();
        $legacy = $legacy->fresh();
        $this->assertSame($hash, $legacy->password);
        $this->assertSame(['security.audit.read'], $legacy->permissions);
        $this->assertTrue((bool) $legacy->is_active);
        $this->assertSame([], TechnicalAccess::roles($legacy));
        $this->assertSame([], TechnicalAccess::permissions($legacy));
        $this->assertSame(5, DB::table('service_catalog')->count());
    }

    public function test_real_sanctum_session_is_revoked_after_account_deactivation(): void
    {
        $user = $this->staff('admin');
        $user->forceFill(['permissions' => ['security.audit.read']])->save();
        $this->app['env'] = 'csrf-testing';
        $this->withSession(['_token' => 'synthetic-csrf'])->withHeader('X-CSRF-TOKEN', 'synthetic-csrf');
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'Synthetic-only!123'])->assertOk();
        $sessionId = session()->getId();
        $this->withCookie(config('session.cookie'), $sessionId);
        Auth::forgetGuards();
        $this->getJson('/api/admin/access')->assertOk();
        $this->assertSame($user->id, Auth::guard('sanctum')->user()->id);
        DB::table('users')->where('id', $user->id)->update(['is_active' => false]);
        Auth::forgetGuards();
        $this->getJson('/api/admin/users')->assertUnauthorized();
        Auth::forgetGuards();
        $this->getJson('/api/security/audit')->assertUnauthorized();
        Auth::forgetGuards();
        $this->getJson('/api/auth/user')->assertUnauthorized();
    }

    public function test_each_admin_endpoint_enforces_its_specific_permission(): void
    {
        $staff = $this->staff('psychologist');
        foreach ([
            ['GET', '/api/admin/dashboard', 'dashboard.read'], ['GET', '/api/admin/users', 'users.read'],
            ['GET', '/api/admin/roles', 'users.read'], ['GET', '/api/admin/services', 'services.read'],
            ['POST', '/api/admin/users', 'users.write'], ['PUT', '/api/admin/users/999', 'users.write'],
            ['POST', '/api/admin/services', 'services.write'], ['PUT', '/api/admin/services/999', 'services.write'],
            ['PUT', '/api/admin/roles/admin', 'roles.manage'],
        ] as [$method, $path, $permission]) {
            DB::table('technical_roles')->where('code', 'psychologist')->update(['permissions' => json_encode(array_values(array_diff(TechnicalAccess::PERMISSIONS, [$permission])))]);
            $this->actingAs($staff, 'web')->json($method, $path, [])->assertForbidden();
        }
        $this->getJson('/api/admin/access')->assertOk();
    }

    public function test_administrative_audit_never_copies_untrusted_text_or_secret_fields(): void
    {
        $this->actingAs($this->staff());
        $secret = 'Synthetic-sensitive-payload!123';
        $this->postJson('/api/admin/services', ['code' => 'AUDIT', 'name' => $secret, 'description' => $secret,
            'is_active' => true, 'password' => $secret, 'token' => $secret, 'credentials' => ['key' => $secret]])->assertCreated();
        $this->postJson('/api/admin/users', $this->payload(['name' => $secret, 'password' => $secret, 'api_token' => $secret]))->assertCreated();
        $audit = json_encode(DB::table('administrative_audit_events')->get());
        $this->assertStringNotContainsString($secret, $audit);
        $this->assertStringNotContainsString('created@example.invalid', $audit);
        $this->assertStringNotContainsString('api_token', $audit);
        $this->assertStringNotContainsString('$2y$', $audit);
        $metadata = json_decode(DB::table('administrative_audit_events')->where('entity', 'service')->value('changes'), true);
        $this->assertContains('description', $metadata['fields_changed']);
        $this->assertSame(['is_active' => true], $metadata['after']);
    }

    public function test_bearer_header_cannot_bypass_first_party_session_authentication(): void
    {
        $this->withHeader('Authorization', 'Bearer synthetic-unissued-token')
            ->getJson('/api/admin/access')->assertUnauthorized();
        $this->getJson('/api/admin/users')->assertUnauthorized();
    }

    public function test_rogue_roles_manage_mapping_does_not_make_a_system_administrator(): void
    {
        DB::table('technical_roles')->where('code', 'psychologist')->update(['permissions' => json_encode(['roles.manage'])]);
        $this->actingAs($this->staff('psychologist'), 'web')
            ->putJson('/api/admin/roles/admin', ['permissions' => []])->assertForbidden();
        $this->assertSame(0, DB::table('administrative_audit_events')->count());
    }
}
