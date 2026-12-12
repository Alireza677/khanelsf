<?php

namespace Tests\Feature;

use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\Pricing\PricingCardsRuntime;
use App\Filament\Forms\Components\BlockBuilder;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Form;
use App\Models\Page;
use App\Models\Product;
use App\Models\Service;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

class PricingCardsPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_editors_upgrade_on_save_and_keep_all_price_data_when_fields_are_hidden(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $legacy = ['schema_version' => 1, 'content' => ['title' => 'Legacy pricing', 'cards' => [
            ['title' => 'Amount', 'show_price' => true, 'amount' => '12345.6700', 'currency' => 'USD', 'period' => 'custom', 'period_label' => 'Per project',
                'badge' => 'Popular', 'featured' => true, 'features' => [['text' => 'Feature']], 'outputs' => 'Three outputs',
                'button_label' => 'Details', 'action' => ['type' => 'custom_url', 'value' => '/details']],
            ['title' => 'Inquiry', 'show_price' => false, 'amount' => '250', 'currency' => 'EUR', 'period' => 'one_time'],
            ['title' => 'Incomplete legacy', 'show_price' => true, 'period' => 'custom'],
        ]]];
        $blocks = [['type' => 'pricing_cards', 'data' => $legacy]];
        $page = Page::factory()->create(['blocks' => $blocks]);
        $template = Template::query()->create(['title' => 'Pricing', 'slug' => 'pricing-extension', 'type' => 'service_single', 'status' => 'draft', 'blocks' => $blocks]);
        $definition = app(BlockRegistry::class)->find('pricing_cards');
        $this->assertSame(2, $definition->version());
        $this->assertSame(['default', 'pricing_models'], array_keys($definition->templates()));
        foreach (['page', 'service_single', 'product_single'] as $target) {
            $this->assertContains('pricing_cards', app(BlockRegistry::class)->templateKeys($target));
        }

        foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$class, $record]) {
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            $builder = collect($editor->instance()->form->getFlatComponents())->first(fn ($component) => $component instanceof BlockBuilder);
            $this->assertContains('pricing_cards', array_map(fn ($block) => $block->getName(), $builder->getBlockPickerBlocks()));
            $this->assertSame($blocks, $record->fresh()->blocks, 'Opening does not persist the version upgrade.');
            $blockKey = array_key_first($editor->get('data.blocks'));
            $path = "data.blocks.{$blockKey}.data";
            $cards = $editor->get("{$path}.content.cards");
            $this->assertSame(['amount', 'inquiry', 'amount'], array_column($cards, 'price_display_mode'));
            $editor->call('save')->assertHasNoFormErrors();
            $saved = $record->fresh()->blocks[0]['data'];
            $blockId = $saved['block_id'];
            $this->assertSame(2, $saved['schema_version']);
            $this->assertSame('12345.67', $saved['content']['cards'][0]['amount']);
            $this->assertArrayNotHasKey('show_price', $saved['content']['cards'][0]);

            foreach (['hidden', 'inquiry', 'amount'] as $mode) {
                $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
                $key = array_key_first($editor->get('data.blocks'));
                $path = "data.blocks.{$key}.data";
                $cardKey = array_key_first($editor->get("{$path}.content.cards"));
                $cardPath = "{$path}.content.cards.{$cardKey}";
                $editor->set("{$path}.template", 'pricing_models')->set("{$path}.content.eyebrow", 'Our approach')
                    ->set("{$cardPath}.icon", 'icon-ruler')->set("{$cardPath}.subtitle", 'Generic subtitle')
                    ->set("{$cardPath}.price_display_mode", $mode);
                foreach (['amount', 'currency', 'period', 'period_label'] as $field) {
                    $component = collect($editor->instance()->form->getFlatComponents(withHidden: true))->first(fn ($component) => $component->getStatePath() === "{$cardPath}.{$field}");
                    $this->assertNotNull($component, $field);
                    $this->assertSame($mode !== 'amount', $component->isHidden(), $field);
                }
                $editor->call('save')->assertHasNoFormErrors();
                $saved = $record->fresh()->blocks[0]['data'];
                $this->assertSame($blockId, $saved['block_id']);
                $this->assertSame('pricing_models', $saved['template']);
                $this->assertSame('Our approach', $saved['content']['eyebrow']);
                $card = $saved['content']['cards'][0];
                $this->assertSame($mode, $card['price_display_mode']);
                foreach (['amount' => '12345.67', 'currency' => 'USD', 'period' => 'custom', 'period_label' => 'Per project',
                    'icon' => 'icon-ruler', 'subtitle' => 'Generic subtitle', 'badge' => 'Popular', 'featured' => true,
                    'outputs' => 'Three outputs', 'features' => [['text' => 'Feature']]] as $field => $expected) {
                    $this->assertSame($expected, $card[$field], $field);
                }
                $this->assertSame('/details', $card['action']['value']);
                $this->assertSame('250', $saved['content']['cards'][1]['amount']);
                $this->assertNull($saved['content']['cards'][2]['amount']);
            }
        }
    }

    public function test_every_price_mode_and_optional_field_renders_in_both_templates(): void
    {
        foreach (['default', 'pricing_models'] as $template) {
            foreach (['amount', 'inquiry', 'hidden'] as $mode) {
                $data = ['template' => $template, 'content' => ['eyebrow' => 'Eyebrow', 'title' => 'Section', 'cards' => [[
                    'title' => 'Card', 'subtitle' => 'Subtitle', 'icon' => 'heroicon-o-home', 'description' => 'Description',
                    'price_display_mode' => $mode, 'amount' => '1234.50', 'currency' => 'USD', 'period' => 'custom', 'period_label' => 'Per project',
                    'badge' => 'Popular', 'featured' => true, 'outputs' => 'Outputs', 'features' => [['text' => 'Feature']],
                ]]]];
                $html = $this->renderBlock($data);
                foreach (['Eyebrow', 'Subtitle', 'Description', 'Popular', 'Outputs', 'Feature', 'block-pricing-cards__icon', 'block-pricing-cards__card--featured'] as $expected) {
                    $this->assertStringContainsString($expected, $html);
                }
                if ($mode === 'hidden') {
                    foreach (['block-pricing-cards__price', 'block-pricing-cards__enquiry', 'USD', 'Per project'] as $excluded) {
                        $this->assertStringNotContainsString($excluded, $html);
                    }
                } elseif ($mode === 'inquiry') {
                    $this->assertStringContainsString('استعلام قیمت', $html);
                    $this->assertStringNotContainsString('block-pricing-cards__amount', $html);
                } else {
                    $this->assertStringContainsString('USD', $html);
                    $this->assertStringContainsString('Per project', $html);
                    $this->assertStringContainsString('block-pricing-cards__amount', $html);
                    $this->assertStringNotContainsString('استعلام قیمت', $html);
                }
                $minimal = $this->renderBlock(['template' => $template, 'content' => ['cards' => [['title' => 'Only title', 'price_display_mode' => 'hidden']]]]);
                foreach (['__icon', '__subtitle', '__price', '__features', '__outputs', '__badge', '__action', '__top'] as $excluded) {
                    $this->assertStringNotContainsString('block-pricing-cards'.$excluded, $minimal);
                }
            }
        }
        $this->assertSame('', trim($this->renderBlock([])));
        foreach ([1, 2, 4, 7] as $count) {
            $html = $this->renderBlock(['content' => ['cards' => array_fill(0, $count, ['title' => 'Card'])]]);
            $this->assertSame($count, substr_count($html, '<article'));
        }
    }

    public function test_actions_keep_the_existing_form_modal_and_page_contracts_and_hide_only_invalid_buttons(): void
    {
        $page = Page::factory()->published()->create();
        $product = Product::factory()->published()->create();
        $draft = Page::factory()->draft()->create();
        $service = Service::query()->create(['name' => 'Advice', 'slug' => 'pricing-advice', 'status' => Service::STATUS_ACTIVE]);
        $form = Form::query()->create(['name' => 'Contact', 'slug' => 'pricing-contact', 'status' => 'published', 'display_mode' => 'modal']);
        $actions = [
            ['type' => 'page', 'reference_id' => $page->id], ['type' => 'product', 'reference_id' => $product->id],
            ['type' => 'service', 'reference_id' => $service->id], ['type' => 'anchor', 'value' => 'contact'],
            ['type' => 'custom_url', 'value' => '/contact'], ['type' => 'form', 'reference_id' => $form->id, 'display' => 'modal'],
            ['type' => 'form', 'reference_id' => $form->id, 'display' => 'page'],
            null, ['type' => 'custom_url', 'value' => 'javascript:alert(1)'], ['type' => 'page', 'reference_id' => $draft->id],
            ['type' => 'page', 'reference_id' => 99999], ['type' => 'unsupported'],
        ];
        $cards = [];
        foreach ($actions as $index => $action) {
            $cards[] = ['title' => 'Card '.$index, 'button_label' => 'Action '.$index, 'action' => $action, 'price_display_mode' => 'hidden'];
        }
        $data = ['block_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'template' => 'pricing_models', 'content' => ['cards' => $cards]];
        $pricing = app(PricingCardsRuntime::class)->prepare($data, ['page_id' => $page->id, 'page_url' => '/pricing']);
        foreach ($pricing['cards'] as $index => $card) {
            $this->assertSame($index < 7, $card['presentation'] !== null);
        }
        foreach (['default', 'pricing_models'] as $template) {
            $data['template'] = $template;
            $html = $this->renderBlock($data);
            $this->assertSame(12, substr_count($html, '<article'));
            $this->assertSame(7, substr_count($html, 'block-pricing-cards__action'));
            $this->assertSame(2, substr_count($html, '<form'));
            $this->assertSame(1, substr_count($html, 'data-form-action-modal-url'));
            $this->assertStringNotContainsString('javascript:', $html);
        }
        $this->assertSame($data['block_id'], $pricing['cards'][5]['presentation']['context']['block_id']);
        $this->assertSame('/pricing', $pricing['cards'][5]['presentation']['context']['page_url']);
        $preview = app(PricingCardsRuntime::class)->prepare($data, [], true);
        $this->assertNotNull($preview['cards'][5]['presentation']);
        $this->assertSame($pricing['cards'][5]['formatted_amount'], $preview['cards'][5]['formatted_amount']);
    }

    public function test_legacy_default_output_matches_the_frozen_v1_renderer_except_inherited_direction(): void
    {
        $cards = [
            ['title' => 'Monthly', 'amount' => '12345.6700', 'currency' => 'USD', 'period' => 'monthly', 'show_price' => true,
                'description' => 'Description', 'badge' => 'Badge', 'featured' => true, 'outputs' => 'Outputs', 'features' => [['text' => 'Feature']],
                'button_label' => 'Details', 'action' => ['type' => 'custom_url', 'value' => '/details']],
            ['title' => 'Inquiry', 'amount' => '250', 'show_price' => false],
            ['title' => 'Missing amount', 'show_price' => true],
            ['title' => 'Zero', 'amount' => '0', 'period' => 'one_time'],
            ['title' => 'Custom', 'amount' => '100', 'period' => 'custom', 'period_label' => 'Per project'],
        ];
        $data = ['schema_version' => 1, 'content' => ['title' => 'Section', 'description' => '<p>Introduction</p>', 'cards' => $cards]];
        $pricing = app(PricingCardsRuntime::class)->prepare($data);
        $baseline = Blade::render(file_get_contents(base_path('tests/Fixtures/pricing-cards-v1-default.blade.php')), compact('pricing'));
        $withoutWhitespace = fn (string $html): string => preg_replace('/>\s+</u', '><', trim(str_replace(' dir="rtl"', '', $html)));
        $this->assertSame($withoutWhitespace($baseline), $withoutWhitespace($this->renderBlock($data)));
    }

    private function renderBlock(array $data, bool $preview = false): string
    {
        return view('partials.page-blocks', ['blocks' => [['type' => 'pricing_cards', 'data' => $data]], 'context' => ['preview' => $preview]])->render();
    }
}
