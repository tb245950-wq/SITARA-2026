<?php

namespace App\Foundation\Admin;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class TechnicalAccess
{
    public const ROLES = [
        'system-administrator' => 'System Administrator', 'admin' => 'Admin',
        'psychologist' => 'Psychologist', 'occupational-therapist' => 'Occupational Therapist',
        'speech-therapist' => 'Speech Therapist', 'behavioral-therapist' => 'Behavioral Therapist',
        'pedagogy-therapist' => 'Pedagogy Therapist', 'head-of-department' => 'Head of Department',
        'admin_klinik' => 'Admin Klinik', 'terapis' => 'Terapis', 'psikolog' => 'Psikolog',
    ];

    public const REGISTRATION_PERMISSIONS = ['patients.registration.read', 'patients.registration.create', 'patients.registration.update', 'patients.registration.confirm'];

    public const PATIENT_PERMISSIONS = ['patients.read'];

    public const SERVICE_CATALOG_READ_PERMISSION = ['services.read'];

    public const PERMISSIONS = ['dashboard.read', 'users.read', 'users.write', 'services.read', 'services.write', 'roles.manage', ...self::REGISTRATION_PERMISSIONS, ...self::PATIENT_PERMISSIONS];

    public static function defaults(string $role): array
    {
        return match ($role) {
            'system-administrator' => array_values(array_diff(self::PERMISSIONS, [...self::REGISTRATION_PERMISSIONS, ...self::PATIENT_PERMISSIONS])),
            'admin' => array_values(array_diff(self::PERMISSIONS, ['roles.manage', ...self::REGISTRATION_PERMISSIONS, ...self::PATIENT_PERMISSIONS])),
            'admin_klinik' => [...self::REGISTRATION_PERMISSIONS, ...self::PATIENT_PERMISSIONS, ...self::SERVICE_CATALOG_READ_PERMISSION],
            'terapis', 'psikolog' => self::SERVICE_CATALOG_READ_PERMISSION,
            default => [],
        };
    }

    public static function roles(User $user): array
    {
        return DB::table('technical_user_roles')->where('user_id', $user->id)->pluck('role_code')->all();
    }

    public static function permissions(User $user): array
    {
        if (! $user->is_active) {
            return [];
        }
        $permissions = [];
        foreach (DB::table('technical_roles')->whereIn('code', self::roles($user))->pluck('permissions') as $json) {
            $permissions = array_merge($permissions, json_decode($json, true, 512, JSON_THROW_ON_ERROR));
        }

        return array_values(array_intersect(self::PERMISSIONS, array_unique($permissions)));
    }

    public static function allows(User $user, string $permission): bool
    {
        return in_array($permission, self::permissions($user), true);
    }

    public static function audit(?int $actor, string $action, string $entity, int $id, array $changes): void
    {
        DB::table('administrative_audit_events')->insert(['actor_id' => $actor, 'action' => $action,
            'entity' => $entity, 'entity_id' => $id, 'changes' => json_encode(AdministrativeAudit::metadata($action, $entity, $changes), JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
