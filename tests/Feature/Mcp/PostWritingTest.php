<?php

namespace Tests\Feature\Mcp;

use App\AI\OAuth\OAuthConnectionService;
use App\CMS\Application\Posts\PostPersistence;
use App\Filament\Pages\AiIntegrations;
use App\Filament\Resources\PostResource;
use App\Filament\Resources\PostResource\Pages\EditPost;
use App\Mcp\Security\McpTokenService;
use App\Mcp\Tools\PostTool;
use App\Mcp\Tools\ToolCatalog;
use App\Models\Category;
use App\Models\KingMcpToken;
use App\Models\Media;
use App\Models\Post;
use App\Models\Revision;
use App\Models\Template;
use App\Models\User;
use App\Services\PublicSearchService;
use App\Services\SitemapService;
use App\Support\RichText;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\McpFixture;
use Tests\TestCase;

final class PostWritingTest extends TestCase
{
    private array $fixture;

    private string $sandbox;

    private string $secret;

    private Category $category;

    private const SCOPES = ['site:read', 'media:read', 'links:read', 'posts:read', 'posts:drafts:read', 'posts:create', 'posts:write', 'posts:validate', 'posts:preview', 'posts:categories:read', 'posts:revisions:read'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->sandbox = sys_get_temp_dir().'/king-post-writing-'.bin2hex(random_bytes(8));
        foreach (['', '/logs', '/framework', '/framework/views', '/framework/cache'] as $directory) {
            mkdir($this->sandbox.$directory, 0700);
        }
        app()->useStoragePath($this->sandbox);
        config()->set(['king-mcp.limiter_driver' => 'array', 'king-mcp.blog_writing.enabled' => true, 'king-mcp.requests_per_minute' => 300]);
        McpFixture::schema();
        foreach (['2026_06_12_000002_create_redirects_table.php', '2026_12_14_000001_create_king_ai_oauth_tables.php', '2026_08_19_000000_create_revisions_table.php',
            '2026_12_14_000002_create_king_mcp_page_writing_tables.php', '2026_12_21_000001_create_king_mcp_post_drafts.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        $this->fixture = McpFixture::seed();
        $this->category = Category::create(['title' => 'آموزش و راهنما', 'slug' => 'guides', 'status' => 'published']);
        [, $this->secret] = app(McpTokenService::class)->issue($this->fixture['user'], 'blog author', self::SCOPES, $this->tools());
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if (isset($this->sandbox) && str_starts_with($this->sandbox, sys_get_temp_dir().'/king-post-writing-')) {
            (new Filesystem)->deleteDirectory($this->sandbox);
        }
    }

    private function tools(): array
    {
        return ['get_site_context', 'search_media', 'get_media', 'list_internal_link_targets', ...array_keys(PostTool::CONTRACTS)];
    }

    private function tool(string $name, array $input = [], ?string $secret = null)
    {
        return $this->withHeaders(['Authorization' => 'Bearer '.($secret ?? $this->secret), 'Accept' => 'application/json, text/event-stream'])
            ->postJson('/mcp/page-builder', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $name, 'arguments' => $input === [] ? (object) [] : $input]]);
    }

    private function fields(array $patch = []): array
    {
        return [...['title' => 'راهنمای استاندارد تولید محتوا', 'slug' => 'article-'.strtolower((string) Str::ulid()), 'content' => '<h2>مقدمه</h2><p dir="rtl">محتوای فارسی برای بررسی مدیر.</p>',
            'excerpt' => 'خلاصه مقاله فارسی', 'category_id' => $this->category->id, 'seo_title' => 'راهنمای تولید محتوا', 'seo_description' => 'راهنمای کاربردی تولید محتوای استاندارد فارسی.',
            'seo_keywords' => 'محتوا، آموزش', 'robots_index' => true, 'robots_follow' => true], ...$patch];
    }

    private function create(array $patch = [], ?string $secret = null): array
    {
        $response = $this->tool('create_post_draft', ['fields' => $this->fields($patch), 'idempotency_key' => (string) Str::uuid()], $secret)->assertOk();
        $this->assertFalse($response->json('result.isError'), $response->getContent());

        return $response->json('result.structuredContent.data');
    }

