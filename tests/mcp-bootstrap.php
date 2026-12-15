<?php

// Set isolation BEFORE Laravel or Dotenv can load deployment configuration.
$root = dirname(__DIR__);
$values = [
    'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
    'APP_URL' => 'http://localhost', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array',
    'KING_MCP_ENABLED' => 'true', 'KING_MCP_INSTALLATION_ID' => 'king-mcp-isolated-testing-installation',
    'KING_MCP_REMOTE_ENABLED' => 'false',
    'APP_CONFIG_CACHE' => 'storage/framework/testing/mcp-config-unused.php',
    'APP_ROUTES_CACHE' => 'storage/framework/testing/mcp-routes-unused.php',
    'APP_SERVICES_CACHE' => 'storage/framework/testing/mcp-services.php',
    'APP_PACKAGES_CACHE' => 'storage/framework/testing/mcp-packages.php',
    'LOG_CHANNEL' => 'single',
];
foreach ($values as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
if (file_exists($values['APP_CONFIG_CACHE']) || file_exists($values['APP_ROUTES_CACHE'])) {
    throw new RuntimeException('Unexpected cached configuration in MCP test sandbox.');
}
$loader = require getenv('KING_MCP_TEST_AUTOLOAD') ?: $root.'/vendor/autoload.php';
// Allow an isolated dependency tree matching composer.lock without changing the local installation.
$loader->addPsr4('App\\', $root.'/app/', prepend: true);
$loader->addPsr4('Tests\\', $root.'/tests/', prepend: true);
foreach ($loader->getClassMap() as $class => $file) {
    foreach (['App\\' => 'app/', 'Tests\\' => 'tests/'] as $prefix => $directory) {
        if (str_starts_with($class, $prefix)) {
            $local = $root.'/'.$directory.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
            if (is_file($local)) {
                $loader->addClassMap([$class => $local]);
            }
        }
    }
}
