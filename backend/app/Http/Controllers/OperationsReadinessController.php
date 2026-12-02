<?php

namespace App\Http\Controllers;

use App\Foundation\Admin\TechnicalAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OperationsReadinessController extends Controller
{
    /**
     * Exposes only implementation readiness, never patient or clinical data.
     * A recognized workspace role is sufficient for this low-sensitivity status
     * resource; it grants no access to operational records or mutations.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->is_active, 401);

        $roles = TechnicalAccess::roles($user);
        $workspaceRole = collect(['admin_klinik', 'terapis', 'psikolog'])
            ->first(fn (string $role): bool => in_array($role, $roles, true));
        abort_unless($workspaceRole, 403);

        if ($workspaceRole === 'admin_klinik') {
            abort_unless(TechnicalAccess::allows($user, 'patients.read'), 403);
        }

        $modules = [
            [
                'key' => 'appointments_attendance',
                'status' => 'blocked',
                'available' => false,
                'blockers' => ['APPOINTMENT_LIFECYCLE_PENDING', 'SCHEDULING_RULES_PENDING', 'ATTENDANCE_POLICY_PENDING', 'PRACTITIONER_ASSIGNMENT_PENDING'],
            ],
            [
                'key' => 'patient_service_assignment',
                'status' => 'blocked',
                'available' => false,
                'blockers' => ['PATIENT_SERVICE_ELIGIBILITY_PENDING', 'PATIENT_IDENTITY_GATE_CLOSED'],
            ],
            [
                'key' => 'practitioner_assignment',
                'status' => 'blocked',
                'available' => false,
                'blockers' => ['PRACTITIONER_IDENTITY_PENDING', 'ASSIGNMENT_AUTHORIZATION_PENDING'],
            ],
            [
                'key' => 'administrative_session_history',
                'status' => 'blocked',
                'available' => false,
                'blockers' => ['SESSION_EVENT_ALLOWLIST_PENDING', 'AUDIT_RETENTION_POLICY_PENDING'],
            ],
            [
                'key' => 'clinical_documents',
                'status' => 'blocked',
                'available' => false,
                'blockers' => ['CLINICAL_CONSENT_POLICY_PENDING', 'CLINICAL_RBAC_PENDING', 'CLINICAL_LIFECYCLE_PENDING', 'CLINICAL_TEMPLATE_APPROVAL_PENDING'],
            ],
        ];

        return response()->json([
            'data' => [
                'workspace_role' => $workspaceRole,
                'timezone' => 'Asia/Jakarta',
                'modules' => $modules,
                'mutations_enabled' => false,
                'patient_data_included' => false,
            ],
        ])->header('Cache-Control', 'no-store');
    }
}
