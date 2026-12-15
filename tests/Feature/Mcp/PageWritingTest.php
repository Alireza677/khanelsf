<?php

namespace Tests\Feature\Mcp;

use App\AI\OAuth\OAuthConnectionService;
use App\CMS\Application\Pages\PagePersistence;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Mcp\Security\McpTokenService;
use App\Mcp\Tools\ReadTool;
use App\Mcp\Tools\ToolCatalog;
use App\Models\KingMcpToken;
use App\Models\Media;
use App\Models\Page;
use App\Models\User;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\McpFixture;
use Tests\TestCase;

final class PageWritingTest extends TestCase
{
    private array $fixture;

    private string $sandbox;

    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sandbox = sys_get_temp_dir().'/king-writing-test-'.bin2hex(random_bytes(8));
        foreach (['', '/logs', '/framework', '/framework/views', '/framework/cache'] as $directory) {
            mkdir($this->sandbox.$directory, 0700);
        }
        app()->useStoragePath($this->sandbox);
        config()->set('king-mcp.limiter_driver', 'array');
        config()->set('king-mcp.page_writing.enabled', true);
        config()->set('king-mcp.requests_per_minute', 200);
        McpFixture::schema();
        (require database_path('migrations/2026_12_14_000001_create_king_ai_oauth_tables.php'))->up();
        (require database_path('migrations/2026_08_19_000000_create_revisions_table.php'))->up();
        (require database_path('migrations/2026_12_14_000002_create_king_mcp_page_writing_tables.php'))->up();
        $this->fixture = McpFixture::seed();
        [, $this->secret] = app(McpTokenService::class)->issue($this->fixture['user'], 'isolated page author', McpTokenService::SCOPES,
            $this->enabledTools());
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if (isset($this->sandbox) && str_starts_with($this->sandbox, sys_get_temp_dir().'/king-writing-test-')) {
            (new Filesystem)->deleteDirectory($this->sandbox);
        }
    }

    private function enabledTools(): array
    {
        return array_values(array_filter(ToolCatalog::names(), fn ($tool) => ToolCatalog::enabled($tool)));
    }

    private function tool(string $name, array $input = [], ?string $secret = null)
    {
        return $this->withHeaders(['Authorization' => 'Bearer '.($secret ?? $this->secret), 'Accept' => 'application/json, text/event-stream'])
            ->postJson('/mcp/page-builder', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $name, 'arguments' => $input === [] ? (object) [] : $input]]);
    }

    private function create(array $blocks = []): array
    {
        $response = $this->tool('create_page', ['fields' => ['title' => 'صفحه آزمایشی MCP', 'slug' => 'mcp-'.strtolower((string) Str::ulid())], 'blocks' => $blocks, 'idempotency_key' => (string) Str::uuid()])->assertOk();
        $this->assertFalse($response->json('result.isError'), $response->getContent());

        return $response->json('result.structuredContent.data');
    }

    private function hero(string $title = 'مقدمه'): array
    {
        return ['type' => 'hero', 'data' => ['schema_version' => 2, 'template' => 'default', 'content' => ['title' => $title]]];
    }

    public function test_create_multisection_draft_and_every_existing_read_tool_remains_available(): void
    {
        $publicBefore = $this->fixture['public']->fresh()->getAttributes();
        $result = $this->create([$this->hero(), ['type' => 'pricing_cards', 'data' => ['schema_version' => 2, 'template' => 'pricing_models', 'content' => ['cards' => [['title' => 'پایه', 'amount' => '0']]]]],
            ['type' => 'faq', 'data' => ['schema_version' => 1, 'template' => 'default', 'content' => ['items' => [['question' => 'چگونه؟', 'answer' => '<p>پاسخ نمونه</p>']]]]]]);
        $page = Page::findOrFail($result['page_id']);
        $this->assertSame('draft', $page->status);
        $this->assertNull($page->published_at);
        $this->assertCount(3, $page->blocks);
        $ids = array_map(fn ($block) => $block['data']['block_id'], $page->blocks);
        $this->assertCount(3, array_unique($ids));
        $this->assertSame('0', data_get($page->blocks, '1.data.content.cards.0.amount'));
        $this->assertSame($publicBefore, $this->fixture['public']->fresh()->getAttributes());
        $this->tool('get_page', ['page_id' => $page->id])->assertJsonPath('result.isError', false)->assertJsonPath('result.structuredContent.data.page.fingerprint', $result['fingerprint']);
        $this->tool('validate_page', ['page_id' => $page->id])->assertJsonPath('result.isError', false)->assertJsonPath('result.structuredContent.data.valid', true);
        $this->assertSame(1, $page->revisions()->count());
        $this->assertCount(13, ReadTool::names());
    }

    public function test_block_patch_reorder_remove_and_batch_keep_other_data_and_ids(): void
    {
        $result = $this->create([$this->hero('اول'), $this->hero('دوم')]);
        $page = Page::findOrFail($result['page_id']);
        $before = $page->blocks;
        $input = ['page_id' => $page->id, 'expected_fingerprint' => $result['fingerprint'], 'idempotency_key' => (string) Str::uuid(), 'operations' => [
            ['op' => 'update', 'block_id' => $before[0]['data']['block_id'], 'data' => ['content' => ['title' => 'ویرایش‌شده']]],
            ['op' => 'reorder', 'block_ids' => [$before[1]['data']['block_id'], $before[0]['data']['block_id']]],
        ]];
        $response = $this->tool('update_page', $input)->assertOk();
        $this->assertFalse($response->json('result.isError'), $response->getContent());
        $after = $page->fresh()->blocks;
        $this->assertSame($before[1], $after[0]);
        $this->assertSame($before[0]['data']['block_id'], $after[1]['data']['block_id']);
        $expected = $before[0];
        data_set($expected, 'data.content.title', 'ویرایش‌شده');
        $this->assertSame($expected, $after[1]);
        $this->tool('remove_block', ['page_id' => $page->id, 'expected_fingerprint' => $response->json('result.structuredContent.data.fingerprint'), 'block_id' => $after[0]['data']['block_id'], 'idempotency_key' => (string) Str::uuid()])->assertJsonPath('result.isError', false);
        $this->assertSame([$after[1]], $page->fresh()->blocks);
    }

    public function test_conflict_idempotency_dry_run_and_atomic_rollback(): void
    {
        $input = ['fields' => ['title' => 'Idempotent', 'slug' => 'idempotent-test'], 'blocks' => [$this->hero()], 'idempotency_key' => 'unique-create-0001'];
        $dry = $this->tool('create_page', [...$input, 'dry_run' => true])->assertJsonPath('result.isError', false);
        $count = Page::count();
        $this->assertNull($dry->json('result.structuredContent.data.page_id'));
        $first = $this->tool('create_page', $input)->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $this->tool('create_page', $input)->assertJsonPath('result.structuredContent.data.replayed', true)->assertJsonPath('result.structuredContent.data.page_id', $first['page_id']);
        $this->assertSame($count + 1, Page::count());
        $this->tool('create_page', [...$input, 'fields' => ['title' => 'Other', 'slug' => 'other']])->assertJsonPath('result.structuredContent.error.code', 'idempotency_conflict');
        $page = Page::findOrFail($first['page_id']);
        $page->update(['title' => 'ویرایش مدیر']);
        $this->tool('update_page', ['page_id' => $page->id, 'expected_fingerprint' => $first['fingerprint'], 'fields' => ['title' => 'stale'], 'idempotency_key' => 'unique-update-0001'])->assertJsonPath('result.structuredContent.error.code', 'conflict');
        $before = $page->fresh()->getAttributes();
        $receipts = DB::table('king_mcp_page_operations')->count();
        $this->tool('update_page', ['page_id' => $page->id, 'expected_fingerprint' => app(PagePersistence::class)->fingerprint($page->fresh()), 'fields' => ['title' => 'rollback'], 'operations' => [
            ['op' => 'add', 'block' => $this->hero('valid')], ['op' => 'add', 'block' => ['type' => 'custom_html', 'data' => ['html' => '<script>alert(1)</script>']]],
        ], 'idempotency_key' => 'rollback-batch-0001'])->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        $this->assertSame($before, $page->fresh()->getAttributes());
        $this->assertSame($receipts, DB::table('king_mcp_page_operations')->count());
    }

    public function test_published_page_is_forked_and_legacy_neighbors_are_preserved_exactly(): void
    {
        $source = $this->fixture['public']->fresh();
        $before = $source->getAttributes();
        $result = $this->tool('update_page', ['page_id' => $source->id, 'expected_fingerprint' => app(PagePersistence::class)->fingerprint($source), 'fields' => ['title' => 'پیشنهاد اصلاح'], 'idempotency_key' => 'fork-published-0001'])->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $this->assertTrue($result['forked']);
        $this->assertNotSame($source->id, $result['page_id']);
        $this->assertSame($before, $source->fresh()->getAttributes());
        $draft = Page::findOrFail($result['page_id']);
        $this->assertSame('draft', $draft->status);
        $this->assertSame('Legacy fixture hero', $draft->blocks[0]['data']['title']);
        $this->assertSame('preserve', $draft->blocks[1]['data']['opaque']);
        $this->assertArrayNotHasKey('content', $draft->blocks[0]['data']);
        $this->assertNotEmpty($draft->blocks[0]['data']['block_id']);
    }

    public function test_read_permission_never_grants_writes_and_record_grants_are_separate(): void
    {
        $this->tool('create_page', ['fields' => ['title' => 'denied', 'slug' => 'denied'], 'idempotency_key' => 'denied-0001'], $this->fixture['secret'])->assertForbidden();
        [, $restricted] = app(McpTokenService::class)->issue($this->fixture['user'], 'limited author', ['pages:read', 'pages:drafts:read', 'pages:write'], ['update_page'], 60,
            ['pages' => [$this->fixture['public']->id], 'page_writes' => []]);
        $this->tool('update_page', ['page_id' => $this->fixture['public']->id, 'expected_fingerprint' => app(PagePersistence::class)->fingerprint($this->fixture['public']->fresh()), 'fields' => ['title' => 'denied'], 'idempotency_key' => 'denied-update-0001'], $restricted)->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        [$family, $scoped] = app(McpTokenService::class)->issue($this->fixture['user'], 'source-scoped author', ['pages:read', 'pages:drafts:read', 'pages:create', 'pages:write', 'pages:preview'], ['create_page', 'update_page', 'preview_page'], 60,
            ['pages' => [$this->fixture['public']->id], 'page_writes' => [$this->fixture['public']->id]]);
        $response = $this->tool('update_page', ['page_id' => $this->fixture['public']->id, 'expected_fingerprint' => app(PagePersistence::class)->fingerprint($this->fixture['public']->fresh()), 'fields' => ['title' => 'Scoped proposal'], 'idempotency_key' => 'scoped-fork-0001'], $scoped);
        $this->assertFalse($response->json('result.isError'), $response->getContent());
        $fork = $response->json('result.structuredContent.data');
        $family->update(['record_grants' => []]);
        $this->tool('preview_page', ['page_id' => $fork['page_id']], $scoped)->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $this->fixture['public']->delete();
        $this->tool('preview_page', ['page_id' => $fork['page_id']], $scoped)->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        config()->set('king-mcp.page_writing.enabled', false);
        $this->tool('create_page', ['fields' => ['title' => 'off', 'slug' => 'off'], 'idempotency_key' => 'disabled-0001'])->assertForbidden();
    }

    private function image(bool $private = false): Media
    {
        Storage::fake('public');
        $id = DB::table('media')->insertGetId(['model_type' => User::class, 'model_id' => $this->fixture['user']->id, 'name' => 'Fixture image', 'file_name' => 'fixture.png',
            'collection_name' => $private ? 'private_attachment' : 'media_library', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 68,
            'manipulations' => '[]', 'custom_properties' => '{}', 'generated_conversions' => '[]', 'responsive_images' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        $media = Media::findOrFail($id);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN1cAAAAASUVORK5CYII='));

        return $media;
    }

    public function test_existing_public_media_and_actions_work_and_private_or_ungranted_references_are_rejected(): void
    {
        $media = $this->image();
        $dto = $this->tool('get_media', ['media_id' => $media->id])->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $cta = ['type' => 'cta', 'data' => ['schema_version' => 2, 'template' => 'classic', 'content' => ['title' => 'تماس', 'primary_cta' => ['label' => 'مشاهده', 'action' => ['schema_version' => 1, 'type' => 'page', 'reference_id' => $this->fixture['public']->id, 'open_in_new_tab' => false]]]]];
        $result = $this->create([
            ['type' => 'text_image', 'data' => ['schema_version' => 1, 'template' => 'default', 'content' => ['title' => 'تصویر', 'media_id' => (int) $media->id]]],
            ['type' => 'gallery', 'data' => ['section_title' => 'گالری', 'images' => [['url' => $dto['url'], 'alt' => 'نمونه']]]], $cta,
        ]);
        $page = Page::findOrFail($result['page_id']);
        $this->assertSame((int) $media->id, data_get($page->blocks, '0.data.content.media_id'));
        $this->assertSame($dto['url'], data_get($page->blocks, '1.data.images.0.url'));
        $this->assertSame($this->fixture['public']->id, data_get($page->blocks, '2.data.content.primary_cta.action.reference_id'));
        $private = $this->image(true);
        $this->tool('add_block', ['page_id' => $page->id, 'expected_fingerprint' => $result['fingerprint'], 'block' => ['type' => 'text_image', 'data' => ['schema_version' => 1, 'template' => 'default', 'content' => ['title' => 'private', 'media_id' => (int) $private->id]]], 'idempotency_key' => 'private-media-0001'])->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        [, $restricted] = app(McpTokenService::class)->issue($this->fixture['user'], 'reference restriction', McpTokenService::SCOPES, $this->enabledTools(), 60,
            ['pages' => [$this->fixture['public']->id], 'page' => [], 'page_writes' => [], 'media' => []]);
        $this->tool('create_page', ['fields' => ['title' => 'deny', 'slug' => 'denied-reference'], 'blocks' => [$cta], 'idempotency_key' => 'restricted-action-0001'], $restricted)->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        $this->assertSame(3, count($page->fresh()->blocks));
    }

    public function test_invalid_nested_values_required_fields_schema_versions_and_active_markup_are_rejected_with_paths(): void
    {
        $cases = [
            ['type' => 'hero', 'data' => ['schema_version' => 99, 'template' => 'default', 'content' => ['title' => 'invalid']]],
            ['type' => 'pricing_cards', 'data' => ['schema_version' => 2, 'template' => 'default', 'content' => ['cards' => [['title' => 'x', 'price_display_mode' => 'invented']]]]],
            ['type' => 'hero', 'data' => ['schema_version' => 2, 'template' => 'default', 'content' => ['title' => 'x', 'invented' => 'invalid']]],
            ['type' => 'hero', 'data' => ['schema_version' => 2, 'template' => 'default', 'content' => ['title' => 'x', 'description' => '<script>alert(1)</script>']]],
            ['type' => 'service_header', 'data' => ['schema_version' => 1, 'template' => 'default']],
            ['type' => 'cta', 'data' => ['schema_version' => 2, 'template' => 'blueprint', 'content' => ['title' => 'invalid alignment'], 'settings' => ['alignment' => 'invented']]],
            ['type' => 'feature_grid', 'data' => ['schema_version' => 1, 'template' => 'default', 'content' => ['section_title' => 'Invalid variant'], 'settings' => ['variant' => 'invented']]],
            ['type' => 'feature_grid', 'data' => ['schema_version' => 1, 'template' => 'invented', 'content' => ['section_title' => 'Invalid hidden template']]],
            ['type' => 'hero', 'data' => ['schema_version' => 2, 'template' => 'default', 'content' => ['title' => 'Incomplete CTA', 'primary_cta' => ['label' => 'No target', 'action' => ['schema_version' => 1, 'type' => 'page']]]]],
        ];
        $before = McpFixture::snapshot();
        foreach ($cases as $index => $block) {
            $response = $this->tool('create_page', ['fields' => ['title' => 'Invalid', 'slug' => 'invalid-'.$index], 'blocks' => [$block], 'idempotency_key' => 'invalid-block-'.$index]);
            $this->assertSame('validation_failed', $response->json('result.structuredContent.error.code'), 'case '.$index.': '.$response->getContent());
            $this->assertNotEmpty($response->json('result.structuredContent.error.fields.0.path'));
        }
        $response = $this->tool('create_page', ['fields' => ['title' => 'Missing', 'slug' => 'missing-title'], 'blocks' => [['type' => 'pricing_cards', 'data' => ['schema_version' => 2, 'template' => 'default', 'content' => ['cards' => [['amount' => '1']]]]]], 'idempotency_key' => 'missing-title-0001'])->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        $this->assertContains('blocks.0.data.content.cards.0.title', array_column($response->json('result.structuredContent.error.fields'), 'path'));
        $this->assertSame($before, McpFixture::snapshot());
    }

    public function test_dry_run_existing_document_is_unchanged_and_revision_restore_is_another_safe_save(): void
    {
        $result = $this->create([$this->hero('قبل')]);
        $page = Page::findOrFail($result['page_id']);
        $initial = $page->blocks;
        $input = ['page_id' => $page->id, 'expected_fingerprint' => $result['fingerprint'], 'block_id' => $initial[0]['data']['block_id'], 'data' => ['content' => ['title' => 'بعد']], 'idempotency_key' => 'restore-change-0001'];
        $before = McpFixture::snapshot();
        $revisions = $page->revisions()->count();
        $this->tool('update_block', [...$input, 'dry_run' => true])->assertJsonPath('result.isError', false)->assertJsonPath('result.structuredContent.data.dry_run', true);
        $this->assertSame($before, McpFixture::snapshot());
        $this->assertSame($revisions, $page->revisions()->count());
        $changed = $this->tool('update_block', $input)->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $this->tool('update_page', ['page_id' => $page->id, 'expected_fingerprint' => $changed['fingerprint'], 'restore_revision_id' => $result['revision_id'], 'idempotency_key' => 'restore-revision-0001'])->assertJsonPath('result.isError', false);
        $this->assertSame($initial, $page->fresh()->blocks);
        $this->assertSame('restore', $page->revisions()->latest('revision_number')->first()->event);
    }

    public function test_failure_after_persistence_rolls_back_page_revision_draft_link_and_receipt(): void
    {
        $before = McpFixture::snapshot();
        DB::listen(function ($query): void {
            if (str_starts_with($query->sql, 'insert into "king_mcp_page_drafts"')) {
                throw new \RuntimeException('test-only failure after page save');
            }
        });
        $response = $this->tool('create_page', ['fields' => ['title' => 'Atomic failure', 'slug' => 'atomic-failure'], 'blocks' => [$this->hero()], 'idempotency_key' => 'after-save-failure-0001'])->assertJsonPath('result.structuredContent.error.code', 'operation_unavailable');
        $this->assertSame($before, McpFixture::snapshot());
        $this->assertSame(0, DB::table('revisions')->count());
        $this->assertSame(0, DB::table('king_mcp_page_drafts')->count());
        $this->assertSame(0, DB::table('king_mcp_page_operations')->count());
        $this->assertStringNotContainsString('test-only failure', $response->getContent());
        $this->assertStringNotContainsString($this->secret, $response->getContent());
    }

    public function test_preview_uses_real_blade_and_runtime_is_private_noindex_and_draft_is_not_public(): void
    {
        $result = $this->create([$this->hero('REAL KING MCP PREVIEW')]);
        $page = Page::findOrFail($result['page_id']);
        $preview = $this->tool('preview_page', ['page_id' => $page->id])->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $this->assertSame(route('admin.preview.pages.show', $page), $preview['preview_url']);
        $this->assertNotSame(200, $this->get($preview['preview_url'])->getStatusCode());
        $this->withoutVite();
        $response = $this->actingAs($this->fixture['user'])->get($preview['preview_url'])->assertOk()->assertViewIs('page')->assertSee('REAL KING MCP PREVIEW');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        (require database_path('migrations/2026_06_12_000002_create_redirects_table.php'))->up();
        $this->get('/'.$page->slug)->assertNotFound();
    }

    public function test_oauth_code_exchange_and_refresh_keep_write_permissions_and_creation_authority_separate(): void
    {
        config()->set('king-mcp.oauth.enabled', true);
        config()->set('king-mcp.oauth.scopes', McpTokenService::SCOPES);
        $service = app(OAuthConnectionService::class);
        $client = $service->register(['client_name' => 'Isolated writer', 'redirect_uris' => ['http://127.0.0.1:51841/callback']]);
        $connection = $service->prepare($this->fixture['user'], 'openai_codex', McpTokenService::SCOPES, $this->enabledTools());
        $verifier = str_repeat('a', 64);
        $auth = ['response_type' => 'code', 'client_id' => $client['client_id'], 'redirect_uri' => $client['redirect_uris'][0], 'resource' => 'http://localhost/mcp/page-builder',
            'scope' => implode(' ', McpTokenService::SCOPES), 'code_challenge_method' => 'S256', 'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=')];
        $redirect = $service->consent($this->fixture['user'], $auth, true, $connection->id);
        parse_str(parse_url($redirect, PHP_URL_QUERY), $query);
        $tokens = $service->exchange(['grant_type' => 'authorization_code', 'code' => $query['code'], 'client_id' => $client['client_id'], 'resource' => $auth['resource'], 'redirect_uri' => $auth['redirect_uri'], 'code_verifier' => $verifier]);
        $result = $this->tool('create_page', ['fields' => ['title' => 'OAuth Draft', 'slug' => 'oauth-draft'], 'blocks' => [$this->hero()], 'idempotency_key' => 'oauth-create-0001'], $tokens['access_token'])->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $accessRecord = KingMcpToken::where('token_hash', hash('sha256', $tokens['access_token']))->firstOrFail();
        $this->assertSame($connection->id, $accessRecord->oauth_connection_id);
        $rotated = $service->exchange(['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token'], 'client_id' => $client['client_id'], 'resource' => $auth['resource']]);
        $this->tool('update_page', ['page_id' => $result['page_id'], 'expected_fingerprint' => $result['fingerprint'], 'fields' => ['title' => 'OAuth rotated'], 'idempotency_key' => 'oauth-update-0001'], $rotated['access_token'])->assertJsonPath('result.isError', false);
        $this->assertNotNull($accessRecord->fresh()->revoked_at);
        $this->tool('preview_page', ['page_id' => $result['page_id']], $tokens['access_token'])->assertUnauthorized();
        $this->assertSame(1, Page::where('slug', 'oauth-draft')->count());
    }

    public function test_special_reference_discovery_is_public_record_scoped_and_literal_searchable(): void
    {
        $visible = DB::table('posts')->insertGetId(['title' => 'Reference 100% sample', 'slug' => 'reference-visible', 'status' => 'published', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('posts')->insert(['title' => 'Reference private', 'slug' => 'reference-private', 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
        $this->tool('list_page_references', ['kind' => 'post', 'query' => '100%'])->assertJsonPath('result.structuredContent.data.items.0.reference_id', $visible)->assertJsonCount(1, 'result.structuredContent.data.items');
        [, $restricted] = app(McpTokenService::class)->issue($this->fixture['user'], 'restricted reference', ['references:read'], ['list_page_references'], 60, ['post' => []]);
        $this->tool('list_page_references', ['kind' => 'post'], $restricted)->assertJsonCount(0, 'result.structuredContent.data.items');
    }

    public function test_legacy_identity_assignment_is_explicit_and_other_credential_families_cannot_claim_created_drafts(): void
    {
        $page = $this->fixture['draft'];
        $page->update(['blocks' => $this->fixture['public']->blocks]);
        $before = $page->fresh()->blocks;
        $result = $this->tool('update_page', ['page_id' => $page->id, 'expected_fingerprint' => app(PagePersistence::class)->fingerprint($page->fresh()), 'operations' => [['op' => 'assign_block_ids']], 'idempotency_key' => 'legacy-assign-0001'])->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        foreach ($page->fresh()->blocks as $index => $block) {
            unset($block['data']['block_id']);
            $this->assertSame($before[$index], $block);
        }
        $blockId = $page->fresh()->blocks[0]['data']['block_id'];
        $patch = ['page_id' => $page->id, 'expected_fingerprint' => $result['fingerprint'], 'block_id' => $blockId, 'data' => ['content' => ['title' => 'Explicit upgrade']], 'idempotency_key' => 'legacy-upgrade-0001'];
        $this->tool('update_block', $patch)->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        $this->tool('update_block', [...$patch, 'upgrade_legacy' => true])->assertJsonPath('result.isError', false);
        $this->assertSame($blockId, $page->fresh()->blocks[0]['data']['block_id']);
        $this->assertSame('preserve', $page->fresh()->blocks[1]['data']['opaque']);
        $legacyCase = $page->fresh()->blocks;
        $legacyCase[0]['data']['block_id'] = strtolower($blockId);
        $page->update(['blocks' => $legacyCase]);
        $this->tool('update_block', ['page_id' => $page->id, 'expected_fingerprint' => app(PagePersistence::class)->fingerprint($page->fresh()), 'block_id' => strtolower($blockId), 'data' => ['content' => ['title' => 'Preserved lowercase identity']], 'idempotency_key' => 'legacy-lowercase-0001'])->assertJsonPath('result.isError', false);
        $this->assertSame(strtolower($blockId), $page->fresh()->blocks[0]['data']['block_id']);
        $owned = $this->create([$this->hero()]);
        [, $other] = app(McpTokenService::class)->issue($this->fixture['user'], 'different author family', ['pages:create', 'pages:write', 'pages:preview'], ['create_page', 'update_page', 'preview_page'], 60, []);
        $this->tool('preview_page', ['page_id' => $owned['page_id']], $other)->assertJsonPath('result.structuredContent.error.code', 'forbidden');
    }

    public function test_complete_mcp_discovery_authoring_media_cta_validation_and_real_preview_flow(): void
    {
        $trace = [];
        $call = function (string $name, array $arguments = []) use (&$trace): array {
            $response = $this->tool($name, $arguments)->assertOk();
            $this->assertFalse($response->json('result.isError'), $response->getContent());
            $data = $response->json('result.structuredContent.data');
            $trace[] = ['tool' => $name, 'arguments' => $arguments, 'data' => $data];

            return $data;
        };
        $call('list_block_types', ['context' => 'page']);
        foreach (['hero', 'text_image', 'cta', 'faq'] as $type) {
            $call('get_block_schema', ['type' => $type, 'context' => 'page']);
        }
        $media = $this->image();
        $call('search_media', ['query' => 'Fixture']);
        $call('get_media', ['media_id' => $media->id]);
        $call('list_action_targets', ['type' => 'page']);
        $created = $call('create_page', ['fields' => ['title' => 'MCP local acceptance fixture', 'slug' => 'mcp-local-acceptance'], 'blocks' => [$this->hero('Real multi-section fixture'),
            ['type' => 'text_image', 'data' => ['schema_version' => 1, 'template' => 'default', 'content' => ['title' => 'Existing authorized media', 'media_id' => (int) $media->id]]],
            ['type' => 'cta', 'data' => ['schema_version' => 2, 'template' => 'classic', 'content' => ['title' => 'Existing valid destination', 'primary_cta' => ['label' => 'Open page', 'action' => ['schema_version' => 1, 'type' => 'page', 'reference_id' => $this->fixture['public']->id]]]]],
        ], 'idempotency_key' => 'local-acceptance-create']);
        $added = $call('add_block', ['page_id' => $created['page_id'], 'expected_fingerprint' => $created['fingerprint'], 'block' => ['type' => 'faq', 'data' => ['schema_version' => 1, 'template' => 'default', 'content' => ['items' => [['question' => 'Real FAQ?', 'answer' => '<p>Validated King content.</p>']]]]], 'idempotency_key' => 'local-acceptance-add']);
        $call('update_block', ['page_id' => $created['page_id'], 'expected_fingerprint' => $added['fingerprint'], 'block_id' => $created['after']['blocks'][0]['data']['block_id'], 'data' => ['content' => ['title' => 'REAL MULTI SECTION MCP PREVIEW'], 'settings' => ['alignment' => 'center']], 'idempotency_key' => 'local-acceptance-update']);
        $call('validate_page', ['page_id' => $created['page_id']]);
        $preview = $call('preview_page', ['page_id' => $created['page_id']]);
        $this->withoutVite();
        $html = $this->actingAs($this->fixture['user'])->get($preview['preview_url'])->assertOk()->assertSee('REAL MULTI SECTION MCP PREVIEW')->assertSee('Real FAQ?')->getContent();
        $this->assertSame(4, count(Page::findOrFail($created['page_id'])->blocks));
        $this->assertSame('draft', Page::findOrFail($created['page_id'])->status);
        $directory = base_path('storage/framework/testing');
        file_put_contents($directory.'/page-writing-demo.json', json_encode(['database' => 'isolated SQLite :memory:', 'persisted_site_content' => false, 'flow' => $trace], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        file_put_contents($directory.'/page-writing-demo.html', $html);
    }

    public function test_admin_editor_and_mcp_share_the_revision_persistence_boundary(): void
    {
        $this->actingAs($this->fixture['user']);
        $editor = new EditPage;
        $save = new \ReflectionMethod($editor, 'handleRecordUpdate');
        $page = $this->fixture['draft'];
        $before = $page->getAttributes();
        $save->invoke($editor, $page, ['title' => 'Saved through real editor boundary']);
        $this->assertSame('Saved through real editor boundary', $page->fresh()->title);
        $this->assertSame(2, $page->revisions()->count());
        $this->assertSame($before['title'], $page->revisions()->oldest('revision_number')->first()->snapshot['title']);
        $save->invoke($editor, $page->fresh(), ['title' => 'Saved through real editor boundary']);
        $this->assertSame(2, $page->revisions()->count());
    }
}
