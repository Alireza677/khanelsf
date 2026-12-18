<?php

namespace Tests\Feature;

use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\ContentTabs\ContentTabsRuntime;
use App\CMS\Blocks\Pricing\PricingCardsDataNormalizer;
use App\CMS\Blocks\Pricing\PricingCardsRuntime;
use App\CMS\Capabilities\BlockCapabilityCatalog;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\Fixtures\EditorialPatternsExample;
use Tests\TestCase;

class EditorialContentPresetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_optional_contracts_preserve_legacy_json_and_markup_and_only_accept_known_choices(): void
    {
        foreach (['content_tabs' => ContentTabsRuntime::class, 'pricing_cards' => PricingCardsRuntime::class] as $type => $runtime) {
            $definition = app(BlockRegistry::class)->find($type);
            $data = EditorialPatternsExample::data($type);
            unset($data['settings']['section_layout'], $data['settings']['design_preset']);
            $legacy = $definition->normalize($data);
            $this->assertArrayNotHasKey('design_preset', $legacy['settings']);
            $this->assertArrayNotHasKey('section_layout', $legacy['settings']);
            foreach ([null, '', [], 'unknown'] as $invalid) {
                $input = $legacy;
                $input['settings']['design_preset'] = $invalid;
                $this->assertSame($legacy, $definition->normalize($input));
            }
            foreach ($definition->templates() as $key => $unused) {
                $legacy['template'] = $key;
                $variable = $type === 'content_tabs' ? 'tabs' : 'pricing';
                $prepared = app($runtime)->prepare($legacy);
                $variables = [$variable => $prepared];
                $before = Blade::render(file_get_contents(base_path('tests/Fixtures/'.$type.'-before-editorial.blade.php')), $variables);
                $after = Blade::render(file_get_contents(resource_path('views/partials/blocks/'.$type.'.blade.php')), $variables);
                $compact = function (string $html): string {
                    $dom = new \DOMDocument;
                    $previous = libxml_use_internal_errors(true);
                    $dom->loadHTML('<?xml encoding="UTF-8">'.preg_replace('/>\s+</', '><', trim($html)), LIBXML_NONET);
                    libxml_clear_errors();
                    libxml_use_internal_errors($previous);

                    return $dom->saveHTML();
                };
                $this->assertSame($compact($before), $compact($after), $type.' '.$key);
            }
        }
        $normalizer = app(PricingCardsDataNormalizer::class);
        foreach (['positive', 'negative', 'neutral', 'none', [], 'script', null] as $marker) {
            $data = ['content' => ['cards' => [['title' => 'Column', 'features' => [['text' => '<script>literal text</script>', 'marker' => $marker]]]]]];
            $saved = $normalizer->normalize($data);
            $feature = $saved['content']['cards'][0]['features'][0];
            $this->assertSame(is_string($marker) && in_array($marker, ['positive', 'negative', 'neutral', 'none'], true), array_key_exists('marker', $feature));
            $this->assertSame($saved, $normalizer->normalize($saved));
        }
    }

    public function test_both_editors_save_reload_switch_restore_and_reorder_without_losing_content_or_layout(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        foreach (['content_tabs', 'pricing_cards'] as $type) {
            $data = EditorialPatternsExample::data($type);
            $preset = $data['settings']['design_preset'];
            unset($data['settings']['design_preset']);
            $data['template'] = $type === 'content_tabs' ? 'steps' : 'pricing_models';
            if ($type === 'content_tabs') {
                $data['settings']['image_position'] = 'start';
            } else {
                $data['content']['cards'][0] += ['amount' => '12500.5', 'currency' => 'USD', 'period' => 'custom', 'period_label' => 'Per project', 'featured' => true, 'outputs' => 'Retained outputs'];
            }
            $blocks = [['type' => $type, 'data' => $data]];
            $page = Page::factory()->create(['blocks' => $blocks]);
            $template = Template::create(['title' => 'Patterns', 'slug' => 'patterns-'.$type, 'type' => 'service_single', 'status' => 'draft', 'blocks' => $blocks]);
            foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$class, $record]) {
                $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
                $editor->call('save')->assertHasNoFormErrors();
                $baseline = $record->fresh()->blocks[0]['data'];
                $key = array_key_first($editor->get('data.blocks'));
                $path = "data.blocks.{$key}.data";
                $editor->set("{$path}.settings.design_preset", $preset)->call('save')->assertHasNoFormErrors();
                $saved = $record->fresh()->blocks[0]['data'];
                $this->assertSame($baseline['content'], $saved['content']);
                $this->assertSame($baseline['template'], $saved['template']);
                $this->assertSame($baseline['block_id'], $saved['block_id']);
                $this->assertSame($baseline['settings']['section_layout'], $saved['settings']['section_layout']);
                $fields = collect($editor->instance()->form->getFlatComponents(withHidden: true));
                $this->assertTrue($fields->first(fn ($f) => $f->getStatePath() === "{$path}.template")->isHidden());
                if ($type === 'pricing_cards') {
                    $cardKey = array_key_first($editor->get("{$path}.content.cards"));
                    foreach (['amount', 'currency', 'period', 'price_display_mode', 'featured', 'outputs'] as $field) {
                        $this->assertTrue($fields->first(fn ($f) => $f->getStatePath() === "{$path}.content.cards.{$cardKey}.{$field}")->isHidden(), $field);
                    }
                    $marker = $fields->first(fn ($f) => str_ends_with($f->getStatePath(), '.marker'));
                    $this->assertFalse($marker->isHidden());
                }
                $editor = Livewire::test($class, ['record' => $record->getRouteKey()]);
                $key = array_key_first($editor->get('data.blocks'));
                $path = "data.blocks.{$key}.data";
                $editor->assertSet("{$path}.settings.design_preset", $preset);
                $editor->set("{$path}.settings.design_preset", '')->call('save')->assertHasNoFormErrors();
                $this->assertSame($baseline, $record->fresh()->blocks[0]['data']);
                $editor->set("{$path}.settings.design_preset", $preset);
                $collection = $type === 'content_tabs' ? 'items' : 'cards';
                $itemKeys = array_keys($editor->get("{$path}.content.{$collection}"));
                $editor->callFormComponentAction("blocks.{$key}.data.content.{$collection}", 'reorder', arguments: ['items' => array_reverse($itemKeys)])->call('save')->assertHasNoFormErrors();
                $this->assertSame(array_reverse($baseline['content'][$collection]), $record->fresh()->blocks[0]['data']['content'][$collection]);
                $editor->set("{$path}.settings.design_preset", 'unknown')->call('save')->assertHasFormErrors([substr("{$path}.settings.design_preset", 5)]);
            }
        }
    }

    public function test_shared_preview_renderer_media_actions_markers_and_catalog_contracts(): void
    {
        foreach (['content_tabs', 'pricing_cards'] as $type) {
            $definition = app(BlockRegistry::class)->find($type);
            $data = $definition->normalize(EditorialPatternsExample::data($type, 'dark'));
            $this->assertSame($data, $definition->normalize($data));
            foreach ([false, true] as $preview) {
                $html = view('partials.page-blocks', ['blocks' => [['type' => $type, 'data' => $data]], 'context' => ['preview' => $preview]])->render();
                $this->assertStringContainsString('data-design-preset="'.$data['settings']['design_preset'].'"', $html);
                $this->assertStringContainsString('data-section-surface="dark"', $html);
                $this->assertStringContainsString('data-section-pattern="fading_blueprint"', $html);
                if ($type === 'content_tabs') {
                    $this->assertSame(4, substr_count($html, 'data-tabs-panel role="region"'));
                    $this->assertStringContainsString('href="/example-pathway"', $html);
                    $this->assertStringNotContainsString('data-tabs-navigation', $html);
                } else {
                    $this->assertStringContainsString('data-comparison-marker="positive"', $html);
                    $this->assertStringContainsString('data-comparison-marker="negative"', $html);
                    $this->assertStringContainsString('href="/example-project-assessment"', $html);
                    $this->assertStringNotContainsString('استعلام قیمت', $html);
                    $this->assertStringNotContainsString('block-pricing-cards__price', $html);
                }
            }
            foreach (['page', 'template'] as $context) {
                $schema = app(BlockCapabilityCatalog::class)->schema($type, $context, 'service_single');
                $this->assertSame('complete', $schema['completeness']);
                $fields = collect($schema['fields'])->keyBy('path');
                $this->assertContains($data['settings']['design_preset'], $fields['settings.design_preset']['allowed_values']);
                $this->assertArrayHasKey('settings.section_layout.surface', $fields->all());
                if ($type === 'pricing_cards') {
                    $this->assertSame(['positive', 'negative', 'neutral', 'none'], $fields['content.cards.*.features.*.marker']['allowed_values']);
                }
            }
        }
    }
}
