<?php

namespace Tests\Feature;

use App\CMS\Blocks\BlockRegistry;
use App\Filament\Forms\Components\BlockBuilder;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Media\BlockMediaReferences;
use App\Media\MediaInUseException;
use App\Models\Media;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use App\Services\SeoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FaqPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_editors_adapt_only_in_memory_then_save_reload_and_keep_hidden_media_and_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $media = $this->media();
        $legacy = ['block_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'section_title' => 'FAQ', 'items' => [['question' => 'First', 'answer' => 'One'], ['question' => 'Second', 'answer' => 'Two']]];
        $blocks = [['type' => 'faq', 'data' => $legacy]];
        $page = Page::factory()->create(['blocks' => $blocks]);
        $template = Template::query()->create(['title' => 'FAQ', 'slug' => 'faq-extension', 'type' => 'service_single', 'status' => 'draft', 'blocks' => $blocks]);
        $registry = app(BlockRegistry::class);
        $this->assertSame(['default', 'split'], array_keys($registry->find('faq')->templates()));
        $this->assertSame(1, $registry->find('faq')->version());
        // FAQ previously had no target restriction. Preserve that eligibility.
        foreach (array_keys(Template::TYPES) as $target) {
            $this->assertContains('faq', $registry->templateKeys($target));
        }
        foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$class, $record]) {
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            $builder = collect($editor->instance()->form->getFlatComponents())->first(fn ($field) => $field instanceof BlockBuilder);
            $this->assertSame(1, count(array_filter($builder->getBlockPickerBlocks(), fn ($block) => $block->getName() === 'faq')));
            $this->assertSame($blocks, $record->fresh()->blocks);
            $key = array_key_first($editor->get('data.blocks'));
            $path = "data.blocks.{$key}.data";
            $this->assertSame('FAQ', $editor->get("{$path}.content.title"));
            $editor->set("{$path}.content.media_id", $media->id)->set("{$path}.settings.intro_position", 'end')
                ->set("{$path}.settings.first_open", true)->set("{$path}.settings.alignment", 'left');
            $canonical = null;
            foreach (['split', 'default', 'split'] as $variant) {
                $key = array_key_first($editor->get('data.blocks'));
                $path = "data.blocks.{$key}.data";
                $editor->set("{$path}.template", $variant);
                $picker = collect($editor->instance()->form->getFlatComponents(withHidden: true))->first(fn ($field) => $field->getStatePath() === "{$path}.content.media_id");
                $this->assertNotNull($picker);
                $this->assertSame($variant !== 'split', $picker->isHidden());
                $editor->call('save')->assertHasNoFormErrors();
                $saved = $record->fresh()->blocks[0]['data'];
                $this->assertSame($legacy['block_id'], $saved['block_id']);
                $this->assertSame($variant, $saved['template']);
                $this->assertSame($media->id, $saved['content']['media_id']);
                $this->assertSame('end', $saved['settings']['intro_position']);
                $this->assertSame('left', $saved['settings']['alignment']);
                $this->assertTrue($saved['settings']['first_open']);
                $this->assertSame($legacy['items'], $saved['content']['items']);
                if ($canonical !== null) {
                    $this->assertSame($canonical['content'], $saved['content']);
                    $this->assertSame($canonical['settings'], $saved['settings']);
                }
                $canonical = $saved;
                $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            }
            $key = array_key_first($editor->get('data.blocks'));
            $repeater = "blocks.{$key}.data.content.items";
            $itemKeys = array_keys($editor->get("data.{$repeater}"));
            $editor->callFormComponentAction($repeater, 'reorder', arguments: ['items' => array_reverse($itemKeys)])
                ->call('save')->assertHasNoFormErrors();
            $this->assertSame(array_reverse($legacy['items']), $record->fresh()->blocks[0]['data']['content']['items']);
            $editor->callFormComponentAction($repeater, 'delete', arguments: ['item' => $itemKeys[0]])
                ->call('save')->assertHasNoFormErrors();
            $this->assertCount(1, $record->fresh()->blocks[0]['data']['content']['items']);
            $editor->callFormComponentAction($repeater, 'add');
            $this->assertCount(2, $editor->get("data.{$repeater}"));
            $editor->callFormComponentAction('blocks', 'add', arguments: ['block' => 'faq']);
            $added = array_values($editor->get('data.blocks'))[1]['data'];
            $this->assertSame('default', $added['template']);
            $this->assertFalse($added['settings']['first_open']);
        }
    }

    public function test_default_matches_frozen_blade_for_legacy_and_canonical_data(): void
    {
        foreach (['default', 'muted', 'dark'] as $background) {
            foreach (['center', 'left'] as $alignment) {
                foreach ([0, 1, 5] as $count) {
                    $data = ['eyebrow' => 'Intro', 'section_title' => 'FAQ', 'section_description' => '<p>Description</p>', 'heading_tag' => 'h3',
                        'section_background' => $background, 'alignment' => $alignment,
                        'items' => array_fill(0, $count, ['question' => 'Question?', 'answer' => '<p>Answer <strong>text</strong></p>'])];
                    $old = Blade::render(file_get_contents(base_path('tests/Fixtures/faq-v0-default.blade.php')), ['data' => $data]);
                    $canonical = app(BlockRegistry::class)->find('faq')->normalize($data);
                    foreach ([$data, $canonical] as $input) {
                        $new = view('partials.blocks.faq', ['data' => $input])->render();
                        $compact = fn ($html) => preg_replace(['/\s+>/', '/>\s+</u'], ['>', '><'], trim($html));
                        $this->assertSame($compact($old), $compact($new));
                        $this->assertStringNotContainsString(' open', $new);
                        $this->assertStringNotContainsString('block-faq-section--split', $new);
                    }
                }
            }
        }
    }

    public function test_split_renders_ssr_safe_content_unique_references_and_optional_intro_in_production_and_preview(): void
    {
        foreach ([0, 1, 8] as $count) {
            $data = ['template' => 'split', 'block_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'settings' => ['first_open' => true],
                'content' => ['items' => array_fill(0, $count, ['question' => 'Question <unsafe>', 'answer' => '<p>Answer <strong>text</strong></p><script>unsafe()</script>'])]];
            foreach ([false, true] as $preview) {
                $html = view('partials.page-blocks', ['blocks' => [['type' => 'faq', 'data' => $data], ['type' => 'faq', 'data' => $data]], 'context' => ['preview' => $preview]])->render();
                $this->assertSame($count * 2, substr_count($html, '<details'));
                $this->assertSame($count * 2, substr_count($html, 'Question &lt;unsafe&gt;'));
                $this->assertSame($count * 2, substr_count($html, '<strong>text</strong>'));
                $this->assertSame($count > 0 ? 2 : 0, preg_match_all('/<details[^>]+\bopen\b/', $html));
                $this->assertStringNotContainsString('<script', $html);
                $this->assertStringNotContainsString('__heading', $html);
                $this->assertStringNotContainsString('--with-intro', $html);
                preg_match_all('/\bid="([^"]+)"/', $html, $ids);
                $this->assertCount($count * 4, array_unique($ids[1]));
                preg_match_all('/aria-(?:controls|labelledby)="([^"]+)"/', $html, $targets);
                $this->assertEqualsCanonicalizing($ids[1], $targets[1]);
            }
        }
        foreach (['eyebrow', 'title', 'description'] as $field) {
            $html = view('partials.blocks.faq', ['data' => ['template' => 'split', 'content' => [$field => 'Intro only']]])->render();
            $this->assertStringContainsString('--with-intro', $html);
            $this->assertStringNotContainsString('<img', $html);
        }
        $emptyRichText = view('partials.blocks.faq', ['data' => ['template' => 'split', 'content' => ['description' => '<p>&nbsp;</p>']]])->render();
        $this->assertStringNotContainsString('--with-intro', $emptyRichText);
    }

    public function test_media_resolution_audit_deletion_guard_and_seo_are_shared_and_variant_independent(): void
    {
        $media = $this->media();
        $data = ['template' => 'split', 'content' => ['media_id' => $media->id, 'items' => [['question' => 'Question', 'answer' => 'Answer']]]];
        $html = view('partials.blocks.faq', ['data' => $data])->render();
        $this->assertStringContainsString('alt="Engineering plan"', $html);
        $this->assertStringContainsString($media->getUrl(), $html);
        $this->assertStringContainsString('--with-intro', $html);
        $blocks = [['type' => 'faq', 'data' => $data]];
        $refs = app(BlockMediaReferences::class);
        $this->assertSame([$media->id], $refs->referenceIds($blocks));
        $found = $refs->inspect($blocks, $media);
        $this->assertCount(1, $found);
        $this->assertTrue($found[0]['supported']);
        $this->assertSame('0.data.content.media_id', $found[0]['path']);
        $page = Page::factory()->create(['blocks' => $blocks]);
        $schema = app(SeoService::class)->forPage($page)->schema;
        $page->blocks = [['type' => 'faq', 'data' => [...$data, 'template' => 'default']]];
        $this->assertSame($schema, app(SeoService::class)->forPage($page)->schema);
        $page->save();
        $this->assertStringNotContainsString('FAQPage', json_encode($schema));
        $this->assertStringNotContainsString('application/ld+json', $html);
        try {
            $media->delete();
            $this->fail('A referenced FAQ image must be protected by the shared guard.');
        } catch (MediaInUseException) {
            $this->assertNotNull($media->fresh());
        }
        Storage::disk('public')->delete($media->getPathRelativeToRoot());
        foreach ([$media->id, 99999, null] as $id) {
            $data['content']['media_id'] = $id;
            $html = view('partials.blocks.faq', ['data' => $data])->render();
            $this->assertStringNotContainsString('<img', $html);
            $this->assertStringNotContainsString('--with-intro', $html);
            $this->assertStringContainsString('Answer', $html);
        }
        $data['content']['media_id'] = $media->id;
        $data['template'] = 'default';
        $this->assertStringNotContainsString('<img', view('partials.blocks.faq', ['data' => $data])->render());
    }

    private function media(): Media
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $media = Media::query()->create(['model_type' => User::class, 'model_id' => $user->id, 'collection_name' => 'media_library', 'name' => 'Plan',
            'file_name' => 'plan.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 100, 'manipulations' => [],
            'custom_properties' => ['alt_text' => 'Engineering plan'], 'generated_conversions' => [], 'responsive_images' => []]);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), 'image');

        return $media;
    }
}
