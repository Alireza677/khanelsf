<?php

namespace Tests\Support;

use App\Mcp\Security\McpTokenService;
use App\Mcp\Tools\ReadTool;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class McpFixture
{
    public static function assertIsolation(): void
    {
        $database = str_replace('\\', '/', DB::connection()->getDatabaseName());
        $fixtureDatabase = str_replace('\\', '/', storage_path('framework/testing/mcp_client_testing.sqlite'));
        if (! app()->environment('testing') || config('database.default') !== 'sqlite'
            || DB::connection()->getDriverName() !== 'sqlite'
            || ($database !== ':memory:' && $database !== $fixtureDatabase)) {
            throw new \RuntimeException('MCP fixtures require the dedicated testing SQLite database.');
        }
    }

    public static function schema(): void
    {
        self::assertIsolation(); // precedes every schema/data mutation in this fixture.
        // Historical fixtures use the pre-persistent OAuth schema and finite family policy.
        config()->set('king-mcp.oauth.connection_days', 30);
        // Eloquent caches table columns across application instances; these isolated schemas vary.
        (new \ReflectionProperty(\Illuminate\Database\Eloquent\Model::class, 'guardableColumns'))->setValue(null, []);
        foreach (['0001_01_01_000000_create_users_table.php', '2026_05_30_000000_create_cms_tables.php', '2026_05_30_000001_create_media_table.php',
            '2026_06_11_000000_add_seo_core_fields_to_pages_and_posts.php', '2026_06_11_000001_add_published_at_to_pages.php', '2026_06_11_000002_add_blocks_to_pages.php',
            '2026_06_13_000000_create_templates_table.php', '2026_08_26_000001_create_media_usages_table.php', '2026_08_26_000002_add_canonical_identity_to_media_table.php', '2026_12_02_000001_create_king_mcp_tokens_table.php', '2026_12_12_000001_add_remote_identity_to_king_mcp_tokens.php'] as $file) {
            (require database_path('migrations/'.$file))->up();
        }
        Schema::table('users', function (Blueprint $t): void {
            $t->string('status')->default('active');
        });
        // Empty domain sources remain available without touching any real domain data.
        Schema::create('projects', function (Blueprint $t): void {
            $t->id();
            $t->string('title');
            $t->string('slug');
            $t->string('status');
            $t->timestamp('published_at')->nullable();
        });
        Schema::create('products', function (Blueprint $t): void {
            $t->id();
            $t->string('title');
            $t->string('slug');
            $t->string('status');
            $t->timestamp('published_at')->nullable();
        });
        Schema::create('services', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('slug');
            $t->string('status');
            $t->foreignId('parent_id')->nullable();
            $t->integer('sort_order')->default(0);
            $t->timestamp('published_at')->nullable();
        });
        Schema::create('forms', function (Blueprint $t): void {
            $t->id();
            $t->string('name');
            $t->string('slug');
            $t->string('status');
        });
    }

    public static function seed(): array
    {
        self::assertIsolation();
        $user = User::create(['name' => 'MCP isolated administrator', 'email' => 'mcp@example.test', 'password' => 'test-only-password', 'is_admin' => true, 'status' => 'active']);
        $public = Page::create(['title' => 'خدمات مهندسی و مدیریت — fixture', 'slug' => 'mcp-engineering-fixture', 'status' => 'published', 'content' => 'Isolated fixture content',
            'blocks' => [['type' => 'hero', 'data' => ['title' => 'Legacy fixture hero']], ['type' => 'future_unknown', 'data' => ['opaque' => 'preserve']]], 'seo_title' => 'Fixture SEO']);
        $draft = Page::create(['title' => 'Private fixture draft', 'slug' => 'mcp-draft-fixture', 'status' => 'draft']);
        $scheduled = Page::create(['title' => 'Private scheduled fixture', 'slug' => 'mcp-scheduled-fixture', 'status' => 'published', 'published_at' => now()->addDay()]);
        $template = Template::create(['title' => 'Fixture template', 'slug' => 'mcp-fixture-template', 'type' => 'page', 'status' => 'published']);
        $draftTemplate = Template::create(['title' => 'Private fixture template', 'slug' => 'mcp-fixture-template-draft', 'type' => 'page', 'status' => 'draft']);
        [$token, $secret] = app(McpTokenService::class)->issue($user, 'isolated verification', ['site:read', 'catalog:read', 'pages:read', 'templates:read', 'media:read', 'actions:read', 'links:read'], ReadTool::names());

        return compact('user', 'public', 'draft', 'scheduled', 'template', 'draftTemplate', 'token', 'secret');
    }

    public static function snapshot(): string
    {
        $tables = ['pages', 'templates', 'settings', 'media', 'media_usages', 'users', 'king_mcp_tokens', 'forms', 'projects', 'products', 'services'];
        $all = [];
        foreach ($tables as $table) {
            $all[$table] = DB::table($table)->orderBy('id')->get()->toArray();
        }

        return hash('sha256', json_encode($all, JSON_THROW_ON_ERROR));
    }
}
