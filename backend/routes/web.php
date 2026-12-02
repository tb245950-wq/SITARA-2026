<?php

use App\Foundation\Admin\AdminController;
use App\Http\Controllers\OperationsReadinessController;
use App\Http\Controllers\PatientDirectoryController;
use App\Http\Controllers\PatientRegistrationConfirmationController;
use App\Http\Controllers\PatientRegistrationController;
use App\Http\Controllers\Provisional\ProvisionalOperationsController;
use App\Http\Controllers\Provisional\UatClinicalController;
use App\Http\Controllers\Provisional\UatImportController;
use App\Http\Controllers\Provisional\UatPatientController;
use App\Http\Controllers\Provisional\UatPractitionerController;
use App\Http\Controllers\Provisional\UatPublicRegistrationController;
use App\Http\Controllers\Provisional\UatRegistrationDraftController;
use App\Http\Controllers\Provisional\UatSimulationController;
use App\Http\Controllers\Provisional\UatWorkspaceController;
use App\Http\Controllers\RecoveryController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SupportController;
use App\Http\Middleware\ProvisionalUatGate;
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
    'events' => DB::table('security_audit_events')->orderByDesc('id')->limit(100)->get(['id', 'event', 'actor_id', 'entity_id', 'created_at']),
])->header('Cache-Control', 'no-store'))->middleware(['auth:sanctum', 'can:security.audit.read']);

// Readiness metadata only; operational appointment/attendance mutations await JMC decisions.
Route::get('/api/operations/readiness', OperationsReadinessController::class)
    ->middleware(['auth:sanctum', 'throttle:60,1']);

