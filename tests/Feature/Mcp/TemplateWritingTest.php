<?php

namespace Tests\Feature\Mcp;

use App\CMS\Application\Pages\PagePersistence;
use App\Mcp\Security\McpTokenService;
use App\Mcp\Tools\ToolCatalog;
use App\Models\KingMcpToken;
use App\Models\Template;
use App\Services\TemplateService;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\McpFixture;
use Tests\TestCase;

final class TemplateWritingTest extends TestCase
{
    private array $fixture;

    private string $sandbox;

    private string $secret;

    private Template $archive;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sandbox = sys_get_temp_dir().'/king-template-writing-'.bin2hex(random_bytes(8));
        foreach (['', '/logs', '/framework', '/framework/views', '/framework/cache'] as $directory) {
            mkdir($this->sandbox.$directory, 0700);
        }
        app()->useStoragePath($this->sandbox);
        config()->set(['king-mcp.limiter_driver' => 'array', 'king-mcp.template_writing.enabled' => true]);
        McpFixture::schema();
        (require database_path('migrations/2026_12_14_000001_create_king_ai_oauth_tables.php'))->up();
        (require database_path('migrations/2026_08_19_000000_create_revisions_table.php'))->up();
        (require database_path('migrations/2026_12_14_000002_create_king_mcp_page_writing_tables.php'))->up();
        $this->fixture = McpFixture::seed();
        [, $this->secret] = app(McpTokenService::class)->issue($this->fixture['user'], 'template author', McpTokenService::SCOPES,
            array_values(array_filter(ToolCatalog::names(), fn ($tool) => ToolCatalog::enabled($tool))));
        $this->archive = Template::create(['title' => 'Service archive fixture', 'slug' => 'archive-fixture', 'type' => 'service_index',
            'status' => 'published', 'priority' => 10, 'is_default' => true, 'conditions' => ['type' => 'all'],
            'blocks' => [
                ['type' => 'hero', 'data' => ['block_id' => (string) Str::ulid(), 'schema_version' => 2, 'template' => 'default', 'content' => ['title' => 'Original hero']]],
                ['type' => 'template_content_grid', 'data' => ['block_id' => (string) Str::ulid()]],
                ['type' => 'future_unknown', 'data' => ['opaque' => 'preserve']],
            ]]);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if (isset($this->sandbox) && str_starts_with($this->sandbox, sys_get_temp_dir().'/king-template-writing-')) {
            (new Filesystem)->deleteDirectory($this->sandbox);
        }
    }

    private function tool(string $name, array $input = [], ?string $secret = null)
    {
        return $this->withHeaders(['Authorization' => 'Bearer '.($secret ?? $this->secret), 'Accept' => 'application/json, text/event-stream'])
            ->postJson('/mcp/page-builder', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $name, 'arguments' => $input === [] ? (object) [] : $input]]);
    }

    private function mutationInput(?Template $template = null): array
    {
        $template ??= $this->archive;

        return ['template_id' => $template->id, 'expected_fingerprint' => app(PagePersistence::class)->templateFingerprint($template),
            'idempotency_key' => (string) Str::uuid(), 'operations' => [['op' => 'update', 'block_id' => $template->blocks[0]['data']['block_id'], 'data' => ['content' => ['title' => 'Redesigned archive hero']]]]];
    }

    public function test_active_discovery_fork_dry_run_and_replay_preserve_the_live_archive(): void
    {
        $before = $this->archive->fresh()->getAttributes();
        $this->tool('get_template')->assertJsonPath('result.structuredContent.data.template_id', $this->archive->id)
            ->assertJsonPath('result.structuredContent.data.active', true)->assertJsonCount(3, 'result.structuredContent.data.template.blocks');
        $input = $this->mutationInput();
        $count = Template::count();
        $this->tool('update_template', [...$input, 'dry_run' => true])->assertJsonPath('result.structuredContent.data.dry_run', true);
        $this->assertSame($count, Template::count());
        $this->assertSame(0, DB::table('king_mcp_page_operations')->count());
        $response = $this->tool('update_template', $input)->assertJsonPath('result.isError', false);
        $id = $response->json('result.structuredContent.data.template_id');
        $draft = Template::findOrFail($id);
        $this->assertNotSame($this->archive->id, $id);
        $this->assertSame('draft', $draft->status);
        $this->assertFalse($draft->is_default);
        $this->assertSame(0, $draft->priority);
        $this->assertSame($before, $this->archive->fresh()->getAttributes());
        $this->assertSame($this->archive->id, app(TemplateService::class)->findTemplateFor('service_index')->id);
        $this->assertSame($this->archive->blocks[1], $draft->blocks[1]);
        $this->assertSame('preserve', $draft->blocks[2]['data']['opaque']);
        $this->tool('update_template', $input)->assertJsonPath('result.structuredContent.data.replayed', true)
            ->assertJsonPath('result.structuredContent.data.template_id', $id);
        $this->assertSame($count + 1, Template::count());
    }

    public function test_template_context_operations_validation_conflict_and_revision_restore(): void
    {
        $result = $this->tool('update_template', $this->mutationInput())->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $draft = Template::findOrFail($result['template_id']);
        $baseline = $result['revision_id'];
        $input = ['template_id' => $draft->id, 'expected_fingerprint' => $result['fingerprint'], 'idempotency_key' => 'template-operations-001',
            'operations' => [['op' => 'update', 'block_id' => $draft->blocks[1]['data']['block_id'], 'data' => ['columns_desktop' => 2]],
                ['op' => 'add', 'block' => ['type' => 'faq', 'data' => ['schema_version' => 1, 'template' => 'default', 'content' => ['title' => 'Questions', 'items' => [['question' => 'How?', 'answer' => '<p>Answer</p>']]]]]]]];
        $changed = $this->tool('update_template', $input)->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $this->assertSame(2, $draft->fresh()->blocks[1]['data']['columns_desktop']);
        $this->assertCount(4, $draft->fresh()->blocks);
        $this->tool('update_template', [...$input, 'idempotency_key' => 'template-stale-001'])->assertJsonPath('result.structuredContent.error.code', 'conflict');
        $this->tool('update_template', ['template_id' => $draft->id, 'expected_fingerprint' => $changed['fingerprint'], 'restore_revision_id' => $baseline,
            'idempotency_key' => 'template-restore-001'])->assertJsonPath('result.isError', false);
        $this->assertSame($result['after']['blocks'], $draft->fresh()->blocks);
        $this->assertSame('restore', $draft->revisions()->latest('revision_number')->first()->event);
        $draft = $draft->fresh();
        $this->tool('update_template', ['template_id' => $draft->id, 'expected_fingerprint' => app(PagePersistence::class)->templateFingerprint($draft),
            'idempotency_key' => 'template-reorder-001', 'operations' => [
                ['op' => 'remove', 'block_id' => $draft->blocks[2]['data']['block_id']],
                ['op' => 'reorder', 'block_ids' => [$draft->blocks[1]['data']['block_id'], $draft->blocks[0]['data']['block_id']]],
            ]])->assertJsonPath('result.isError', false);
        $this->assertSame('template_content_grid', $draft->fresh()->blocks[0]['type']);
        $unchanged = $draft->fresh()->getAttributes();
        $this->tool('validate_template', ['template_id' => $draft->id])->assertJsonPath('result.isError', false)->assertJsonPath('result.structuredContent.data.valid', true);
        $this->assertSame($unchanged, $draft->fresh()->getAttributes());
        $invalid = $this->mutationInput($draft->fresh());
        $invalid['operations'][0]['data'] = ['template' => 'nonexistent'];
        $before = $draft->fresh()->getAttributes();
        $this->tool('update_template', $invalid)->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        $this->assertSame($before, $draft->fresh()->getAttributes());
    }

    public function test_grants_draft_scope_family_feature_flag_and_source_revocation_are_enforced(): void
    {
        $result = $this->tool('update_template', $this->mutationInput())->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        [, $other] = app(McpTokenService::class)->issue($this->fixture['user'], 'other family', McpTokenService::SCOPES,
            array_values(array_filter(ToolCatalog::names(), fn ($tool) => ToolCatalog::enabled($tool))));
        $this->tool('get_template', ['template_id' => $result['template_id']], $other)->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $this->tool('get_template', ['template_id' => $this->fixture['template']->id])->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $token = KingMcpToken::where('token_hash', hash('sha256', $this->secret))->firstOrFail();
        $token->update(['record_grants' => ['templates' => [$this->archive->id], 'template_writes' => []]]);
        $this->tool('update_template', $this->mutationInput())->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $token->update(['record_grants' => ['templates' => [], 'template_writes' => [$this->archive->id]]]);
        $this->tool('get_template', ['template_id' => $result['template_id']])->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $token->update(['record_grants' => null, 'scopes' => array_values(array_diff($token->scopes, ['templates:drafts:read']))]);
        $this->tool('get_template', ['template_id' => $result['template_id']])->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $token->update(['record_grants' => null, 'scopes' => McpTokenService::SCOPES]);
        $this->archive->update(['status' => 'draft']);
        $this->tool('get_template', ['template_id' => $result['template_id']])->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $this->archive->update(['status' => 'published']);
        $token->update(['scopes' => array_values(array_diff($token->scopes, ['templates:drafts:read']))]);
        config()->set('king-mcp.template_writing.enabled', false);
        $this->tool('get_template')->assertForbidden();
    }

    public function test_atomic_failure_rolls_back_draft_revision_and_shared_receipt(): void
    {
        $count = Template::count();
        DB::listen(function ($query): void {
            if (str_starts_with($query->sql, 'insert into "revisions"')) {
                throw new \RuntimeException('isolated failure');
            }
        });
        $this->tool('update_template', $this->mutationInput())->assertJsonPath('result.structuredContent.error.code', 'operation_unavailable');
        $this->assertSame($count, Template::count());
        $this->assertSame(0, DB::table('revisions')->count());
        $this->assertSame(0, DB::table('king_mcp_page_operations')->count());
    }

    public function test_preview_renders_real_service_archive_without_activation_and_is_private(): void
    {
        $this->archive->update(['blocks' => [$this->archive->blocks[0], $this->archive->blocks[1]]]);
        $result = $this->tool('update_template', $this->mutationInput())->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $preview = $this->tool('preview_template', ['template_id' => $result['template_id']])->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $this->assertNotSame(200, $this->get($preview['preview_url'])->getStatusCode());
        $this->withoutVite();
        $response = $this->actingAs($this->fixture['user'])->get($preview['preview_url'])->assertOk()->assertViewIs('templates.render')->assertSee('Redesigned archive hero');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame($this->archive->id, app(TemplateService::class)->findTemplateFor('service_index')->id);
    }
}
