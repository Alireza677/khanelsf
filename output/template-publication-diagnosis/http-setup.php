<?php
require __DIR__.'/../../vendor/autoload.php';
$private = realpath(__DIR__.'/../../storage/framework/testing').'/template-publication-http';
foreach (['', '/framework/sessions', '/framework/views', '/framework/cache/data', '/logs', '/app/public'] as $suffix) {
    if (! is_dir($private.$suffix)) { mkdir($private.$suffix, 0777, true); }
}
$database = $private.'/isolated.sqlite';
if (file_exists($database)) { throw new RuntimeException('Use a new private database; do not overwrite existing data.'); }
touch($database);
foreach (['APP_ENV' => 'local', 'APP_URL' => 'http://127.0.0.1:8097', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'SESSION_DRIVER' => 'file', 'SESSION_SECURE_COOKIE' => 'false', 'CACHE_STORE' => 'array', 'LARAVEL_STORAGE_PATH' => $private] as $key => $value) {
    putenv($key.'='.$value); $_ENV[$key] = $_SERVER[$key] = $value;
}
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.default') !== 'sqlite' || realpath(config('database.connections.sqlite.database')) !== realpath($database)) { throw new RuntimeException('Isolated SQLite required.'); }
Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
$admin = App\Models\User::factory()->admin()->create();
App\Models\Page::factory()->create(['id' => 2, 'slug' => 'about', 'status' => 'published']);
App\Models\Form::forceCreate(['id' => 7, 'name' => 'Local consultation', 'slug' => 'consultation', 'status' => 'published', 'display_mode' => 'modal']);
$source = json_decode(file_get_contents(__DIR__.'/../services-archive-three-sections/draft-template-14.json'), true)['data']['template'];
$blocks = $source['blocks'];
foreach ([42, 45, 73, 74, 75] as $id) {
    $media = App\Models\Media::forceCreate(['id' => $id, 'model_type' => App\Models\User::class, 'model_id' => $admin->id, 'collection_name' => 'media_library', 'name' => 'Isolated media '.$id, 'file_name' => 'test.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 1, 'manipulations' => [], 'custom_properties' => [], 'generated_conversions' => [], 'responsive_images' => []]);
    Illuminate\Support\Facades\Storage::disk('public')->put($media->getPathRelativeToRoot(), base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl6v9sAAAAASUVORK5CYII='));
    if ($id === 73) { $blocks[0]['data']['content']['media']['url'] = $media->getUrl(); }
}
App\Models\Template::forceCreate(['id' => 13, 'title' => 'Previous local template', 'slug' => 'previous-local', 'type' => 'service_index', 'status' => 'published', 'is_default' => true, 'priority' => 10, 'blocks' => array_slice($blocks, 0, 8), 'conditions' => ['type' => 'all']]);
App\Models\Template::forceCreate(['id' => 14, ...$source, 'slug' => 'local-publication-diagnosis', 'blocks' => $blocks]);
$session = app('session')->driver(); $session->start(); auth()->login($admin); $session->save();
$name = config('session.cookie'); $enc = app('encrypter');
$cookie = $enc->encrypt(Illuminate\Cookie\CookieValuePrefix::create($name, $enc->getKey()).$session->getId(), false);
file_put_contents($private.'/session.json', json_encode(['name' => $name, 'value' => rawurlencode($cookie)]));
echo json_encode(['isolated_database' => $database, 'storage' => $private, 'ready' => true]);
