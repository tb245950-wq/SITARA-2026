<?php

use App\Foundation\HealthCheck;
use App\Foundation\HealthReport;
use Illuminate\Contracts\Http\Kernel;

// Disposable local smoke runtime only. Never boots against repository database settings.
$directory = getenv('SITARA_SMOKE_DIRECTORY');
if (! is_string($directory) || ! preg_match('#^/tmp/sitara-task007-smoke-[a-f0-9]{12}$#', $directory)
    || getenv('APP_ENV') !== 'task007-smoke' || getenv('DB_CONNECTION') !== 'sqlite'
    || getenv('DB_DATABASE') !== $directory.'/database.sqlite' || getenv('DB_URL') !== '') {
    throw new RuntimeException('Refused: requires the explicitly isolated TASK 007 fixture.');
}
foreach (['APP_ENV', 'APP_DEBUG', 'APP_KEY', 'DB_CONNECTION', 'DB_DATABASE', 'DB_URL', 'CACHE_STORE', 'SESSION_DRIVER', 'QUEUE_CONNECTION', 'MAIL_MAILER', 'LOG_CHANNEL', 'SITARA_LOCAL_DEMO'] as $key) {
    $_ENV[$key] = $_SERVER[$key] = getenv($key);
}
require __DIR__.'/../../backend/vendor/autoload.php';
$app = require __DIR__.'/../../backend/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['app.env' => 'task007-smoke', 'app.key' => getenv('APP_KEY'), 'database.default' => 'sqlite',
    'database.connections.sqlite.database' => getenv('DB_DATABASE'), 'database.connections.sqlite.url' => null,
    'cache.default' => 'array', 'session.driver' => 'file', 'session.files' => $directory.'/sessions', 'session.secure' => false,
    'session.domain' => null, 'local_demo.enabled' => false,
    'logging.channels.single.path' => $directory.'/laravel.log']);
$app->instance(HealthCheck::class, new class extends HealthCheck
{
    public function run(): HealthReport
    {
        return new HealthReport(['disposable_sqlite_fixture' => true, 'redis_not_in_fixture' => false]);
    }
});

return $app;
