<?php

use App\Foundation\Admin\TechnicalAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ROLES = ['admin_klinik', 'terapis', 'psikolog'];

    public function up(): void
    {
        foreach (self::ROLES as $code) {
            $role = DB::table('technical_roles')->where('code', $code)->first();
            if (! $role) {
                continue;
            }
            $permissions = json_decode($role->permissions, true, 512, JSON_THROW_ON_ERROR);
            $permissions = array_values(array_unique([...$permissions, ...TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION]));
            DB::table('technical_roles')->where('code', $code)->update(['permissions' => json_encode($permissions, JSON_THROW_ON_ERROR)]);
        }
    }

    public function down(): void
    {
        foreach (self::ROLES as $code) {
            $role = DB::table('technical_roles')->where('code', $code)->first();
            if (! $role) {
                continue;
            }
            $permissions = json_decode($role->permissions, true, 512, JSON_THROW_ON_ERROR);
            $permissions = array_values(array_diff($permissions, TechnicalAccess::SERVICE_CATALOG_READ_PERMISSION));
            DB::table('technical_roles')->where('code', $code)->update(['permissions' => json_encode($permissions, JSON_THROW_ON_ERROR)]);
        }
    }
};
