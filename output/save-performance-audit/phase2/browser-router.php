<?php
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1' || ($_SERVER['SERVER_PORT'] ?? '') != '57662') { http_response_code(403); exit; }
$public = realpath(dirname(__DIR__,3).'/public');
$path = parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
$file = realpath($public.$path);
if ($file && str_starts_with($file, $public.DIRECTORY_SEPARATOR) && is_file($file) && pathinfo($file, PATHINFO_EXTENSION)!=='php') return false;
$app = require __DIR__.'/browser-bootstrap.php';
if (str_starts_with($path,'/__audit/media/')) {
    $mediaRoot = realpath(__DIR__.'/browser/media');
    $file = realpath(__DIR__.'/browser/media/'.substr($path,strlen('/__audit/media/')));
    if (!$file || !str_starts_with($file,$mediaRoot.DIRECTORY_SEPARATOR) || !is_file($file)) { http_response_code(404); exit; }
    header('Content-Type: '.mime_content_type($file)); readfile($file); exit;
}
$app->handleRequest(Illuminate\Http\Request::capture());
