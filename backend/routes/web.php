<?php

use App\Http\Controllers\RecoveryController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SupportController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::prefix('api/auth')->group(function () {
    Route::post('/login', [SessionController::class, 'login']);
    Route::post('/forgot-password', [RecoveryController::class, 'forgot']);
    Route::post('/reset-password', [RecoveryController::class, 'reset']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', [SessionController::class, 'current']);
        Route::post('/logout', [SessionController::class, 'logout']);
    });
});
Route::prefix('api/support')->group(function () {
    Route::get('/status', [SupportController::class, 'status']);
    Route::get('/conversation', [SupportController::class, 'conversation']);
    Route::post('/messages', [SupportController::class, 'send']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/presence', [SupportController::class, 'presence']);
        Route::get('/inbox', [SupportController::class, 'inbox']);
        Route::post('/inbox/{id}/reply', [SupportController::class, 'reply'])->where('id', '[a-zA-Z0-9]{40}');
    });
});
Route::get('/api/security/audit', fn () => response()->json([
    'events' => DB::table('security_audit_events')->orderByDesc('id')->limit(100)->get(['id', 'event', 'actor_id', 'created_at']),
])->header('Cache-Control', 'no-store'))->middleware(['auth:sanctum', 'can:security.audit.read']);