// Register synthetic UAT routes only in an explicitly enabled isolated local or
// test database. On staging/production these routes do not exist at all.
$provisionalUatConnection = (string) config('database.default');
$provisionalUatDatabase = (string) config("database.connections.{$provisionalUatConnection}.database");
if (app()->environment(['testing', 'local'])
    && config("database.connections.{$provisionalUatConnection}.driver") === 'pgsql'
    && (bool) config('provisional_operations.uat.enabled')
    && (bool) config('provisional_operations.uat.synthetic_only')
    && (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)
    && str_ends_with($provisionalUatDatabase, '_provisional')) {
    Route::prefix('api/provisional-uat/operations')->middleware([
        'auth:sanctum', ProvisionalUatGate::class, 'throttle:1200,1',
    ])->group(function (): void {
        Route::get('appointments/options', [ProvisionalOperationsController::class, 'options']);
        Route::get('appointments', [ProvisionalOperationsController::class, 'index']);
        Route::get('appointments/{appointment}/history', [ProvisionalOperationsController::class, 'history'])->whereNumber('appointment');
        Route::post('appointments', [ProvisionalOperationsController::class, 'store']);
        Route::put('appointments/{appointment}/attendance', [ProvisionalOperationsController::class, 'attendance'])->whereNumber('appointment');
        Route::post('appointments/{appointment}/reschedule', [ProvisionalOperationsController::class, 'reschedule'])->whereNumber('appointment');
        Route::post('appointments/{appointment}/cancel', [ProvisionalOperationsController::class, 'cancel'])->whereNumber('appointment');
    });
    Route::prefix('api/provisional-uat')->middleware([
        'auth:sanctum', ProvisionalUatGate::class, 'throttle:1200,1',
    ])->group(function (): void {
        Route::get('dashboard', [UatSimulationController::class, 'dashboard']);
        Route::get('profile', [UatWorkspaceController::class, 'profile']);
        Route::put('profile', [UatWorkspaceController::class, 'updateProfile']);
        Route::get('settings/scheduling', [UatWorkspaceController::class, 'settings']);
        Route::put('settings/scheduling', [UatWorkspaceController::class, 'updateSettings']);
        Route::get('notifications', [UatWorkspaceController::class, 'notifications']);
        Route::put('notifications/preferences', [UatWorkspaceController::class, 'updateNotificationPreferences']);
        Route::post('notifications/read-all', [UatWorkspaceController::class, 'markAllNotificationsRead']);
        Route::post('notifications/{historyEvent}/read', [UatWorkspaceController::class, 'markNotificationRead'])->whereNumber('historyEvent');
        Route::get('help', [UatWorkspaceController::class, 'help']);
        Route::get('clinical/templates', [UatClinicalController::class, 'templates']);
        Route::get('clinical/appointments', [UatClinicalController::class, 'appointments']);
        Route::get('clinical/documents', [UatClinicalController::class, 'documents']);
        Route::post('clinical/documents', [UatClinicalController::class, 'create']);
        Route::patch('clinical/documents/{document}', [UatClinicalController::class, 'update'])->whereNumber('document');
        Route::post('clinical/documents/{document}/restore', [UatClinicalController::class, 'restore'])->whereNumber('document');
        Route::post('clinical/documents/{document}/sign', [UatClinicalController::class, 'sign'])->whereNumber('document');
        Route::post('clinical/documents/{document}/amend', [UatClinicalController::class, 'amend'])->whereNumber('document');
        Route::get('imports', [UatImportController::class, 'index']);
        Route::get('imports/{batch}', [UatImportController::class, 'show'])->whereNumber('batch');
        Route::post('imports/dry-run', [UatImportController::class, 'dryRun']);
        Route::post('imports/{batch}/commit', [UatImportController::class, 'commit'])->whereNumber('batch');
        Route::post('imports/{batch}/rollback', [UatImportController::class, 'rollback'])->whereNumber('batch');
        Route::get('packages', [UatSimulationController::class, 'packages']);
        Route::post('packages', [UatSimulationController::class, 'createPackage']);
        Route::get('package-catalog', [UatSimulationController::class, 'packageCatalog']);
        Route::post('package-catalog', [UatSimulationController::class, 'createPackageCatalog']);
        Route::patch('package-catalog/{catalog}', [UatSimulationController::class, 'updatePackageCatalog'])->whereNumber('catalog');
        Route::patch('packages/{package}/expiry', [UatSimulationController::class, 'updatePackageExpiry'])->whereNumber('package');
        Route::post('packages/{package}/consume', [UatSimulationController::class, 'consumePackage'])->whereNumber('package');
        Route::post('package-events/{event}/reverse', [UatSimulationController::class, 'reversePackageEvent'])->whereNumber('event');
        Route::get('invoices', [UatSimulationController::class, 'invoices']);
        Route::post('invoices', [UatSimulationController::class, 'createInvoice']);
        Route::post('invoices/{invoice}/payments', [UatSimulationController::class, 'recordPayment'])->whereNumber('invoice');
        Route::post('payments/{payment}/decision', [UatSimulationController::class, 'verifyPayment'])->whereNumber('payment');
        Route::post('payments/{payment}/refunds', [UatSimulationController::class, 'refundPayment'])->whereNumber('payment');
        Route::get('payments/reconciliation', [UatSimulationController::class, 'paymentReconciliation']);
        Route::get('reminders', [UatSimulationController::class, 'reminders']);
        Route::get('reminder-templates', [UatSimulationController::class, 'reminderTemplates']);
        Route::post('reminder-templates', [UatSimulationController::class, 'createReminderTemplate']);
        Route::patch('reminder-templates/{template}', [UatSimulationController::class, 'updateReminderTemplate'])->whereNumber('template');
        Route::post('reminders', [UatSimulationController::class, 'queueReminder']);
        Route::post('reminders/{reminder}/simulate', [UatSimulationController::class, 'simulateReminder'])->whereNumber('reminder');
        Route::get('reports/operations', [UatSimulationController::class, 'report']);
        Route::get('reports/operations.csv', [UatSimulationController::class, 'export']);
        Route::get('patients/options', [UatPatientController::class, 'options']);
        Route::get('practitioners', [UatPractitionerController::class, 'index']);
        Route::post('practitioners', [UatPractitionerController::class, 'create']);
        Route::patch('practitioners/{practitioner}', [UatPractitionerController::class, 'update'])->whereNumber('practitioner');
        Route::patch('practitioners/{practitioner}/account', [UatPractitionerController::class, 'updateAccount'])->whereNumber('practitioner');
        Route::post('practitioners/{practitioner}/credential-reset', [UatPractitionerController::class, 'resetCredential'])->whereNumber('practitioner');
        Route::put('practitioners/{practitioner}/qualification', [UatPractitionerController::class, 'qualification'])->whereNumber('practitioner');
        Route::get('patients', [UatPatientController::class, 'index']);
        Route::get('patients/{patient}', [UatPatientController::class, 'show'])->whereNumber('patient');
        Route::put('patients/{patient}/contacts', [UatPatientController::class, 'updateContacts'])->whereNumber('patient');
        Route::post('registrations/{registration}/confirm', [UatPatientController::class, 'confirmRegistration'])->whereNumber('registration');
        Route::post('registrations/{registration}/associate', [UatPatientController::class, 'associateRegistration'])->whereNumber('registration');
        Route::post('patients/{patient}/enrollments', [UatPatientController::class, 'enroll'])->whereNumber('patient');
        Route::post('patients/{patient}/enrollments/{enrollment}/close', [UatPatientController::class, 'closeEnrollment'])
            ->whereNumber('patient')->whereNumber('enrollment');
        Route::post('patients/{patient}/assignments', [UatPatientController::class, 'assign'])->whereNumber('patient');
        Route::post('patients/{patient}/reminder-consent', [UatPatientController::class, 'reminderConsent'])->whereNumber('patient');
        Route::post('assignments/{assignment}/revoke', [UatPatientController::class, 'revoke'])->whereNumber('assignment');
    });
    Route::post('api/provisional-uat/public-registrations', [UatPublicRegistrationController::class, 'store'])
        ->middleware(['web', ProvisionalUatGate::class, 'throttle:8,1']);
    Route::post('api/provisional-uat/public-registration-drafts', [UatRegistrationDraftController::class, 'store'])
        ->middleware(['web', ProvisionalUatGate::class, 'throttle:30,1']);
    Route::get('api/provisional-uat/public-registration-drafts', [UatRegistrationDraftController::class, 'show'])
        ->middleware(['web', ProvisionalUatGate::class, 'throttle:30,1']);
    Route::put('api/provisional-uat/public-registration-drafts', [UatRegistrationDraftController::class, 'update'])
        ->middleware(['web', ProvisionalUatGate::class, 'throttle:30,1']);
    Route::delete('api/provisional-uat/public-registration-drafts', [UatRegistrationDraftController::class, 'destroy'])
        ->middleware(['web', ProvisionalUatGate::class, 'throttle:30,1']);
}

