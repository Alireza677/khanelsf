<?php

namespace Tests\Unit;

use App\CMS\Blocks\BlockEditorHydrator;
use App\CMS\Blocks\BlockIdentityManager;
use App\CMS\Blocks\BlockRegistry;
use App\CMS\Editorial\EditorialContent;
use App\CMS\Editorial\EditorialHomepageRecipe;
use App\CMS\Editorial\EditorialLayouts;
use App\CMS\Editorial\EditorialNavigation;
use App\CMS\Editorial\EditorialPreviewFixture;
use App\CMS\Editorial\ShiftenHomepageInstaller;
use App\CMS\Editorial\ShiftenHomepageRecipe;
use App\CMS\Templates\Recipes\TemplateRecipeRegistry;
use App\CMS\Templates\TemplatePublicationValidator;
use App\Console\Commands\InstallEditorialHomepage;
use App\Http\Controllers\EditorialArticlesController;
use App\Models\Form;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use App\Services\FormSchema;
use App\Services\SeoService;
use App\Services\SettingsService;
use App\Services\TemplateService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\BootProviders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/** These tests intentionally prohibit all PDO access and never create records. */
class EditorialIndustrialTest extends TestCase
{
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../../bootstrap/app.php';
        $app->beforeBootstrapping(BootProviders::class, function (): void {
            config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array']);
            DB::connection()->setPdo(fn () => throw new \RuntimeException('No database access in editorial tests.'));
            DB::connection()->setReadPdo(fn () => throw new \RuntimeException('No database access in editorial tests.'));
        });
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    public function test_recipe_reuses_king_blocks_and_has_twelve_independent_sections(): void
    {
        $recipe = new EditorialHomepageRecipe;
        $this->assertCount(12, $recipe->blocks());
        $this->assertCount(14, $recipe->pageBlocks());
        $this->assertNotContains('custom_html', array_column($recipe->pageBlocks(), 'type'));
        $this->assertSame(['editorial_calculators'], array_values(array_filter(array_column($recipe->blocks(), 'type'), fn ($type) => str_starts_with($type, 'editorial_'))));
        foreach ($recipe->pageBlocks() as $block) {
            $this->assertTrue(app(BlockRegistry::class)->has($block['type']));
            $this->assertSame('editorial.block', app(BlockRegistry::class)->renderView($block['type'], $block['data']));
            $this->assertNotNull(app(BlockRegistry::class)->find($block['type'])->filamentBlock('page'));
        }
    }

    public function test_editor_save_and_clone_preserve_editorial_fields_and_identity(): void
    {
        $blocks = (new EditorialHomepageRecipe)->pageBlocks();
        $blocks[0]['data']['content']['menu_id'] = 87;
        $blocks[2]['data']['content']['post_ids'] = [8, 3, 5];
        $result = app(BlockEditorHydrator::class)->hydrateV2($blocks);
        $this->assertSame(87, $result[0]['data']['content']['menu_id']);
        $this->assertSame([8, 3, 5], $result[2]['data']['content']['post_ids']);
        $this->assertSame($result, app(BlockEditorHydrator::class)->hydrateV2($result));
        $clones = app(BlockIdentityManager::class)->ensureUniqueBlockIds([$result[0], $result[0]]);
        $this->assertNotSame($clones[0]['data']['block_id'], $clones[1]['data']['block_id']);
    }

    public function test_public_query_enforces_publication_category_visibility_and_stable_order_without_executing_sql(): void
    {
        $query = app(EditorialContent::class)->query();
        $sql = $query->toSql();
        $this->assertStringContainsString('"status" = ?', $sql);
        $this->assertStringContainsString('"published_at" is null', $sql);
        $this->assertStringContainsString('"published_at" <= ?', $sql);
        $this->assertStringContainsString('exists (select * from "categories"', $sql);
        $this->assertStringContainsString('COALESCE(published_at, created_at) DESC, "id" desc', $sql);
        $this->assertArrayHasKey('mediaUsages.media', $query->getEagerLoads());
        $this->assertArrayHasKey('category', $query->getEagerLoads());
    }

    public function test_zero_one_three_and_eight_article_fixtures_do_not_persist(): void
    {
        $page = new Page(['template' => EditorialLayouts::PAGE]);
        $page->id = 1;
        foreach ([0, 1, 3, 8] as $count) {
            $blocks = app(EditorialPreviewFixture::class)->blocks($page, $count);
            $this->assertCount(14, $blocks);
            $hero = collect($blocks)->firstWhere('type', 'hero');
            $this->assertSame(min($count, 4), $hero['data']['articles']->count());
        }
    }

    public function test_fixture_endpoint_is_admin_only_and_paginates_five_at_a_time(): void
    {
        $request = Request::create('/', 'GET', ['page' => 2]);
        $page = new Page(['template' => EditorialLayouts::PAGE]);
        $page->id = 1;
        $controller = new EditorialArticlesController;
        $request->setUserResolver(fn () => new User(['is_admin' => true]));
        $result = $controller->fixture($request, $page, new EditorialPreviewFixture)->getData(true);
        $this->assertCount(5, $result['ids']);
        $this->assertTrue($result['has_more']);
        $this->assertStringContainsString('stream-item', $result['html']);
        $request->setUserResolver(fn () => new User(['is_admin' => false]));
        $this->expectException(HttpException::class);
        $controller->fixture($request, $page, new EditorialPreviewFixture);
    }

