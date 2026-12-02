<?php

use App\Http\Controllers\Provisional\UatSimulationController;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $packageId = (int) ($argv[1] ?? 0);
    $appointmentId = (int) ($argv[2] ?? 0);
    $actor = User::query()->findOrFail((int) ($argv[3] ?? 0));
    $request = Request::create('/api/provisional-uat/packages/'.$packageId.'/consume', 'POST', [
        'appointment_id' => $appointmentId,
        'reason' => 'Synthetic concurrent package consumption race',
    ]);
    $request->setUserResolver(fn (): User => $actor);
    app(UatSimulationController::class)->consumePackage($request, $packageId);
    fwrite(STDOUT, "ACCEPTED\n");
    exit(0);
} catch (Throwable) {
    fwrite(STDOUT, "REJECTED\n");
    exit(2);
}
