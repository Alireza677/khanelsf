<?php

namespace Tests\Feature\Mcp;

use App\CMS\Application\Queries\PageBuilderDiscovery;
use App\CMS\Capabilities\BlockCapabilityCatalog;
use App\CMS\Capabilities\SourceSchemaReader;
use App\Filament\Forms\Components\BlockBuilder;
use App\Mcp\Security\McpTokenService;
use App\Mcp\Tools\ReadTool;
use App\Models\KingMcpToken;
use App\Models\Media;
use App\Models\User;
use App\Services\SettingsService;
use Filament\Forms\Form;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\McpPageFormComponent;
use Tests\Support\McpFixture;
use Tests\TestCase;

final class PageBuilderMcpTest extends TestCase
{
    private array $fixture;

    private string $sandbox;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sandbox = sys_get_temp_dir().'/king-mcp-local-test-'.bin2hex(random_bytes(8));
        foreach (['', '/logs', '/framework', '/framework/cache', '/framework/views'] as $directory) {
            mkdir($this->sandbox.$directory, 0700);
        }
        app()->useStoragePath($this->sandbox);
        config()->set('king-mcp.limiter_driver', 'array');
        McpFixture::assertIsolation();
        McpFixture::schema();
        $this->fixture = McpFixture::seed();
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if (isset($this->sandbox) && str_starts_with(str_replace('\\', '/', $this->sandbox), str_replace('\\', '/', sys_get_temp_dir()).'/king-mcp-local-test-')) {
            (new Filesystem)->deleteDirectory($this->sandbox);
        }
    }

    private function rpc(string $method, array $params = [], ?string $secret = null)
    {
        return $this->withHeaders(['Authorization' => 'Bearer '.($secret ?? $this->fixture['secret']), 'Accept' => 'application/json, text/event-stream'])
            ->postJson('/mcp/page-builder', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params]);
    }

    private function invokeTool(string $name, array $arguments = [], ?string $secret = null)
    {
        return $this->rpc('tools/call', ['name' => $name, 'arguments' => $arguments === [] ? (object) [] : $arguments], $secret);
    }

    public function test_handshake_discovery_and_every_read_tool_leave_cms_unchanged(): void
    {
        $this->rpc('initialize', ['protocolVersion' => '2025-11-25', 'capabilities' => (object) [], 'clientInfo' => ['name' => 'phpunit-real-http-stack', 'version' => '1']])
            ->assertOk()->assertJsonPath('result.serverInfo.name', 'King Page Builder');
        $tools = $this->rpc('tools/list')->assertOk()->json('result.tools');
        $this->assertEqualsCanonicalizing(ReadTool::names(), array_column($tools, 'name'));
        $before = McpFixture::snapshot();
        $inputs = ['get_page' => ['page_id' => $this->fixture['public']->id], 'get_block_schema' => ['type' => 'hero'],
            'get_block_capabilities' => ['type' => 'feature_grid'], 'list_block_templates' => ['type' => 'cta'], 'get_media' => ['media_id' => 999]];
        foreach (ReadTool::names() as $name) {
            $response = $this->invokeTool($name, $inputs[$name] ?? [])->assertOk();
            if ($name === 'get_media') {
                $response->assertJsonPath('result.isError', true)->assertJsonPath('result.structuredContent.error.code', 'not_found');
            } else {
                $response->assertJsonPath('result.isError', false)->assertJsonPath('result.structuredContent.schema_version', 1);
            }
        }
        $this->assertSame($before, McpFixture::snapshot());
    }

    public function test_authentication_expiry_revocation_installation_and_active_actor(): void
    {
        $this->rpc('tools/list', [], str_repeat('0', 64))->assertUnauthorized();
        $this->fixture['token']->update(['expires_at' => now()->subMinute()]);
        $this->rpc('tools/list')->assertUnauthorized();
        $this->fixture['token']->update(['expires_at' => now()->addHour(), 'revoked_at' => now()]);
        $this->rpc('tools/list')->assertUnauthorized();
        $this->fixture['token']->update(['revoked_at' => null, 'installation_id' => 'a-different-installation-id']);
        $this->rpc('tools/list')->assertUnauthorized();
        $this->fixture['token']->update(['installation_id' => config('king-mcp.installation_id')]);
        $this->fixture['user']->update(['status' => 'inactive']);
        $this->rpc('tools/list')->assertUnauthorized();
    }

    public function test_auth_audit_classifies_missing_malformed_and_expired_credentials_without_values(): void
    {
        $audit = function (): array {
            $lines = file(storage_path('logs/king-mcp-audit.log'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $last = end($lines);

            return json_decode(substr($last, strpos($last, '{')), true, flags: JSON_THROW_ON_ERROR);
        };
        $this->postJson('/mcp/page-builder', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();
        $this->assertSame('missing_authorization', $audit()['auth_failure']);
        $this->assertFalse($audit()['authorization_present']);
        $this->rpc('tools/list', [], 'malformed-fixture')->assertUnauthorized();
        $this->assertSame('invalid_bearer', $audit()['auth_failure']);
        $this->assertTrue($audit()['authorization_present']);
        $this->assertFalse($audit()['bearer_format_valid']);
        $this->fixture['token']->update(['expires_at' => now()->subMinute()]);
        $this->rpc('tools/list')->assertUnauthorized();
        $this->assertSame('expired', $audit()['auth_failure']);
        $this->assertTrue($audit()['bearer_format_valid']);
        $log = file_get_contents(storage_path('logs/king-mcp-audit.log'));
        $this->assertStringNotContainsString($this->fixture['secret'], $log);
        $this->assertStringNotContainsString('malformed-fixture', $log);
    }

    public function test_scopes_and_allowlists_apply_to_discovery_and_dispatch(): void
    {
        [$token, $secret] = app(McpTokenService::class)->issue($this->fixture['user'], 'catalog only', ['catalog:read'], ['list_block_types']);
        $tools = $this->rpc('tools/list', [], $secret)->assertOk()->json('result.tools');
        $this->assertSame(['list_block_types'], array_column($tools, 'name'));
        $this->invokeTool('get_page', ['page_id' => $this->fixture['public']->id], $secret)->assertForbidden();
        $this->invokeTool('get_block_schema', ['type' => 'hero'], $secret)->assertForbidden();
        $this->invokeTool('publish_page', [], $secret)->assertForbidden();
        config()->set('king-mcp.tools', []);
        $this->assertSame([], $this->rpc('tools/list', [], $secret)->assertOk()->json('result.tools'));
        $this->invokeTool('list_block_types', [], $secret)->assertForbidden();
    }

    public function test_draft_scheduled_and_template_privacy_with_separate_permissions(): void
    {
        $this->invokeTool('list_pages')->assertJsonCount(1, 'result.structuredContent.data.items');
        foreach (['draft', 'scheduled'] as $kind) {
            $this->invokeTool('get_page', ['page_id' => $this->fixture[$kind]->id])->assertJsonPath('result.structuredContent.error.code', 'not_found');
        }
        $this->invokeTool('list_pages', ['status' => 'draft'])->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $this->invokeTool('list_templates')->assertJsonCount(1, 'result.structuredContent.data.items');
        $this->invokeTool('list_templates', ['status' => 'draft'])->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $this->fixture['token']->update(['scopes' => [...$this->fixture['token']->scopes, 'pages:drafts:read']]);
        $this->invokeTool('get_page', ['page_id' => $this->fixture['draft']->id])->assertJsonPath('result.structuredContent.data.page.id', $this->fixture['draft']->id);
        $this->invokeTool('list_templates', ['status' => 'draft'])->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $this->fixture['token']->update(['scopes' => [...$this->fixture['token']->scopes, 'templates:drafts:read']]);
        $this->invokeTool('list_templates', ['status' => 'draft'])->assertJsonCount(1, 'result.structuredContent.data.items');
    }

    public function test_record_grants_apply_to_list_direct_id_and_targets(): void
    {
        $this->fixture['token']->update(['record_grants' => ['pages' => [], 'templates' => [], 'page' => []]]);
        $this->invokeTool('list_pages')->assertJsonCount(0, 'result.structuredContent.data.items');
        $this->invokeTool('get_page', ['page_id' => $this->fixture['public']->id])->assertJsonPath('result.structuredContent.error.code', 'not_found');
        $this->invokeTool('list_templates')->assertJsonCount(0, 'result.structuredContent.data.items');
        $this->invokeTool('list_internal_link_targets', ['target_key' => 'page'])->assertJsonCount(0, 'result.structuredContent.data.items');
    }

    public function test_normalized_projection_preserves_legacy_unknown_and_never_generates_ids_or_writes(): void
    {
        $before = McpFixture::snapshot();
        $input = ['page_id' => $this->fixture['public']->id];
        $persisted = $this->invokeTool('get_page', $input)->assertOk()->json('result.structuredContent.data');
        $normalized = $this->invokeTool('get_page', [...$input, 'projection' => 'normalized'])->assertOk()->json('result.structuredContent.data');
        $this->assertSame('persisted', $persisted['projection']);
        $this->assertSame('normalized', $normalized['projection']);
        $this->assertSame('Legacy fixture hero', $persisted['page']['blocks'][0]['data']['title']);
        $this->assertSame('Legacy fixture hero', $normalized['page']['blocks'][0]['data']['content']['title']);
        $this->assertNull($normalized['page']['blocks'][0]['data']['block_id']);
        $this->assertSame($persisted['page']['blocks'][1], $normalized['page']['blocks'][1]);
        $this->assertSame($persisted['page']['version'], $normalized['page']['version']);
        $this->assertSame($before, McpFixture::snapshot());
    }

    public function test_catalog_tracks_registry_inline_picker_and_module_conditions_without_snapshot(): void
    {
        $catalog = app(BlockCapabilityCatalog::class);
        $blocks = $catalog->forContext('page', null);
        $source = app(SourceSchemaReader::class);
        $expected = array_unique([...$source->pageReferences(app_path('Filament/Resources/PageResource.php')), ...array_keys($source->inline(app_path('Filament/Resources/PageResource.php')))]);
        $eligible = array_column(array_filter($blocks, fn ($b) => $b['eligible']), 'key');
        // The disabled module remains discoverable with explicit availability metadata.
        $this->assertEqualsCanonicalizing(array_values(array_diff($expected, ['business_network_map'])), $eligible);
        $this->assertFalse(collect($blocks)->firstWhere('key', 'business_network_map')['available']);
        $this->assertFalse(collect($blocks)->firstWhere('key', 'service_process')['page_builder_eligible']);
        $this->assertFalse(collect($blocks)->firstWhere('key', 'faq')['legacy']);
        $schema = $this->invokeTool('get_block_schema', ['type' => 'hero'])->assertOk()->json('result.structuredContent.data');
        $this->assertSame('source_declarations', $schema['completeness']);
        $this->assertNotEmpty(array_filter($schema['fields'], fn ($f) => $f['conditional']));
        $json = json_encode($schema);
        $this->assertStringNotContainsString('<?php', $json);
        $this->assertStringNotContainsString('function (', $json);
        $this->invokeTool('get_block_schema', ['type' => 'not_registered'])->assertJsonPath('result.structuredContent.error.code', 'not_found');
    }

    public function test_private_media_are_hidden_from_search_and_direct_id(): void
    {
        $attributes = ['model_type' => User::class, 'model_id' => $this->fixture['user']->id, 'name' => 'fixture image', 'file_name' => 'image.png',
            'mime_type' => 'image/png', 'disk' => 'public', 'size' => 68, 'manipulations' => '[]', 'custom_properties' => '{"alt_text":"Fixture alt"}', 'generated_conversions' => '[]', 'responsive_images' => '[]', 'created_at' => now(), 'updated_at' => now()];
        $id = DB::table('media')->insertGetId([...$attributes, 'collection_name' => 'media_library']);
        $private = DB::table('media')->insertGetId([...$attributes, 'collection_name' => 'crm_private_attachment']);
        $media = Media::findOrFail($id);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN1cAAAAASUVORK5CYII='));
        $this->invokeTool('search_media')->assertJsonCount(1, 'result.structuredContent.data.items');
        $response = $this->invokeTool('get_media', ['media_id' => $id])->assertJsonPath('result.structuredContent.data.public_reusable', true);
        $this->assertArrayNotHasKey('disk', $response->json('result.structuredContent.data'));
        $this->assertArrayNotHasKey('model_id', $response->json('result.structuredContent.data'));
        $this->invokeTool('get_media', ['media_id' => $private])->assertJsonPath('result.structuredContent.error.code', 'not_found');
        $this->fixture['token']->update(['record_grants' => ['media' => []]]);
        $this->invokeTool('get_media', ['media_id' => $id])->assertJsonPath('result.structuredContent.error.code', 'not_found');
    }

    public function test_pagination_strict_validation_and_secret_redaction(): void
    {
        $this->fixture['token']->update(['scopes' => [...$this->fixture['token']->scopes, 'pages:drafts:read']]);
        $a = $this->invokeTool('list_pages', ['page' => 1, 'per_page' => 1])->assertJsonPath('result.structuredContent.data.has_more', true)->json('result.structuredContent.data.items.0.id');
        $b = $this->invokeTool('list_pages', ['page' => 2, 'per_page' => 1])->json('result.structuredContent.data.items.0.id');
        $this->assertNotSame($a, $b);
        foreach ([['per_page' => 51], ['page' => 0], ['page' => '1'], ['sql' => 'select * from users']] as $input) {
            $this->invokeTool('list_pages', $input)->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        }
        $response = $this->invokeTool('get_site_context')->getContent();
        $this->assertStringNotContainsString($this->fixture['secret'], $response);
        $this->assertStringNotContainsString('APP_KEY', $response);
        $this->assertSame(hash('sha256', $this->fixture['secret']), KingMcpToken::first()->getRawOriginal('token_hash'));
        $this->assertStringNotContainsString($this->fixture['secret'], file_get_contents(storage_path('logs/king-mcp-audit.log')));
    }

    public function test_rate_limits_feature_flag_origin_and_network_boundary(): void
    {
        config()->set('king-mcp.requests_per_minute', 1);
        $this->rpc('tools/list')->assertOk();
        $this->rpc('tools/list')->assertStatus(429);
        config()->set('king-mcp.enabled', false);
        $this->rpc('tools/list')->assertNotFound();
        config()->set('king-mcp.enabled', true);
        $this->withHeader('Origin', 'https://untrusted.example')->rpc('tools/list')->assertStatus(400);
    }

    public function test_sql_mutations_are_blocked_even_if_a_query_adapter_attempts_them(): void
    {
        $before = McpFixture::snapshot();
        $this->app->bind(PageBuilderDiscovery::class, fn () => new class
        {
            public function execute(): array
            {
                DB::table('pages')->update(['title' => 'prohibited mutation']);

                return [];
            }
        });
        $this->invokeTool('list_pages')->assertJsonPath('result.structuredContent.error.code', 'query_unavailable');
        $this->assertSame($before, McpFixture::snapshot());
    }

    public function test_runtime_catalog_matches_actual_filament_page_picker_for_both_module_states(): void
    {
        foreach ([false, true] as $enabled) {
            app(SettingsService::class)->set('business_network_enabled', $enabled);
            $this->app->forgetInstance(BlockCapabilityCatalog::class);
            $component = new McpPageFormComponent;
            $form = $component->form(Form::make($component));
            $builder = collect($form->getFlatComponents(true))->first(fn ($c) => $c instanceof BlockBuilder);
            $this->assertNotNull($builder);
            $picker = array_map(fn ($block) => $block->getName(), $builder->getBlockPickerBlocks());
            $catalog = app(BlockCapabilityCatalog::class)->forContext('page', null);
            $eligible = array_column(array_filter($catalog, fn ($b) => $b['eligible']), 'key');
            $this->assertEqualsCanonicalizing($picker, $eligible);
        }
    }

    public function test_production_default_off_and_non_loopback_are_denied_even_with_valid_local_token(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.3'])->rpc('tools/list')->assertNotFound();
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
        $this->app->instance('env', 'production');
        $this->rpc('tools/list')->assertNotFound();
    }

    public function test_validation_error_and_secret_sensitive_query_exception_are_redacted(): void
    {
        $secret = $this->fixture['secret'];
        $this->app->bind(PageBuilderDiscovery::class, fn () => new class($secret)
        {
            public function __construct(private string $secret) {}

            public function execute(): array
            {
                throw new \RuntimeException('credentials: '.$this->secret);
            }
        });
        $response = $this->invokeTool('get_site_context')->assertJsonPath('result.structuredContent.error.code', 'query_unavailable');
        $this->assertStringNotContainsString($secret, $response->getContent());
        $this->assertStringNotContainsString($secret, file_get_contents(storage_path('logs/king-mcp-audit.log')));
    }

    public function test_audit_failure_fails_closed_without_exposing_logger_exception(): void
    {
        $logger = Log::getFacadeRoot();
        $mock = \Mockery::mock();
        $mock->shouldReceive('build')->once()->andThrow(new \RuntimeException($this->fixture['secret']));
        Log::swap($mock);
        try {
            $response = $this->rpc('tools/list')->assertStatus(503)->assertJsonPath('error.code', 'audit_unavailable');
            $this->assertStringNotContainsString($this->fixture['secret'], $response->getContent());
        } finally {
            Log::swap($logger);
        }
    }
}
