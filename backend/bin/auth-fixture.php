<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// CLI-only synthetic fixture for disposable HTTP tests; never development provisioning.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || ! preg_match('/^sitara_p3_[a-f0-9]{12}$/', DB::connection()->getDatabaseName())) {
    throw new RuntimeException('Disposable Phase 3 database required');
}
$password = trim(stream_get_contents(STDIN));
if (strlen($password) < 32) {
    throw new RuntimeException('Strong synthetic password required');
}
User::create(['email' => 'http-dummy@example.invalid', 'password' => Hash::make($password)]);
echo "Synthetic fixture created; no credential output.\n";
