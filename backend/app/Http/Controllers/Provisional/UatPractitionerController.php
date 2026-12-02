<?php

namespace App\Http\Controllers\Provisional;

use App\Foundation\Admin\TechnicalAccess;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class UatPractitionerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        $query = DB::table('practitioner_profiles as p')->join('users as u', 'u.id', '=', 'p.user_id')
            ->where('p.credential_reference', 'SYNTHETIC-UAT-ONLY')
            ->select('p.id', 'p.user_id', 'p.display_name', 'p.profession_code', 'p.verification_status',
                'p.operational_enabled', 'u.email', 'u.is_active as account_active')->orderBy('p.display_name');
        if ($search = trim((string) $request->query('q', ''))) {
            $query->where(fn ($builder) => $builder->where('p.display_name', 'ilike', '%'.$search.'%')
                ->orWhere('u.email', 'ilike', '%'.$search.'%'));
        }
        $practitioners = $query->paginate(min(max((int) $request->query('per_page', 20), 1), 100));
        $ids = collect($practitioners->items())->pluck('id');
        $qualifications = DB::table('uat_practitioner_services as q')->join('service_catalog as s', 's.id', '=', 'q.service_id')
            ->whereIn('q.practitioner_profile_id', $ids)->where('q.evidence_reference', 'SYNTHETIC-UAT-ONLY')
            ->where('s.code', 'like', 'SYN-UAT-%')->orderBy('s.name')
            ->get(['q.id', 'q.practitioner_profile_id', 'q.service_id', 'q.qualification_label', 'q.evidence_reference', 'q.status', 'q.effective_from', 'q.effective_to', 's.code as service_code', 's.name as service_name'])
            ->groupBy('practitioner_profile_id');

        return response()->json(['data' => $practitioners->through(function ($practitioner) use ($qualifications): array {
            return [...(array) $practitioner, 'operational_enabled' => (bool) $practitioner->operational_enabled,
                'account_active' => (bool) $practitioner->account_active,
                'qualifications' => $qualifications->get($practitioner->id, collect())->values()];
        }), 'synthetic_only' => true])->header('Cache-Control', 'no-store');
    }

    public function create(Request $request): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        $data = $request->validate([
            'display_name' => ['required', 'string', 'min:2', 'max:160'],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique('users', 'email')],
            'profession_code' => ['required', 'in:OT,ST,BT,PT,PSY,terapis,psikolog'],
            'password' => ['required', 'confirmed', 'string', 'max:128', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);
        $email = strtolower(trim($data['email']));
        abort_if(User::query()->whereRaw('LOWER(email) = ?', [$email])->exists(), 422,
            'A synthetic UAT account already uses this email address.');
        $profile = DB::transaction(function () use ($request, $data, $email): object {
            $isPsychologist = in_array($data['profession_code'], ['PSY', 'psikolog'], true);
            $role = $isPsychologist ? 'psikolog' : 'terapis';
            abort_unless(DB::table('technical_roles')->where('code', $role)->exists(), 500);
            $user = new User;
            $user->forceFill(['name' => trim($data['display_name']), 'email' => $email, 'password' => $data['password'],
                'permissions' => [], 'is_active' => true]);
            $user->save();
            DB::table('technical_user_roles')->insert(['user_id' => $user->id, 'role_code' => $role]);
            $profileId = DB::table('practitioner_profiles')->insertGetId([
                'user_id' => $user->id, 'display_name' => trim($data['display_name']), 'profession_code' => $data['profession_code'],
                'credential_reference' => 'SYNTHETIC-UAT-ONLY', 'verification_status' => 'unverified',
                'operational_enabled' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->auditUat($request, 'uat.practitioner.account_created', 'practitioner', (int) $profileId, [
                'user_id' => $user->id, 'role' => $role, 'profession_code' => $data['profession_code'], 'synthetic_only' => true,
            ]);

            return DB::table('practitioner_profiles as p')->join('users as u', 'u.id', '=', 'p.user_id')
                ->where('p.id', $profileId)->first(['p.id', 'p.user_id', 'p.display_name', 'p.profession_code',
                    'p.verification_status', 'p.operational_enabled', 'u.email', 'u.is_active as account_active']);
        });

        return response()->json(['data' => [...(array) $profile, 'operational_enabled' => false,
            'account_active' => true, 'qualifications' => [], 'synthetic_only' => true]], 201)->header('Cache-Control', 'no-store');
    }

    public function updateAccount(Request $request, int $practitioner): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        $data = $request->validate(['active' => ['required', 'boolean']]);
        DB::transaction(function () use ($request, $practitioner, $data): void {
            $profile = DB::table('practitioner_profiles')->where('id', $practitioner)
                ->where('credential_reference', 'SYNTHETIC-UAT-ONLY')->lockForUpdate()->first();
            abort_unless($profile, 404);
            DB::table('users')->where('id', $profile->user_id)->update(['is_active' => $data['active'], 'updated_at' => now()]);
            if (! $data['active']) {
                DB::table('practitioner_profiles')->where('id', $practitioner)->update(['operational_enabled' => false, 'updated_at' => now()]);
            }
            $this->auditUat($request, 'uat.practitioner.account_status_changed', 'practitioner', $practitioner,
                ['user_id' => $profile->user_id, 'active' => $data['active']]);
        });

        return response()->json(['data' => ['id' => $practitioner, 'account_active' => $data['active'],
            'operational_enabled' => (bool) DB::table('practitioner_profiles')->where('id', $practitioner)->value('operational_enabled'),
            'synthetic_only' => true]]);
    }

    public function resetCredential(Request $request, int $practitioner): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        $data = $request->validate([
            'password' => ['required', 'confirmed', 'string', 'max:128', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
        ]);
        DB::transaction(function () use ($request, $practitioner, $data): void {
            $profile = DB::table('practitioner_profiles')->where('id', $practitioner)
                ->where('credential_reference', 'SYNTHETIC-UAT-ONLY')->lockForUpdate()->first();
            abort_unless($profile, 404);
            $user = User::findOrFail($profile->user_id);
            // Suspend the account so any existing session is rejected by ActiveInternalAccount;
            // an administrator must deliberately reactivate it after the credential reset.
            $user->forceFill(['password' => $data['password'], 'is_active' => false])->save();
            DB::table('practitioner_profiles')->where('id', $practitioner)->update([
                'operational_enabled' => false, 'updated_at' => now(),
            ]);
            $this->auditUat($request, 'uat.practitioner.credential_reset', 'practitioner', $practitioner,
                ['user_id' => $user->id, 'credential_reset' => true, 'account_suspended_until_reactivated' => true,
                    'operational_access_disabled' => true]);
        });

        return response()->json(['data' => ['id' => $practitioner, 'credential_reset' => true,
            'account_active' => false, 'reactivation_required' => true, 'synthetic_only' => true]])
            ->header('Cache-Control', 'no-store');
    }

    public function update(Request $request, int $practitioner): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        $profile = DB::table('practitioner_profiles')->where('id', $practitioner)
            ->where('credential_reference', 'SYNTHETIC-UAT-ONLY')->first();
        abort_unless($profile, 404);
        $data = $request->validate([
            'display_name' => ['sometimes', 'required', 'string', 'min:2', 'max:160'],
            'profession_code' => ['sometimes', 'required', 'in:OT,ST,BT,PT,PSY,terapis,psikolog'],
            'verification_status' => ['sometimes', 'required', 'in:unverified,verified'],
            'operational_enabled' => ['sometimes', 'required', 'boolean'],
        ]);
        abort_if($data === [], 422, 'At least one profile field is required.');
        if (filter_var($data['operational_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $nextVerificationStatus = $data['verification_status'] ?? $profile->verification_status;
            abort_unless($nextVerificationStatus === 'verified'
                && (bool) DB::table('users')->where('id', $profile->user_id)->value('is_active'), 422,
                'Only an active account with synthetic verification can be enabled for operations.');
        }
        if (array_key_exists('verification_status', $data)) {
            $data['verified_at'] = $data['verification_status'] === 'verified' ? now() : null;
            $data['verified_by'] = $data['verification_status'] === 'verified' ? $request->user()->id : null;
            if ($data['verification_status'] === 'unverified') {
                $data['operational_enabled'] = false;
            }
        }
        DB::transaction(function () use ($request, $practitioner, $data): void {
            DB::table('practitioner_profiles')->where('id', $practitioner)->update([...$data, 'updated_at' => now()]);
            $this->auditUat($request, 'uat.practitioner.updated', 'practitioner', $practitioner, [
                'fields_changed' => array_keys($data), 'operational_enabled' => (bool) DB::table('practitioner_profiles')->where('id', $practitioner)->value('operational_enabled'),
            ]);
        });

        return response()->json(['data' => DB::table('practitioner_profiles')->where('id', $practitioner)
            ->first(['id', 'display_name', 'profession_code', 'verification_status', 'operational_enabled']), 'synthetic_only' => true]);
    }

    public function qualification(Request $request, int $practitioner): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403);
        $profile = DB::table('practitioner_profiles')->where('id', $practitioner)
            ->where('credential_reference', 'SYNTHETIC-UAT-ONLY')->first();
        abort_unless($profile, 404);
        $data = $request->validate([
            'service_id' => ['required', 'integer', 'exists:service_catalog,id'],
            'qualification_label' => ['required', 'string', 'min:2', 'max:120'],
            'status' => ['required', 'in:active,inactive'],
            'effective_from' => ['required', 'date_format:Y-m-d'],
            'effective_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:effective_from'],
        ]);
        abort_unless(DB::table('service_catalog')->where('id', $data['service_id'])->where('code', 'like', 'SYN-UAT-%')->exists(), 422,
            'Only synthetic UAT services can be attached to a synthetic practitioner.');
        DB::transaction(function () use ($request, $practitioner, $data): void {
            $existing = DB::table('uat_practitioner_services')->where('practitioner_profile_id', $practitioner)
                ->where('service_id', $data['service_id'])->first();
            if ($data['status'] === 'inactive') {
                abort_unless($existing, 404);
                $qualificationId = (int) $existing->id;
                DB::table('uat_practitioner_services')->where('id', $qualificationId)->update([
                    'qualification_label' => trim($data['qualification_label']), 'status' => 'inactive',
                    'effective_from' => $data['effective_from'], 'effective_to' => $data['effective_to'] ?? null, 'updated_at' => now(),
                ]);
            } else {
                DB::table('uat_practitioner_services')->updateOrInsert(
                    ['practitioner_profile_id' => $practitioner, 'service_id' => $data['service_id']],
                    ['qualification_label' => trim($data['qualification_label']), 'evidence_reference' => 'SYNTHETIC-UAT-ONLY',
                        'status' => 'active', 'effective_from' => $data['effective_from'], 'effective_to' => $data['effective_to'] ?? null,
                        'recorded_by' => $request->user()->id, 'updated_at' => now(), 'created_at' => $existing?->created_at ?? now()]
                );
                $qualificationId = (int) DB::table('uat_practitioner_services')->where('practitioner_profile_id', $practitioner)
                    ->where('service_id', $data['service_id'])->value('id');
            }
            $this->auditUat($request, 'uat.qualification.updated', 'uat_qualification', $qualificationId, [
                'practitioner_profile_id' => $practitioner, 'service_id' => $data['service_id'],
                'qualification_label' => trim($data['qualification_label']), 'status' => $data['status'],
                'effective_from' => $data['effective_from'], 'effective_to' => $data['effective_to'] ?? null,
                'evidence_reference' => 'SYNTHETIC-UAT-ONLY',
            ]);
        });

        return response()->json(['data' => DB::table('uat_practitioner_services')->where('practitioner_profile_id', $practitioner)
            ->where('service_id', $data['service_id'])->first(), 'synthetic_only' => true]);
    }

    private function isAdmin(?User $user): bool
    {
        return $user && $user->is_active && in_array('admin_klinik', TechnicalAccess::roles($user), true)
            && TechnicalAccess::allows($user, 'patients.read');
    }

    private function auditUat(Request $request, string $action, string $entity, int $id, array $changes): void
    {
        DB::table('administrative_audit_events')->insert([
            'actor_id' => $request->user()->id, 'action' => $action, 'entity' => $entity,
            'entity_id' => $id, 'changes' => json_encode($changes, JSON_THROW_ON_ERROR), 'created_at' => now(),
        ]);
    }
}
