<?php

use App\Http\Controllers\Provisional\UatSimulationController;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $invoiceId = (int) ($argv[1] ?? 0);
    $actor = User::query()->findOrFail((int) ($argv[2] ?? 0));
    $request = Request::create('/api/provisional-uat/invoices/'.$invoiceId.'/payments', 'POST', [
        'amount_minor' => 10000,
        'method_code' => 'synthetic_transfer',
    ]);
    $request->setUserResolver(fn (): User => $actor);
    app(UatSimulationController::class)->recordPayment($request, $invoiceId);
    fwrite(STDOUT, "ACCEPTED\n");
    exit(0);
} catch (Throwable) {
    fwrite(STDOUT, "REJECTED\n");
    exit(2);
}
