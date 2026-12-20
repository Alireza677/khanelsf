<?php

// Dedicated loopback QA sandbox. Never boot with the workspace's normal database/session.
foreach ([
    'APP_ENV' => 'testing', 'APP_URL' => 'http://127.0.0.1:8137',
    'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
    'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => __DIR__.'/standalone_v1_testing.sqlite', 'DB_URL' => '',
    'SESSION_DRIVER' => 'file', 'CACHE_STORE' => 'array', 'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync',
    'KING_MCP_ENABLED' => 'false',
] as $name => $value) {
    putenv($name.'='.$value);
    $_ENV[$name] = $_SERVER[$name] = $value;
}
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== __DIR__.'/standalone_v1_testing.sqlite') {
    throw new RuntimeException('Unexpected QA database.');
}
if (! is_dir(__DIR__.'/sessions')) mkdir(__DIR__.'/sessions', 0777, true);
config(['session.files' => __DIR__.'/sessions', 'logging.default' => 'errorlog']);
return $app;
