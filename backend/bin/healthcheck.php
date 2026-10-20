<?php

use App\Foundation\HealthCheck;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
exit($app->make(HealthCheck::class)->run()->healthy() ? 0 : 1);
