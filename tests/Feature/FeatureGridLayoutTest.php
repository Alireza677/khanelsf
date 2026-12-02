<?php

namespace Tests\Feature;

use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\FeatureGrid\FeatureGridRuntime;
use App\CMS\Blocks\Hero\HeroBlock;
use App\Filament\Forms\Components\BlockInspectorTabs;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Page;
use App\Models\Post;
use App\Models\Template;
use App\Models\User;
use Filament\Forms\Components\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FeatureGridLayoutTest extends TestCase
{
    use RefreshDatabase;

    private const DESIGN = [
        'columns_desktop' => 6, 'columns_tablet' => 4, 'columns_mobile' => 2,
        'card_height' => 'auto', 'incomplete_row_alignment' => 'start', 'gap' => 0, 'card_padding' => 12,
    ];

    public function test_both_editors_expose_the_same_design_contract_and_column_ranges(): void
    {
        foreach ([HeroBlock::CONTEXT_PAGE, HeroBlock::CONTEXT_TEMPLATE] as $context) {
            $schema = app(BlockRegistry::class)->find('feature_grid')->filamentSchema($context);
            $section = collect($schema)->first(fn ($field) => $field instanceof Section && $field->getHeading() === 'چیدمان واکنش‌گرا');
            $this->assertNotNull($section);
            $fields = collect($section->getChildComponents())->keyBy(fn ($field) => $field->getName());
            foreach (self::DESIGN as $key => $value) {
                $this->assertTrue($fields->has('settings.'.$key));
                $this->assertSame(BlockInspectorTabs::DESIGN, BlockInspectorTabs::groupForStateName('settings.'.$key));
            }
            foreach (['desktop' => 6, 'tablet' => 4, 'mobile' => 2] as $device => $max) {
                $this->assertSame(range(1, $max), array_keys($fields['settings.columns_'.$device]->getOptions()));
            }
        }
    }

    public static function editors(): array
    {
        return [
            'page legacy hero' => [Page::class, EditPage::class, false],
            'page hero v2' => [Page::class, EditPage::class, true],
            'template legacy hero' => [Template::class, EditTemplate::class, false],
            'template hero v2' => [Template::class, EditTemplate::class, true],
        ];
    }

    #[DataProvider('editors')]
    public function test_page_and_template_round_trips_preserve_design_and_legacy_opt_out(string $model, string $editor, bool $heroV2): void
    {
        $this->actingAs(User::factory()->create());
        config()->set('cms.hero_v2_editor', $heroV2);
        $record = $model === Page::class ? Page::factory()->create(['blocks' => $this->blocks()]) : Template::query()->create([
            'title' => 'Layout template', 'slug' => 'layout-template-'.(int) $heroV2,
            'type' => 'page', 'status' => 'draft', 'blocks' => $this->blocks(),
        ]);
        $component = Livewire::test($editor, ['record' => $record->getRouteKey()]);
        $key = array_key_first($component->get('data.blocks'));
        foreach (self::DESIGN as $name => $value) {
            $component->assertSet("data.blocks.{$key}.data.settings.{$name}", null);
        }
        $component->call('save')->assertHasNoFormErrors();
        $legacy = $record->fresh()->blocks[0]['data'];
        $this->assertFalse(app(FeatureGridRuntime::class)->prepare($legacy)['custom_layout']);
        foreach (self::DESIGN as $name => $value) {
            $component->set("data.blocks.{$key}.data.settings.{$name}", $value);
        }
        $component->call('save')->assertHasNoFormErrors();
        $saved = $record->fresh()->blocks[0]['data'];
        foreach (self::DESIGN as $name => $value) {
            $this->assertSame($value, $saved['settings'][$name]);
        }
        $this->assertSame($legacy['content'], $saved['content']);
        $this->assertSame($legacy['block_id'], $saved['block_id']);
        $reloaded = Livewire::test($editor, ['record' => $record->getRouteKey()]);
        $reloadKey = array_key_first($reloaded->get('data.blocks'));
        foreach (self::DESIGN as $name => $value) {
            $reloaded->assertSet("data.blocks.{$reloadKey}.data.settings.{$name}", $value);
            $reloaded->set("data.blocks.{$reloadKey}.data.settings.{$name}", null);
        }
        $reloaded->call('save')->assertHasNoFormErrors();
        $this->assertSame($legacy, $record->fresh()->blocks[0]['data']);
    }

    public function test_preview_and_production_share_layout_without_changing_dynamic_fetch_limits(): void
    {
        Post::factory()->count(7)->published()->create();
        $runtime = app(FeatureGridRuntime::class);
        $data = ['content' => ['items_mode' => 'dynamic'], 'settings' => [
            ...self::DESIGN, 'dynamic_rows' => 2, 'dynamic_columns' => 2,
        ]];
        $production = $runtime->prepare($data);
        $preview = $runtime->prepare($data, preview: true);
        $this->assertCount(4, $production['items']);
        foreach (['settings', 'grid_style', 'custom_layout', 'effective_columns'] as $key) {
            $this->assertSame($production[$key], $preview[$key]);
        }
        foreach ([false, true] as $isPreview) {
            $html = view('partials.blocks.feature_grid', compact('data', 'isPreview'))->render();
            $this->assertStringContainsString('block-grid--responsive', $html);
            $this->assertStringContainsString('data-feature-card-height="auto"', $html);
            $this->assertStringContainsString('--feature-grid-gap: 0px;', $html);
            $this->assertStringContainsString('--feature-grid-columns-desktop: 6;', $html);
            $this->assertSame(4, substr_count($html, '<article class="block-card">'));
        }
        $legacy = $runtime->prepare(['items_mode' => 'dynamic']);
        $this->assertFalse($legacy['custom_layout']);
        $this->assertSame('--feature-grid-width: 1180px; --feature-grid-item-width: 280px; --feature-grid-columns: 3;', $legacy['grid_style']);
        foreach (['default' => 3, 'icon_list' => 2] as $variant => $columns) {
            $partial = $runtime->prepare(['settings' => ['variant' => $variant, 'gap' => 0]]);
            $this->assertTrue($partial['custom_layout']);
            $this->assertStringContainsString("--feature-grid-columns-desktop: {$columns};", $partial['grid_style']);
        }
    }

    private function blocks(): array
    {
        return [['type' => 'feature_grid', 'data' => [
            'block_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            'section_title' => 'Layout',
            'items' => [['title' => 'Preserved card', 'icon' => 'home', 'button_label' => 'Open', 'button_url' => '/details']],
        ]]];
    }
}
