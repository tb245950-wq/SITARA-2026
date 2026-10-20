<?php

namespace App\Http\Controllers;

use App\Foundation\HealthCheck;
use Illuminate\Http\JsonResponse;

final class HealthController extends Controller
{
    public function __invoke(HealthCheck $health): JsonResponse
    {
        $report = $health->run();

        return response()->json($report->toArray(), $report->statusCode())
            ->header('Cache-Control', 'no-store');
    }
}
