<?php

namespace Tests\Feature;

use App\CMS\Blocks\FeatureGrid\FeatureGridRuntime;
use App\Contracts\VideoProviderAdapter;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Media\BlockMediaReferences;
use App\Models\Form;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\Template;
use App\Models\User;
use App\Models\Video;
use App\Services\SettingsService;
use App\Services\Video\AparatVideoProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FeatureGridPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_editors_keep_cards_media_and_dynamic_configuration_across_every_variant(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Storage::fake('public');
        $media = Media::query()->create(['model_type' => User::class, 'model_id' => auth()->id(), 'collection_name' => 'media_library', 'name' => 'Library',
            'file_name' => 'editor.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 100, 'manipulations' => [],
            'custom_properties' => [], 'generated_conversions' => [], 'responsive_images' => []]);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), 'image');
        $project = Project::factory()->published()->create();
        $data = ['section_title' => 'Section', 'items' => [['title' => 'Card', 'icon' => 'icon-ruler', 'image' => '/legacy.png',
            'card_background' => 'dark', 'button_label' => 'Open', 'button_url' => '/details'],
            ['title' => 'Library card', 'media_id' => $media->id, 'image' => $media->getUrl()]],
            'dynamic_source' => 'projects', 'dynamic_button_overrides' => [['record_id' => $project->id, 'button_label' => 'Specific']],
            'dynamic_rows' => 2, 'dynamic_columns' => 2, 'video_limit' => 9, 'video_sort' => 'oldest', 'show_numbers' => true,
        ];
        $blocks = [['type' => 'feature_grid', 'data' => $data]];
        $page = Page::factory()->create(['blocks' => $blocks]);
        $template = Template::query()->create(['title' => 'Grid', 'slug' => 'presentation-grid', 'type' => 'service_single', 'status' => 'draft', 'blocks' => $blocks]);
        foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$class, $record]) {
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            $this->assertSame($blocks, $record->fresh()->blocks);
            $canonical = null;
            foreach (['bento_grid', 'horizontal_cards', 'default', 'icon_list'] as $variant) {
                $key = array_key_first($editor->get('data.blocks'));
                $path = "data.blocks.{$key}.data";
                $editor->set("{$path}.settings.variant", $variant);
                $itemKey = array_key_first($editor->get("{$path}.content.items"));
                $backgroundField = collect($editor->instance()->form->getFlatComponents(withHidden: true))->first(fn ($field) => $field->getStatePath() === "{$path}.content.items.{$itemKey}.card_background");
                $this->assertNotNull($backgroundField);
                $this->assertSame($variant !== 'bento_grid', $backgroundField->isHidden());
                $editor->call('save')->assertHasNoFormErrors();
                $saved = $record->fresh()->blocks[0]['data'];
                $this->assertSame($variant, $saved['settings']['variant']);
                $this->assertTrue($saved['settings']['show_numbers']);
                $this->assertSame('dark', $saved['content']['items'][0]['card_background']);
                $this->assertSame('/legacy.png', $saved['content']['items'][0]['image']);
                $this->assertSame($media->id, $saved['content']['items'][1]['media_id']);
                $this->assertSame('projects', $saved['content']['dynamic_source']);
                $this->assertSame('Specific', $saved['content']['dynamic_button_overrides'][0]['button_label']);
                $this->assertSame(9, $saved['settings']['video_limit']);
                $this->assertSame('oldest', $saved['content']['video_sort']);
                if ($canonical !== null) {
                    $this->assertSame($canonical['content'], $saved['content']);
                    $this->assertSame($canonical['block_id'], $saved['block_id']);
                }
                $canonical = $saved;
                $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            }
            $key = array_key_first($editor->get('data.blocks'));
            $itemKeys = array_keys($editor->get("data.blocks.{$key}.data.content.items"));
            $editor->callFormComponentAction("blocks.{$key}.data.content.items", 'reorder', arguments: ['items' => array_reverse($itemKeys)])
                ->call('save')->assertHasNoFormErrors();
            $canonical['content']['items'] = array_reverse($canonical['content']['items']);
            $editor->set("data.blocks.{$key}.data.content.items_mode", 'dynamic')->set("data.blocks.{$key}.data.settings.variant", 'bento_grid')
                ->call('save')->assertHasNoFormErrors();
            $saved = $record->fresh()->blocks[0]['data'];
            $this->assertSame('dynamic', $saved['content']['items_mode']);
            $this->assertSame($canonical['content']['items'], $saved['content']['items']);
        }
    }

    public function test_library_references_alt_and_form_actions_survive_the_new_presentations(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $media = Media::query()->create(['model_type' => User::class, 'model_id' => $user->id, 'collection_name' => 'media_library', 'name' => 'Guide',
            'file_name' => 'guide.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 100, 'manipulations' => [],
            'custom_properties' => ['alt_text' => 'Shared guide alt'], 'generated_conversions' => [], 'responsive_images' => []]);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), 'image');
        $form = Form::query()->create(['name' => 'Contact', 'slug' => 'grid-contact', 'status' => 'published', 'display_mode' => 'modal']);
        $draft = Page::factory()->draft()->create();
        foreach (['horizontal_cards', 'bento_grid'] as $variant) {
            $data = ['block_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'settings' => ['variant' => $variant, 'show_numbers' => true], 'content' => ['items' => [
                ['title' => 'Library', 'image' => $media->getUrl(), 'media_id' => $media->id, 'card_background' => 'dark', 'button_label' => 'Contact', 'action' => ['type' => 'form', 'reference_id' => $form->id, 'display' => 'modal']],
                ['title' => 'Missing media', 'media_id' => 99999, 'image' => '/stale.png', 'button_label' => 'Unsafe', 'action' => ['type' => 'custom_url', 'value' => 'javascript:alert(1)']],
                ['title' => 'Draft target', 'button_label' => 'Unavailable', 'action' => ['type' => 'page', 'reference_id' => $draft->id]],
                ['title' => 'No optional content'],
            ]]];
            $html = $this->renderBlock($data);
            foreach (['alt="Shared guide alt"', 'Library', 'Missing media', 'Draft target', 'No optional content', 'data-form-action-modal-url'] as $expected) {
                $this->assertStringContainsString($expected, $html);
            }
            foreach (['/stale.png', '>Unsafe</', '>Unavailable</'] as $excluded) {
                $this->assertStringNotContainsString($excluded, $html);
            }
            $this->assertSame($variant === 'horizontal_cards' ? 4 : 0, substr_count($html, 'class="feature-grid-card__number"'));
            $data['settings']['show_numbers'] = false;
            $this->assertStringNotContainsString('class="feature-grid-card__number"', $this->renderBlock($data));
            $refs = app(BlockMediaReferences::class);
            $blocks = [['type' => 'feature_grid', 'data' => $data]];
            $this->assertSame([$media->id, 99999], $refs->referenceIds($blocks));
            $found = $refs->inspect($blocks, $media);
            $this->assertTrue($found[0]['supported']);
            $this->assertSame('0.data.content.items.0.image', $found[0]['paired_path']);
        }
        foreach (['default', 'icon_list'] as $variant) {
            $data['settings']['variant'] = $variant;
            $this->assertStringContainsString('alt="Shared guide alt"', $this->renderBlock($data));
        }
    }

    public function test_posts_projects_and_videos_support_both_variants_without_changing_query_limits_or_video_contract(): void
    {
        Post::factory()->count(3)->published()->create();
        Project::factory()->count(3)->published()->create();
        $real = new AparatVideoProvider;
        $this->mock(VideoProviderAdapter::class, function ($mock) use ($real): void {
            $mock->shouldReceive('parseUrl')->andReturnUsing($real->parseUrl(...));
            $mock->shouldReceive('trustedThumbnailUrl')->andReturnUsing($real->trustedThumbnailUrl(...));
            $mock->shouldReceive('embedUrl')->andReturnUsing($real->embedUrl(...));
            $mock->shouldReceive('fetchMetadata')->andReturn([]);
        });
        Http::fake();
        app(SettingsService::class)->set('video_library_enabled', true);
        foreach (range(1, 3) as $index) {
            Video::create(['title' => 'Video '.$index, 'slug' => 'grid-video-'.$index, 'source_url' => 'https://aparat.com/v/grid'.$index, 'status' => 'published', 'duration_seconds' => 65]);
        }
        foreach (['posts', 'projects', 'videos'] as $source) {
            $base = ['content' => ['items_mode' => 'dynamic', 'dynamic_source' => $source], 'settings' => ['dynamic_rows' => 1, 'dynamic_columns' => 2, 'video_limit' => 2]];
            $baseline = app(FeatureGridRuntime::class)->prepare($base);
            foreach (['horizontal_cards', 'bento_grid'] as $variant) {
                $base['settings']['variant'] = $variant;
                $grid = app(FeatureGridRuntime::class)->prepare($base);
                $this->assertCount(2, $grid['items']);
                $this->assertSame($baseline['items'], $grid['items']);
                $html = $this->renderBlock($base);
                $this->assertSame(2, substr_count($html, '<article'));
                if ($source === 'videos') {
                    $this->assertSame(2, substr_count($html, 'data-feature-video-play'));
                    $this->assertStringNotContainsString('<iframe', $html);
                    $static = ['content' => ['items' => [['media_type' => 'video', 'video_id' => Video::query()->first()->id, 'video_text_mode' => 'custom', 'title' => 'Custom video']]], 'settings' => ['variant' => $variant]];
                    $this->assertStringContainsString('Custom video', $this->renderBlock($static));
                }
            }
        }
        Http::assertNothingSent();
    }

    public function test_old_card_markup_remains_equal_and_new_counts_need_no_optional_media(): void
    {
        foreach (['default', 'icon_list'] as $variant) {
            $data = ['items' => [['title' => 'Existing', 'description' => '<p>Copy</p>', 'icon' => 'heroicon-o-home', 'button_label' => 'Open', 'button_url' => '/details']], 'variant' => $variant];
            $grid = app(FeatureGridRuntime::class)->prepare($data);
            $old = Blade::render(file_get_contents(base_path('tests/Fixtures/feature-grid-v1-cards.blade.php')), compact('grid'));
            $new = view('partials.blocks.feature-grid.cards', compact('grid'))->render();
            $compact = fn ($value) => preg_replace('/>\s+</u', '><', trim($value));
            $this->assertSame($compact($old), $compact($new));
        }
        foreach (['horizontal_cards', 'bento_grid'] as $variant) {
            foreach ([1, 2, 3, 4, 5, 7] as $count) {
                $html = $this->renderBlock(['settings' => ['variant' => $variant], 'content' => ['items' => array_fill(0, $count, ['title' => 'Only text'])]]);
                $this->assertSame($count, substr_count($html, '<article'));
                $this->assertStringNotContainsString('class="feature-grid-card__media"', $html);
            }
        }
    }

    public function test_both_editors_save_and_clear_the_optional_heading_and_icon_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $blocks = [['type' => 'feature_grid', 'data' => ['section_title' => 'Existing section',
            'alignment' => 'left', 'variant' => 'horizontal_cards', 'show_numbers' => true,
            'items' => [['title' => 'Card', 'icon' => 'icon-clock', 'icon_size' => 18]]]]];
        $page = Page::factory()->create(['blocks' => $blocks]);
        $template = Template::create(['title' => 'Settings', 'slug' => 'grid-optional-settings', 'type' => 'service_index', 'status' => 'draft', 'blocks' => $blocks]);
        foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$class, $record]) {
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            $editor->call('save')->assertHasNoFormErrors();
            $baseline = $record->fresh()->blocks[0]['data'];
            $this->assertSame('left', $baseline['settings']['alignment']);
            $this->assertNull($baseline['settings']['heading_alignment']);
            $this->assertNull($baseline['settings']['icon_size']);
            $this->assertSame('stacked', $baseline['settings']['icon_number_layout']);
            $key = array_key_first($editor->get('data.blocks'));
            foreach (['right', 'center', 'left'] as $alignment) {
                $editor->set("data.blocks.{$key}.data.settings.heading_alignment", $alignment)
                    ->set("data.blocks.{$key}.data.settings.icon_size", 40)
                    ->set("data.blocks.{$key}.data.settings.icon_number_layout", 'row')
                    ->call('save')->assertHasNoFormErrors();
                $saved = $record->fresh()->blocks[0]['data'];
                $this->assertSame($baseline['content'], $saved['content']);
                $this->assertSame($baseline['block_id'], $saved['block_id']);
                $this->assertSame($alignment, $saved['settings']['heading_alignment']);
                $this->assertSame(40, $saved['settings']['icon_size']);
                $this->assertSame('row', $saved['settings']['icon_number_layout']);
            }
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            $key = array_key_first($editor->get('data.blocks'));
            $editor->assertSet("data.blocks.{$key}.data.settings.icon_number_layout", 'row')
                ->assertSet("data.blocks.{$key}.data.settings.icon_size", 40)
                ->set("data.blocks.{$key}.data.settings.heading_alignment", null)
                ->set("data.blocks.{$key}.data.settings.icon_size", null)
                ->set("data.blocks.{$key}.data.settings.icon_number_layout", 'stacked')
                ->call('save')->assertHasNoFormErrors();
            $this->assertSame($baseline, $record->fresh()->blocks[0]['data']);
        }
    }

    public function test_icon_number_row_is_opt_in_and_does_not_rearrange_image_cards(): void
    {
        $data = ['settings' => ['variant' => 'horizontal_cards', 'show_numbers' => true],
            'content' => ['section_title' => 'Heading', 'items' => [
                ['title' => 'Icon', 'icon' => 'icon-clock', 'icon_size' => 18],
                ['title' => 'Image', 'image' => '/image.png', 'icon' => 'icon-clock'],
                ['title' => 'No media'],
            ]]];
        $baseline = $this->renderBlock($data);
        $this->assertStringNotContainsString('data-feature-heading-alignment', $baseline);
        $this->assertStringNotContainsString('data-feature-icon-size', $baseline);
        $this->assertStringNotContainsString('feature-grid-card--icon-number-row', $baseline);
        $data['settings'] += ['heading_alignment' => 'right', 'icon_size' => 40, 'icon_number_layout' => 'row'];
        $html = $this->renderBlock($data);
        $this->assertSame(1, substr_count($html, 'feature-grid-card--icon-number-row'));
        $this->assertSame(3, substr_count($html, 'class="feature-grid-card__number"'));
        $this->assertStringContainsString('data-feature-heading-alignment="right"', $html);
        $this->assertStringContainsString('--feature-grid-icon-size: 40px', $html);
        $this->assertStringContainsString('font-size: 40px', $html);
        $this->assertLessThan(strpos($html, 'feature-grid-card__number'), strpos($html, 'icon-clock'));
        $data['settings']['show_numbers'] = false;
        $this->assertStringNotContainsString('feature-grid-card--icon-number-row', $this->renderBlock($data));
        foreach (['default', 'icon_list', 'bento_grid'] as $variant) {
            $data['settings']['variant'] = $variant;
            $this->assertStringContainsString('font-size: 40px', $this->renderBlock($data));
        }
    }

    public function test_optional_card_appearance_round_trips_in_both_editors_and_mcp_schema(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $blocks = [['type' => 'feature_grid', 'data' => ['section_title' => 'Existing', 'variant' => 'horizontal_cards',
            'show_numbers' => true, 'items' => [['title' => 'Card', 'icon' => 'icon-clock', 'button_label' => 'Details', 'button_url' => '/details']]]]];
        $values = ['card_background_color' => '#f8fafc', 'number_size' => 56, 'number_color' => '#cbd5e1',
            'number_background_color' => 'transparent', 'cta_style' => 'text_link', 'cta_separator' => true, 'cta_position' => 'bottom'];
        $page = Page::factory()->create(['blocks' => $blocks]);
        $template = Template::create(['title' => 'Appearance', 'slug' => 'grid-appearance', 'type' => 'service_index', 'status' => 'draft', 'blocks' => $blocks]);
        foreach ([[EditPage::class, $page, 'page', null], [EditTemplate::class, $template, 'template', 'service_index']] as [$class, $record, $context, $target]) {
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()]);
            $editor->call('save')->assertHasNoFormErrors();
            $baseline = $record->fresh()->blocks[0]['data'];
            $key = array_key_first($editor->get('data.blocks'));
            foreach ($values as $name => $value) {
                $editor->set("data.blocks.{$key}.data.settings.{$name}", $value);
            }
            $editor->call('save')->assertHasNoFormErrors();
            $saved = $record->fresh()->blocks[0]['data'];
            $this->assertSame($baseline['content'], $saved['content']);
            $schema = app(\App\CMS\Capabilities\BlockCapabilityCatalog::class)->schema('feature_grid', $context, $target);
            $this->assertSame('complete', $schema['completeness']);
            $fields = collect($schema['fields'])->keyBy('path');
            foreach ($values as $name => $value) {
                $this->assertSame($value, $saved['settings'][$name]);
                $this->assertTrue($fields->has('settings.'.$name), $name);
            }
            $html = $this->renderBlock($saved);
            $this->assertStringContainsString('feature-grid-card__link', $html);
            $this->assertStringContainsString('feature-grid-card__cta--separator', $html);
            $this->assertStringContainsString('href="/details"', $html);
            $this->assertStringNotContainsString('class="button block-card__button"', $html);
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()]);
            $key = array_key_first($editor->get('data.blocks'));
            foreach ($values as $name => $value) {
                $editor->assertSet("data.blocks.{$key}.data.settings.{$name}", $value)
                    ->set("data.blocks.{$key}.data.settings.{$name}", $name === 'cta_separator' ? false : null);
            }
            $editor->call('save')->assertHasNoFormErrors();
            $this->assertSame($baseline, $record->fresh()->blocks[0]['data']);
        }
        $normalizer = app(\App\CMS\Blocks\FeatureGrid\FeatureGridDataNormalizer::class);
        $invalid = $normalizer->normalize(['settings' => ['card_background_color' => '#fff; display:none', 'number_color' => 'url(x)',
            'number_background_color' => [], 'number_size' => '50px', 'cta_style' => 'html', 'cta_position' => 'fixed']]);
        foreach (['card_background_color', 'number_color', 'number_background_color', 'number_size', 'cta_style', 'cta_position'] as $name) {
            $this->assertNull($invalid['settings'][$name]);
        }
        $this->assertSame($invalid, $normalizer->normalize($invalid));
    }

    private function renderBlock(array $data): string
    {
        return view('partials.blocks.feature_grid', ['data' => $data])->render();
    }
}
