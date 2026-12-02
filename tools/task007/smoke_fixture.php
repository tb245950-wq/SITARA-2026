<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

$app = require __DIR__.'/smoke_bootstrap.php';
$database = DB::connection();
if ($database->getDriverName() !== 'sqlite' || filesize(getenv('DB_DATABASE')) !== 0) {
    throw new RuntimeException('Fixture requires an empty disposable SQLite file.');
}
(require database_path('migrations/auth/2026_10_20_000002_create_auth_foundation.php'))->up();
(require database_path('migrations/admin/2026_10_22_000003_create_technical_admin_foundation.php'))->up();
$user = new User;
$user->forceFill(['email' => 'admin@example.invalid', 'name' => 'Synthetic TASK 007 Administrator',
    'password' => getenv('SITARA_SMOKE_PASSWORD'), 'is_active' => true])->save();
DB::table('technical_user_roles')->insert(['user_id' => $user->id, 'role_code' => 'system-administrator']);
echo "Disposable technical fixture created; no development/production connection used.\n";
