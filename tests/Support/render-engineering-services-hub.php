<?php

use App\CMS\Blocks\BlockEditorHydrator;
use App\CMS\Blocks\BlockRegistry;
use App\Services\SettingsService;
use App\Services\SiteFontStyleResolver;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// No migrations, application records, secrets or operational database access.
// Only the fallback preview is generated while discovery is unavailable.
$root = dirname(__DIR__, 2);
$environment = [
    'APP_ENV' => 'testing', 'APP_DEBUG' => 'false', 'APP_URL' => 'http://localhost',
    'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
    'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'MAIL_MAILER' => 'array',
    'LOG_CHANNEL' => 'null', 'KING_MCP_ENABLED' => 'false',
    'APP_CONFIG_CACHE' => 'storage/framework/testing/engineering-services-hub-config-unused.php',
    'APP_ROUTES_CACHE' => 'storage/framework/testing/engineering-services-hub-routes-unused.php',
    'APP_SERVICES_CACHE' => 'storage/framework/testing/engineering-services-hub-services.php',
    'APP_PACKAGES_CACHE' => 'storage/framework/testing/engineering-services-hub-packages.php',
];
foreach ($environment as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
if (is_file($root.'/'.$environment['APP_CONFIG_CACHE']) || is_file($root.'/'.$environment['APP_ROUTES_CACHE'])) {
    throw new RuntimeException('Unexpected cached configuration in review environment.');
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$connection = DB::connection();
if (! $app->environment('testing') || $connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
    throw new RuntimeException('Preview requires a fresh in-memory SQLite connection.');
}
// Minimal empty fixture table for SettingsService fallback reads, not a migration
// or copy of operational records. No Page, Service, Form or Media rows are made.
$pdo = $connection->getPdo();
$pdo->exec('CREATE TABLE settings (id INTEGER PRIMARY KEY, "key" TEXT, value TEXT, "group" TEXT, type TEXT)');
$pdo->exec('PRAGMA query_only = ON');
$queries = [];
$connection->listen(function ($query) use (&$queries): void {
    $queries[] = $query->sql;
});
$fixture = require $root.'/tests/Fixtures/engineering-services-hub.php';
$raw = array_column($fixture['sections'], 'block');
$hydrator = $app->make(BlockEditorHydrator::class);
$blocks = $hydrator->hydrateV2($raw);
if ($hydrator->hydrateV2($blocks) !== $blocks) {
    throw new RuntimeException('Draft normalization must be idempotent.');
}
$ids = array_column(array_column($blocks, 'data'), 'block_id');
if (count(array_unique($ids)) !== count($blocks)) {
    throw new RuntimeException('Duplicate block identity in draft.');
}
$registry = $app->make(BlockRegistry::class);
foreach ($blocks as $block) {
    if (! $registry->has($block['type']) || $block['data']['schema_version'] !== $registry->find($block['type'])->version()) {
        throw new RuntimeException('Block does not match its actual definition.');
    }
}
// Never persist sample URLs or media IDs from earlier test fixtures as real ones.
$forbidden = [];
$walk = function ($value, string $path = '') use (&$walk, &$forbidden): void {
    if (! is_array($value)) {
        return;
    }
    foreach ($value as $key => $entry) {
        $next = $path.'.'.$key;
        if (in_array($key, ['media_id', 'source_id', 'poster_source_id', 'action'], true) && $entry !== null) {
            $forbidden[] = $next;
        }
        if (is_string($entry) && (str_contains($entry, '/preview/') || preg_match('~^https?://~', $entry))) {
            $forbidden[] = $next;
        }
        $walk($entry, $next);
    }
};
$walk($blocks);
if ($forbidden !== []) {
    throw new RuntimeException('Unverified destination or media in fallback draft: '.implode(', ', $forbidden));
}
$directory = $root.'/storage/framework/testing';
$manifest = json_decode(file_get_contents($root.'/public/build/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
$css = file_get_contents($root.'/public/build/'.$manifest['resources/css/app.css']['file']);
$javascript = str_replace('</script', '<\/script', file_get_contents($root.'/public/build/'.$manifest['resources/js/app.js']['file']));
$settings = $app->make(SettingsService::class);
$tokens = $settings->themeVariables();
$fontCss = $app->make(SiteFontStyleResolver::class)->css();
$fontCss = str_replace('/fonts/cms-default-persian.woff2', 'data:font/woff2;base64,'.base64_encode(file_get_contents($root.'/public/fonts/cms-default-persian.woff2')), $fontCss);
$iconCss = file_get_contents($root.'/public/assets/iconsax/outline/style.css');
$font = base64_encode(file_get_contents($root.'/public/assets/iconsax/outline/fonts/icomoon.woff'));
$iconCss = preg_replace('/@font-face\s*\{[^}]+\}/s', "@font-face{font-family:icomoon;src:url(data:font/woff;base64,{$font}) format('woff');font-weight:normal;font-style:normal;font-display:block}", $iconCss, 1);
$app->make('view')->addNamespace('hub-review', $root.'/tests/Fixtures');
$sections = $fixture['sections'];
$html = view('hub-review::engineering-services-hub-preview', compact('blocks', 'sections', 'css', 'javascript', 'tokens', 'fontCss', 'iconCss'))->render();
$draft = ['_review' => $fixture['review'], 'blocks' => $blocks];
$serialized = json_encode($draft, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
$roundTrip = json_decode($serialized, true, flags: JSON_THROW_ON_ERROR);
if ($hydrator->hydrateV2($roundTrip['blocks']) !== $roundTrip['blocks']) {
    throw new RuntimeException('Saved JSON must round-trip through the actual hydrator unchanged.');
}
$draftDirectory = $root.'/docs/design';
if (! is_dir($draftDirectory)) {
    mkdir($draftDirectory, 0777, true);
}
file_put_contents($draftDirectory.'/engineering-services-hub-draft.json', $serialized."\n");
file_put_contents($directory.'/engineering-services-hub-preview.html', $html);
$mapping = [];
foreach ($sections as $index => $section) {
    $mapping[] = ['key' => $section['key'], 'label' => $section['label'], 'copy_source' => $section['copy_source'],
        'type' => $blocks[$index]['type'], 'block_id' => $blocks[$index]['data']['block_id']];
}
file_put_contents($directory.'/engineering-services-hub/render-metadata.json', json_encode([
    'environment' => 'testing', 'database' => 'sqlite :memory: query_only', 'migrations_executed' => false,
    'operational_records_created' => 0, 'blocks' => $mapping, 'tokens' => $tokens,
    'database_queries' => $queries,
    'css_asset' => $manifest['resources/css/app.css']['file'], 'js_asset' => $manifest['resources/js/app.js']['file'],
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo 'Rendered '.count($blocks)." blocks through the real Registry, Hydrator, runtimes and Blade. No migrations or operational writes.\n";
