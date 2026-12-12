<?php

namespace Tests\Feature;

use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\ContentTabs\ContentTabsRuntime;
use App\Filament\Forms\Components\BlockBuilder;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Media\BlockMediaReferences;
use App\Models\Form;
use App\Models\Media;
use App\Models\Page;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ContentTabsBlockTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_editors_offer_the_block_and_round_trip_reordered_items_with_stable_selection(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $page = Page::factory()->create(['blocks' => []]);
        $template = Template::query()->create(['title' => 'Tabs', 'slug' => 'tabs', 'type' => 'service_single', 'status' => 'draft', 'blocks' => []]);
        $registry = app(BlockRegistry::class);
        $definition = $registry->find('content_tabs');
        $this->assertSame('محتوای تب‌بندی‌شده', $definition->label());
        $this->assertSame(1, $definition->version());
        $this->assertSame(['default', 'steps'], array_keys($definition->templates()));
        foreach (array_diff(array_keys(Template::TYPES), ['site_header', 'site_footer']) as $target) {
            $this->assertContains('content_tabs', $registry->templateKeys($target));
        }
        foreach (['site_header', 'site_footer', 'invalid', null] as $target) {
            $this->assertNotContains('content_tabs', $registry->templateKeys($target));
        }

        foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$editorClass, $record]) {
            $editor = Livewire::test($editorClass, ['record' => $record->getRouteKey()])->assertOk();
            $builder = collect($editor->instance()->form->getFlatComponents())->first(fn ($component) => $component instanceof BlockBuilder);
            $this->assertContains('content_tabs', array_map(fn ($block) => $block->getName(), $builder->getBlockPickerBlocks()));
            $editor->callFormComponentAction('blocks', 'add', arguments: ['block' => 'content_tabs']);
            $key = array_key_first($editor->get('data.blocks'));
            $path = "data.blocks.{$key}.data";
            $editor->callFormComponentAction("blocks.{$key}.data.content.items", 'add');
            $newItems = $editor->get("{$path}.content.items");
            $this->assertCount(1, $newItems);
            $this->assertMatchesRegularExpression('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/', reset($newItems)['id']);
            $data = $definition->normalize(['template' => 'steps', 'content' => ['title' => 'Section', 'items' => [['title' => 'First'], ['title' => 'Second']]]]);
            $active = $data['content']['items'][1]['id'];
            $editor->set("{$path}.content", $data['content'])->set("{$path}.settings.default_item_id", $active)
                ->set("{$path}.template", 'steps')->call('save')->assertHasNoFormErrors();
            $saved = $record->fresh()->blocks[0]['data'];
            $this->assertSame($active, $saved['settings']['default_item_id']);
            $this->assertSame('steps', $saved['template']);
            $this->assertNotEmpty($saved['block_id']);
            $reloaded = Livewire::test($editorClass, ['record' => $record->getRouteKey()])->assertOk();
            $reloaded->call('save')->assertHasNoFormErrors();
            $this->assertSame($saved, $record->fresh()->blocks[0]['data']);
            $key = array_key_first($reloaded->get('data.blocks'));
            $itemKeys = array_keys($reloaded->get("data.blocks.{$key}.data.content.items"));
            $reloaded->callFormComponentAction("blocks.{$key}.data.content.items", 'reorder', arguments: ['items' => array_reverse($itemKeys)])
                ->call('save')->assertHasNoFormErrors();
            $reordered = $record->fresh()->blocks[0]['data'];
            $this->assertSame($active, $reordered['content']['items'][0]['id']);
            $this->assertSame($active, $reordered['settings']['default_item_id']);
            $reloaded->callFormComponentAction("blocks.{$key}.data.content.items", 'delete', arguments: ['item' => $itemKeys[1]])
                ->call('save')->assertHasNoFormErrors();
            $this->assertSame($saved['content']['items'][0]['id'], $record->fresh()->blocks[0]['data']['settings']['default_item_id']);
        }
    }

    public function test_both_variants_render_every_panel_and_action_in_initial_html_and_share_preview_runtime(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $media = Media::query()->create([
            'model_type' => User::class, 'model_id' => $user->id, 'collection_name' => 'media_library',
            'name' => 'Diagram', 'file_name' => 'diagram.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 100,
            'manipulations' => [], 'custom_properties' => ['alt_text' => 'Diagram alt'], 'generated_conversions' => [], 'responsive_images' => [],
        ]);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), 'image');
        $service = Service::query()->create(['name' => 'Consulting', 'slug' => 'tabs-consulting', 'status' => Service::STATUS_ACTIVE]);
        foreach (['default', 'steps'] as $variant) {
            $data = ['template' => $variant, 'content' => ['title' => 'Section', 'items' => [
                ['title' => 'First', 'panel_title' => 'First panel', 'media_id' => $media->id, 'highlight' => 'Key point',
                    'description' => '<p>Safe <strong>content</strong></p><script>unsafe()</script>',
                    'button' => ['label' => 'Service action', 'action' => ['type' => 'service', 'reference_id' => $service->id]],
                    'secondary_button' => ['label' => 'Contact action', 'action' => ['type' => 'custom_url', 'value' => '/contact']]],
                ['title' => 'Second', 'panel_title' => 'Second panel', 'description' => 'Second content'],
            ]]];
            $public = $this->renderBlock($data);
            $preview = $this->renderBlock($data, true);
            foreach ([$public, $preview] as $html) {
                foreach (['First panel', 'Second panel', 'Second content', 'Key point', 'alt="Diagram alt"', '<strong>content</strong>', 'href="/contact"', 'Contact action'] as $expected) {
                    $this->assertStringContainsString($expected, $html);
                }
                $this->assertStringNotContainsString('<script', $html);
                $this->assertMatchesRegularExpression('/data-tabs-panel role="region"/', $html);
                $this->assertStringNotContainsString('data-tabs-panel hidden', $html);
                $this->assertSame(1, substr_count($html, '<img'));
            }
            $runtime = app(ContentTabsRuntime::class);
            $production = $runtime->prepare($data);
            $previewData = $runtime->prepare($data, [], true);
            $this->assertSame($production['content']['items'][0]['image'], $previewData['content']['items'][0]['image']);
            $this->assertNotNull($production['content']['items'][0]['button']['presentation']);
            // The existing Service resolver deliberately marks PreviewUnavailable.
            $this->assertNull($previewData['content']['items'][0]['button']['presentation']);
            $this->assertStringContainsString('Service action', $public);
            $this->assertStringNotContainsString('Service action', $preview);
        }
        $blocks = [['type' => 'content_tabs', 'data' => ['content' => ['items' => [['media_id' => $media->id], ['media_id' => $media->id]]]]]];
        $references = app(BlockMediaReferences::class);
        $this->assertSame([$media->id], $references->referenceIds($blocks));
        $found = $references->inspect($blocks, $media);
        $this->assertCount(2, $found);
        $this->assertSame([true, true], array_column($found, 'supported'));
        $this->assertSame('0.data.content.items.1.media_id', $found[1]['path']);
    }

    public function test_invalid_unavailable_and_absent_actions_and_images_do_not_hide_content(): void
    {
        $draft = Page::factory()->draft()->create();
        foreach ([null, ['type' => 'custom_url', 'value' => 'javascript:alert(1)'], ['type' => 'page', 'reference_id' => $draft->id], ['type' => 'page', 'reference_id' => 99999], ['type' => 'unsupported']] as $action) {
            $html = $this->renderBlock(['content' => ['items' => [[
                'title' => 'Preserved', 'media_id' => 99999, 'button' => ['label' => 'Unavailable action', 'action' => $action],
            ]]]]);
            $this->assertStringContainsString('Preserved', $html);
            $this->assertStringNotContainsString('Unavailable action', $html);
            $this->assertStringNotContainsString('<img', $html);
            $this->assertStringNotContainsString('content-tabs__panel--with-image', $html);
        }
        $this->assertSame('', trim($this->renderBlock([])));
        $headingOnly = $this->renderBlock(['content' => ['title' => 'No tabs']]);
        $this->assertStringContainsString('No tabs', $headingOnly);
        $this->assertStringNotContainsString('data-tabs-list', $headingOnly);
    }

    public function test_all_existing_action_targets_are_resolved_and_form_context_keeps_the_block_identity(): void
    {
        $page = Page::factory()->published()->create();
        $product = Product::factory()->published()->create();
        $project = Project::factory()->published()->create();
        $service = Service::query()->create(['name' => 'Advice', 'slug' => 'tabs-advice', 'status' => Service::STATUS_ACTIVE]);
        $form = Form::query()->create(['name' => 'Contact', 'slug' => 'tabs-contact', 'status' => 'published', 'display_mode' => 'modal']);
        $targets = [
            'custom_url' => ['value' => '/details'],
            'page' => ['reference_id' => $page->id],
            'product' => ['reference_id' => $product->id],
            'project' => ['reference_id' => $project->id],
            'service' => ['reference_id' => $service->id],
            'form' => ['reference_id' => $form->id, 'display' => 'modal'],
            'anchor' => ['value' => 'contact'],
            'email' => ['value' => 'info@example.com'],
            'phone' => ['value' => '+989121234567'],
        ];
        $items = [];
        foreach ($targets as $type => $destination) {
            $items[] = ['title' => $type, 'button' => ['label' => 'Open '.$type, 'action' => ['type' => $type, ...$destination]]];
        }
        $blockId = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
        $data = ['block_id' => $blockId, 'content' => ['items' => $items]];
        $prepared = app(ContentTabsRuntime::class)->prepare($data, ['page_id' => $page->id, 'page_url' => '/tabs']);
        foreach ($prepared['content']['items'] as $item) {
            $this->assertNotNull($item['button']['presentation'], $item['title']);
        }
        $html = $this->renderBlock($data);
        foreach (array_keys($targets) as $type) {
            $this->assertStringContainsString('>Open '.$type.'</', $html);
        }
        $this->assertStringContainsString('data-form-action-modal-url', $html);
        $this->assertSame($blockId, $prepared['content']['items'][5]['button']['presentation']['context']['block_id']);
        $this->assertSame($page->id, $prepared['content']['items'][5]['button']['presentation']['context']['page_id']);
        $this->assertSame('/tabs', $prepared['content']['items'][5]['button']['presentation']['context']['page_url']);
    }

    private function renderBlock(array $data, bool $preview = false): string
    {
        return view('partials.page-blocks', ['blocks' => [['type' => 'content_tabs', 'data' => $data]], 'context' => ['preview' => $preview]])->render();
    }
}
