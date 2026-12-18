<?php

namespace Tests\Feature\Mcp;

use App\CMS\Actions\Data\ActionDestination;
use App\CMS\Actions\Validation\ActionDestinationValidator;
use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\Contracts\BlockNormalizer;
use App\CMS\Capabilities\BlockCapabilityCatalog;
use App\CMS\Capabilities\EditorBlockSchemaReader;
use App\CMS\Capabilities\EditorSchemaHost;
use App\CMS\Capabilities\SourceSchemaReader;
use App\Filament\Resources\TemplateResource;
use App\Mcp\Security\McpAccessPolicy;
use App\Mcp\Security\McpTokenService;
use Filament\Forms\Form;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\McpFixture;
use Tests\TestCase;

final class BlockSchemaCompletionTest extends TestCase
{
    private array $fixture;

    private string $sandbox;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sandbox = sys_get_temp_dir().'/king-schema-test-'.bin2hex(random_bytes(8));
        foreach (['', '/logs', '/framework', '/framework/views', '/framework/cache'] as $directory) {
            mkdir($this->sandbox.$directory, 0700);
        }
        app()->useStoragePath($this->sandbox);
        config()->set('king-mcp.limiter_driver', 'array');
        // This isolated suite owns its installation identity; never depend on a developer's .env.testing.
        config()->set('king-mcp.installation_id', 'king-schema-isolated-test-installation');
        config()->set('king-mcp.enabled', true);
        McpFixture::schema();
        $this->fixture = McpFixture::seed();
        DB::table('forms')->insert(['id' => 1, 'name' => 'Fixture form', 'slug' => 'schema-fixture', 'status' => 'published']);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        if (isset($this->sandbox) && str_starts_with($this->sandbox, sys_get_temp_dir().'/king-schema-test-')) {
            (new Filesystem)->deleteDirectory($this->sandbox);
        }
    }

    public function test_missing_installation_identity_reproduces_the_setup_error_for_an_active_admin(): void
    {
        $admin = $this->fixture['user'];
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->isActive());
        config()->set('king-mcp.installation_id', null);
        $this->assertFalse(app(McpAccessPolicy::class)->installationValid());
        try {
            app(McpTokenService::class)->issue($admin, 'Setup reproduction', ['site:read'], ['site.get']);
            $this->fail('Missing installation identity must be rejected before issuing a token.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('An active installation administrator is required', $exception->getMessage());
        }
        config()->set('king-mcp.installation_id', 'king-schema-isolated-test-installation');
        $this->assertTrue(app(McpAccessPolicy::class)->installationValid());
        $this->assertTrue($this->fixture['token']->exists);
    }

    public function test_editorial_presets_and_optional_markers_are_discoverable_through_the_existing_mcp_schema(): void
    {
        foreach (['page', 'template'] as $context) {
            foreach (['content_tabs' => 'interactive_split_tabs', 'pricing_cards' => 'comparison_layout'] as $type => $preset) {
                $schema = $this->tool('get_block_schema', ['type' => $type, 'context' => $context, 'target' => $context === 'page' ? 'page' : 'service_single'])
                    ->assertJsonPath('result.isError', false)->assertJsonPath('result.structuredContent.data.completeness', 'complete')
                    ->json('result.structuredContent.data');
                $fields = collect($schema['fields'])->keyBy('path');
                $this->assertContains($preset, $fields['settings.design_preset']['allowed_values']);
                $this->assertArrayHasKey('settings.section_layout.pattern', $fields->all());
                if ($type === 'pricing_cards') {
                    $this->assertSame(['positive', 'negative', 'neutral', 'none'], $fields['content.cards.*.features.*.marker']['allowed_values']);
                } else {
                    $this->assertSame('media_id', $fields['content.items.*.media_id']['reference']);
                }
            }
        }
    }

    public function test_editorial_hero_preset_preserves_existing_templates_media_actions_and_exposes_section_layout_over_mcp(): void
    {
        foreach (['page', 'template'] as $context) {
            $schema = $this->tool('get_block_schema', ['type' => 'hero', 'context' => $context, 'target' => $context === 'page' ? 'page' : 'service_single'])
                ->assertJsonPath('result.isError', false)->assertJsonPath('result.structuredContent.data.completeness', 'complete')
                ->json('result.structuredContent.data');
            $fields = collect($schema['fields'])->keyBy('path');
            $this->assertSame(['default', 'hero_1', 'hero_2', 'hero_3'], array_column($schema['templates'], 'key'));
            $this->assertContains('editorial_split_hero', $fields['settings.design_preset']['allowed_values']);
            $this->assertSame(['compact', 'standard', 'spacious'], $fields['settings.section_layout.spacing']['allowed_values']);
            $this->assertSame(['', 'default', 'white', 'muted', 'dark'], $fields['settings.section_layout.surface']['allowed_values']);
            $this->assertSame(['', 'none', 'blueprint', 'fading_blueprint', 'dots'], $fields['settings.section_layout.pattern']['allowed_values']);
            $this->assertSame(['narrow', 'standard', 'wide'], $fields['settings.section_layout.width']['allowed_values']);
            $this->assertSame(['url_path' => 'content.media.url', 'id_path' => 'content.media.source_id'], $fields['content.media.url']['media_binding']);
            $this->assertNotEmpty($fields['content.primary_cta.action']['children']);
            $this->assertNotEmpty($fields['content.secondary_cta.action']['children']);
        }
    }

    public function test_root_services_grid_and_conditional_shared_layout_are_discoverable_over_mcp(): void
    {
        foreach (['service_index', 'blog_index'] as $target) {
            $schema = $this->tool('get_block_schema', ['type' => 'template_content_grid', 'context' => 'template', 'target' => $target])
                ->assertJsonPath('result.isError', false)->assertJsonPath('result.structuredContent.data.completeness', 'complete')
                ->json('result.structuredContent.data');
            $fields = collect($schema['fields'])->keyBy('path');
            if ($target === 'service_index') {
                $this->assertSame(['grouped', 'root_grid'], $fields['service_layout']['allowed_values']);
                $this->assertSame(['compact', 'standard', 'spacious'], $fields['settings.section_layout.spacing']['allowed_values']);
                $this->assertTrue($fields['settings.section_layout.surface']['conditional']);
            } else {
                $this->assertArrayNotHasKey('service_layout', $fields->all());
                $this->assertArrayNotHasKey('settings.section_layout.surface', $fields->all());
            }
        }
    }

    private function schema(string $key, ?string $context = null, ?string $target = null): array
    {
        $catalog = app(BlockCapabilityCatalog::class);
        $metadata = $catalog->all()[$key];

        return $catalog->schema($key, $context ?? $metadata['supported_contexts'][0], $target ?? $metadata['supported_targets'][0] ?? 'page');
    }

    private function tool(string $tool, array $arguments = [])
    {
        return $this->withHeaders(['Authorization' => 'Bearer '.$this->fixture['secret'], 'Accept' => 'application/json, text/event-stream'])
            ->postJson('/mcp/page-builder', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $tool, 'arguments' => $arguments === [] ? (object) [] : $arguments]]);
    }

    public function test_every_registered_and_inline_block_has_resolved_editor_paths_and_deterministic_schema_without_writes(): void
    {
        $catalog = app(BlockCapabilityCatalog::class);
        $registry = app(BlockRegistry::class);
        $source = app(SourceSchemaReader::class);
        $expected = array_unique([...$registry->keys(), ...array_keys($source->inline(app_path('Filament/Resources/PageResource.php'))), ...array_keys($source->inline(app_path('Filament/Resources/TemplateResource.php')))]);
        $this->assertEqualsCanonicalizing($expected, array_keys($catalog->all()));
        $before = McpFixture::snapshot();
        foreach ($expected as $key) {
            $schema = $this->schema($key);
            $this->assertSame('complete', $schema['completeness'], $key);
            $this->assertNotEmpty($schema['purpose'], $key);
            $this->assertNotEmpty($schema['supported_contexts'], $key);
            foreach ($schema['fields'] as $field) {
                $this->assertTrue($field['path_resolved'], $key);
                $this->assertStringNotContainsString('{$', $field['path'], $key);
                $this->assertArrayHasKey('rules', $field);
                $this->assertArrayHasKey('default', $field);
            }
            foreach ($schema['expressions'] as $expression) {
                $this->assertSame('resolved', $expression['status'], $key);
            }
            $this->assertSame($schema, $this->schema($key), $key);
            $this->assertLessThan(config('king-mcp.max_output_bytes'), strlen(json_encode($schema)), $key);
        }
        $this->assertSame($before, McpFixture::snapshot());
    }

    public function test_examples_pass_actual_editor_validation_and_existing_normalizers_in_all_contexts(): void
    {
        $errors = [];
        $before = McpFixture::snapshot();
        $registry = app(BlockRegistry::class);
        foreach (app(BlockCapabilityCatalog::class)->all() as $key => $meta) {
            foreach ($meta['supported_contexts'] as $context) {
                $schema = $this->schema($key, $context);
                $data = $schema['example']['editor_input'];
                if ($registry->has($key)) {
                    $definition = $registry->find($key);
                    $components = $definition->filamentSchema($context);
                } elseif ($context === 'page') {
                    $components = app(EditorBlockSchemaReader::class)->pageBlocks()[$key]->getChildComponents();
                } else {
                    $blocks = (new \ReflectionMethod(TemplateResource::class, 'blockDefinitions'))->invoke(null, $meta['supported_targets'][0] ?? 'page', [['type' => $key]]);
                    $components = collect($blocks)->first(fn ($b) => $b->getName() === $key)->getChildComponents();
                }
                $form = Form::make(new EditorSchemaHost)->statePath('data')->schema($components);
                try {
                    $form->fill($data);
                    $form->getState();
                    if ($registry->has($key) && $registry->find($key) instanceof BlockNormalizer) {
                        $normalizer = $registry->find($key);
                        $payload = $schema['example']['payload']['data'];
                        $this->assertSame($payload, $normalizer->normalize($payload), $key);
                    }
                } catch (ValidationException $e) {
                    $errors[$key.':'.$context] = $e->errors();
                }
                $this->assertSame($key, $schema['example']['payload']['type']);
            }
        }
        $this->assertSame([], $errors, json_encode($errors, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $this->assertSame($before, McpFixture::snapshot());
    }

    public function test_nested_helpers_variants_conditions_and_context_specific_required_fields_match_the_editor(): void
    {
        $hero = $this->schema('hero');
        $this->assertContains('settings.media.desktop.width.value', array_column($hero['fields'], 'path'));
        $this->assertContains('content.stats.*.label', array_column($hero['fields'], 'path'));
        $this->assertNotEmpty(collect($hero['fields'])->firstWhere('path', 'content.primary_cta.action')['children']);
        $this->assertSame(['url_path' => 'content.media.poster_url', 'id_path' => 'content.media.poster_source_id'], collect($hero['fields'])->firstWhere('path', 'content.media.poster_url')['media_binding']);
        $this->assertSame(['default', 'hero_1', 'hero_2', 'hero_3'], array_column($hero['templates'], 'key'));
        $pricing = $this->schema('pricing_cards');
        $amount = collect($pricing['fields'])->firstWhere('path', 'content.cards.*.amount');
        $this->assertSame(0, $amount['limits']['min']);
        $this->assertFalse($amount['normalizer_default_available']);
        $this->assertTrue($amount['conditional']);
        $this->assertTrue($amount['dehydrated_when_hidden']);
        $this->assertSame(['amount', 'inquiry', 'hidden'], collect($pricing['fields'])->firstWhere('path', 'content.cards.*.price_display_mode')['allowed_values']);
        $grid = $this->schema('feature_grid');
        $this->assertSame(['default', 'icon_list', 'horizontal_cards', 'bento_grid'], collect($grid['fields'])->firstWhere('path', 'settings.variant')['allowed_values']);
        $this->assertContains('editorial_grid', collect($grid['fields'])->firstWhere('path', 'settings.design_preset')['allowed_values']);
        $this->assertContains('connected_grid', collect($grid['fields'])->firstWhere('path', 'settings.design_preset')['allowed_values']);
        $this->assertSame([2, 3, 4], collect($grid['fields'])->firstWhere('path', 'settings.connected_grid_columns')['allowed_values']);
        $this->assertTrue(collect($this->schema('cta', 'page')['fields'])->firstWhere('path', 'content.title')['required']);
        $this->assertFalse(collect($this->schema('cta', 'template')['fields'])->firstWhere('path', 'content.title')['required']);
        $header = $this->schema('product_header');
        $cta = collect($header['fields'])->firstWhere('path', 'settings.show_cta');
        $this->assertTrue($cta['default']);
        $this->assertFalse($cta['normalizer_default']);
    }

    public function test_feature_grid_heading_and_icon_settings_are_readable_through_mcp_in_both_editors(): void
    {
        foreach (['page' => 'page', 'template' => 'service_index'] as $context => $target) {
            $schema = $this->tool('get_block_schema', ['type' => 'feature_grid', 'context' => $context, 'target' => $target])
                ->assertJsonPath('result.isError', false)->assertJsonPath('result.structuredContent.data.completeness', 'complete')
                ->json('result.structuredContent.data');
            $fields = collect($schema['fields'])->keyBy('path');
            $this->assertSame(['right', 'center', 'left'], $fields['settings.heading_alignment']['allowed_values']);
            $this->assertNull($fields['settings.heading_alignment']['normalizer_default']);
            $this->assertSame(['stacked', 'row'], $fields['settings.icon_number_layout']['allowed_values']);
            $this->assertSame('stacked', $fields['settings.icon_number_layout']['default']);
            $this->assertTrue($fields['settings.icon_number_layout']['conditional']);
            $this->assertTrue($fields['settings.icon_number_layout']['dehydrated_when_hidden']);
            $this->assertSame(1, $fields['settings.icon_size']['limits']['min']);
            $this->assertSame(240, $fields['settings.icon_size']['limits']['max']);
            $this->assertNull($fields['settings.icon_size']['normalizer_default']);
            foreach (['heading_alignment', 'icon_number_layout', 'icon_size'] as $key) {
                $this->assertTrue($fields['settings.'.$key]['persisted']);
                $this->assertFalse($fields['settings.'.$key]['hidden']);
            }
        }
    }

    public function test_footer_finite_structural_branches_and_reference_contracts_are_exposed_without_running_editor_actions(): void
    {
        $footer = $this->schema('site_footer');
        $paths = array_column($footer['fields'], 'path');
        $this->assertContains('content.menu_columns.*.menu_id', $paths);
        $this->assertContains('content.composition.main.columns.*.elements.*.content.logo_media_id', $paths);
        $this->assertContains('content.composition.bottom.elements.*.content.show_year', $paths);
        $this->assertNotContains('mode', $paths); // conversion modal is an editor action, not block state.
        $this->assertNotContains('content.composition.main.columns.*.elements.*.content.form_id', $paths);
        $action = $footer['reference_contracts']['action'];
        $destination = ActionDestination::fromArray($action['example']);
        $this->assertTrue(app(ActionDestinationValidator::class)->validate($destination)->isValid());
        $text = $this->schema('text_image');
        $this->assertSame('media_id', collect($text['fields'])->firstWhere('path', 'content.media_id')['reference']);
        $this->assertSame(['search_media', 'get_media'], $text['reference_contracts']['media']['discovery']);
        $this->assertSame(48, $footer['aggregate_validation']['constants']['MAX_ELEMENTS']);
        $this->assertSame(['form'], $footer['preserve_only']['element_types']);
        $this->assertSame('integer', collect($footer['fields'])->firstWhere('path', 'schema_version')['field_type']);
    }

    public function test_every_registered_template_and_exposed_variant_accepts_the_example_through_the_real_editor(): void
    {
        $errors = [];
        $registry = app(BlockRegistry::class);
        foreach ($registry->keys() as $key) {
            $schema = $this->schema($key);
            $definition = $registry->find($key);
            $choices = ['template' => array_keys($definition->templates())];
            foreach ($schema['variants'] as $variant) {
                $choices[$variant['path']] = $variant['allowed_values'];
            }
            foreach ($choices as $path => $values) {
                foreach ($values as $value) {
                    $data = $schema['example']['editor_input'];
                    data_set($data, $path, $value);
                    $form = Form::make(new EditorSchemaHost)->statePath('data')->schema($definition->filamentSchema($schema['schema_context']));
                    try {
                        $form->fill($data);
                        $form->getState();
                        if ($definition instanceof BlockNormalizer) {
                            $normalized = $definition->normalize($data);
                            $default = collect($schema['fields'])->firstWhere('path', $path)['default'];
                            $this->assertSame($value, data_get($normalized, $path, $default), $key.':'.$path);
                        }
                    } catch (ValidationException $e) {
                        $errors[$key.':'.$path.':'.$value] = $e->errors();
                    }
                }
            }
        }
        $this->assertSame([], $errors, json_encode($errors, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function test_existing_read_tools_keep_summary_small_and_expand_only_one_requested_schema_without_page_mutation(): void
    {
        $before = McpFixture::snapshot();
        $items = $this->tool('list_block_types')->assertOk()->assertJsonPath('result.isError', false)->json('result.structuredContent.data.items');
        $this->assertCount(count(app(BlockCapabilityCatalog::class)->all()), $items);
        foreach ($items as $item) {
            $this->assertArrayNotHasKey('fields', $item);
            $this->assertArrayNotHasKey('expressions', $item);
        }
        $this->tool('get_block_schema', ['type' => 'pricing_cards'])->assertOk()->assertJsonPath('result.structuredContent.data.completeness', 'complete')->assertJsonPath('result.structuredContent.data.version', 2);
        $this->tool('get_block_capabilities', ['type' => 'text_image'])->assertJsonPath('result.isError', false);
        $this->tool('list_block_templates', ['type' => 'pricing_cards'])->assertJsonCount(2, 'result.structuredContent.data.items');
        $this->tool('get_block_schema', ['type' => 'service_process'])->assertJsonPath('result.structuredContent.data.eligible', false);
        $this->tool('get_block_schema', ['type' => 'pricing_cards', 'version' => 99])->assertJsonPath('result.isError', true);
        $this->tool('get_block_schema', ['type' => 'missing'])->assertJsonPath('result.isError', true);
        $this->assertSame($before, McpFixture::snapshot());
    }
}
