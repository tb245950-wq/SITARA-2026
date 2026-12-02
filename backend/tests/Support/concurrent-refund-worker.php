<?php

use App\Http\Controllers\Provisional\UatSimulationController;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $paymentId = (int) ($argv[1] ?? 0);
    $actor = User::query()->findOrFail((int) ($argv[2] ?? 0));
    $request = Request::create('/api/provisional-uat/payments/'.$paymentId.'/refunds', 'POST', [
        'amount_minor' => (int) ($argv[3] ?? 0),
        'reason' => (string) ($argv[4] ?? ''),
        'idempotency_key' => (string) ($argv[5] ?? ''),
    ]);
    $request->setUserResolver(fn (): User => $actor);
    app(UatSimulationController::class)->refundPayment($request, $paymentId);
    fwrite(STDOUT, "ACCEPTED\n");
    exit(0);
} catch (Throwable) {
    fwrite(STDOUT, "REJECTED\n");
    exit(2);
}
