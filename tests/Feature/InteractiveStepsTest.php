<?php

namespace Tests\Feature;

use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\InteractiveSteps\InteractiveStepsDataNormalizer;
use App\CMS\Blocks\InteractiveSteps\InteractiveStepsRuntime;
use App\CMS\Capabilities\BlockCapabilityCatalog;
use App\Filament\Forms\Components\BlockBuilder;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Media\BlockMediaReferences;
use App\Models\Form;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Fixtures\InteractiveStepsExample;
use Tests\TestCase;

class InteractiveStepsTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_editors_offer_add_reorder_delete_and_round_trip_steps_with_section_layout(): void
    {
        Storage::fake('public');
        $this->actingAs($user = User::factory()->admin()->create());
        $media = InteractiveStepsExample::media($user);
        $page = Page::factory()->create(['blocks' => []]);
        $template = Template::create(['title' => 'Steps', 'slug' => 'interactive-steps-test', 'type' => 'service_single', 'status' => 'draft', 'blocks' => []]);
        $registry = app(BlockRegistry::class);
        $definition = $registry->find('interactive_steps');
        $this->assertSame(['default'], array_keys($definition->templates()));
        $this->assertNotContains('interactive_steps', $registry->templateKeys('site_header'));
        $this->assertNotContains('interactive_steps', $registry->templateKeys('site_footer'));
        $input = $definition->normalize(InteractiveStepsExample::data(array_column($media, 'id')));
        foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$class, $record]) {
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            $builder = collect($editor->instance()->form->getFlatComponents())->first(fn ($field) => $field instanceof BlockBuilder);
            $this->assertContains('interactive_steps', array_map(fn ($block) => $block->getName(), $builder->getBlockPickerBlocks()));
            $editor->callFormComponentAction('blocks', 'add', arguments: ['block' => 'interactive_steps']);
            $key = array_key_first($editor->get('data.blocks'));
            $path = "data.blocks.{$key}.data";
            $editor->callFormComponentAction("blocks.{$key}.data.content.items", 'add');
            $this->assertCount(1, $editor->get("{$path}.content.items"));
            $editor->set("{$path}.content", $input['content'])->set("{$path}.settings", $input['settings'])->call('save')->assertHasNoFormErrors();
            $saved = $record->fresh()->blocks[0]['data'];
            $this->assertSame($input['content'], $saved['content']);
            $this->assertSame($input['settings'], $saved['settings']);
            $this->assertNotEmpty($saved['block_id']);
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            $editor->call('save')->assertHasNoFormErrors();
            $this->assertSame($saved, $record->fresh()->blocks[0]['data']);
            $key = array_key_first($editor->get('data.blocks'));
            $itemKeys = array_keys($editor->get("data.blocks.{$key}.data.content.items"));
            $editor->callFormComponentAction("blocks.{$key}.data.content.items", 'reorder', arguments: ['items' => array_reverse($itemKeys)])->call('save')->assertHasNoFormErrors();
            $this->assertSame(array_reverse($saved['content']['items']), $record->fresh()->blocks[0]['data']['content']['items']);
            $editor->callFormComponentAction("blocks.{$key}.data.content.items", 'delete', arguments: ['item' => $itemKeys[2]])->call('save')->assertHasNoFormErrors();
            $this->assertCount(3, $record->fresh()->blocks[0]['data']['content']['items']);
            $this->assertSame($saved['block_id'], $record->fresh()->blocks[0]['data']['block_id']);
            $this->assertSame($input['settings'], $record->fresh()->blocks[0]['data']['settings']);
        }
        $catalog = app(BlockCapabilityCatalog::class);
        $this->assertTrue($catalog->all()['interactive_steps']['page_builder_eligible']);
        $schema = $catalog->schema('interactive_steps', 'page', null);
        $this->assertStringContainsString('content.items', json_encode($schema));
        $this->assertStringContainsString('settings.section_layout', json_encode($schema));
    }

    public function test_normalization_repairs_ids_is_idempotent_and_rejects_raw_svg_urls_and_extra_settings(): void
    {
        $normalizer = app(InteractiveStepsDataNormalizer::class);
        $data = InteractiveStepsExample::data();
        $data['template'] = 'autoplay';
        $data['settings']['default_item_id'] = 'last';
        $data['settings']['autoplay'] = true;
        $data['settings']['section_layout']['unknown'] = 'bad';
        $data['content']['items'] = ['bad', ['id' => 'duplicate', 'title' => 'One', 'svg' => '<svg onload="evil()"/>', 'image' => 'javascript:evil()', 'icon' => '<script>evil()</script>'], ['id' => 'duplicate', 'title' => 'Two']];
        $saved = $normalizer->normalize($data);
        $this->assertSame($saved, $normalizer->normalize($saved));
        $this->assertSame('default', $saved['template']);
        $this->assertCount(2, $saved['content']['items']);
        $this->assertCount(2, array_unique(array_column($saved['content']['items'], 'id')));
        $this->assertNull($saved['content']['items'][0]['icon']);
        $this->assertNull($saved['content']['items'][0]['media_id']);
        $this->assertArrayNotHasKey('svg', $saved['content']['items'][0]);
        $this->assertArrayNotHasKey('image', $saved['content']['items'][0]);
        $this->assertArrayNotHasKey('autoplay', $saved['settings']);
        $this->assertArrayNotHasKey('default_item_id', $saved['settings']);
        $this->assertArrayNotHasKey('unknown', $saved['settings']['section_layout']);
        $this->assertArrayNotHasKey('section_layout', $normalizer->normalize([])['settings']);
    }

    public function test_html_contains_all_panels_safe_media_actions_and_unique_targets_in_preview_and_production(): void
    {
        Storage::fake('public');
        $media = InteractiveStepsExample::media(User::factory()->create());
        $data = InteractiveStepsExample::data(array_column($media, 'id'));
        $data['content']['items'][0]['panel_description'] = '<p>Safe <strong>details</strong></p><script>evil()</script><svg onload="evil()"/>';
        $data['content']['items'][1]['media_id'] = 99999;
        $data['content']['items'][2]['panel_title'] = null;
        $data['content']['items'][2]['panel_description'] = null;
        $form = Form::create(['name' => 'Steps form', 'slug' => 'steps-form', 'status' => 'published', 'display_mode' => 'modal']);
        $data['content']['items'][3]['button'] = ['label' => 'Open form', 'action' => ['type' => 'form', 'reference_id' => $form->id, 'display' => 'modal']];
        foreach ([false, true] as $preview) {
            $html = $this->render($data, $preview);
            foreach (['<strong>details</strong>', 'alt="دیاگرام مرحله 1 فرایند مهندسی"', 'data-section-spacing="standard"', 'data-section-pattern="fading_blueprint"', 'data-section-surface="dark"', 'href="/workflow/step-1"', 'data-form-action-modal-url'] as $expected) {
                $this->assertStringContainsString($expected, $html);
            }
            $this->assertSame(4, substr_count($html, 'data-tabs-panel role="region"'));
            $this->assertSame(3, substr_count($html, '<img'));
            $this->assertStringNotContainsString('data-tabs-panel hidden', $html);
            $this->assertStringNotContainsString('evil()', $html);
            $this->assertStringContainsString('interactive-steps__placeholder', $html);
        }
        $runtime = app(InteractiveStepsRuntime::class);
        $public = $runtime->prepare($data);
        $preview = $runtime->prepare($data, [], true);
        $this->assertNotSame($public['dom_id'], $preview['dom_id']);
        $this->assertSame($public['settings'], $preview['settings']);
        $this->assertSame($public['content']['items'][0]['image'], $preview['content']['items'][0]['image']);
        $refs = app(BlockMediaReferences::class);
        $blocks = [['type' => 'interactive_steps', 'data' => $data]];
        $this->assertContains($media[0]->id, $refs->referenceIds($blocks));
        $this->assertTrue($refs->inspect($blocks, $media[0])[0]['supported']);
    }

    public function test_invalid_actions_and_missing_media_keep_text_empty_and_single_are_supported(): void
    {
        $draft = Page::factory()->draft()->create();
        foreach ([['type' => 'custom_url', 'value' => 'javascript:evil()'], ['type' => 'page', 'reference_id' => $draft->id], ['type' => 'unknown']] as $action) {
            $html = $this->render(['content' => ['title' => 'Section', 'items' => [['title' => 'Keep title', 'media_id' => 99999, 'button' => ['label' => 'Unavailable', 'action' => $action]]]]]);
            $this->assertStringContainsString('Keep title', $html);
            $this->assertStringNotContainsString('Unavailable', $html);
            $this->assertSame(1, substr_count($html, 'data-tabs-panel role="region"'));
        }
        $this->assertSame('', trim($this->render([])));
        $this->assertStringNotContainsString('data-tabs-list', $this->render(['content' => ['title' => 'No steps yet']]));
    }

    private function render(array $data, bool $preview = false): string
    {
        return view('partials.page-blocks', ['blocks' => [['type' => 'interactive_steps', 'data' => $data]], 'isPreview' => $preview])->render();
    }
}
