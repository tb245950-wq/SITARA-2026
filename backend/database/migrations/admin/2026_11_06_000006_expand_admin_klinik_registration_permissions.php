<?php

use App\Foundation\Admin\TechnicalAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('technical_roles')->where('code', 'admin_klinik')->update([
            'label' => 'Admin Klinik',
            'permissions' => json_encode(TechnicalAccess::REGISTRATION_PERMISSIONS, JSON_THROW_ON_ERROR),
        ]);
    }

    public function down(): void
    {
        DB::table('technical_roles')->where('code', 'admin_klinik')->update([
            'label' => 'Admin Klinik',
            'permissions' => json_encode(['patients.registration.confirm'], JSON_THROW_ON_ERROR),
        ]);
    }
};
