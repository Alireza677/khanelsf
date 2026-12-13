<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Security\McpAccessPolicy;
use App\Mcp\Security\McpTokenService;
use App\Mcp\Tools\ReadTool;
use App\Models\KingMcpToken;
use App\Models\Page;
use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Request;
use Tests\Support\McpFixture;
use Tests\TestCase;

final class RemoteMcpTest extends TestCase
{
    private array $fixture;

    private string $sandbox;

    private string $origin = 'https://engineering.example.test';

    protected function setUp(): void
    {
        parent::setUp();
        $this->sandbox = sys_get_temp_dir().'/king-mcp-phase2-'.bin2hex(random_bytes(8));
        foreach (['', '/logs', '/framework', '/framework/cache'] as $directory) {
            mkdir($this->sandbox.$directory, 0700);
        }
        app()->useStoragePath($this->sandbox);
        config()->set('king-mcp.limiter_driver', 'array');
        McpFixture::schema();
        $this->fixture = McpFixture::seed();
        config()->set('app.url', $this->origin);
        config()->set('king-mcp.remote.origin', $this->origin);
        config()->set('king-mcp.remote.enabled', true);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if (isset($this->sandbox) && str_starts_with(str_replace('\\', '/', $this->sandbox), str_replace('\\', '/', sys_get_temp_dir()).'/king-mcp-phase2-')) {
            (new Filesystem)->deleteDirectory($this->sandbox);
        }
    }

    private function credential(array $scopes = [], array $tools = [], ?array $grants = null): array
    {
        return app(McpTokenService::class)->issue($this->fixture['user'], 'remote fixture', $scopes ?: $this->fixture['token']->scopes,
            $tools ?: ReadTool::names(), 60, $grants, $this->fixture['user'], 'remote');
    }

