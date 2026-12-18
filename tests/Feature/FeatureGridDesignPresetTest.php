<?php

namespace Tests\Feature;

use App\CMS\Blocks\FeatureGrid\FeatureGridDataNormalizer;
use App\CMS\Blocks\FeatureGrid\FeatureGridDesignPresets;
use App\CMS\Blocks\FeatureGrid\FeatureGridRuntime;
use App\Contracts\VideoProviderAdapter;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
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
use Filament\Forms\Components\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FeatureGridDesignPresetTest extends TestCase
{
    use RefreshDatabase;

    public function test_optional_preset_contract_is_idempotent_and_does_not_convert_legacy_data(): void
    {
        $normalizer = app(FeatureGridDataNormalizer::class);
        $legacy = $normalizer->normalize($this->data());
        $this->assertArrayNotHasKey('design_preset', $legacy['settings']);
        foreach (array_keys(FeatureGridDesignPresets::all()) as $id) {
            $input = $this->data();
            $input['settings']['design_preset'] = $id;
            $saved = $normalizer->normalize($input);
            $this->assertSame($id, $saved['settings']['design_preset']);
            $this->assertSame($saved, $normalizer->normalize($saved));
            $this->assertSame($legacy['content'], $saved['content']);
            unset($saved['settings']['design_preset']);
            $this->assertSame($legacy, $saved);
        }
        foreach (['', null, [], 'unknown_preset'] as $invalid) {
            $data = $this->data();
            $data['settings']['design_preset'] = $invalid;
            $this->assertSame($legacy, $normalizer->normalize($data));
        }
    }

    public function test_all_presets_replace_stale_design_and_preserve_seo_and_functional_settings(): void
    {
        $runtime = app(FeatureGridRuntime::class);
        foreach (FeatureGridDesignPresets::all() as $id => $preset) {
            $data = $this->data();
            $data['settings'] += [
                'design_preset' => $id, 'heading_tag' => 'h1', 'eyebrow' => 'Content label',
                'columns_desktop' => 6, 'card_padding' => 96, 'gap' => 96,
                'icon_size' => 200, 'show_numbers' => true, 'section_background' => 'dark',
                'card_background_color' => '#ff0000', 'cta_separator' => true,
                'dynamic_rows' => 2, 'dynamic_columns' => 2, 'dynamic_grid_width' => 1200,
                'dynamic_item_width' => 250, 'video_limit' => 9,
            ];
            $before = app(FeatureGridDataNormalizer::class)->normalize($data);
            $grid = $runtime->prepare($data);
            foreach ($preset['settings'] as $key => $value) {
                $this->assertSame($value, $grid['settings'][$key], $id.'.'.$key);
            }
            foreach (['heading_tag', 'eyebrow', 'dynamic_rows', 'dynamic_columns', 'dynamic_grid_width', 'dynamic_item_width', 'video_limit'] as $key) {
                $this->assertSame($before['settings'][$key], $grid['settings'][$key]);
            }
            $this->assertSame($before['content'], $grid['content']);
            $this->assertSame('default', $grid['items'][0]['card_background']);
            $this->assertSame('dark', $grid['content']['items'][0]['card_background']);
            $preview = $runtime->prepare($data, preview: true);
            $this->assertSame($grid['settings'], $preview['settings']);
            $this->assertSame($grid['grid_style'], $preview['grid_style']);
            foreach ([false, true] as $isPreview) {
                $html = view('partials.blocks.feature_grid', compact('data', 'isPreview'))->render();
                $this->assertStringContainsString('data-feature-design-preset="'.$id.'"', $html);
                $this->assertStringContainsString('<h1', $html);
                $this->assertStringContainsString('Preserved item', $html);
                $this->assertStringContainsString('href="/details"', $html);
                $this->assertSame(in_array($id, ['process_cards', 'editorial_grid'], true) ? 1 : 0, substr_count($html, 'class="feature-grid-card__number"'));
                $this->assertSame($id === 'modern_icon_list', str_contains($html, 'block-feature-grid--modern-icon-list'));
            }
            $this->assertFileExists(public_path($preset['preview']));
        }
    }

    public function test_both_editors_save_reload_switch_all_presets_and_restore_manual_design_without_content_loss(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $data = $this->data();
        $data['settings'] += ['gap' => 35, 'card_padding' => 17, 'heading_tag' => 'h1', 'eyebrow' => 'Keep me'];
        $blocks = [['type' => 'feature_grid', 'data' => $data]];
        $page = Page::factory()->create(['blocks' => $blocks]);
        $template = Template::create(['title' => 'Preset template', 'slug' => 'preset-template', 'type' => 'page', 'status' => 'draft', 'blocks' => $blocks]);
        foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$editorClass, $record]) {
            $editor = Livewire::test($editorClass, ['record' => $record->getRouteKey()])->assertOk();
            $this->assertSame($blocks, $record->fresh()->blocks, 'Opening does not write or convert');
            $editor->call('save')->assertHasNoFormErrors();
            $baseline = $record->fresh()->blocks[0]['data'];
            $this->assertArrayNotHasKey('design_preset', $baseline['settings']);
            foreach (array_keys(FeatureGridDesignPresets::all()) as $id) {
                $key = array_key_first($editor->get('data.blocks'));
                $path = "data.blocks.{$key}.data";
                $editor->set("{$path}.settings.design_preset", $id)->assertSee('data-feature-grid-preset-picker', false);
                foreach (FeatureGridDesignPresets::all() as $preset) {
                    $editor->assertSee($preset['name_fa'])->assertSee($preset['preview'], false);
                }
                $fields = collect($editor->instance()->form->getFlatComponents(withHidden: true));
                foreach (['settings.variant', 'settings.card_background_color', 'settings.show_numbers'] as $name) {
                    $field = $fields->first(fn ($field) => $field->getStatePath() === "{$path}.{$name}");
                    $this->assertTrue($field->isHidden(), $name);
                    $this->assertTrue($field->isDehydratedWhenHidden());
                }
                $heading = $fields->first(fn ($field) => $field->getStatePath() === "{$path}.settings.heading_tag");
                $this->assertFalse($heading->isHidden(), 'SEO remains editable');
                $layout = $fields->first(fn ($field) => $field instanceof Section && $field->getHeading() === 'چیدمان واکنش‌گرا');
                $this->assertTrue($layout->isHidden());
                $itemSize = $fields->first(fn ($field) => str_starts_with($field->getStatePath(), "{$path}.content.items.") && str_ends_with($field->getStatePath(), '.icon_size'));
                $this->assertTrue($itemSize->isHidden());
                $editor->call('save')->assertHasNoFormErrors();
                $saved = $record->fresh()->blocks[0]['data'];
                $this->assertSame($id, $saved['settings']['design_preset']);
                $this->assertSame($baseline['content'], $saved['content']);
                $this->assertSame($baseline['block_id'], $saved['block_id']);
                unset($saved['settings']['design_preset']);
                $this->assertSame($baseline, $saved, 'Manual settings survive hidden fields');
                $editor = Livewire::test($editorClass, ['record' => $record->getRouteKey()])->assertOk();
                $key = array_key_first($editor->get('data.blocks'));
                $editor->assertSet("data.blocks.{$key}.data.settings.design_preset", $id);
            }
            $key = array_key_first($editor->get('data.blocks'));
            $editor->set("data.blocks.{$key}.data.settings.design_preset", '')->call('save')->assertHasNoFormErrors();
            $this->assertSame($baseline, $record->fresh()->blocks[0]['data']);
        }
    }

    public function test_unknown_editor_selection_is_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $page = Page::factory()->create(['blocks' => [['type' => 'feature_grid', 'data' => $this->data()]]]);
        $editor = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $key = array_key_first($editor->get('data.blocks'));
        $path = "data.blocks.{$key}.data.settings.design_preset";
        $editor->set($path, 'not-installed')->call('save')->assertHasFormErrors([substr($path, 5)]);
        $this->assertArrayNotHasKey('design_preset', $page->fresh()->blocks[0]['data']['settings']);
    }

    public function test_legacy_markup_and_product_icon_list_do_not_opt_into_presets(): void
    {
        foreach (['default', 'icon_list'] as $variant) {
            $data = $this->data();
            $data['settings']['variant'] = $variant;
            $grid = app(FeatureGridRuntime::class)->prepare($data, ['isProductStandard' => true]);
            $old = Blade::render(file_get_contents(base_path('tests/Fixtures/feature-grid-v1-cards.blade.php')), compact('grid'));
            $new = view('partials.blocks.feature-grid.cards', compact('grid'))->render();
            $compact = fn ($value) => preg_replace('/>\s+</u', '><', trim($value));
            $this->assertSame($compact($old), $compact($new));
            $this->assertNull($grid['design_preset']);
            $html = view('partials.blocks.feature_grid', ['data' => $data, 'context' => ['isProductStandard' => true]])->render();
            $this->assertStringNotContainsString('data-feature-design-preset', $html);
            $this->assertStringNotContainsString('block-feature-grid--modern-icon-list', $html);
        }
    }

    public function test_presets_keep_dynamic_sources_limits_and_static_video_image_and_form_actions(): void
    {
        Storage::fake('public');
        Http::fake();
        $real = new AparatVideoProvider;
        $this->mock(VideoProviderAdapter::class, function ($mock) use ($real): void {
            foreach (['parseUrl', 'trustedThumbnailUrl', 'embedUrl'] as $method) {
                $mock->shouldReceive($method)->andReturnUsing($real->{$method}(...));
            }
            $mock->shouldReceive('fetchMetadata')->andReturn([]);
        });
        app(SettingsService::class)->set('video_library_enabled', true);
        $video = Video::create(['title' => 'Shared video', 'slug' => 'preset-shared-video', 'source_url' => 'https://aparat.com/v/grid1', 'status' => 'published']);
        $form = Form::create(['name' => 'Shared form', 'slug' => 'preset-shared-form', 'status' => 'published', 'display_mode' => 'modal']);
        $user = User::factory()->create();
        $media = Media::create(['model_type' => User::class, 'model_id' => $user->id, 'collection_name' => 'media_library', 'name' => 'Shared image', 'file_name' => 'preset.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 100, 'manipulations' => [], 'custom_properties' => ['alt_text' => 'Shared image alt'], 'generated_conversions' => [], 'responsive_images' => []]);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), 'fixture');
        Post::factory()->count(3)->published()->create();
        Project::factory()->count(3)->published()->create();
        foreach (array_keys(FeatureGridDesignPresets::all()) as $id) {
            $data = $this->data();
            $data['settings']['design_preset'] = $id;
            $data['content']['items'] = [
                ['title' => 'Image', 'media_id' => $media->id, 'image' => $media->getUrl(), 'button_label' => 'Open form', 'action' => ['type' => 'form', 'reference_id' => $form->id, 'display' => 'modal']],
                ['media_type' => 'video', 'video_id' => $video->id],
            ];
            $html = view('partials.blocks.feature_grid', compact('data'))->render();
            foreach (['alt="Shared image alt"', 'data-form-action-modal-url', 'data-feature-video-play', 'Shared video'] as $expected) {
                $this->assertStringContainsString($expected, $html, $id);
            }
            foreach (['posts', 'projects', 'videos'] as $source) {
                $dynamic = ['settings' => ['design_preset' => $id, 'dynamic_rows' => 1, 'dynamic_columns' => 2, 'video_limit' => 1], 'content' => ['items_mode' => 'dynamic', 'dynamic_source' => $source]];
                $grid = app(FeatureGridRuntime::class)->prepare($dynamic);
                $this->assertCount($source === 'videos' ? 1 : 2, $grid['items']);
            }
        }
        Http::assertNothingSent();
    }

    public function test_connected_column_choice_is_optional_validated_and_survives_preset_switches_in_both_editors(): void
    {
        $normalizer = app(FeatureGridDataNormalizer::class);
        foreach ([null, '', 0, 1, 5, [], '2px', true] as $invalid) {
            $data = $this->data();
            $data['settings']['connected_grid_columns'] = $invalid;
            $this->assertArrayNotHasKey('connected_grid_columns', $normalizer->normalize($data)['settings']);
        }
        foreach ([2, 3, 4, '2', '3', '4'] as $columns) {
            $data = $this->data();
            $data['settings'] += ['design_preset' => 'connected_grid', 'connected_grid_columns' => $columns];
            $this->assertSame((int) $columns, app(FeatureGridRuntime::class)->prepare($data)['settings']['columns_desktop']);
        }
        $this->actingAs(User::factory()->admin()->create());
        $data = $this->data();
        $data['settings'] += ['columns_desktop' => 6, 'section_layout' => ['surface' => 'dark', 'pattern' => 'blueprint', 'width' => 'wide', 'spacing' => 'compact']];
        $blocks = [['type' => 'feature_grid', 'data' => $data]];
        $page = Page::factory()->create(['blocks' => $blocks]);
        $template = Template::create(['title' => 'Connected columns', 'slug' => 'connected-columns', 'type' => 'page', 'status' => 'draft', 'blocks' => $blocks]);
        foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$class, $record]) {
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()]);
            $editor->call('save')->assertHasNoFormErrors();
            $baseline = $record->fresh()->blocks[0]['data'];
            $key = array_key_first($editor->get('data.blocks'));
            $path = "data.blocks.{$key}.data.settings";
            foreach ([2, 3, 4] as $columns) {
                $editor->set("{$path}.design_preset", 'connected_grid')->set("{$path}.connected_grid_columns", $columns)->call('save')->assertHasNoFormErrors();
                $saved = $record->fresh()->blocks[0]['data'];
                $this->assertSame($columns, $saved['settings']['connected_grid_columns']);
                $this->assertSame($baseline['content'], $saved['content']);
                $this->assertSame(6, $saved['settings']['columns_desktop']);
                $this->assertSame($baseline['settings']['section_layout'], $saved['settings']['section_layout']);
                $editor = Livewire::test($class, ['record' => $record->getRouteKey()]);
                $key = array_key_first($editor->get('data.blocks'));
                $path = "data.blocks.{$key}.data.settings";
                $editor->assertSet("{$path}.connected_grid_columns", $columns);
            }
            foreach (['editorial_grid', 'classic_cards', ''] as $preset) {
                $editor->set("{$path}.design_preset", $preset)->call('save')->assertHasNoFormErrors();
                $saved = $record->fresh()->blocks[0]['data'];
                $this->assertSame(4, $saved['settings']['connected_grid_columns']);
                $this->assertSame($baseline['content'], $saved['content']);
                $this->assertSame($baseline['settings']['section_layout'], $saved['settings']['section_layout']);
                $this->assertSame(6, $saved['settings']['columns_desktop']);
            }
            $editor->set("{$path}.design_preset", 'connected_grid')->set("{$path}.connected_grid_columns", 5)->call('save')->assertHasFormErrors([substr("{$path}.connected_grid_columns", 5)]);
        }
    }

    private function data(): array
    {
        return [
            'block_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            'content' => ['section_title' => 'Feature Grid', 'items' => [[
                'title' => 'Preserved item', 'description' => '<p>Same content</p>', 'icon' => 'icon-map',
                'icon_size' => 60, 'card_background' => 'dark', 'button_label' => 'Details',
                'action' => ['type' => 'custom_url', 'value' => '/details'],
            ]]],
            'settings' => ['variant' => 'horizontal_cards'],
        ];
    }
}
