<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Security\Audit;
use App\Security\LocalDemo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class CreateDemoAccounts extends Command
{
    protected $signature = 'demo:create-accounts';

    protected $description = 'Create only three local synthetic identities; never overwrite an existing account';

    public function handle(): int
    {
        if (! LocalDemo::enabled() || DB::connection()->getDatabaseName() !== config('database.connections.pgsql.database')) {
            $this->error('Refused: explicitly enabled local Compose demo required.');

            return self::FAILURE;
        }
        // Credentials supplied privately by the local setup script, never command arguments.
        $credentials = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
        $emails = array_keys(config('local_demo.accounts'));
        if (array_keys($credentials) !== $emails || collect($credentials)->contains(fn ($password) => ! is_string($password) || strlen($password) < 32)) {
            $this->error('Refused: exactly three strong synthetic credentials required.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($credentials, $emails) {
            if (User::whereIn('email', $emails)->exists()) {
                throw new \RuntimeException('Demo account already exists; no password overwritten.');
            }
            foreach ($credentials as $email => $password) {
                $user = User::create(['email' => $email, 'password' => $password]);
                Audit::record('demo_account_created', $user->id);
            }
        });
        $this->info('Created three local synthetic accounts with empty permissions; no credential output.');

        return self::SUCCESS;
    }
}