    public function test_fixture_search_and_filters_reset_the_result_set_and_reject_markup(): void
    {
        $page = new Page(['template' => EditorialLayouts::PAGE]);
        $page->id = 1;
        $request = Request::create('/', 'GET', ['category' => 1, 'q' => '<img src=x onerror=alert(1)>']);
        $request->setUserResolver(fn () => new User(['is_admin' => true]));
        $result = (new EditorialArticlesController)->fixture($request, $page, new EditorialPreviewFixture)->getData(true);
        $this->assertSame([], $result['ids']);
        $this->assertFalse($result['has_more']);
        $this->assertStringNotContainsString('onerror', $result['html']);
        $this->assertFalse(EditorialNavigation::safe('javascript:alert(1)'));
        $this->assertFalse(EditorialNavigation::safe('//untrusted.example'));
        $this->assertTrue(EditorialNavigation::safe('/blog/category/energy'));
    }

    public function test_legacy_blocks_keep_their_renderers(): void
    {
        $registry = app(BlockRegistry::class);
        $this->assertSame('partials.blocks.hero', $registry->renderView('hero', []));
        $this->assertSame('partials.blocks.feature_grid', $registry->renderView('feature_grid', []));
        $this->assertFalse(EditorialLayouts::isEditorial([]));
    }

    public function test_editorial_templates_pass_the_existing_publication_contract(): void
    {
        $blocks = app(BlockIdentityManager::class)->ensureUniqueBlockIds((new EditorialHomepageRecipe)->pageBlocks());
        $validator = app(TemplatePublicationValidator::class);
        foreach (['site_header', 'site_footer'] as $type) {
            $block = collect($blocks)->firstWhere('type', $type);
            $this->assertSame([], $validator->validate(['type' => $type, 'blocks' => [$block]]));
            $candidate = new Template(['type' => $type, 'status' => 'published', 'is_default' => false, 'conditions' => ['type' => 'all']]);
            $method = new \ReflectionMethod(TemplateService::class, 'specificityFor');
            $this->assertSame(0, $method->invoke(app(TemplateService::class), $candidate, null));
        }
        $this->assertSame([], $validator->validate(['type' => 'page', 'blocks' => array_values(array_filter($blocks, fn ($b) => ! in_array($b['type'], ['site_header', 'site_footer'])))]));
    }

    public function test_media_kit_uses_real_king_validation_for_success_and_failure(): void
    {
        $form = new Form(['type' => 'normal', 'schema' => ['fields' => EditorialHomepageRecipe::mediaKitFields()]]);
        $rules = app(FormSchema::class)->validationRules($form);
        $this->assertFalse(Validator::make(['name' => 'تست', 'email' => 'person@example.org', 'message' => 'درخواست همکاری'], $rules)->fails());
        $invalid = Validator::make(['name' => '', 'email' => 'invalid', 'message' => ''], $rules);
        $this->assertTrue($invalid->fails());
        $this->assertSame(['name', 'email', 'message'], array_keys($invalid->errors()->toArray()));
    }

    public function test_server_installation_refuses_local_mutations_before_any_database_access(): void
    {
        config(['app.url' => 'https://preview.example']);
        $this->artisan('king:editorial', ['--expected-origin' => 'https://preview.example', '--install' => true])->assertExitCode(1);
        $this->artisan('king:editorial', ['--expected-origin' => 'https://wrong.example', '--backup' => true])->assertExitCode(1);
        $this->artisan('king:editorial', ['--expected-origin' => 'https://preview.example', '--install' => true, '--recipe' => ShiftenHomepageRecipe::KEY, '--skip-backup' => true])->assertExitCode(1);
    }