    private function update(array $result, array $patch, array $extra = []): array
    {
        return ['post_id' => $result['post_id'], 'expected_fingerprint' => $result['fingerprint'], 'fields' => $patch, 'idempotency_key' => (string) Str::uuid(), ...$extra];
    }

    private function image(string $collection = 'media_library'): Media
    {
        Storage::fake('public');
        $id = DB::table('media')->insertGetId(['model_type' => User::class, 'model_id' => $this->fixture['user']->id, 'name' => 'تصویر آموزشی', 'file_name' => 'fixture.png',
            'collection_name' => $collection, 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 68, 'manipulations' => '[]', 'custom_properties' => '{}', 'generated_conversions' => '[]', 'responsive_images' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        $media = Media::findOrFail($id);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aN1cAAAAASUVORK5CYII='));

        return $media;
    }

    public function test_create_search_read_update_and_discovery_are_draft_only(): void
    {
        $media = $this->image();
        $this->tool('list_post_categories', ['query' => 'آموزش'])->assertJsonPath('result.structuredContent.data.items.0.id', $this->category->id);
        $result = $this->create(['featured_media_id' => $media->id]);
        $post = Post::findOrFail($result['post_id']);
        $this->assertSame('draft', $post->status);
        $this->assertNull($post->published_at);
        $this->assertSame($media->id, $post->featuredImage()->id);
        $this->tool('get_post', ['post_id' => $post->id])->assertJsonPath('result.structuredContent.data.fingerprint', $result['fingerprint'])
            ->assertJsonPath('result.structuredContent.data.post.seo_title', 'راهنمای تولید محتوا')->assertJsonPath('result.structuredContent.data.public_url', null);
        $this->tool('list_posts', ['query' => 'راهنمای', 'status' => 'draft'])->assertJsonCount(1, 'result.structuredContent.data.items');
        $updated = $this->tool('update_post_draft', $this->update($result, ['title' => 'عنوان اصلاح‌شده']))->assertJsonPath('result.isError', false);
        $this->assertNotSame($result['fingerprint'], $updated->json('result.structuredContent.data.fingerprint'));
        $this->assertSame(2, $post->revisions()->count());
        $site = $this->tool('get_site_context')->assertJsonPath('result.structuredContent.data.blog_writing.enabled', true)->json('result.structuredContent.data');
        $this->assertContains('create_post_draft', $site['available_tools']);
        $this->assertCount(11, $site['blog_writing']['available_tools']);
        $this->assertSame('post_write_attempt', str_contains(file_get_contents($this->sandbox.'/logs/king-mcp-audit.log'), 'post_write_attempt') ? 'post_write_attempt' : 'missing');
    }

    public function test_dry_run_retry_conflict_slug_and_unknown_fields_are_safe(): void
    {
        $input = ['fields' => $this->fields(['slug' => 'retry-article']), 'idempotency_key' => 'article-retry-001'];
        $this->tool('create_post_draft', [...$input, 'dry_run' => true])->assertJsonPath('result.structuredContent.data.dry_run', true);
        $this->assertSame(0, Post::count());
        $this->assertSame(0, DB::table('king_mcp_page_operations')->count());
        $created = $this->tool('create_post_draft', $input)->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $this->tool('create_post_draft', $input)->assertJsonPath('result.structuredContent.data.replayed', true)->assertJsonPath('result.structuredContent.data.post_id', $created['post_id']);
        $this->assertSame(1, Post::count());
        $this->tool('create_post_draft', [...$input, 'fields' => [...$input['fields'], 'title' => 'تغییر']])->assertJsonPath('result.structuredContent.error.code', 'idempotency_conflict');
        $this->tool('create_post_draft', [...$input, 'idempotency_key' => 'another-create-key'])->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        $this->tool('update_post_draft', $this->update($created, ['title' => 'stale'], ['expected_fingerprint' => str_repeat('0', 64)]))->assertJsonPath('result.structuredContent.error.code', 'conflict');
        foreach (['status' => 'published', 'published_at' => '2026-12-01', 'post_id' => 9] as $key => $value) {
            $this->tool('create_post_draft', ['fields' => $this->fields([$key => $value]), 'idempotency_key' => (string) Str::uuid()])->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        }
        $this->tool('validate_post', ['fields' => $this->fields()])->assertJsonPath('result.isError', false);
        $this->assertSame(1, Post::count());
        $this->assertSame(1, Revision::count());
    }

    public function test_published_scheduled_and_dated_drafts_cannot_be_modified_or_restored(): void
    {
        foreach ([['published', null], ['published', now()->addDay()], ['draft', now()->addDay()], ['archived', null]] as [$status, $date]) {
            $post = Post::create([...$this->fields(), 'status' => $status, 'published_at' => $date]);
            $post = $post->fresh();
            $before = $post->getAttributes();
            $result = ['post_id' => $post->id, 'fingerprint' => app(PostPersistence::class)->fingerprint($post)];
            $this->tool('update_post_draft', $this->update($result, ['title' => 'forbidden']))->assertJsonPath('result.structuredContent.error.code', 'draft_required');
            $this->tool('restore_post_revision', ArrForTest::restore($result, 999))->assertJsonPath('result.structuredContent.error.code', 'draft_required');
            $this->assertSame($before, $post->fresh()->getAttributes());
        }
        $this->assertSame(0, DB::table('king_mcp_post_drafts')->count());
    }

    public function test_scopes_allowlists_record_grants_and_ownership_do_not_cross_domains(): void
    {
        $created = $this->create();
        [, $other] = app(McpTokenService::class)->issue($this->fixture['user'], 'other family', self::SCOPES, $this->tools());
        $this->tool('get_post', ['post_id' => $created['post_id']], $other)->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $this->tool('update_post_draft', $this->update($created, ['title' => 'wrong owner']), $other)->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        $this->tool('list_posts', [], $other)->assertJsonCount(0, 'result.structuredContent.data.items');
        $this->tool('get_post', ['post_id' => $created['post_id']], $this->fixture['secret'])->assertForbidden();
        [, $restricted] = app(McpTokenService::class)->issue($this->fixture['user'], 'empty grants', self::SCOPES, $this->tools(), 60, []);
        $this->tool('list_post_categories', [], $restricted)->assertJsonCount(0, 'result.structuredContent.data.items');
        $this->tool('create_post_draft', ['fields' => $this->fields(), 'idempotency_key' => 'restricted-001'], $restricted)->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        $owned = $this->create(['category_id' => null], $restricted);
        $this->tool('get_post', ['post_id' => $owned['post_id']], $restricted)->assertJsonPath('result.isError', false);
        $this->tool('update_post_draft', $this->update($owned, ['title' => 'owned']), $restricted)->assertJsonPath('result.isError', false);
        config()->set('king-mcp.installation_id', 'different-installation-test');
        $this->tool('get_post', ['post_id' => $created['post_id']])->assertUnauthorized();
    }

    public function test_flag_is_fail_closed_and_existing_credentials_never_gain_tools(): void
    {
        config()->set('king-mcp.blog_writing.enabled', false);
        $this->tool('list_posts')->assertForbidden();
        $this->assertFalse(ToolCatalog::enabled('create_post_draft'));
        $this->tool('get_site_context', [], $this->fixture['secret'])->assertJsonPath('result.structuredContent.data.blog_writing.available_tools', []);
        foreach (PostTool::CONTRACTS as $name => [$scope]) {
            $this->assertArrayHasKey($name, AiIntegrations::toolLabels());
            $this->assertArrayHasKey($scope, AiIntegrations::scopeLabels());
        }
        $this->assertNotContains('publish_post', ToolCatalog::names());
        $this->assertNotContains('delete_post', ToolCatalog::names());
    }

    public function test_post_read_draft_write_and_media_permissions_are_independent(): void
    {
        $public = Post::create([...$this->fields(['slug' => 'public-permission']), 'status' => 'published']);
        $draft = Post::create([...$this->fields(['slug' => 'manual-draft']), 'status' => 'draft']);
        $scheduled = Post::create([...$this->fields(['slug' => 'scheduled-permission']), 'status' => 'published', 'published_at' => now()->addDay()]);
        [, $reader] = app(McpTokenService::class)->issue($this->fixture['user'], 'public reader', ['posts:read'], ['get_post', 'list_posts']);
        $this->tool('get_post', ['post_id' => $public->id], $reader)->assertJsonPath('result.isError', false);
        foreach ([$draft, $scheduled] as $private) {
            $this->tool('get_post', ['post_id' => $private->id], $reader)->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        }
        $this->tool('list_posts', ['status' => 'draft'], $reader)->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        [, $writeOnly] = app(McpTokenService::class)->issue($this->fixture['user'], 'write without read', ['posts:write'], ['update_post_draft']);
        $this->tool('update_post_draft', $this->update(['post_id' => $draft->id, 'fingerprint' => app(PostPersistence::class)->fingerprint($draft)], ['title' => 'denied']), $writeOnly)
            ->assertJsonPath('result.structuredContent.error.code', 'forbidden');
        [, $noMedia] = app(McpTokenService::class)->issue($this->fixture['user'], 'author without media', array_values(array_diff(self::SCOPES, ['media:read'])),
            array_values(array_diff($this->tools(), ['search_media', 'get_media'])));
        $media = $this->image();
        $this->tool('create_post_draft', ['fields' => $this->fields(['featured_media_id' => $media->id]), 'idempotency_key' => 'media-scope-denied'], $noMedia)
            ->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        $this->tool('list_internal_link_targets', ['target_key' => 'post', 'query' => 'scheduled-permission'])->assertJsonCount(0, 'result.structuredContent.data.items');
    }

    public function test_html_sanitization_preserves_semantics_and_protects_legacy_output_without_backfill(): void
    {
        $safe = '<article dir="rtl"><h2 id="intro" dir="rtl">فارسی</h2><h3>سه</h3><h4>چهار</h4><h5>پنج</h5><h6>شش</h6><table><caption>مقایسه</caption><thead><tr><th scope="col">الف</th></tr></thead><tbody><tr><td colspan="2">ب</td></tr></tbody></table><ul><li>آیتم</li></ul><ol><li>دو</li></ol><blockquote>نقل قول</blockquote><img src="https://cdn.example.test/image.png" alt="تصویر"><a href="/blog/reference">داخلی</a><a href="https://example.test/guide">خارجی</a></article>';
        $bad = '<script>alert(1)</script><iframe src="https://example.test"></iframe><img src="x" onerror="alert(1)"><a href="javascript:alert(1)" onclick="alert(1)">bad</a><a href="java&#x73;cript:alert(1)">encoded</a><img src="data:image/svg+xml,bad"><svg onload="alert(1)"></svg><math><mtext>math</mtext></math><form action="/admin"><input name="x"></form><p style="position:fixed" dir="rtl">متن</p>';
        $result = $this->create(['content' => $safe.$bad]);
        $post = Post::findOrFail($result['post_id']);
        $html = $post->content;
        foreach (['<script', '<iframe', 'onerror', 'onclick', 'javascript:', 'data:image', '<svg', '<math', '<form', '<input', 'style='] as $needle) {
            $this->assertStringNotContainsString($needle, $html);
        }
        foreach (['<h2', '<h3', '<h4', '<h5', '<h6', '<table', '<caption', '<th', 'colspan="2"', '<ul', '<ol', '<blockquote', 'alt="تصویر"', 'dir="rtl"', 'href="/blog/reference"'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertSame($html, RichText::sanitizeArticle($html));
        $legacy = Post::create([...$this->fields(['content' => $safe.$bad]), 'status' => 'published']);
        $this->get(route('blog.show', $legacy->slug))->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('<table', false);
        $this->assertSame($safe.$bad, $legacy->fresh()->content);
        Template::create(['title' => 'Actual post template', 'slug' => 'post-template', 'type' => 'post_single', 'status' => 'published', 'is_default' => true, 'conditions' => ['type' => 'all'],
            'blocks' => [['type' => 'template_single_content', 'data' => []]]]);
        $this->get(route('blog.show', $legacy->slug))->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertSee('<table', false);
    }

    public function test_revision_restore_is_scoped_atomic_and_never_restores_publication(): void
    {
        $media = $this->image();
        $created = $this->create(['featured_media_id' => $media->id]);
        $updated = $this->tool('update_post_draft', $this->update($created, ['content' => '<p>نسخه دوم</p>', 'featured_media_id' => null, 'category_id' => null]))->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $this->tool('list_post_revisions', ['post_id' => $created['post_id']])->assertJsonCount(2, 'result.structuredContent.data.items');
        $this->tool('get_post_revision', ['post_id' => $created['post_id'], 'revision_id' => $created['revision_id']])->assertJsonPath('result.structuredContent.data.revision.snapshot.featured_media_id', $media->id);
        $other = $this->create();
        $this->tool('get_post_revision', ['post_id' => $created['post_id'], 'revision_id' => $other['revision_id']])->assertJsonPath('result.structuredContent.error.code', 'not_found');
        $this->tool('restore_post_revision', ArrForTest::restore($updated, $created['revision_id']))->assertJsonPath('result.isError', false);
        $post = Post::findOrFail($created['post_id']);
        $this->assertSame('draft', $post->status);
        $this->assertNull($post->published_at);
        $this->assertSame($media->id, $post->featuredImage()->id);
        $this->assertSame($this->category->id, $post->category_id);
        $this->assertSame('restore', $post->revisions()->latest('revision_number')->first()->event);
        $this->assertSame(3, $post->revisions()->count());
    }

    public function test_invalid_media_category_and_output_overflow_roll_back_everything(): void
    {
        $private = $this->image('private_attachment');
        $this->tool('create_post_draft', ['fields' => $this->fields(['featured_media_id' => $private->id]), 'idempotency_key' => 'private-image-001'])->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        $this->tool('create_post_draft', ['fields' => $this->fields(['category_id' => 99999]), 'idempotency_key' => 'bad-category-001'])->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        config()->set('king-mcp.max_output_bytes', 2050);
        $this->tool('create_post_draft', ['fields' => $this->fields(), 'idempotency_key' => 'rollback-create-001'])->assertJsonPath('result.structuredContent.error.code', 'response_too_large');
        $this->assertSame(0, Post::count());
        $this->assertSame(0, Revision::count());
        $this->assertSame(0, DB::table('king_mcp_post_drafts')->count());
        $this->assertSame(0, DB::table('king_mcp_page_operations')->count());
    }

    public function test_long_persian_article_real_local_flow_and_tool_specific_request_limits(): void
    {
        $media = $this->image();
        $reference = Post::create([...$this->fields(['title' => 'مقاله مرجع', 'slug' => 'reference']), 'status' => 'published']);
        $links = $this->tool('list_internal_link_targets', ['target_key' => 'post', 'query' => 'مرجع'])->assertJsonPath('result.isError', false)->json('result.structuredContent.data.items');
        $this->assertCount(1, $links);
        $url = $links[0]['url'];
        $body = '<h2 dir="rtl">راهنمای جامع فارسی</h2><p>'.str_repeat('مقاله استاندارد فارسی برای مدیر ', 1001).'</p><h4>مقایسه روش‌ها</h4><table><thead><tr><th>روش</th><th>مزیت</th></tr></thead><tbody><tr><td>بررسی انسانی</td><td>کنترل کیفیت</td></tr></tbody></table><p><a href="'.$url.'">مقاله مرجع</a></p><img src="'.$media->getUrl().'" alt="نمونه آموزشی">';
        $this->assertGreaterThanOrEqual(5000, count(preg_split('/\s+/u', strip_tags($body), flags: PREG_SPLIT_NO_EMPTY)));
        $this->assertGreaterThan(32768, strlen($body));
        $fields = $this->fields(['content' => $body, 'featured_media_id' => $media->id]);
        $created = $this->tool('create_post_draft', ['fields' => $fields, 'idempotency_key' => 'long-persian-001'])->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $get = $this->tool('get_post', ['post_id' => $created['post_id']])->assertJsonPath('result.isError', false);
        $this->assertStringContainsString('<table', $get->json('result.structuredContent.data.post.content'));
        $this->tool('update_post_draft', $this->update($created, ['content' => $body.'<p>پایان مقاله</p>']))->assertJsonPath('result.isError', false);
        $this->tool('validate_post', ['post_id' => $created['post_id']])->assertJsonPath('result.isError', false);
        $preview = $this->tool('preview_post', ['post_id' => $created['post_id']])->assertJsonPath('result.isError', false)->json('result.structuredContent.data');
        $html = $this->actingAs($this->fixture['user'])->get($preview['preview_url'])->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('<table', false)->getContent();
        $this->assertSame('draft', Post::find($created['post_id'])->status);
        $this->assertSame(32768, config('king-mcp.max_input_bytes'));
        $this->tool('get_site_context', ['padding' => str_repeat('x', 40000)])->assertStatus(413);
        $this->tool('create_post_draft', ['fields' => $this->fields(['content' => str_repeat('a', 262145)]), 'idempotency_key' => 'content-over-limit'])->assertJsonPath('result.structuredContent.error.code', 'validation_failed');
        $this->tool('create_post_draft', ['fields' => $this->fields(['content' => str_repeat('a', 1100000)]), 'idempotency_key' => 'envelope-over-limit'])->assertStatus(400);
        $output = base_path('storage/framework/testing');
        if (! is_dir($output)) {
            mkdir($output, 0700, true);
        }
        file_put_contents($output.'/blog-writing-demo.html', $html);
        file_put_contents($output.'/blog-writing-demo.json', json_encode(['environment' => 'isolated SQLite :memory:', 'fields' => $fields, 'create_result' => $created, 'preview' => $preview, 'body_bytes' => strlen($body), 'reference_post_id' => $reference->id], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function test_preview_uses_real_template_is_private_and_draft_is_absent_from_public_search(): void
    {
        $created = $this->create(['title' => 'مقاله محرمانه آزمایشی']);
        $post = Post::findOrFail($created['post_id']);
        Template::create(['title' => 'Selected actual template', 'slug' => 'actual-post-template', 'type' => 'post_single', 'status' => 'published', 'is_default' => true, 'conditions' => ['type' => 'all'],
            'blocks' => [['type' => 'template_single_content', 'data' => []]]]);
        $this->assertNotSame(200, $this->get(route('admin.preview.posts.show', $post))->getStatusCode());
        $nonAdmin = User::create(['name' => 'Reader', 'email' => 'reader@example.test', 'password' => 'test-only', 'is_admin' => false, 'status' => 'active']);
        $this->actingAs($nonAdmin)->get(route('admin.preview.posts.show', $post))->assertForbidden();
        $response = $this->actingAs($this->fixture['user'])->get(route('admin.preview.posts.show', $post))->assertOk()->assertViewIs('templates.render')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertHeader('Referrer-Policy', 'no-referrer')->assertSee('noindex, nofollow');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->get(route('blog.show', $post->slug))->assertNotFound();
        $this->get(route('blog.index'))->assertOk()->assertDontSee($post->title);
        $this->get(route('blog.search', ['q' => $post->title]))->assertOk()->assertDontSee('href="'.route('blog.show', $post->slug).'"', false);
        $this->assertCount(0, app(PublicSearchService::class)->search($post->title, ['post'])['post']);
        $this->assertFalse($post->newQuery()->published()->whereKey($post->id)->exists());
        $this->assertFalse(PostResource::isPubliclyVisible($post));
        foreach (['projects_enabled', 'shop_enabled', 'public_services_enabled', 'video_library_enabled'] as $key) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => 'false']);
        }
        $this->assertFalse(app(SitemapService::class)->urls()->contains(fn ($row) => $row['loc'] === route('blog.show', $post->slug)));
    }

    public function test_filament_edit_preserves_html_and_only_explicit_admin_action_publishes(): void
    {
        $media = $this->image();
        $created = $this->create(['featured_media_id' => $media->id, 'content' => '<h4>عنوان چهارم</h4><table><tr><th>الف</th><td>ب</td></tr></table>']);
        $post = Post::findOrFail($created['post_id']);
        $original = $post->content;
        $this->actingAs($this->fixture['user']);
        $editor = Livewire::test(EditPost::class, ['record' => $post->id])
            ->assertFormSet(['content' => $original, 'status' => 'draft'])
            ->fillForm(['seo_title' => 'عنوان سئوی بازبینی‌شده'])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame($original, $post->fresh()->content);
        $this->assertSame('draft', $post->fresh()->status);
        $this->assertSame($media->id, $post->fresh()->featuredImage()->id);
        $this->assertSame(2, $post->revisions()->count());
        $editor->callAction('publishPost')->assertHasNoFormErrors();
        $this->assertSame('published', $post->fresh()->status);
        $this->assertSame(3, $post->revisions()->count());
        $this->get(route('blog.show', $post->slug))->assertOk()->assertSee('<table', false)->assertSee('عنوان سئوی بازبینی‌شده');
        $this->tool('update_post_draft', $this->update(['post_id' => $post->id, 'fingerprint' => app(PostPersistence::class)->fingerprint($post->fresh())], ['title' => 'forbidden']))
            ->assertJsonPath('result.structuredContent.error.code', 'draft_required');
    }

    public function test_duplicate_checks_are_literal_normalized_and_authorized(): void
    {
        $created = $this->create(['title' => 'كتاب يکسان', 'content' => '<p>يك متن فارسی</p>', 'slug' => 'exact-match']);
        $this->tool('check_post_duplicates', ['fields' => ['title' => 'کتاب یکسان', 'content' => 'یک متن فارسی', 'slug' => 'exact-match']])->assertJsonCount(1, 'result.structuredContent.data.items')
            ->assertJsonCount(3, 'result.structuredContent.data.items.0.matches');
        $this->tool('check_post_duplicates', ['fields' => ['slug' => 'exact-match'], 'exclude_post_id' => $created['post_id']])->assertJsonCount(0, 'result.structuredContent.data.items');
        [, $other] = app(McpTokenService::class)->issue($this->fixture['user'], 'other duplicate reader', self::SCOPES, $this->tools());
        $this->tool('check_post_duplicates', ['fields' => ['slug' => 'exact-match']], $other)->assertJsonCount(0, 'result.structuredContent.data.items');
        $this->tool('list_posts', ['query' => '%'])->assertJsonCount(0, 'result.structuredContent.data.items');
    }

    public function test_oauth_refresh_preserves_draft_ownership_and_old_access_is_revoked(): void
    {
        config()->set(['king-mcp.oauth.enabled' => true, 'king-mcp.oauth.scopes' => self::SCOPES]);
        $service = app(OAuthConnectionService::class);
        $client = $service->register(['client_name' => 'Local article author', 'redirect_uris' => ['http://127.0.0.1:51841/callback']]);
        $connection = $service->prepare($this->fixture['user'], 'openai_codex', self::SCOPES, $this->tools());
        $verifier = str_repeat('a', 64);
        $auth = ['response_type' => 'code', 'client_id' => $client['client_id'], 'redirect_uri' => $client['redirect_uris'][0], 'resource' => 'http://localhost/mcp/page-builder',
            'scope' => implode(' ', self::SCOPES), 'code_challenge_method' => 'S256', 'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=')];
        $redirect = $service->consent($this->fixture['user'], $auth, true, $connection->id);
        parse_str(parse_url($redirect, PHP_URL_QUERY), $query);
        $tokens = $service->exchange(['grant_type' => 'authorization_code', 'code' => $query['code'], 'client_id' => $client['client_id'], 'resource' => $auth['resource'], 'redirect_uri' => $auth['redirect_uri'], 'code_verifier' => $verifier]);
        $created = $this->create([], $tokens['access_token']);
        $rotated = $service->exchange(['grant_type' => 'refresh_token', 'refresh_token' => $tokens['refresh_token'], 'client_id' => $client['client_id']]);
        $this->tool('update_post_draft', $this->update($created, ['title' => 'پس از تمدید اتصال']), $rotated['access_token'])->assertJsonPath('result.isError', false);
        $this->tool('get_post', ['post_id' => $created['post_id']], $tokens['access_token'])->assertUnauthorized();
        $token = KingMcpToken::where('token_hash', hash('sha256', $rotated['access_token']))->firstOrFail();
        $this->assertSame($connection->id, $token->oauth_connection_id);
        $this->assertSame(1, DB::table('king_mcp_post_drafts')->count());
    }
}

/** Small test payload helper, shared by draft-only and revision tests. */
final class ArrForTest
{
    public static function restore(array $result, int $revisionId): array
    {
        return ['post_id' => $result['post_id'], 'expected_fingerprint' => $result['fingerprint'], 'revision_id' => $revisionId, 'idempotency_key' => (string) Str::uuid()];
    }
}
