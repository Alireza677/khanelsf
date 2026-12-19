<?php
require __DIR__.'/../../vendor/autoload.php';
$private = realpath(__DIR__.'/../../storage/framework/testing/template-publication-http');
foreach (['APP_ENV' => 'local', 'APP_URL' => 'http://127.0.0.1:8097', 'APP_DEBUG' => 'false', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $private.'/isolated.sqlite', 'SESSION_DRIVER' => 'file', 'SESSION_SECURE_COOKIE' => 'false', 'CACHE_STORE' => 'array', 'LARAVEL_STORAGE_PATH' => $private] as $key => $value) {
    putenv($key.'='.$value); $_ENV[$key] = $_SERVER[$key] = $value;
}
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.default') !== 'sqlite' || realpath(config('database.connections.sqlite.database')) !== $private.DIRECTORY_SEPARATOR.'isolated.sqlite') {
    throw new RuntimeException('Private isolated SQLite required.');
}
if (($argv[1] ?? '') === 'reset-candidate') {
    app(App\CMS\Application\Pages\PagePersistence::class)->updateTemplate(App\Models\Template::findOrFail(14), ['status' => 'draft', 'is_default' => false, 'priority' => 0], 1);
}
$report = ['templates' => App\Models\Template::orderBy('id')->get()->map(fn ($t) => ['id' => $t->id, 'status' => $t->status, 'is_default' => $t->is_default, 'priority' => $t->priority, 'revision_count' => $t->revisions()->count()])->all(), 'selected' => app(App\Services\TemplateService::class)->findTemplateFor('service_index')?->id];
if (($argv[2] ?? '') !== '') { file_put_contents(__DIR__.'/'.$argv[2].'-database.json', json_encode($report, JSON_PRETTY_PRINT)); }
echo json_encode($report, JSON_PRETTY_PRINT);
