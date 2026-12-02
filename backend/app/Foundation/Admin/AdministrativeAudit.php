<?php

namespace App\Foundation\Admin;

use InvalidArgumentException;

final class AdministrativeAudit
{
    public static function metadata(string $action, string $entity, array $changes): array
    {
        if ($action === 'role.bootstrap' && $entity === 'user') {
            return ['role' => 'system-administrator', 'source' => 'local-cli'];
        }
        if ($entity === 'role' && $action === 'role.updated') {
            if (! array_key_exists($changes['code'] ?? '', TechnicalAccess::ROLES)) {
                throw new InvalidArgumentException('Unsupported technical role audit.');
            }

            return ['code' => $changes['code'], 'before' => self::permissions($changes['before'] ?? []),
                'after' => self::permissions($changes['after'] ?? [])];
        }
        $fields = match ($entity) {
            'user' => ['name', 'email', 'is_active', 'roles'],
            'service' => ['code', 'name', 'description', 'is_active'],
            default => throw new InvalidArgumentException('Unsupported administrative audit entity.'),
        };
        if (! in_array($action, [$entity.'.created', $entity.'.updated'], true)) {
            throw new InvalidArgumentException('Unsupported administrative audit action.');
        }
        $before = isset($changes['before']) ? (array) $changes['before'] : null;
        $after = (array) ($changes['after'] ?? []);
        $changed = [];
        foreach ($fields as $field) {
            $old = $before[$field] ?? null;
            $new = $after[$field] ?? null;
            if ($field === 'is_active') {
                $old = $before === null ? null : (bool) $old;
                $new = (bool) $new;
            }
            if ($before === null || $old !== $new) {
                $changed[] = $field;
            }
        }
        $result = ['fields_changed' => $changed, 'before' => self::snapshot($entity, $before),
            'after' => self::snapshot($entity, $after)];
        if ($entity === 'user') {
            $result['password_changed'] = ($changes['password_changed'] ?? false) === true;
        }

        return $result;
    }

    private static function snapshot(string $entity, ?array $value): ?array
    {
        if ($value === null) {
            return null;
        }
        $result = ['is_active' => (bool) ($value['is_active'] ?? false)];
        if ($entity === 'user') {
            $result['roles'] = array_values(array_intersect(array_keys(TechnicalAccess::ROLES), $value['roles'] ?? []));
        }

        return $result;
    }

    private static function permissions(array $value): array
    {
        return array_values(array_intersect(TechnicalAccess::PERMISSIONS, $value));
    }
}
