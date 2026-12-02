<?php

namespace App\Foundation\Admin;

use App\Foundation\HealthCheck;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class AdminController extends Controller
{
    private function authorizeTechnical(Request $request, string $permission): void
    {
        abort_unless(TechnicalAccess::allows($request->user(), $permission), 403);
    }

    private function validated(Request $request, array $rules): array
    {
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            abort(response()->json(['error' => ['status' => 422, 'message' => 'Validation failed'], 'errors' => $validator->errors()], 422));
        }

        return $validator->validated();
    }

    public function access(Request $request)
    {
        return response()->json(['roles' => TechnicalAccess::roles($request->user()),
            'permissions' => TechnicalAccess::permissions($request->user())])->header('Cache-Control', 'no-store');
    }

    public function roles(Request $request)
    {
        $this->authorizeTechnical($request, 'users.read');

        return response()->json(['roles' => DB::table('technical_roles')->get()->map(fn ($r) => [
            'code' => $r->code, 'label' => $r->label, 'permissions' => json_decode($r->permissions),
        ]), 'permissions' => TechnicalAccess::PERMISSIONS, 'provisional' => true])->header('Cache-Control', 'no-store');
    }

    public function updateRole(Request $request, string $code)
    {
        $this->authorizeTechnical($request, 'roles.manage');
        // Only a System Administrator may alter technical permission mappings.
        abort_unless(in_array('system-administrator', TechnicalAccess::roles($request->user()), true), 403);
        abort_if($code === 'system-administrator', 403);
        $data = $this->validated($request, ['permissions' => ['present', 'array'], 'permissions.*' => ['string', 'distinct', Rule::in(array_diff(TechnicalAccess::PERMISSIONS, ['roles.manage']))]]);
        DB::transaction(function () use ($request, $code, $data) {
            DB::table('technical_roles')->where('code', 'system-administrator')->lockForUpdate()->first();
            $this->authorizeTechnical($request, 'roles.manage');
            $role = DB::table('technical_roles')->where('code', $code)->first();
            abort_unless($role, 404);
            DB::table('technical_roles')->where('code', $code)->update(['permissions' => json_encode($data['permissions'])]);
            TechnicalAccess::audit($request->user()->id, 'role.updated', 'role', 0, ['code' => $code, 'before' => json_decode($role->permissions), 'after' => $data['permissions']]);
        });

        return response()->noContent();
    }

    public function users(Request $request)
    {
        $this->authorizeTechnical($request, 'users.read');
        $filters = $this->validated($request, ['search' => ['sometimes', 'nullable', 'string', 'max:150'], 'active' => ['sometimes', Rule::in(['0', '1'])],
            'role' => ['sometimes', Rule::in(array_keys(TechnicalAccess::ROLES))], 'page' => ['sometimes', 'integer', 'min:1'], 'per_page' => ['sometimes', 'integer', 'min:1', 'max:100']]);
        $query = User::query();
        if ($search = ($filters['search'] ?? '')) {
            $query->where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', ['%'.strtolower($search).'%'])->orWhereRaw('LOWER(email) LIKE ?', ['%'.strtolower($search).'%']));
        }
        if (isset($filters['active'])) {
            $query->where('is_active', $filters['active'] === '1');
        }
        if (isset($filters['role'])) {
            $query->whereIn('id', DB::table('technical_user_roles')->select('user_id')->where('role_code', $filters['role']));
        }
        $page = $query->orderBy('id')->paginate($filters['per_page'] ?? 15);
        $page->setCollection($page->getCollection()->map(fn ($u) => $this->userData($u)));

        return response()->json($page)->header('Cache-Control', 'no-store');
    }

    private function userData(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'is_active' => (bool) $user->is_active, 'roles' => TechnicalAccess::roles($user)];
    }

    public function saveUser(Request $request, ?int $id = null)
    {
        $this->authorizeTechnical($request, 'users.write');
        $data = $this->validated($request, [
            'name' => ['required', 'string', 'max:150'], 'email' => ['required', 'string', 'email', 'max:254'],
            'password' => [$id ? 'sometimes' : 'required', 'string', 'max:128', Password::min(12)->letters()->mixedCase()->numbers()->symbols()],
            'is_active' => ['required', 'boolean'], 'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['required', 'string', 'distinct', Rule::in(array_keys(TechnicalAccess::ROLES))],
            'permissions' => ['prohibited'],
        ]);
        $data['email'] = strtolower(trim($data['email']));
        $user = DB::transaction(function () use ($request, $id, $data) {
            // Serialize account/role administration to preserve the last active system administrator.
            DB::table('technical_roles')->where('code', 'system-administrator')->lockForUpdate()->first();
            $this->authorizeTechnical($request, 'users.write');
            $user = $id ? User::findOrFail($id) : new User;
            $before = $id ? $this->userData($user) : null;
            $system = in_array('system-administrator', TechnicalAccess::roles($request->user()), true);
            $oldRoles = $before['roles'] ?? [];
            $rolesChanged = array_diff($oldRoles, $data['roles']) || array_diff($data['roles'], $oldRoles);
            if (! $system) {
                // Admin may create ordinary staff; assigning any administrative capability needs System Administrator.
                abort_if(in_array('system-administrator', $oldRoles, true) || ($user->permissions ?? []) !== [], 403);
                // Only System Administrator may manage another administrative account, including inactive ones.
                if ($id !== $request->user()->id) {
                    foreach (DB::table('technical_roles')->whereIn('code', $oldRoles)->pluck('permissions') as $permissions) {
                        abort_if(json_decode($permissions, true) !== [], 403);
                    }
                }
                if ($rolesChanged) {
                    foreach ($data['roles'] as $role) {
                        $permissions = json_decode(DB::table('technical_roles')->where('code', $role)->value('permissions'), true);
                        abort_if($permissions !== [], 403);
                    }
                }
            }
            abort_if($id === $request->user()->id && ! $data['is_active'], 422);
            if (in_array('system-administrator', $oldRoles, true) && (! $data['is_active'] || ! in_array('system-administrator', $data['roles'], true))) {
                $others = DB::table('technical_user_roles')->join('users', 'users.id', '=', 'user_id')
                    ->where('role_code', 'system-administrator')->where('users.is_active', true)->where('users.id', '!=', $id)->count();
                abort_unless($others > 0, 422);
            }
            abort_if(User::where('email', $data['email'])->when($id, fn ($q) => $q->where('id', '!=', $id))->exists(), 422);
            $user->forceFill(['name' => $data['name'], 'email' => $data['email'], 'is_active' => $data['is_active']]);
            if (isset($data['password'])) {
                $user->password = Hash::make($data['password']);
            }
            $user->save();
            DB::table('technical_user_roles')->where('user_id', $user->id)->delete();
            foreach ($data['roles'] as $role) {
                DB::table('technical_user_roles')->insert(['user_id' => $user->id, 'role_code' => $role]);
            }
            TechnicalAccess::audit($request->user()->id, $id ? 'user.updated' : 'user.created', 'user', $user->id,
                ['before' => $before, 'after' => $this->userData($user), 'password_changed' => isset($data['password'])]);

            return $this->userData($user);
        });

        return response()->json(['user' => $user], $id ? 200 : 201)->header('Cache-Control', 'no-store');
    }

    public function services(Request $request)
    {
        $this->authorizeTechnical($request, 'services.read');
        $filters = $this->validated($request, ['page' => ['sometimes', 'integer', 'min:1'], 'search' => ['sometimes', 'nullable', 'string', 'max:150']]);
        $query = DB::table('service_catalog');
        if ($search = ($filters['search'] ?? '')) {
            $query->where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', ['%'.strtolower($search).'%'])->orWhereRaw('LOWER(code) LIKE ?', ['%'.strtolower($search).'%']));
        }

        return response()->json($query->orderBy('id')->paginate(15))->header('Cache-Control', 'no-store');
    }

    public function saveService(Request $request, ?int $id = null)
    {
        $this->authorizeTechnical($request, 'services.write');
        $data = $this->validated($request, ['code' => ['required', 'string', 'max:40', 'regex:/^[A-Z][A-Z0-9_-]*$/', Rule::unique('service_catalog', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:150'], 'description' => ['nullable', 'string', 'max:5000'], 'is_active' => ['required', 'boolean']]);
        $service = DB::transaction(function () use ($request, $id, $data) {
            $before = $id ? DB::table('service_catalog')->where('id', $id)->lockForUpdate()->first() : null;
            if ($id) {
                abort_unless($before, 404);
            }
            if ($id) {
                DB::table('service_catalog')->where('id', $id)->update($data + ['updated_at' => now()]);
            } else {
                $id = DB::table('service_catalog')->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
            }
            TechnicalAccess::audit($request->user()->id, $before ? 'service.updated' : 'service.created', 'service', $id, ['before' => $before, 'after' => $data]);

            return DB::table('service_catalog')->where('id', $id)->first();
        });

        return response()->json(['service' => $service], $id ? 200 : 201);
    }

    public function dashboard(Request $request, HealthCheck $health)
    {
        $this->authorizeTechnical($request, 'dashboard.read');

        return response()->json([
            'active_internal_users' => User::where('is_active', true)->count(),
            'staff_by_role' => DB::table('technical_roles as r')->leftJoin('technical_user_roles as ur', 'ur.role_code', '=', 'r.code')
                ->leftJoin('users as u', fn ($join) => $join->on('u.id', '=', 'ur.user_id')->where('u.is_active', true))
                ->groupBy('r.code', 'r.label')->select('r.code', 'r.label')->selectRaw('COUNT(u.id) as count')->orderBy('r.label')->get(),
            'active_services' => DB::table('service_catalog')->where('is_active', true)->count(),
            'recent_activity' => DB::table('administrative_audit_events')->orderByDesc('id')->limit(20)->get(['id', 'actor_id', 'action', 'entity', 'entity_id', 'created_at']),
            'health' => $health->run()->toArray(),
        ])->header('Cache-Control', 'no-store');
    }
}
