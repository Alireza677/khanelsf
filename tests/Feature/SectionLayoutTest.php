<?php

namespace Tests\Feature;

use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\FeatureGrid\FeatureGridDesignPresets;
use App\CMS\Blocks\FeatureGrid\FeatureGridRuntime;
use App\CMS\Blocks\Support\SectionLayout;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use Filament\Forms\Components\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SectionLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_contract_is_optional_idempotent_and_filters_unknown_input(): void
    {
        foreach (SectionLayout::BLOCKS as $type) {
            $normalizer = app(BlockRegistry::class)->find($type);
            $baseline = $normalizer->normalize([]);
            $this->assertArrayNotHasKey('section_layout', $baseline['settings']);
            foreach ([null, '', [], 'dark', ['surface' => [], 'width' => 'injected', 'unknown' => 'dark']] as $invalid) {
                $input = $baseline;
                $input['settings']['section_layout'] = $invalid;
                $this->assertSame($baseline, $normalizer->normalize($input));
            }
            foreach (SectionLayout::OPTIONS as $key => $options) {
                foreach (array_keys($options) as $value) {
                    $input = $baseline;
                    $input['settings']['section_layout'] = [$key => $value, 'unknown' => 'discard'];
                    $saved = $normalizer->normalize($input);
                    $this->assertSame([$key => $value], $saved['settings']['section_layout']);
                    $this->assertSame($saved, $normalizer->normalize($saved));
                    $this->assertSame($baseline['content'], $saved['content']);
                }
            }
        }
    }

    public function test_presets_and_preview_preserve_all_outer_choices_and_manual_settings(): void
    {
        $layout = ['spacing' => 'spacious', 'surface' => 'dark', 'pattern' => 'fading_blueprint', 'width' => 'wide'];
        foreach (array_keys(FeatureGridDesignPresets::all()) as $preset) {
            $data = $this->blocks()[0]['data'];
            $data['settings'] += ['section_layout' => $layout, 'design_preset' => $preset];
            foreach ([false, true] as $preview) {
                $grid = app(FeatureGridRuntime::class)->prepare($data, preview: $preview);
                $this->assertSame($layout, $grid['settings']['section_layout']);
                $html = view('partials.page-blocks', ['blocks' => [['type' => 'feature_grid', 'data' => $data]], 'isPreview' => $preview])->render();
                foreach ($layout as $key => $value) {
                    $this->assertStringContainsString('data-section-'.$key.'="'.$value.'"', $html);
                }
                $this->assertStringContainsString('content-block--dark', $html);
            }
        }
        $data['settings']['section_layout']['surface'] = 'default';
        $data['settings']['section_background'] = 'dark';
        $html = view('partials.blocks.feature_grid', compact('data'))->render();
        $this->assertStringNotContainsString('content-block--dark', $html);
        $this->assertSame('dark', $data['settings']['section_background']);
    }

    public function test_both_editors_save_reload_switch_and_clear_without_losing_content_or_legacy_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $blocks = $this->blocks();
        $page = Page::factory()->create(['blocks' => $blocks]);
        $template = Template::create(['title' => 'Section layout', 'slug' => 'section-layout', 'type' => 'page', 'status' => 'draft', 'blocks' => $blocks]);
        $layout = ['spacing' => 'standard', 'surface' => 'dark', 'pattern' => 'blueprint', 'width' => 'wide'];
        foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$class, $record]) {
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            $this->assertSame($blocks, $record->fresh()->blocks);
            $editor->call('save')->assertHasNoFormErrors();
            $baseline = $record->fresh()->blocks;
            foreach (array_keys($editor->get('data.blocks')) as $key) {
                foreach ($layout as $field => $value) {
                    $editor->set("data.blocks.{$key}.data.settings.section_layout.{$field}", $value);
                }
            }
            $editor->call('save')->assertHasNoFormErrors();
            foreach ($record->fresh()->blocks as $index => $block) {
                $this->assertSame($layout, $block['data']['settings']['section_layout']);
                unset($block['data']['settings']['section_layout']);
                $this->assertSame($baseline[$index], $block);
            }
            foreach (['modern_icon_list', 'process_cards', ''] as $preset) {
                $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
                $key = array_key_first($editor->get('data.blocks'));
                $editor->set("data.blocks.{$key}.data.settings.design_preset", $preset)->call('save')->assertHasNoFormErrors();
                $this->assertSame($layout, $record->fresh()->blocks[0]['data']['settings']['section_layout']);
            }
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()]);
            foreach (array_keys($editor->get('data.blocks')) as $key) {
                foreach (array_keys($layout) as $field) {
                    $editor->set("data.blocks.{$key}.data.settings.section_layout.{$field}", '');
                }
            }
            $editor->call('save')->assertHasNoFormErrors();
            $this->assertSame($baseline, $record->fresh()->blocks);
        }
    }

    public function test_invalid_editor_choices_are_rejected_without_writing(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $page = Page::factory()->create(['blocks' => $this->blocks()]);
        $editor = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $key = array_key_first($editor->get('data.blocks'));
        $path = "data.blocks.{$key}.data.settings.section_layout.pattern";
        $editor->set($path, 'url(evil)')->call('save')->assertHasFormErrors([substr($path, 5)]);
        $this->assertArrayNotHasKey('section_layout', $page->fresh()->blocks[0]['data']['settings']);
    }

    public function test_legacy_and_excluded_blocks_do_not_opt_in(): void
    {
        $html = view('partials.page-blocks', ['blocks' => $this->blocks()])->render();
        $this->assertDoesNotMatchRegularExpression('/<section[^>]*data-section-layout/', $html);
        $this->actingAs(User::factory()->admin()->create());
        // Content Tabs and Pricing Cards now explicitly support optional Section Layout.
        $blocks = array_map(fn ($type) => ['type' => $type, 'data' => []], ['hero', 'cta', 'custom_html']);
        $page = Page::factory()->create(['blocks' => $blocks]);
        $editor = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->assertOk();
        $fields = $editor->instance()->form->getFlatComponents(withHidden: true);
        $this->assertFalse(collect($fields)->contains(fn ($field) => $field instanceof Section && $field->getHeading() === 'چیدمان سکشن' && ! $field->isHidden()));
    }

    private function blocks(): array
    {
        return [
            ['type' => 'feature_grid', 'data' => ['content' => ['section_title' => 'Features', 'items' => [['title' => 'Item', 'description' => '<p>Keep content</p>', 'icon' => 'icon-map']]], 'settings' => ['gap' => 17, 'section_background' => 'muted']]],
            ['type' => 'text_image', 'data' => ['content' => ['title' => 'Text', 'description' => '<p>Keep text</p>'], 'settings' => ['section_background' => 'dark']]],
            ['type' => 'faq', 'data' => ['content' => ['title' => 'Questions', 'items' => [['question' => 'Question', 'answer' => 'Answer']]], 'settings' => ['section_background' => 'muted']]],
        ];
    }
}
