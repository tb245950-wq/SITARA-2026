<?php

use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('api/auth')->group(function () {
    Route::post('/login', [SessionController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', [SessionController::class, 'current']);
        Route::post('/logout', [SessionController::class, 'logout']);
    });
});
Route::get('/api/security/audit', fn () => response()->json([
    'events' => DB::table('security_audit_events')->orderByDesc('id')->limit(100)->get(['id', 'event', 'actor_id', 'created_at']),
])->header('Cache-Control', 'no-store'))->middleware(['auth:sanctum', 'can:security.audit.read']);
