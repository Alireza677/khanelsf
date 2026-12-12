<?php

use Illuminate\Foundation\Bootstrap\LoadConfiguration;

require dirname(__DIR__).'/mcp-bootstrap.php';

$database = dirname(__DIR__, 2).'/storage/framework/testing/mcp_client_testing.sqlite';
foreach (['DB_DATABASE' => $database, 'APP_URL' => 'http://127.0.0.1:8765'] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->afterBootstrapping(LoadConfiguration::class, function ($app): void {
    $app['config']->set('filesystems.disks.public.root', $app->storagePath('framework/testing/mcp-fixture-media'));
    $app['config']->set('filesystems.disks.public.url', 'http://127.0.0.1:8765/fixture-media');
});

return $app;