    private function rpc(string $method, ?string $secret, array $params = [], array $server = [], ?string $body = null)
    {
        $target = (($server['HTTPS'] ?? 'on') === 'off' ? 'http://' : 'https://').($server['HTTP_HOST'] ?? 'engineering.example.test');

        return $this->call('POST', $target.'/mcp/page-builder', [], [], [], array_replace([
            'HTTP_HOST' => 'engineering.example.test', 'HTTPS' => 'on', 'REMOTE_ADDR' => '198.51.100.25',
            'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json, text/event-stream',
            'HTTP_AUTHORIZATION' => $secret === null ? '' : 'Bearer '.$secret,
        ], $server), $body ?? json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params === [] ? (object) [] : $params]));
    }

    public function test_remote_default_off_and_legacy_local_token_cannot_be_promoted(): void
    {
        config()->set('king-mcp.remote.enabled', false);
        $this->rpc('tools/list', $this->fixture['secret'])->assertNotFound();
        config()->set('king-mcp.remote.enabled', true);
        $this->rpc('tools/list', $this->fixture['secret'])->assertUnauthorized();
    }

    public function test_complete_production_mode_read_cycle_and_no_content_or_token_writes(): void
    {
        [$token, $secret] = $this->credential();
        $before = McpFixture::snapshot();
        app()->instance('env', 'production');
        $this->rpc('initialize', $secret, ['protocolVersion' => '2025-11-25', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'remote-fixture-client', 'version' => '1']])
            ->assertOk()->assertJsonPath('result.serverInfo.name', 'King Page Builder');
        $this->rpc('notifications/initialized', $secret, [], [], '{"jsonrpc":"2.0","method":"notifications/initialized"}')->assertStatus(202);
        $response = $this->rpc('tools/list', $secret)->assertOk();
        $this->assertEqualsCanonicalizing(ReadTool::names(), array_column($response->json('result.tools'), 'name'));
        $this->assertCount(13, $response->json('result.tools'));
        $site = $this->rpc('tools/call', $secret, ['name' => 'get_site_context'])->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $site->assertJsonPath('result.structuredContent.data.base_url', $this->origin)
            ->assertJsonPath('result.structuredContent.data.installation_public_id', hash('sha256', config('king-mcp.installation_id')));
        foreach ([['list_pages', []], ['list_block_types', ['context' => 'template', 'target' => 'service_index']],
            ['get_block_schema', ['type' => 'hero', 'context' => 'template', 'target' => 'service_index']]] as [$name, $arguments]) {
            $this->rpc('tools/call', $secret, ['name' => $name, 'arguments' => (object) $arguments])->assertOk()->assertJsonPath('result.isError', false);
        }
        $this->assertSame($before, McpFixture::snapshot());
        $this->assertStringNotContainsString($secret, file_get_contents($this->sandbox.'/logs/king-mcp-audit.log'));
        $this->assertSame(hash('sha256', $secret), $token->getRawOriginal('token_hash'));
    }

    public function test_missing_invalid_expired_revoked_and_cross_installation_tokens_are_denied(): void
    {
        [$token, $secret] = $this->credential();
        $this->rpc('tools/list', null)->assertUnauthorized();
        $this->rpc('tools/list', str_repeat('f', 64))->assertUnauthorized();
        foreach (['expires_at' => now()->subMinute(), 'revoked_at' => now(), 'installation_id' => 'another-installation-identity', 'audience' => 'https://other.example.test'] as $field => $value) {
            $original = $token->$field;
            $token->update([$field => $value]);
            $this->rpc('tools/list', $secret)->assertUnauthorized();
            $token->update([$field => $original]);
        }
    }

    public function test_owner_and_issuer_must_remain_active_administrators(): void
    {
        $issuer = User::create(['name' => 'Issuer', 'email' => 'issuer@example.test', 'password' => 'fixture-only', 'is_admin' => true, 'status' => 'active']);
        [$token, $secret] = app(McpTokenService::class)->issue($this->fixture['user'], 'remote', ['site:read'], ['get_site_context'], 60, null, $issuer, 'remote');
        foreach ([$this->fixture['user'], $issuer] as $user) {
            foreach (['status' => 'inactive', 'is_admin' => false] as $field => $value) {
                $original = $user->$field;
                $user->update([$field => $value]);
                $this->rpc('tools/list', $secret)->assertUnauthorized();
                $user->update([$field => $original]);
            }
        }
    }

    public function test_scopes_allowlists_records_and_write_attempts_are_enforced(): void
    {
        [$token, $secret] = $this->credential(['pages:read'], ['list_pages', 'get_page'], ['pages' => []]);
        $this->rpc('tools/list', $secret)->assertJsonCount(2, 'result.tools');
        $this->rpc('tools/call', $secret, ['name' => 'get_site_context'])->assertForbidden();
        $this->rpc('tools/call', $secret, ['name' => 'list_pages'])->assertJsonCount(0, 'result.structuredContent.data.items');
        $this->rpc('tools/call', $secret, ['name' => 'get_page', 'arguments' => ['page_id' => $this->fixture['public']->id]])
            ->assertJsonPath('result.structuredContent.error.code', 'not_found');
        foreach (['create_page', 'update_page', 'publish_page', 'execute_sql', 'shell'] as $name) {
            $this->rpc('tools/call', $secret, ['name' => $name])->assertForbidden();
        }
        $token->update(['scopes' => []]);
        $this->rpc('tools/list', $secret)->assertJsonCount(0, 'result.tools');
        $this->rpc('tools/call', $secret, ['name' => 'list_pages'])->assertForbidden();
    }

    public function test_insecure_host_origin_and_spoofed_forwarded_headers_fail_closed(): void
    {
        [, $secret] = $this->credential();
        foreach ([['HTTPS' => 'off'], ['HTTP_HOST' => 'attacker.example.test'],
            ['HTTPS' => 'off', 'HTTP_X_FORWARDED_PROTO' => 'https'], ['HTTP_X_FORWARDED_FOR' => '127.0.0.1'],
            ['HTTP_X_FORWARDED_HOST' => 'engineering.example.test'], ['HTTP_FORWARDED' => 'proto=https;host=engineering.example.test']] as $server) {
            $this->rpc('tools/list', $secret, [], $server)->assertNotFound();
        }
        $this->rpc('tools/list', $secret, [], ['HTTP_ORIGIN' => 'https://attacker.example.test'])->assertStatus(400);
        $this->rpc('tools/list', $secret, [], ['HTTP_ORIGIN' => $this->origin])->assertStatus(400);
        config()->set('king-mcp.remote.allowed_origins', [$this->origin]);
        $this->rpc('tools/list', $secret, [], ['HTTP_ORIGIN' => $this->origin])->assertOk();
        $this->rpc('tools/list', $secret, [], ['HTTP_ORIGIN' => 'null'])->assertStatus(400);
    }

    public function test_only_explicit_proxy_with_overwritten_single_value_headers_is_trusted(): void
    {
        [, $secret] = $this->credential();
        config()->set('king-mcp.remote.trusted_proxies', ['10.20.0.0/24']);
        $server = ['HTTPS' => 'off', 'REMOTE_ADDR' => '10.20.0.5', 'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_FOR' => '198.51.100.30', 'HTTP_X_FORWARDED_HOST' => 'engineering.example.test'];
        $this->rpc('tools/list', $secret, [], $server)->assertOk();
        $links = $this->rpc('tools/call', $secret, ['name' => 'list_internal_link_targets', 'arguments' => ['target_key' => 'page']], $server)
            ->assertOk()->json('result.structuredContent.data.items');
        $this->assertNotEmpty($links);
        foreach ($links as $link) {
            $this->assertStringStartsWith($this->origin.'/', $link['url']);
        }
        foreach ([['REMOTE_ADDR' => '10.21.0.5'], ['HTTP_X_FORWARDED_PROTO' => 'https,http'],
            ['HTTP_X_FORWARDED_FOR' => '198.51.100.30,127.0.0.1'], ['HTTP_X_FORWARDED_HOST' => 'attacker.example.test'],
            ['HTTP_X_FORWARDED_PORT' => '80']] as $override) {
            $this->rpc('tools/list', $secret, [], array_replace($server, $override))->assertNotFound();
        }
        config()->set('king-mcp.remote.trusted_proxies', ['*', '0.0.0.0/0']);
        $this->rpc('tools/list', $secret, [], $server)->assertNotFound();
    }

    public function test_rate_limits_payload_validation_and_no_cache_errors(): void
    {
        [, $secret] = $this->credential();
        config()->set('king-mcp.requests_per_minute', 1);
        $this->rpc('tools/list', $secret)->assertOk();
        $this->rpc('tools/list', $secret)->assertStatus(429)->assertHeader('Cache-Control', 'no-store, private');
        config()->set('king-mcp.requests_per_minute', 60);
        foreach (['[1,2]', '{"jsonrpc":"2.0","id":1,"method":"tools/list","params":[1]}', '{invalid}'] as $body) {
            $this->rpc('tools/list', $secret, [], [], $body)->assertStatus(400);
        }
        $this->rpc('tools/list', $secret, [], [], str_repeat('x', config('king-mcp.max_input_bytes') + 1))->assertStatus(400);
        $this->rpc('tools/list', $secret, [], ['HTTP_MCP_SESSION_ID' => str_repeat('x', 129)])->assertStatus(400);
        config()->set('king-mcp.ip_requests_per_minute', 1);
        $this->rpc('tools/list', $secret)->assertStatus(429);
    }

    public function test_rotation_is_atomic_restricted_and_management_works_while_remote_disabled(): void
    {
        [$old, $oldSecret] = $this->credential(['pages:read'], ['list_pages'], ['pages' => [$this->fixture['public']->id]]);
        [$new, $newSecret] = app(McpTokenService::class)->rotate($old->id, $this->fixture['user']);
        $this->assertSame($old->scopes, $new->scopes);
        $this->assertSame($old->record_grants, $new->record_grants);
        $this->assertSame($old->allowed_tools, $new->allowed_tools);
        $this->assertSame($new->id, $old->fresh()->replaced_by_token_id);
        $this->rpc('tools/list', $oldSecret)->assertUnauthorized();
        $this->rpc('tools/list', $newSecret)->assertOk();
        config()->set('king-mcp.remote.enabled', false);
        $this->assertTrue(app(McpTokenService::class)->revoke($new->id, $this->fixture['user']));
        $this->assertFalse(app(McpTokenService::class)->revoke($new->id, $this->fixture['user']));
    }

    public function test_emergency_disable_revokes_tokens_and_resume_never_resurrects_them(): void
    {
        [$token, $secret] = $this->credential();
        $service = app(McpTokenService::class);
        $this->assertSame(1, $service->disableRemote($this->fixture['user']));
        $this->rpc('tools/list', $secret)->assertNotFound();
        $service->resumeRemote($this->fixture['user']);
        $this->rpc('tools/list', $secret)->assertUnauthorized();
        $this->assertNotNull($token->fresh()->revoked_at);
        $this->assertNull($this->fixture['token']->fresh()->revoked_at);
    }

    public function test_cli_delivers_remote_secret_only_to_exclusive_private_file_and_rolls_back_failed_rotation(): void
    {
        $path = $this->sandbox.'/credential.secret';
        $options = ['--user' => $this->fixture['user']->id, '--issuer' => $this->fixture['user']->id, '--mode' => 'remote',
            '--scope' => ['site:read'], '--secret-file' => $path];
        $this->assertSame(0, Artisan::call('king:mcp-token', ['operation' => 'issue', ...$options]));
        $secret = trim(file_get_contents($path));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $secret);
        $this->assertStringNotContainsString($secret, Artisan::output());
        $this->assertStringNotContainsString($secret, file_get_contents($this->sandbox.'/logs/king-mcp-audit.log'));
        $token = KingMcpToken::where('token_hash', hash('sha256', $secret))->firstOrFail();
        $count = KingMcpToken::count();
        $this->assertSame(1, Artisan::call('king:mcp-token', ['operation' => 'rotate', '--id' => $token->id, '--issuer' => $this->fixture['user']->id, '--secret-file' => $path]));
        $this->assertSame($count, KingMcpToken::count());
        $this->assertNull($token->fresh()->revoked_at);
        $this->assertSame($secret, trim(file_get_contents($path)));
        $this->assertSame(0, Artisan::call('king:mcp-token', ['operation' => 'rotate', '--id' => $token->id, '--issuer' => $this->fixture['user']->id, '--secret-file' => $this->sandbox.'/rotated.secret']));
        $this->assertNotNull($token->fresh()->revoked_at);
    }

    public function test_issuance_rejects_invalid_scope_delegation_public_owner_and_wrong_installation_management(): void
    {
        try {
            $this->credential(['site:read'], ['get_page']);
            $this->fail('Tool without its scope was accepted.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
        try {
            $this->credential(['write:all'], ['get_page']);
            $this->fail('Unknown scope accepted.');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
        [$token] = $this->credential();
        config()->set('king-mcp.installation_id', 'another-installation-identity');
        $this->assertFalse(app(McpTokenService::class)->revoke($token->id, $this->fixture['user']));
        $this->fixture['user']->update(['is_admin' => false]);
        $this->expectException(ValidationException::class);
        $this->credential();
    }

    public function test_all_transport_methods_require_authentication_and_sessions_never_replace_credentials(): void
    {
        [, $secret] = $this->credential();
        foreach (['GET', 'DELETE'] as $method) {
            $server = ['HTTP_HOST' => 'engineering.example.test', 'HTTPS' => 'on', 'REMOTE_ADDR' => '198.51.100.25', 'HTTP_ACCEPT' => 'application/json'];
            $this->call($method, $this->origin.'/mcp/page-builder', [], [], [], $server)->assertUnauthorized();
            $this->call($method, $this->origin.'/mcp/page-builder', [], [], [], [...$server, 'HTTP_AUTHORIZATION' => 'Bearer '.$secret])
                ->assertStatus(405)->assertHeader('Allow', 'POST');
        }
        $this->rpc('tools/list', null, [], ['HTTP_MCP_SESSION_ID' => 'previously-valid-session'])->assertUnauthorized();
    }

    public function test_global_proxy_trust_cannot_override_mcp_policy_and_canonical_url_is_required(): void
    {
        [, $secret] = $this->credential();
        Request::setTrustedProxies(['198.51.100.25'], Request::HEADER_X_FORWARDED_PROTO);
        try {
            $this->rpc('tools/list', $secret, [], ['HTTPS' => 'off', 'HTTP_X_FORWARDED_PROTO' => 'https'])->assertNotFound();
        } finally {
            Request::setTrustedProxies([], 0);
        }
        config()->set('app.url', 'https://other.example.test');
        $this->rpc('tools/list', $secret)->assertNotFound();
        config()->set('app.url', $this->origin);
        config()->set('king-mcp.enabled', false);
        $this->rpc('tools/list', $secret)->assertNotFound();
    }

    public function test_resume_finishes_revocation_after_an_interrupted_disable(): void
    {
        [$token, $secret] = $this->credential();
        file_put_contents(app(McpAccessPolicy::class)->emergencyFile(), "disabled\n");
        $this->assertNull($token->fresh()->revoked_at);
        app(McpTokenService::class)->resumeRemote($this->fixture['user']);
        $this->assertNotNull($token->fresh()->revoked_at);
        $this->rpc('tools/list', $secret)->assertUnauthorized();
    }

    public function test_migration_is_additive_and_rollback_preserves_content(): void
    {
        $before = Page::pluck('title', 'id')->all();
        $migration = require database_path('migrations/2026_12_12_000001_add_remote_identity_to_king_mcp_tokens.php');
        $migration->down();
        $this->assertFalse(Schema::hasColumn('king_mcp_tokens', 'audience'));
        $this->assertSame($before, Page::pluck('title', 'id')->all());
        $migration->up();
        $this->assertTrue(Schema::hasColumn('king_mcp_tokens', 'issued_by_user_id'));
    }
}
