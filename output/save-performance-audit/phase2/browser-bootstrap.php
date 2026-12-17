<?php
// Disposable local browser fixture. Never load this file from application code.
$root = dirname(__DIR__, 3);
$db = __DIR__.'/browser/browser_testing.sqlite';
foreach (['APP_ENV'=>'testing', 'APP_URL'=>'http://127.0.0.1:57662', 'DB_CONNECTION'=>'sqlite', 'DB_DATABASE'=>$db, 'CACHE_STORE'=>'array', 'QUEUE_CONNECTION'=>'sync', 'MAIL_MAILER'=>'array', 'SESSION_DRIVER'=>'file'] as $key=>$value) {
    putenv("$key=$value"); $_ENV[$key] = $_SERVER[$key] = $value;
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
if (PHP_SAPI === 'cli-server') $app->instance('request', Illuminate\Http\Request::capture());
$app->make(PHP_SAPI === 'cli-server' ? Illuminate\Contracts\Http\Kernel::class : Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== $db) throw new RuntimeException('Unsafe browser fixture database');
config(['logging.default'=>'null', 'session.driver'=>'file', 'session.files'=>__DIR__.'/browser/sessions', 'filesystems.default'=>'audit', 'filesystems.disks.audit'=>['driver'=>'local','root'=>__DIR__.'/browser/media','url'=>'http://127.0.0.1:57662/__audit/media','throw'=>true], 'filesystems.disks.public.root'=>__DIR__.'/browser/media', 'livewire.temporary_file_upload.disk'=>'audit']);
return $app;
