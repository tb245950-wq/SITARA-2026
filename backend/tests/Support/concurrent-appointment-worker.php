<?php

use App\Operations\AppointmentScheduler;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $slot = json_decode($argv[1] ?? '{}', true, flags: JSON_THROW_ON_ERROR);
    app(AppointmentScheduler::class)->schedule($slot, (int) ($argv[2] ?? 0));
    fwrite(STDOUT, "BOOKED\n");
    exit(0);
} catch (Throwable) {
    fwrite(STDOUT, "REJECTED\n");
    exit(2);
}
