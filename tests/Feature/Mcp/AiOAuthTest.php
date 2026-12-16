<?php

namespace Tests\Feature\Mcp;

use App\AI\OAuth\OAuthConnectionService;
use App\Filament\Pages\AiIntegrations;
use App\Mcp\Security\McpAccessPolicy;
use App\Mcp\Security\McpTokenService;
use App\Models\KingMcpToken;
use App\Models\KingOAuthArtifact;
use App\Models\User;
use HeadlessChromium\BrowserFactory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\Support\McpFixture;
use Tests\TestCase;

final class AiOAuthTest extends TestCase
{
    private array $fixture;

    private string $sandbox;

    private string $origin = 'https://engineering.example.test';

    private string $verifier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sandbox = sys_get_temp_dir().'/king-ai-oauth-'.bin2hex(random_bytes(8));
        foreach (['', '/logs', '/framework', '/framework/cache'] as $directory) {
            mkdir($this->sandbox.$directory, 0700);
        }
        app()->useStoragePath($this->sandbox);
        config()->set('king-mcp.limiter_driver', 'array');
        McpFixture::schema();
        (require database_path('migrations/2026_12_14_000001_create_king_ai_oauth_tables.php'))->up();
        $this->fixture = McpFixture::seed();
        config()->set(['app.url' => $this->origin, 'king-mcp.remote.origin' => $this->origin,
            'king-mcp.remote.enabled' => true, 'king-mcp.oauth.enabled' => true]);
        $this->verifier = str_repeat('a', 64);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if (isset($this->sandbox) && str_starts_with(str_replace('\\', '/', $this->sandbox), str_replace('\\', '/', sys_get_temp_dir()).'/king-ai-oauth-')) {
            (new Filesystem)->deleteDirectory($this->sandbox);
        }
    }

    private function http(string $method, string $path, array $data = [], bool $json = false)
    {
        $server = ['HTTP_HOST' => 'engineering.example.test', 'HTTPS' => 'on', 'REMOTE_ADDR' => '198.51.100.55',
            'CONTENT_TYPE' => $json ? 'application/json' : 'application/x-www-form-urlencoded', 'HTTP_ACCEPT' => 'application/json'];

        return $this->call($method, $this->origin.$path, $json ? [] : $data, [], [], $server, $json ? json_encode($data) : null);
    }

    private function client(array $overrides = []): array
    {
        return $this->http('POST', '/oauth/king/register', array_replace(['client_name' => 'Codex test client',
            'redirect_uris' => ['http://127.0.0.1:51841/callback'], 'token_endpoint_auth_method' => 'none'], $overrides), true)->assertCreated()->json();
    }

    private function prepare(array $scopes = ['site:read'], array $tools = ['get_site_context'])
    {
        return app(OAuthConnectionService::class)->prepare($this->fixture['user'], 'openai_codex', $scopes, $tools);
    }

    private function auth(array $client, array $overrides = []): array
    {
        return array_replace(['response_type' => 'code', 'client_id' => $client['client_id'], 'redirect_uri' => $client['redirect_uris'][0],
            'resource' => $this->origin.'/mcp/page-builder', 'scope' => 'site:read', 'state' => 'test-state', 'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $this->verifier, true)), '+/', '-_'), '=')], $overrides);
    }

    private function code(array $client, array $overrides = []): string
    {
        $this->actingAs($this->fixture['user']);
        $this->http('GET', '/oauth/king/authorize', $this->auth($client, $overrides))->assertOk()->assertSee('تأیید دسترسی به کینگ');
        $pending = session('king_oauth');
        $ticket = array_key_last($pending);
        $response = $this->http('POST', '/oauth/king/consent', ['ticket' => $ticket, 'decision' => 'approve'])->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('test-state', $query['state']);
        $this->assertSame($this->origin, $query['iss']);

        return $query['code'];
    }

    private function exchange(string $code, array $client, array $overrides = [])
    {
        return $this->http('POST', '/oauth/king/token', array_replace(['grant_type' => 'authorization_code', 'code' => $code,
            'client_id' => $client['client_id'], 'resource' => $this->origin.'/mcp/page-builder',
            'redirect_uri' => $client['redirect_uris'][0], 'code_verifier' => $this->verifier], $overrides));
    }

    private function refresh(string $secret, array $client, array $overrides = [])
    {
        return $this->http('POST', '/oauth/king/token', array_replace(['grant_type' => 'refresh_token', 'refresh_token' => $secret,
            'client_id' => $client['client_id'], 'resource' => $this->origin.'/mcp/page-builder'], $overrides));
    }

    private function rpc(string $access, string $method = 'tools/list', array $params = [])
    {
        return $this->call('POST', $this->origin.'/mcp/page-builder', [], [], [], ['HTTP_HOST' => 'engineering.example.test',
            'HTTPS' => 'on', 'REMOTE_ADDR' => '198.51.100.55', 'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json, text/event-stream', 'HTTP_AUTHORIZATION' => 'Bearer '.$access],
            json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params ?: (object) []]));
    }

    public function test_discovery_challenge_and_explicit_deployment_switch(): void
    {
        $this->http('GET', '/.well-known/oauth-protected-resource/mcp/page-builder')->assertOk()
            ->assertJsonPath('resource', $this->origin.'/mcp/page-builder')->assertJsonPath('authorization_servers.0', $this->origin);
        $this->http('GET', '/.well-known/oauth-authorization-server')->assertOk()
            ->assertJsonPath('code_challenge_methods_supported.0', 'S256')->assertJsonPath('token_endpoint_auth_methods_supported.0', 'none');
        $this->rpc(str_repeat('b', 64))->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer realm="King MCP", resource_metadata="'.$this->origin.'/.well-known/oauth-protected-resource/mcp/page-builder", error="invalid_token"');
        config()->set('king-mcp.oauth.enabled', false);
        $this->http('GET', '/.well-known/oauth-authorization-server')->assertNotFound();
        $this->rpc($this->fixture['secret'])->assertUnauthorized(); // A local bearer never gains remote access.
    }

    public function test_real_code_pkce_mcp_flow_and_hashed_storage_without_content_writes(): void
    {
        $connection = $this->prepare();
        $client = $this->client();
        $service = app(OAuthConnectionService::class);
        $this->assertSame('pending', $service->state($connection));
        $before = DB::table('pages')->get()->toJson();
        $code = $this->code($client);
        $this->assertSame('pending', $service->state($connection->fresh()));
        $body = $this->exchange($code, $client)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->json();
        $this->assertSame('pending', $service->state($connection->fresh()));
        $this->assertSame('site:read', $body['scope']);
        $this->assertLessThanOrEqual(900, $body['expires_in']);
        $this->rpc($body['access_token'])->assertOk()->assertJsonCount(1, 'result.tools');
        $this->assertSame('connected', $service->state($connection->fresh()));
        $this->assertNotNull($connection->fresh()->last_activity_at);
        $this->assertSame($before, DB::table('pages')->get()->toJson());
        foreach ([$code, $body['access_token'], $body['refresh_token']] as $secret) {
            $this->assertStringNotContainsString($secret, DB::table('king_oauth_artifacts')->get()->toJson());
            $this->assertStringNotContainsString($secret, DB::table('king_mcp_tokens')->get()->toJson());
            $this->assertStringNotContainsString($secret, file_get_contents($this->sandbox.'/logs/king-mcp-audit.log'));
        }
        $this->assertSame(hash('sha256', $body['access_token']), KingMcpToken::latest('id')->first()->getRawOriginal('token_hash'));
        $this->rpc($body['access_token'], 'tools/call', ['name' => 'get_site_context'])->assertOk();
        $this->rpc($body['access_token'], 'tools/call', ['name' => 'list_pages'])->assertForbidden();
        $this->rpc($body['access_token'], 'tools/call', ['name' => 'publish_page'])->assertForbidden();
    }

    public function test_pkce_redirect_client_resource_and_code_replay_fail_closed(): void
    {
        $connection = $this->prepare();
        $client = $this->client();
        $code = $this->code($client);
        foreach ([['code_verifier' => str_repeat('z', 64)], ['redirect_uri' => 'http://127.0.0.1:51842/callback'],
            ['client_id' => 'unknown'], ['resource' => 'https://other.example.test/mcp/page-builder']] as $overrides) {
            $this->exchange($code, $client, $overrides)->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
        }
        $tokens = $this->exchange($code, $client)->assertOk()->json();
        $this->exchange($code, $client)->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
        $this->assertNotNull($connection->fresh()->revoked_at);
        $this->rpc($tokens['access_token'])->assertUnauthorized();
    }

    public function test_refresh_rotation_replay_revokes_the_entire_family_and_never_extends_lifetime(): void
    {
        $connection = $this->prepare();
        $client = $this->client();
        $first = $this->exchange($this->code($client), $client)->assertOk()->json();
        $deadline = $connection->expires_at;
        $next = $this->refresh($first['refresh_token'], $client)->assertOk()->json();
        $this->assertNotSame($first['refresh_token'], $next['refresh_token']);
        $this->assertEquals($deadline, $connection->fresh()->expires_at);
        $this->rpc($first['access_token'])->assertUnauthorized();
        $this->rpc($next['access_token'])->assertOk();
        $this->refresh($first['refresh_token'], $client)->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
        $this->rpc($next['access_token'])->assertUnauthorized();
        $this->refresh($next['refresh_token'], $client)->assertStatus(400);
    }

    public function test_expired_code_access_and_refresh_are_rejected(): void
    {
        $connection = $this->prepare();
        $client = $this->client();
        $code = $this->code($client);
        $this->travel(4)->minutes();
        $this->exchange($code, $client)->assertStatus(400);
        $this->travelBack();
        $this->prepare();
        $body = $this->exchange($this->code($client), $client)->assertOk()->json();
        $this->travel(16)->minutes();
        $this->rpc($body['access_token'])->assertUnauthorized();
        $this->refresh($body['refresh_token'], $client)->assertOk();
        $this->travel(31)->days();
        $this->refresh($body['refresh_token'], $client)->assertStatus(400);
        $this->travelBack();
    }

    public function test_persistent_refresh_survives_access_expiry_and_new_requests_without_reconsent(): void
    {
        (require database_path('migrations/2026_12_15_000001_allow_persistent_king_oauth_connections.php'))->up();
        config()->set('king-mcp.oauth.connection_days', null);
        $connection = $this->prepare();
        $client = $this->client();
        $tokens = $this->exchange($this->code($client), $client)->assertOk()->json();
        $this->assertNull($connection->fresh()->expires_at);
        $this->assertNull(KingOAuthArtifact::where('kind', 'refresh')->firstOrFail()->expires_at);
        $this->assertLessThanOrEqual(900, $tokens['expires_in']);
        $this->rpc($tokens['access_token'])->assertOk();
        $this->travel(16)->minutes();
        $this->assertSame('connected', app(OAuthConnectionService::class)->state($connection->fresh()));
        $this->rpc($tokens['access_token'])->assertUnauthorized()->assertHeader('WWW-Authenticate',
            'Bearer realm="King MCP", resource_metadata="'.$this->origin.'/.well-known/oauth-protected-resource/mcp/page-builder", error="invalid_token"');
        // Native clients can omit resource on refresh. The stored artifact retains exact resource binding.
        $next = $this->http('POST', '/oauth/king/token', ['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token'], 'client_id' => $client['client_id']])->assertOk()->json();
        $this->assertNotSame($tokens['refresh_token'], $next['refresh_token']);
        $this->travel(366)->days();
        $latest = $this->refresh($next['refresh_token'], $client)->assertOk()->json();
        $this->rpc($latest['access_token'])->assertOk();
        $this->assertSame('connected', app(OAuthConnectionService::class)->state($connection->fresh()));
        foreach ([$next['refresh_token'], $latest['refresh_token'], $latest['access_token']] as $secret) {
            $this->assertStringNotContainsString($secret, DB::table('king_oauth_artifacts')->get()->toJson());
            $this->assertStringNotContainsString($secret, file_get_contents($this->sandbox.'/logs/king-mcp-audit.log'));
        }
        app(OAuthConnectionService::class)->disconnect($this->fixture['user'], 'openai_codex');
        $this->assertSame('disconnected', app(OAuthConnectionService::class)->state($connection->fresh()));
        $this->refresh($latest['refresh_token'], $client)->assertStatus(400);
        $this->rpc($latest['access_token'])->assertUnauthorized();
        $this->travelBack();
    }

    public function test_idle_connection_requires_reauthorization_only_when_refresh_is_unusable(): void
    {
        $connection = $this->prepare();
        $client = $this->client();
        $tokens = $this->exchange($this->code($client), $client)->assertOk()->json();
        $this->rpc($tokens['access_token'])->assertOk();
        $this->travel(16)->minutes();
        $service = app(OAuthConnectionService::class);
        $this->assertSame('connected', $service->state($connection->fresh()));
        $refresh = KingOAuthArtifact::where('connection_id', $connection->id)->where('kind', 'refresh')->firstOrFail();
        $refresh->update(['expires_at' => now()->subSecond()]);
        $this->assertSame('reauthorize', $service->state($connection->fresh()));
        $refresh->update(['expires_at' => $connection->expires_at, 'used_at' => now()]);
        $this->assertSame('reauthorize', $service->state($connection->fresh()));
        $refresh->update(['used_at' => null, 'client_id' => 'different-client']);
        $this->assertSame('reauthorize', $service->state($connection->fresh()));
        $refresh->update(['client_id' => $client['client_id']]);
        $this->assertSame('connected', $service->state($connection->fresh()));
        $this->travelBack();
    }

    public function test_refresh_without_resource_still_rejects_wrong_client_resource_and_replay(): void
    {
        $connection = $this->prepare();
        $client = $this->client();
        $tokens = $this->exchange($this->code($client), $client)->assertOk()->json();
        $this->refresh($tokens['refresh_token'], $client, ['resource' => 'https://other.example.test/mcp/page-builder'])->assertStatus(400);
        $this->http('POST', '/oauth/king/token', ['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token'], 'client_id' => 'wrong-client'])->assertStatus(400);
        $rotated = $this->http('POST', '/oauth/king/token', ['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token'], 'client_id' => $client['client_id']])->assertOk()->json();
        $this->refresh($tokens['refresh_token'], $client)->assertStatus(400);
        $this->assertNotNull($connection->fresh()->revoked_at);
        $this->rpc($rotated['access_token'])->assertUnauthorized();
    }

    public function test_persistent_migration_preserves_existing_deadlines_and_down_expires_only_persistent_families(): void
    {
        $finite = $this->prepare();
        $deadline = $finite->expires_at;
        $migration = require database_path('migrations/2026_12_15_000001_allow_persistent_king_oauth_connections.php');
        $migration->up();
        $this->assertEquals($deadline, $finite->fresh()->expires_at);
        config()->set('king-mcp.oauth.connection_days', null);
        $persistent = $this->prepare();
        $client = $this->client();
        $tokens = $this->exchange($this->code($client), $client)->assertOk()->json();
        $migration->down();
        $this->assertNotNull($persistent->fresh()->revoked_at);
        $this->assertEquals($deadline, $finite->fresh()->expires_at);
        $this->rpc($tokens['access_token'])->assertUnauthorized();
        $this->refresh($tokens['refresh_token'], $client)->assertStatus(400);
    }

    public function test_selected_scopes_tools_and_record_ceiling_are_preserved(): void
    {
        config()->set('king-mcp.oauth.record_grants', ['pages' => []]);
        $connection = $this->prepare(['pages:read'], ['list_pages']);
        $client = $this->client();
        $body = $this->exchange($this->code($client, ['scope' => 'site:read pages:read']), $client)->assertOk()->assertJsonPath('scope', 'pages:read')->json();
        $this->rpc($body['access_token'])->assertOk()->assertJsonCount(1, 'result.tools');
        $this->rpc($body['access_token'], 'tools/call', ['name' => 'list_pages'])->assertOk()->assertJsonCount(0, 'result.structuredContent.data.items');
        $this->refresh($body['refresh_token'], $client, ['scope' => 'pages:read site:read'])->assertStatus(400)->assertJsonPath('error', 'invalid_scope');
        $new = $this->refresh($body['refresh_token'], $client)->assertOk()->json();
        $token = KingMcpToken::latest('id')->first();
        $this->assertSame(['pages' => []], $token->record_grants);
        $this->assertSame(['list_pages'], $token->allowed_tools);
        config()->set('king-mcp.tools', ['get_site_context']);
        $this->assertSame(['get_site_context'], app(\App\AI\OAuth\OAuthPolicy::class)->tools(['site:read', 'pages:read']));
        $this->assertFalse(app(OAuthConnectionService::class)->eligible($connection->fresh()));
        $this->rpc($new['access_token'])->assertUnauthorized();
        $this->assertSame('disabled', app(OAuthConnectionService::class)->state($connection->fresh()));
    }

    public function test_emergency_disable_inactive_admin_installation_and_audience_apply_to_oauth(): void
    {
        $this->prepare();
        $client = $this->client();
        $body = $this->exchange($this->code($client), $client)->assertOk()->json();
        foreach (['status' => 'inactive', 'is_admin' => false] as $field => $value) {
            $user = $this->fixture['user'];
            $old = $user->$field;
            $user->update([$field => $value]);
            $this->rpc($body['access_token'])->assertUnauthorized();
            $this->refresh($body['refresh_token'], $client)->assertStatus(400);
            $user->update([$field => $old]);
        }
        $token = KingMcpToken::latest('id')->first();
        $token->update(['oauth_resource' => 'https://other.example.test/mcp/page-builder']);
        $this->rpc($body['access_token'])->assertUnauthorized();
        $token->update(['oauth_resource' => $this->origin.'/mcp/page-builder']);
        $original = config('king-mcp.installation_id');
        config()->set('king-mcp.installation_id', 'different-installation-identity');
        $this->rpc($body['access_token'])->assertUnauthorized();
        config()->set('king-mcp.installation_id', $original);
        file_put_contents(app(McpAccessPolicy::class)->emergencyFile(), 'disabled');
        $this->rpc($body['access_token'])->assertNotFound();
        $this->refresh($body['refresh_token'], $client)->assertNotFound();
    }

    public function test_registration_and_authorization_reject_unsafe_or_unregistered_redirects(): void
    {
        $this->http('POST', '/oauth/king/register', ['redirect_uris' => ['http://127.0.0.1:51841/callback'], 'grant_types' => 'invalid'], true)
            ->assertStatus(400)->assertJsonPath('error', 'invalid_request');
        foreach (['http://attacker.example/callback', 'https://attacker.example/callback', 'https://trusted.example@attacker.example/cb', 'http://127.0.0.1:1234/cb#fragment'] as $uri) {
            $this->http('POST', '/oauth/king/register', ['redirect_uris' => [$uri]], true)->assertStatus(400)->assertJsonPath('error', 'invalid_redirect_uri');
        }
        $client = $this->client();
        foreach ([['code_challenge_method' => 'plain'], ['code_challenge' => 'bad'], ['resource' => $this->origin],
            ['response_type' => 'token'], ['redirect_uri' => 'http://127.0.0.1:9999/callback']] as $overrides) {
            $this->http('GET', '/oauth/king/authorize', $this->auth($client, $overrides))->assertStatus(400)->assertHeaderMissing('Location');
        }
        $this->http('POST', '/oauth/king/token?refresh_token=forbidden', [])->assertStatus(400);
    }

    public function test_consent_requires_pending_permission_selection_and_can_be_denied(): void
    {
        $client = $this->client();
        $this->actingAs($this->fixture['user']);
        $this->http('GET', '/oauth/king/authorize', $this->auth($client))->assertStatus(400)->assertJsonPath('error', 'access_denied');
        $this->prepare();
        $this->http('GET', '/oauth/king/authorize', $this->auth($client))->assertOk();
        $ticket = array_key_last(session('king_oauth'));
        $response = $this->http('POST', '/oauth/king/consent', ['ticket' => $ticket, 'decision' => 'deny'])->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('access_denied', $query['error']);
        $this->assertSame($this->origin, $query['iss']);
        $this->assertSame(0, KingOAuthArtifact::count());
        $this->http('POST', '/oauth/king/consent', ['ticket' => $ticket, 'decision' => 'approve'])->assertStatus(400);
    }

    public function test_disconnect_permissions_and_revocation_endpoint_invalidate_access_and_refresh(): void
    {
        $this->prepare();
        $client = $this->client();
        $body = $this->exchange($this->code($client), $client)->assertOk()->json();
        $this->prepare(); // Changing permissions invalidates previous credentials, including refresh.
        $this->rpc($body['access_token'])->assertUnauthorized();
        $this->refresh($body['refresh_token'], $client)->assertStatus(400);
        $body = $this->exchange($this->code($client), $client)->assertOk()->json();
        $this->http('POST', '/oauth/king/revoke', ['client_id' => 'wrong-client', 'token' => $body['refresh_token']])->assertOk();
        $this->rpc($body['access_token'])->assertOk();
        $this->http('POST', '/oauth/king/revoke', ['client_id' => $client['client_id'], 'token' => $body['refresh_token']])->assertOk();
        $this->rpc($body['access_token'])->assertUnauthorized();
        $this->refresh($body['refresh_token'], $client)->assertStatus(400);
        $this->prepare();
        $body = $this->exchange($this->code($client), $client)->assertOk()->json();
        app(OAuthConnectionService::class)->disconnect($this->fixture['user'], 'openai_codex');
        $this->rpc($body['access_token'])->assertUnauthorized();
    }

    public function test_oauth_rate_limit_does_not_bypass_existing_ip_budget(): void
    {
        config()->set('king-mcp.ip_requests_per_minute', 1);
        $this->http('GET', '/.well-known/oauth-authorization-server')->assertOk();
        $this->http('GET', '/.well-known/oauth-authorization-server')->assertStatus(429)->assertHeader('Retry-After', '60');
    }

    public function test_emergency_resume_does_not_resurrect_existing_refresh_credentials(): void
    {
        $connection = $this->prepare();
        $client = $this->client();
        $body = $this->exchange($this->code($client), $client)->assertOk()->json();
        $tokens = app(McpTokenService::class);
        $tokens->disableRemote($this->fixture['user']);
        $tokens->resumeRemote($this->fixture['user']);
        $this->assertNotNull($connection->fresh()->revoked_at);
        $this->rpc($body['access_token'])->assertUnauthorized();
        $this->refresh($body['refresh_token'], $client)->assertStatus(400);
    }

    public function test_stale_consent_ticket_cannot_authorize_a_replacement_invitation(): void
    {
        $this->prepare();
        $client = $this->client();
        $this->actingAs($this->fixture['user']);
        $this->http('GET', '/oauth/king/authorize', $this->auth($client))->assertOk();
        $ticket = array_key_last(session('king_oauth'));
        $replacement = $this->prepare();
        $this->http('POST', '/oauth/king/consent', ['ticket' => $ticket, 'decision' => 'approve'])->assertStatus(400);
        $this->assertNull($replacement->fresh()->authorized_at);
    }

    public function test_token_boundary_suppresses_exception_details_and_raw_credentials(): void
    {
        $this->prepare();
        $client = $this->client();
        $code = $this->code($client);
        Schema::drop('king_oauth_artifacts');
        config()->set('app.debug', true);
        $this->exchange($code, $client)->assertStatus(503)->assertExactJson(['error' => 'server_error']);
        $logs = file_get_contents($this->sandbox.'/logs/king-mcp-audit.log');
        if (is_file($this->sandbox.'/logs/laravel.log')) {
            $logs .= file_get_contents($this->sandbox.'/logs/laravel.log');
        }
        $this->assertStringNotContainsString($code, $logs);
        $this->assertStringNotContainsString($this->verifier, $logs);
    }

    public function test_loopback_development_uses_the_same_discovery_without_enabling_remote_access(): void
    {
        config()->set(['app.url' => 'http://localhost:8000', 'king-mcp.remote.enabled' => false]);
        $server = ['HTTP_HOST' => 'localhost:8000', 'REMOTE_ADDR' => '127.0.0.1', 'HTTPS' => 'off'];
        $this->call('GET', 'http://localhost:8000/.well-known/oauth-protected-resource', [], [], [], $server)
            ->assertOk()->assertJsonPath('resource', 'http://localhost:8000/mcp/page-builder');
        $this->call('GET', 'http://localhost:8000/.well-known/oauth-authorization-server', [], [], [], array_replace($server, ['HTTP_X_FORWARDED_PROTO' => 'https']))->assertNotFound();
        $this->assertFalse(app(McpAccessPolicy::class)->remoteEnabled());
    }

    public function test_csrf_is_required_and_session_cookie_cannot_authenticate_mcp(): void
    {
        $this->prepare();
        $client = $this->client();
        $this->actingAs($this->fixture['user']);
        $this->http('GET', '/oauth/king/authorize', $this->auth($client))->assertOk();
        $ticket = array_key_last(session('king_oauth'));
        $this->rpc('')->assertUnauthorized();
        // Production mode enables Laravel's actual CSRF validation in this isolated test only.
        app()->instance('env', 'production');
        $this->http('POST', '/oauth/king/consent', ['ticket' => $ticket, 'decision' => 'approve'])->assertStatus(419);
        $this->assertSame(0, KingOAuthArtifact::count());
    }

    public function test_filament_page_wizard_and_credential_ownership(): void
    {
        $this->actingAs($this->fixture['user']);
        $component = Livewire::test(AiIntegrations::class)->assertOk()->assertSee('OpenAI Codex')->assertSee('اعتبارنامه‌های فعال این حساب')
            ->mountAction('connect', ['provider' => 'openai_codex'])->assertActionMounted('connect');
        $component->set('mountedActionsData.0.scopes', ['site:read'])->set('mountedActionsData.0.tools', ['get_site_context'])
            ->call('dispatchFormEvent', 'wizard::nextStep', 'mountedActionsData.0', 0)
            ->call('dispatchFormEvent', 'wizard::nextStep', 'mountedActionsData.0', 1)->assertHasNoFormErrors();
        $this->assertSame(['site:read'], app(OAuthConnectionService::class)->latest($this->fixture['user'])->scopes);
        $component->callMountedAction()->assertHasFormErrors(['verification']);
        $other = User::create(['name' => 'Other administrator', 'email' => 'other@example.test', 'password' => 'test-password', 'is_admin' => true, 'status' => 'active']);
        $this->actingAs($other);
        try {
            app(OAuthConnectionService::class)->revokeCredential($other, $this->fixture['token']->id);
            $this->fail('Cross-account credential revocation must fail.');
        } catch (ModelNotFoundException) {
            $this->assertNull($this->fixture['token']->fresh()->revoked_at);
        }
        $other->update(['is_admin' => false]);
        $this->assertFalse(AiIntegrations::canAccess());
    }

    public function test_admin_page_and_modal_render_with_real_filament_styles_on_mobile_and_desktop(): void
    {
        $this->actingAs($this->fixture['user']);
        $response = $this->get($this->origin.'/admin/ai-integrations')->assertOk();
        $directory = base_path('storage/framework/testing');
        $html = $response->getContent();
        file_put_contents($directory.'/ai-integrations-page.html', $html);
        $component = Livewire::test(AiIntegrations::class)->mountAction('connect', ['provider' => 'openai_codex']);
        file_put_contents($directory.'/ai-integrations-modal.html', $component->html());
        $this->assertStringContainsString('معرفی', $component->html());
        $binary = getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Chrome is required for the Filament visual check.');
        }
        preg_match('~<head>(.*?)</head>~s', $html, $head);
        $head = preg_replace('~<script\b[^>]*>.*?</script>~s', '', $head[1]);
        $head = preg_replace_callback('~<link\b[^>]*>~s', function ($match): string {
            if (! preg_match('~href="([^"]+)"~', $match[0], $url)) {
                return '';
            }
            $path = parse_url(html_entity_decode($url[1]), PHP_URL_PATH);
            $file = $path ? realpath(public_path(ltrim($path, '/'))) : false;

            return $file && str_starts_with($file, realpath(public_path()).DIRECTORY_SEPARATOR) && str_ends_with($file, '.css')
                ? '<style>'.file_get_contents($file).'</style>' : '';
        }, $head);
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
        try {
            $page = $browser->createPage();
            foreach (['page', 'intro', 'permissions', 'instructions', 'verification'] as $screen) {
                $body = $screen === 'page' ? $html : $component->html();
                $body = preg_replace('~<script\b[^>]*>.*?</script>~s', '', $body);
                if ($screen === 'page') {
                    preg_match('~<body\b[^>]*>(.*)</body>~s', $body, $bodyMatch);
                    $body = $bodyMatch[1];
                }
                $page->setHtml('<!doctype html><html dir="rtl" lang="fa"><head>'.$head.'</head><body class="fi-body">'.$body.'</body></html>');
                if ($screen === 'page') {
                    $page->evaluate('document.body.innerHTML=document.querySelector(".fi-page").outerHTML;document.querySelectorAll(".fi-modal").forEach(e=>e.remove());document.body.style.padding="24px"')->getReturnValue();
                } else {
                    $page->evaluate('document.body.innerHTML=document.querySelector(".fi-modal").outerHTML;document.querySelectorAll("[x-cloak]").forEach(e=>e.removeAttribute("x-cloak"));document.querySelectorAll(".fi-fo-wizard-step").forEach(e=>e.style.display=e.id==='.json_encode($screen).' ? "block":"none");document.querySelectorAll(".fi-loading-indicator").forEach(e=>e.remove())')->getReturnValue();
                }
                foreach ([1440, 390] as $width) {
                    $page->setViewport($width, 1000)->await();
                    $this->assertSame($width, $page->evaluate('innerWidth')->getReturnValue(), 'Actual Chrome viewport');
                    $page->evaluate('window.scrollTo(0,0)')->getReturnValue();
                    foreach (['light', 'dark'] as $theme) {
                        $page->evaluate('document.documentElement.classList.toggle("dark", '.($theme === 'dark' ? 'true' : 'false').')')->getReturnValue();
                        $this->assertTrue($page->evaluate('document.documentElement.scrollWidth <= innerWidth + 1')->getReturnValue(), "$screen $width $theme overflow");
                        if ($screen === 'page') {
                            $this->assertSame([], $page->evaluate('Array.from(document.querySelectorAll(".fi-section")).map(e=>e.getBoundingClientRect()).filter(r=>r.left < -1 || r.right > innerWidth+1).map(r=>({left:r.left,right:r.right,width:innerWidth}))')->getReturnValue(), "$width $theme card bounds");
                        }
                        if ($theme === 'light' && in_array($screen, ['page', 'permissions'], true)) {
                            $page->evaluate('new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))')->getReturnValue();
                            $page->screenshot(['captureBeyondViewport' => false])->saveToFile($directory."/ai-integrations-{$screen}-{$width}.png");
                        }
                    }
                }
            }
        } finally {
            $browser->close();
        }
    }
}
