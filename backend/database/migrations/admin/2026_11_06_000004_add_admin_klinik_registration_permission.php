<?php

use App\Foundation\Admin\TechnicalAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('technical_roles')->updateOrInsert(['code' => 'admin_klinik'], [
            'label' => TechnicalAccess::ROLES['admin_klinik'],
            'permissions' => json_encode(['patients.registration.confirm'], JSON_THROW_ON_ERROR),
        ]);
    }

    public function down(): void
    {
        if (DB::table('technical_user_roles')->where('role_code', 'admin_klinik')->exists()) {
            throw new RuntimeException('Cannot remove admin_klinik while users are assigned to it.');
        }
        DB::table('technical_roles')->where('code', 'admin_klinik')->delete();
    }
};