    public function test_generic_recipe_is_brand_neutral_and_shiften_is_an_independent_explicit_recipe(): void
    {
        $registry = app(TemplateRecipeRegistry::class);
        $generic = $registry->find('editorial-industrial-v2');
        $shiften = $registry->find(ShiftenHomepageRecipe::KEY);
        $this->assertInstanceOf(EditorialHomepageRecipe::class, $generic);
        $this->assertInstanceOf(ShiftenHomepageRecipe::class, $shiften);
        $this->assertNotSame($generic->key(), $shiften->key());
        $defaults = json_encode([$generic->label(), $generic->pageBlocks()], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        foreach (['شیفتن', 'SHIFTEN', 'shiften', 'پیش از ساخت، پیش از خرید، پیش از تصمیم'] as $brand) {
            $this->assertStringNotContainsString($brand, $defaults);
        }
        foreach ($generic->pageBlocks() as $block) {
            $this->assertArrayNotHasKey('category_id', $block['data']['content']);
        }
        $this->assertSame('شیفتن', $shiften->pageBlocks()[0]['data']['content']['brand_fa']);
        $this->assertCount(12, $shiften->blocks());
        $this->assertSame('editorial_industrial_v2_install', ShiftenHomepageInstaller::MARKER);
        $this->app->instance(SettingsService::class, new class extends SettingsService
        {
            public function logoUrl(): ?string
            {
                return null;
            }
        });
        $neutralLogo = view('editorial.logo', ['content' => []])->render();
        $shiftenLogo = view('editorial.logo', ['content' => $shiften->pageBlocks()[0]['data']['content']])->render();
        $this->assertStringContainsString('<circle', $neutralLogo);
        $this->assertStringNotContainsString('<circle', $shiftenLogo);
    }

    public static function editorialWriteModes(): array
    {
        return [['install'], ['publish']];
    }

    #[DataProvider('editorialWriteModes')]
    public function test_explicit_backup_waiver_warns_and_reaches_the_existing_transaction(string $mode): void
    {
        // Never execute the transaction callback: all PDO access is prohibited by this harness.
        DB::shouldReceive('transaction')->once()->with(\Mockery::type(\Closure::class))->andReturn(0);
        [$exit, $output] = $this->editorialCommand(['--'.$mode => true, '--skip-backup' => true]);
        $this->assertSame(0, $exit);
        $this->assertStringContainsString('WARNING: Backup verification explicitly skipped for this invocation.', $output);
        $this->assertStringContainsString('Rollback still requires a valid backup manifest.', $output);
    }

    #[DataProvider('editorialWriteModes')]
    public function test_backup_manifest_remains_required_by_default(string $mode): void
    {
        DB::shouldReceive('transaction')->never();
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Use a verified private backup manifest from --backup.');
        $this->editorialCommand(['--'.$mode => true]);
    }

    public function test_rollback_cannot_waive_the_manifest_requirement(): void
    {
        DB::shouldReceive('transaction')->never();
        [$exit, $output] = $this->editorialCommand(['--rollback' => true, '--skip-backup' => true]);
        $this->assertSame(1, $exit);
        $this->assertStringContainsString('Rollback requires a valid backup manifest.', $output);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Use a verified private backup manifest from --backup.');
        $this->editorialCommand(['--rollback' => true]);
    }

    public function test_waiver_does_not_bypass_origin_preview_recipe_or_single_operation_guards(): void
    {
        DB::shouldReceive('transaction')->never();
        $cases = [
            [['--install' => true, '--expected-origin' => 'https://wrong.example'], 'Origin mismatch.'],
            [['--install' => true, '--expected-origin' => 'http://preview.example'], 'Origin mismatch.'],
            [['--publish' => true, '--preview-reviewed' => false], 'Review the authenticated draft preview first'],
            [['--install' => true, '--recipe' => null], 'Installation requires the explicit site recipe'],
            [['--install' => true, '--recipe' => 'unknown'], 'Installation requires the explicit site recipe'],
            [['--install' => true, '--publish' => true], 'Choose one operation per invocation.'],
            [['--backup' => true], '--skip-backup is supported only with --install or --publish.'],
            [[], '--skip-backup is supported only with --install or --publish.'],
            [['--install' => true, '--backup-manifest' => 'invalid.json'], 'Choose either --backup-manifest or --skip-backup'],
        ];
        foreach ($cases as [$options, $message]) {
            [$exit, $output] = $this->editorialCommand(['--skip-backup' => true, ...$options]);
            $this->assertSame(1, $exit);
            $this->assertStringContainsString($message, $output);
        }
    }

    public function test_waiver_with_dry_run_never_reaches_a_transaction(): void
    {
        DB::shouldReceive('transaction')->never();
        [$exit, $output] = $this->editorialCommand(['--install' => true, '--skip-backup' => true, '--dry-run' => true]);
        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Waived for this invocation only', $output);
    }

    private function editorialCommand(array $options): array
    {
        config(['app.url' => 'https://preview.example']);
        $this->app->detectEnvironment(fn () => 'production');
        $command = app(InstallEditorialHomepage::class);
        $command->setLaravel($this->app);
        $output = new BufferedOutput;
        $exit = $command->run(new ArrayInput([
            '--expected-origin' => 'https://preview.example',
            '--recipe' => ShiftenHomepageRecipe::KEY,
            '--preview-reviewed' => true,
            ...$options,
        ]), $output);

        return [$exit, $output->fetch()];
    }

    public function test_selected_editorial_homepage_has_one_canonical_url_on_its_direct_slug(): void
    {
        $this->app->instance(SettingsService::class, new class extends SettingsService
        {
            public function get(string $key, mixed $fallback = null): mixed
            {
                return ['homepage_page_id' => '88', 'site_name' => 'Test editorial'][$key] ?? $fallback;
            }
        });
        $page = new Page(['template' => EditorialLayouts::PAGE, 'title' => 'Editorial', 'slug' => 'new-editorial-home', 'seo_image' => '/image.jpg', 'robots_index' => true, 'robots_follow' => true]);
        $page->id = 88;
        $seo = app(SeoService::class)->forPage($page);
        $this->assertSame(route('home'), $seo->canonicalUrl);
    }
}
