<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Security\Audit;
use App\Security\LocalDemo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

final class ReplaceDemoAccounts extends Command
{
    protected $signature = 'demo:replace-accounts';

    protected $description = 'Replace only the three legacy local demo logins using credentials supplied through stdin';

    public function handle(): int
    {
        if (! LocalDemo::enabled()) {
            $this->error('Refused: explicitly enabled local Compose demo required.');

            return self::FAILURE;
        }
        $credentials = json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR);
        $mapping = [
            'admin.demo@example.invalid' => 'admin@jmc.id',
            'terapis.demo@example.invalid' => 'terapis@jmc.id',
            'psikolog.demo@example.invalid' => 'psikolog@jmc.id',
        ];
        if (! is_array($credentials) || array_keys($credentials) !== array_values($mapping)
            || collect($credentials)->contains(fn ($password) => ! is_string($password) || strlen($password) < 10 || strlen($password) > 128)
            || array_keys(config('local_demo.accounts')) !== array_values($mapping)) {
            $this->error('Refused: supply exactly three reviewed replacement credentials and matching account configuration.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($credentials, $mapping) {
            $users = User::whereIn('email', array_keys($mapping))->lockForUpdate()->get()->keyBy('email');
            if ($users->count() !== count($mapping) || User::whereIn('email', array_values($mapping))->exists()) {
                throw new \RuntimeException('Refused: expected three legacy accounts and no replacement-account conflicts.');
            }
            foreach ($mapping as $old => $email) {
                $user = $users[$old];
                Password::broker('local_staff')->deleteToken($user);
                Cache::store('local_staff')->forget('demo-mail:'.hash('sha256', $old));
                Cache::store('local_staff')->forget('support-presence:'.$user->id);
                $user->email = $email;
                $user->password = $credentials[$email];
                // Replacing demo credentials must not create clinical permissions.
                $user->permissions = [];
                $user->save();
                Audit::record('demo_account_replaced', $user->id);
            }
        });
        $this->info('Replaced three local demo logins; old emails/passwords no longer authenticate. No credentials printed.');

        return self::SUCCESS;
    }
}