$localSyntheticUatEnabled = app()->environment(['testing', 'local'])
    && config("database.connections.{$provisionalUatConnection}.driver") === 'pgsql'
    && (bool) config('provisional_operations.uat.enabled')
    && (bool) config('provisional_operations.uat.synthetic_only')
    && (bool) env('SITARA_PROVISIONAL_DOMAIN_SCHEMA', false)
    && str_ends_with($provisionalUatDatabase, '_provisional');
$adminUatThrottle = $localSyntheticUatEnabled ? 'throttle:1200,1' : 'throttle:60,1';

// TASK 006: session + CSRF protected, technical foundation only.
Route::prefix('api/admin')->middleware(['auth:sanctum', $adminUatThrottle])->group(function () {
    $controller = AdminController::class;
    Route::get('access', [$controller, 'access']);
    Route::get('dashboard', [$controller, 'dashboard']);
    Route::get('roles', [$controller, 'roles']);
    Route::put('roles/{code}', [$controller, 'updateRole']);
    Route::get('users', [$controller, 'users']);
    Route::post('users', [$controller, 'saveUser']);
    Route::put('users/{id}', [$controller, 'saveUser'])->where('id', '[1-9][0-9]*');
    Route::get('services', [$controller, 'services']);
    Route::post('services', [$controller, 'saveService']);
    Route::put('services/{id}', [$controller, 'saveService'])->where('id', '[1-9][0-9]*');
});

Route::post('/api/admin/patient-registrations/{registration}/confirm', PatientRegistrationConfirmationController::class)
    ->whereNumber('registration')->middleware(['auth:sanctum', 'throttle:30,1']);

Route::prefix('api/admin/patients')->middleware(['auth:sanctum', $adminUatThrottle])->group(function () {
    Route::get('/', [PatientDirectoryController::class, 'index']);
    Route::get('{patient}/report', [PatientDirectoryController::class, 'report'])->whereNumber('patient');
});

Route::prefix('api/admin/patient-registrations')->middleware(['auth:sanctum', $adminUatThrottle])->group(function () {
    Route::get('analytics', [PatientRegistrationController::class, 'analytics']);
    Route::get('forms', [PatientRegistrationController::class, 'forms']);
    Route::get('/', [PatientRegistrationController::class, 'index']);
    Route::post('/', [PatientRegistrationController::class, 'store']);
    Route::get('{registration}', [PatientRegistrationController::class, 'show'])->whereNumber('registration');
    Route::patch('{registration}', [PatientRegistrationController::class, 'update'])->whereNumber('registration');
});
