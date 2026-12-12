<?php

use App\CMS\Capabilities\BlockCapabilityCatalog;
use App\Mcp\Tools\ReadTool;
use App\Models\Media;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\McpFixture;

$app = require __DIR__.'/mcp-client-bootstrap.php';
$app->make(Kernel::class)->bootstrap();
McpFixture::assertIsolation();

$operation = $argv[1] ?? '';
if ($operation === 'seed') {
    McpFixture::schema();
    $fixture = McpFixture::seed();
    $mediaId = DB::table('media')->insertGetId([
        'model_type' => User::class, 'model_id' => $fixture['user']->id, 'collection_name' => 'media_library',
        'name' => 'Isolated public fixture image', 'file_name' => 'fixture.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 68,
        'manipulations' => '[]', 'custom_properties' => '{"alt_text":"Fixture image"}', 'generated_conversions' => '[]', 'responsive_images' => '[]', 'created_at' => now(), 'updated_at' => now(),
    ]);
    $media = Media::findOrFail($mediaId);
    Storage::disk('public')->put($media->getPathRelativeToRoot(), base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN1cAAAAASUVORK5CYII='));
    // Machine pipe only. The verification harness captures this in memory, never logs it.
    echo json_encode(['secret' => $fixture['secret'], 'page_id' => $fixture['public']->id, 'media_id' => $mediaId, 'snapshot' => McpFixture::snapshot()], JSON_THROW_ON_ERROR);
} elseif ($operation === 'snapshot') {
    echo McpFixture::snapshot();
} elseif ($operation === 'catalog') {
    $tools = array_map(fn ($name) => (new ReadTool($name))->toArray(), ReadTool::names());
    file_put_contents(base_path('docs/mcp/11-MCP-RUNTIME-TOOL-CATALOG.json'), json_encode([
        'generated_at' => gmdate(DATE_ATOM), 'environment' => 'isolated_testing_fixture', 'transport' => 'Streamable HTTP',
        'endpoint_path' => '/mcp/page-builder', 'server' => 'KingPageBuilderServer', 'tools' => $tools,
        'block_catalog' => array_values(app(BlockCapabilityCatalog::class)->all()),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    echo 'Runtime catalog exported without credentials or site content.';
} else {
    throw new RuntimeException('Unknown fixture operation.');
}
