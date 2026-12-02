<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('technical_roles')->insertOrIgnore([
            ['code' => 'terapis', 'label' => 'Terapis', 'permissions' => json_encode([])],
            ['code' => 'psikolog', 'label' => 'Psikolog', 'permissions' => json_encode([])],
        ]);
    }

    public function down(): void
    {
        if (DB::table('technical_user_roles')->whereIn('role_code', ['terapis', 'psikolog'])->exists()) {
            throw new RuntimeException('Cannot remove Terapis/Psikolog roles while users are assigned.');
        }
        DB::table('technical_roles')->whereIn('code', ['terapis', 'psikolog'])->delete();
    }
};
