<?php
foreach (['APP_ENV', 'APP_URL', 'APP_DEBUG', 'DB_CONNECTION', 'DB_DATABASE', 'SESSION_DRIVER', 'SESSION_SECURE_COOKIE', 'CACHE_STORE', 'LARAVEL_STORAGE_PATH'] as $name) {
    if (getenv($name) !== false) { $_ENV[$name] = $_SERVER[$name] = getenv($name); }
}
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__.'/../../public'.$path)) { return false; }
require __DIR__.'/../../public/index.php';
