<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $guardianId = (int) ($argv[1] ?? 0);
    DB::beginTransaction();
    $guardian = DB::table('uat_patient_guardians')->where('id', $guardianId)->lockForUpdate()->first();
    if (! $guardian) {
        throw new RuntimeException('Synthetic guardian was not found.');
    }
    DB::table('uat_patient_guardians')->where('id', $guardianId)->update([
        'reminder_consent' => 'synthetic_opt_out', 'reminder_consent_updated_at' => now(), 'updated_at' => now(),
    ]);
    fwrite(STDOUT, "LOCKED\n");
    fflush(STDOUT);
    usleep(800_000);
    DB::commit();
    fwrite(STDOUT, "COMMITTED\n");
    exit(0);
} catch (Throwable $exception) {
    if (DB::transactionLevel() > 0) {
        DB::rollBack();
    }
    fwrite(STDERR, $exception->getMessage()."\n");
    exit(1);
}
