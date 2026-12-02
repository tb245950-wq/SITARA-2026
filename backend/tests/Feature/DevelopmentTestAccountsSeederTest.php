<?php

namespace Tests\Feature;

use App\Foundation\Admin\TechnicalAccess;
use App\Models\User;
use Database\Seeders\DevelopmentTestAccountsSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class DevelopmentTestAccountsSeederTest extends TestCase
{
    private bool $postgresTransaction = false;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32)), 'session.driver' => 'array', 'cache.default' => 'array',
            'development_test_accounts.enabled' => true, 'development_test_accounts.password' => 'Synthetic-only!123',
            'development_test_accounts.reset_passwords' => false, 'patient_registration.confirmation_enabled' => false,
            'patient_registration.identity_fields_approved' => false, 'patient_registration.rm_format_approved' => false]);
        Cache::flush();
        RateLimiter::clear('login:'.hash('sha256', '127.0.0.1'));
        RateLimiter::clear('127.0.0.1');
        $disposable = getenv('SITARA_TEST_ACCOUNTS_DISPOSABLE_DATABASE');
        if ($disposable !== false) {
            $systemIdentifier = getenv('SITARA_DISPOSABLE_PG_SYSTEM_IDENTIFIER');
            if (! preg_match('/^sitara_32e_[a-f0-9]{12}$/', $disposable)
                || ! is_string($systemIdentifier) || ! preg_match('/^[0-9]{10,25}$/', $systemIdentifier)
                || config('database.connections.pgsql.database') !== $disposable
                || ! empty(config('database.connections.pgsql.url'))
                || ! in_array(config('database.connections.pgsql.host'), ['127.0.0.1', 'localhost'], true)) {
                throw new \RuntimeException('Refused: exact Batch 3.2E disposable PostgreSQL identity is required.');
            }
            config(['database.default' => 'pgsql']);
            DB::purge('pgsql');
            self::assertSame($disposable, DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame($systemIdentifier, (string) DB::selectOne('SELECT system_identifier::text FROM pg_control_system()')->system_identifier);
            self::assertGreaterThanOrEqual(170000, (int) DB::selectOne("SELECT current_setting('server_version_num') AS version")->version);
            self::assertLessThan(180000, (int) DB::selectOne("SELECT current_setting('server_version_num') AS version")->version);
            self::assertSame(0, (int) DB::selectOne("SELECT count(*) FROM pg_tables WHERE schemaname = 'public'")->count);
            DB::beginTransaction();
            $this->postgresTransaction = true;
        } else {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
            DB::purge('sqlite');
        }
        (require database_path('migrations/auth/2026_10_20_000002_create_auth_foundation.php'))->up();
        (require database_path('migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php'))->up();
        (require database_path('migrations/admin/2026_11_06_000004_add_admin_klinik_registration_permission.php'))->up();
        (require database_path('migrations/admin/2026_11_06_000005_add_therapist_and_psychologist_roles.php'))->up();
        (require database_path('migrations/admin/2026_11_06_000006_expand_admin_klinik_registration_permissions.php'))->up();
        (require database_path('migrations/admin/2026_11_08_000008_add_patient_directory_permission.php'))->up();
        (require database_path('migrations/admin/2026_11_08_000010_grant_service_catalog_read.php'))->up();
    }

    protected function tearDown(): void
    {
        if ($this->postgresTransaction) {
            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
        }
        parent::tearDown();
    }

    public function test_opt_in_seeder_creates_three_hash_only_accounts_with_least_privilege_roles(): void
    {
        app(DevelopmentTestAccountsSeeder::class)->run();
        self::assertSame(3, DB::table('users')->count());

        $expected = [
            'admin@sitara.test' => ['admin_klinik', [...TechnicalAccess::REGISTRATION_PERMISSIONS, ...TechnicalAccess::PATIENT_PERMISSIONS, ...TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION]],
            'terapis@sitara.test' => ['terapis', TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION],
            'psikolog@sitara.test' => ['psikolog', TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION],
        ];
        foreach ($expected as $email => [$role, $permissions]) {
            $user = User::query()->where('email', $email)->firstOrFail();
            self::assertTrue(Hash::check('Synthetic-only!123', $user->password));
            self::assertNotSame('Synthetic-only!123', $user->password);
            self::assertSame([$role], TechnicalAccess::roles($user));
            $actualPermissions = TechnicalAccess::permissions($user);
            sort($permissions);
            sort($actualPermissions);
            self::assertSame($permissions, $actualPermissions);
        }
        self::assertSame(TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION, TechnicalAccess::defaults('terapis'));
        self::assertSame(TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION, TechnicalAccess::defaults('psikolog'));
        self::assertNotContains('patients.registration.confirm', TechnicalAccess::defaults('system-administrator'));
    }

    public function test_seeder_is_idempotent_and_does_not_reset_existing_password_without_explicit_option(): void
    {
        $seeder = app(DevelopmentTestAccountsSeeder::class);
        $seeder->run();
        $admin = User::query()->where('email', 'admin@sitara.test')->firstOrFail();
        DB::table('users')->where('id', $admin->id)->update(['password' => Hash::make('Preserve-this!123')]);
        $seeder->run();
        self::assertSame(3, DB::table('users')->count());
        self::assertTrue(Hash::check('Preserve-this!123', User::findOrFail($admin->id)->password));

        config(['development_test_accounts.reset_passwords' => true]);
        $seeder->run();
        self::assertTrue(Hash::check('Synthetic-only!123', User::findOrFail($admin->id)->password));
    }

    public function test_missing_opt_in_and_conflicting_existing_user_are_refused_without_partial_creation(): void
    {
        config(['development_test_accounts.enabled' => false]);
        try {
            app(DevelopmentTestAccountsSeeder::class)->run();
            self::fail('Provisioning without opt-in must be rejected.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('opted-in', $exception->getMessage());
        }
        self::assertSame(0, DB::table('users')->count());

        config(['development_test_accounts.enabled' => true]);
        DB::table('users')->insert(['name' => 'Unrelated synthetic user', 'email' => 'admin@sitara.test',
            'password' => Hash::make('Unrelated-only!123'), 'permissions' => json_encode([]), 'is_active' => true,
            'created_at' => now(), 'updated_at' => now()]);
        try {
            app(DevelopmentTestAccountsSeeder::class)->run();
            self::fail('Existing unrelated account must be preserved and provisioning refused.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('conflicts', $exception->getMessage());
        }
        self::assertSame(1, DB::table('users')->count());
        self::assertSame([], DB::table('technical_user_roles')->where('user_id', 1)->pluck('role_code')->all());
    }

    public function test_three_accounts_login_logout_and_only_admin_klinik_can_confirm(): void
    {
        app(DevelopmentTestAccountsSeeder::class)->run();
        foreach (['admin@sitara.test', 'terapis@sitara.test', 'psikolog@sitara.test'] as $email) {
            $response = $this->postJson('/api/auth/login', ['email' => $email, 'password' => 'Synthetic-only!123'])->assertOk();
            self::assertSame($email, $response->json('user.email'));
            $this->getJson('/api/auth/user')->assertOk();
            $this->postJson('/api/auth/logout')->assertNoContent();
            Auth::forgetGuards();
            $this->getJson('/api/auth/user')->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', ['email' => 'terapis@sitara.test', 'password' => 'invalid-synthetic'])->assertUnprocessable();
        $this->postJson('/api/auth/login', ['email' => 'psikolog@sitara.test', 'password' => 'invalid-synthetic'])->assertUnprocessable();

        // The login security limit is IP-wide; clear it before this test checks role authorization.
        RateLimiter::clear('login:'.hash('sha256', '127.0.0.1'));
        // Authenticated API routes use their own IP-wide per-minute limiter.
        RateLimiter::clear('127.0.0.1');

        $therapist = User::query()->where('email', 'terapis@sitara.test')->firstOrFail();
        $psychologist = User::query()->where('email', 'psikolog@sitara.test')->firstOrFail();
        $systemAdmin = new User;
        $systemAdmin->forceFill(['name' => 'Synthetic technical admin', 'email' => 'system-admin@sitara.test',
            'password' => 'Synthetic-only!123', 'is_active' => true])->save();
        DB::table('technical_user_roles')->insert(['user_id' => $systemAdmin->id, 'role_code' => 'system-administrator']);

        $this->actingAs($therapist)->postJson('/api/admin/patient-registrations/1/confirm')->assertForbidden();
        $this->actingAs($psychologist)->postJson('/api/admin/patient-registrations/1/confirm')->assertForbidden();
        $this->actingAs($systemAdmin)->postJson('/api/admin/patient-registrations/1/confirm')->assertForbidden();
        $adminKlinik = User::query()->where('email', 'admin@sitara.test')->firstOrFail();
        RateLimiter::clear(sha1((string) $adminKlinik->id));
        $this->actingAs($adminKlinik)->postJson('/api/admin/patient-registrations/1/confirm')->assertStatus(503);

        foreach ([['GET', '/api/clinical-templates'], ['GET', '/api/clinical-documents'], ['POST', '/api/clinical-documents']] as [$method, $uri]) {
            $this->call($method, $uri)->assertNotFound();
        }
    }
}
