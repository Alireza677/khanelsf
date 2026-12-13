<?php

// Test server ONLY. Each request uses a new in-memory SQLite fixture.
use App\Mcp\Security\McpTokenService;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Tests\Support\McpFixture;

$sandbox = realpath((string) getenv('KING_MCP_PHASE2_SANDBOX'));
$prefix = str_replace('\\', '/', realpath(sys_get_temp_dir())).'/king-mcp-remote-';
$secret = getenv('KING_MCP_PHASE2_FIXTURE_SECRET');
$origin = getenv('KING_MCP_PHASE2_FIXTURE_ORIGIN');
if (! $sandbox || ! str_starts_with(str_replace('\\', '/', $sandbox), $prefix)
    || ! is_string($secret) || ! preg_match('/\A[a-f0-9]{64}\z/D', $secret)
    || ! is_string($origin) || ! preg_match('~\Ahttps://remote\.king\.test:[0-9]+\z~D', $origin)) {
    http_response_code(503);
    exit;
}
require dirname(__DIR__).'/mcp-bootstrap.php';
foreach (['APP_URL' => $origin, 'APP_CONFIG_CACHE' => $sandbox.'/config.php', 'APP_ROUTES_CACHE' => $sandbox.'/routes.php',
    'APP_SERVICES_CACHE' => $sandbox.'/services.php', 'APP_PACKAGES_CACHE' => $sandbox.'/packages.php'] as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $_SERVER[$key] = $value;
}
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
if (preg_match('/\A[A-Za-z]:/', $sandbox)) {
    $app->addAbsoluteCachePathPrefix(substr($sandbox, 0, 3));
}
$app->useStoragePath($sandbox);
$app->instance('request', Request::capture());
$app->make(ConsoleKernel::class)->bootstrap();
McpFixture::assertIsolation();
McpFixture::schema();
$fixture = McpFixture::seed();
config()->set('king-mcp.remote', ['enabled' => true, 'origin' => $origin, 'trusted_proxies' => ['127.0.0.1'], 'allowed_origins' => []]);
[$token] = app(McpTokenService::class)->issue($fixture['user'], 'isolated HTTPS fixture', $fixture['token']->scopes,
    $fixture['token']->allowed_tools, 60, null, $fixture['user'], 'remote');
// Synthetic secret supplied only by the test parent process, never a site token.
$token->update(['token_hash' => hash('sha256', $secret)]);
$before = McpFixture::snapshot();
$app->instance('env', 'production');
$kernel = $app->make(Kernel::class);
$request = Request::capture();
$response = $kernel->handle($request);
if (McpFixture::snapshot() !== $before) {
    $response = response()->json(['error' => 'fixture_mutated'], 500);
}
$response->headers->set('X-King-Fixture-Unchanged', 'true');
$response->send();
$kernel->terminate($request, $response);
