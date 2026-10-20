<?php

namespace App\Console\Commands;

use App\Security\Audit;
use App\Security\LocalDemo;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

final class ReadDemoMail extends Command
{
    protected $signature = 'demo:read-mail {email}';

    protected $description = 'Read a simulated reset email via local CLI only; redirect output to a private file';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        if (! LocalDemo::enabled() || ! array_key_exists($email, config('local_demo.accounts'))) {
            $this->error('Refused: local synthetic inbox only.');

            return self::FAILURE;
        }
        $mail = Cache::store('local_staff')->get('demo-mail:'.hash('sha256', $email));
        if (! $mail) {
            $this->error('No unexpired simulated email.');

            return self::FAILURE;
        }
        Audit::record('demo_mail_read');
        $this->output->write(Crypt::decryptString($mail));

        return self::SUCCESS;
    }
}
