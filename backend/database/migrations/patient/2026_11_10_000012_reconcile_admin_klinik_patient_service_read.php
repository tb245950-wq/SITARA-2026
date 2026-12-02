<?php

use App\Foundation\Admin\TechnicalAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $role = DB::table('technical_roles')->where('code', 'admin_klinik')->first();
        if (! $role) {
            return;
        }

        $permissions = json_decode($role->permissions, true, 512, JSON_THROW_ON_ERROR);
        $permissions = array_values(array_unique([
            ...$permissions,
            ...TechnicalAccess::REGISTRATION_PERMISSIONS,
            ...TechnicalAccess::PATIENT_PERMISSIONS,
            ...TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION,
        ]));

        DB::table('technical_roles')->where('code', 'admin_klinik')->update([
            'permissions' => json_encode($permissions, JSON_THROW_ON_ERROR),
        ]);
    }

    public function down(): void
    {
        $role = DB::table('technical_roles')->where('code', 'admin_klinik')->first();
        if (! $role) {
            return;
        }

        $permissions = json_decode($role->permissions, true, 512, JSON_THROW_ON_ERROR);
        $permissions = array_values(array_diff($permissions, [
            ...TechnicalAccess::PATIENT_PERMISSIONS,
            ...TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION,
        ]));

        DB::table('technical_roles')->where('code', 'admin_klinik')->update([
            'permissions' => json_encode($permissions, JSON_THROW_ON_ERROR),
        ]);
    }
};
