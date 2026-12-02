<?php

namespace App\Console\Commands;

use App\Foundation\Admin\TechnicalAccess;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class ProvisionStagingTestAccounts extends Command
{
    protected $signature = 'sitara:provision-staging-test-accounts {--confirm-staging-only} {--output=private/staging-credentials.json}';

    protected $description = 'Provision isolated staging test users with unique passwords stored in a private credential file';

    private const ACCOUNTS = [
        ['role' => 'system-administrator', 'email' => 'staging.system-admin@sitara.test', 'name' => 'Synthetic Staging System Administrator'],
        ['role' => 'admin', 'email' => 'staging.admin@sitara.test', 'name' => 'Synthetic Staging Admin'],
        ['role' => 'psychologist', 'email' => 'staging.psychologist@sitara.test', 'name' => 'Synthetic Staging Psychologist'],
        ['role' => 'occupational-therapist', 'email' => 'staging.occupational-therapist@sitara.test', 'name' => 'Synthetic Staging Occupational Therapist'],
        ['role' => 'speech-therapist', 'email' => 'staging.speech-therapist@sitara.test', 'name' => 'Synthetic Staging Speech Therapist'],
        ['role' => 'behavioral-therapist', 'email' => 'staging.behavioral-therapist@sitara.test', 'name' => 'Synthetic Staging Behavioral Therapist'],
        ['role' => 'pedagogy-therapist', 'email' => 'staging.pedagogy-therapist@sitara.test', 'name' => 'Synthetic Staging Pedagogy Therapist'],
        ['role' => 'head-of-department', 'email' => 'staging.head-of-department@sitara.test', 'name' => 'Synthetic Staging Head of Department'],
        ['role' => 'admin_klinik', 'email' => 'staging.admin-klinik@sitara.test', 'name' => 'Synthetic Staging Admin Klinik'],
        ['role' => 'terapis', 'email' => 'staging.terapis@sitara.test', 'name' => 'Synthetic Staging Terapis'],
        ['role' => 'psikolog', 'email' => 'staging.psikolog@sitara.test', 'name' => 'Synthetic Staging Psikolog'],
    ];

    public function handle(): int
    {
        if (! $this->option('confirm-staging-only') || ! app()->environment('staging')
            || env('SITARA_DEPLOYMENT_TARGET') !== 'staging'
            || DB::connection()->getDriverName() !== 'pgsql'
            || DB::connection()->getConfig('host') !== 'postgres'
            || DB::connection()->getDatabaseName() !== 'sitara_dev') {
            $this->error('Refused: this command is restricted to the explicitly confirmed SITARA staging PostgreSQL database.');

            return self::FAILURE;
        }

        $output = $this->resolveOutputPath((string) $this->option('output'));
        if (File::exists($output)) {
            $this->error('Refused: credential output already exists; existing credentials are never overwritten.');

            return self::FAILURE;
        }

        $credentials = [];
        foreach (self::ACCOUNTS as $account) {
            $credentials[] = $account + ['password' => Str::password(40)];
        }
        $temporary = $output.'.'.bin2hex(random_bytes(6)).'.tmp';

        try {
            File::put($temporary, json_encode([
                'environment' => 'staging',
                'base_url' => 'https://stagging.sitaradev.my.id',
                'accounts' => array_map(fn (array $account) => [
                    'email' => $account['email'], 'role' => $account['role'], 'password' => $account['password'],
                ], $credentials),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
            chmod($temporary, 0600);

            DB::transaction(function () use ($credentials): void {
                $roleRows = DB::table('technical_roles')->whereIn('code', array_column($credentials, 'role'))->lockForUpdate()->get()->keyBy('code');
                if ($roleRows->count() !== count(self::ACCOUNTS)) {
                    throw new RuntimeException('One or more existing application roles are missing.');
                }
                foreach ($credentials as $account) {
                    $actual = json_decode($roleRows[$account['role']]->permissions, true, 512, JSON_THROW_ON_ERROR);
                    if ($actual !== TechnicalAccess::defaults($account['role'])) {
                        throw new RuntimeException('Existing role permissions differ from the approved application defaults.');
                    }
                    if (DB::table('users')->where('email', $account['email'])->exists()) {
                        throw new RuntimeException('A staging test-account email already exists; no account was changed.');
                    }
                }

                foreach ($credentials as $account) {
                    $id = DB::table('users')->insertGetId([
                        'name' => $account['name'], 'email' => $account['email'], 'password' => Hash::make($account['password']),
                        'permissions' => json_encode([], JSON_THROW_ON_ERROR), 'is_active' => true,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    DB::table('technical_user_roles')->insert(['user_id' => $id, 'role_code' => $account['role']]);
                    TechnicalAccess::audit(null, 'user.created', 'user', $id, [
                        'after' => ['name' => $account['name'], 'email' => $account['email'], 'is_active' => true, 'roles' => [$account['role']]],
                        'password_changed' => true,
                    ]);
                }
            });

            if (! rename($temporary, $output)) {
                throw new RuntimeException('Accounts were created but the private credential file could not be finalized; recover the mode-0600 temporary file.');
            }
            chmod($output, 0600);
            $this->info('Staging test accounts provisioned with existing role permissions. Credentials saved privately; none were printed.');
            $this->line('Accounts: '.count($credentials));
            $this->line('Private credential file: '.$output);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            if (File::exists($temporary)) {
                File::delete($temporary);
            }
            $this->error('Staging test-account provisioning failed: '.$exception->getMessage());

            return self::FAILURE;
        }
    }

    private function resolveOutputPath(string $requested): string
    {
        $base = realpath(storage_path('app'));
        if ($base === false || $requested === '' || str_starts_with($requested, DIRECTORY_SEPARATOR)
            || str_contains('/'.str_replace('\\', '/', $requested).'/', '/../') || str_contains($requested, "\0")) {
            throw new RuntimeException('Credential output must be a safe relative path inside storage/app.');
        }
        $parent = $base.'/'.dirname($requested);
        File::ensureDirectoryExists($parent, 0700, true);
        $realParent = realpath($parent);
        if ($realParent === false || ! str_starts_with($realParent.DIRECTORY_SEPARATOR, $base.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Credential output must remain inside private storage/app.');
        }

        return $realParent.DIRECTORY_SEPARATOR.basename($requested);
    }
}
