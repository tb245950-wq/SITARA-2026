<?php

namespace Database\Seeders;

use App\Foundation\Admin\DevelopmentDatabaseIdentity;
use App\Foundation\Admin\TechnicalAccess;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

final class DevelopmentTestAccountsSeeder extends Seeder
{
    private const ACCOUNTS = [
        ['email' => 'admin@sitara.test', 'role' => 'admin_klinik', 'name' => 'Admin Klinik (Development)'],
        ['email' => 'terapis@sitara.test', 'role' => 'terapis', 'name' => 'Terapis (Development)'],
        ['email' => 'psikolog@sitara.test', 'role' => 'psikolog', 'name' => 'Psikolog (Development)'],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) || ! config('development_test_accounts.enabled')) {
            throw new RuntimeException('Refused: test-account provisioning is limited to opted-in local/testing environments.');
        }
        $this->verifyDatabaseEnvironment();

        $password = config('development_test_accounts.password');
        if (! is_string($password) || strlen($password) < 12 || strlen($password) > 128) {
            throw new RuntimeException('Refused: a valid development-only password environment value is required.');
        }
        $resetExistingPasswords = (bool) config('development_test_accounts.reset_passwords');

        DB::transaction(function () use ($password, $resetExistingPasswords): void {
            $roleRows = DB::table('technical_roles')->whereIn('code', ['admin_klinik', 'terapis', 'psikolog'])
                ->lockForUpdate()->get()->keyBy('code');
            if ($roleRows->count() !== 3
                || json_decode($roleRows['admin_klinik']->permissions, true) !== [...TechnicalAccess::REGISTRATION_PERMISSIONS, ...TechnicalAccess::PATIENT_PERMISSIONS, ...TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION]
                || json_decode($roleRows['terapis']->permissions, true) !== TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION
                || json_decode($roleRows['psikolog']->permissions, true) !== TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION) {
                throw new RuntimeException('Refused: expected role mappings are missing or have unapproved permissions.');
            }

            foreach (self::ACCOUNTS as $account) {
                $user = DB::table('users')->where('email', $account['email'])->lockForUpdate()->first();
                if ($user === null) {
                    $userId = DB::table('users')->insertGetId([
                        'name' => $account['name'],
                        'email' => $account['email'],
                        'password' => Hash::make($password),
                        'permissions' => json_encode([]),
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('technical_user_roles')->insert(['user_id' => $userId, 'role_code' => $account['role']]);

                    continue;
                }

                $roles = DB::table('technical_user_roles')->where('user_id', $user->id)->lockForUpdate()->pluck('role_code')->all();
                $directPermissions = json_decode($user->permissions ?? '[]', true);
                if (! $user->is_active || $roles !== [$account['role']] || $directPermissions !== []) {
                    throw new RuntimeException('Refused: an existing account conflicts with the expected development role; no unrelated account was changed.');
                }
                if ($resetExistingPasswords) {
                    DB::table('users')->where('id', $user->id)->update(['password' => Hash::make($password), 'updated_at' => now()]);
                }
            }
        });

        $this->command?->info('Development/test accounts provisioned safely. No credentials were printed.');
    }

    private function verifyDatabaseEnvironment(): void
    {
        if (app()->environment('local')) {
            app(DevelopmentDatabaseIdentity::class)->verify();

            return;
        }

        $connection = config('database.connections.'.config('database.default'), []);
        if (($connection['driver'] ?? null) === 'sqlite' && ($connection['database'] ?? null) === ':memory:') {
            return;
        }
        if (($connection['driver'] ?? null) === 'pgsql'
            && empty($connection['url'])
            && in_array($connection['host'] ?? null, ['127.0.0.1', 'localhost', 'postgres'], true)
            && preg_match('/^sitara_(?:p[0-9]+|32[a-z])_[a-f0-9]{12}$/D', (string) ($connection['database'] ?? ''))) {
            return;
        }

        throw new RuntimeException('Refused: testing accounts require in-memory SQLite or a named disposable SITARA PostgreSQL database.');
    }
}
