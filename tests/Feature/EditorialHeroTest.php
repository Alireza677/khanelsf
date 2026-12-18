<?php

namespace Tests\Feature;

use App\CMS\Blocks\Hero\HeroDataNormalizer;
use App\CMS\Capabilities\BlockCapabilityCatalog;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Form;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Fixtures\EditorialHeroExample;
use Tests\TestCase;

class EditorialHeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_optional_contract_and_shared_markup_remain_unchanged_without_selection(): void
    {
        $normalizer = app(HeroDataNormalizer::class);
        foreach (['default', 'hero_1', 'hero_2', 'hero_3'] as $template) {
            $data = EditorialHeroExample::data();
            unset($data['settings']['design_preset'], $data['settings']['section_layout']);
            $data['template'] = $template;
            $baseline = $normalizer->normalize($data);
            foreach ([null, '', [], 'unknown'] as $choice) {
                $input = $baseline;
                $input['settings']['design_preset'] = $choice;
                $input['settings']['section_layout'] = ['surface' => [], 'pattern' => 'bad'];
                $this->assertSame($baseline, $normalizer->normalize($input));
            }
        }
        foreach (['default', 'split', 'modern-split', 'cover', 'minimal', 'centered', 'compact'] as $variant) {
            $hero = ['title' => 'Shared presentation', 'variant' => $variant, 'eyebrow' => 'Label', 'image' => ['url' => '/existing.png', 'alt' => 'Existing'], 'primary_action' => ['label' => 'Action', 'presentation' => ['kind' => 'link', 'href' => '/details']]];
            $before = Blade::render(file_get_contents(base_path('tests/Fixtures/shared-hero-before-editorial.blade.php')), compact('hero'));
            $after = view('partials.presentations.hero', compact('hero'))->render();
            $canonical = function (string $html): string {
                $dom = new \DOMDocument;
                $previous = libxml_use_internal_errors(true);
                $dom->loadHTML('<?xml encoding="UTF-8">'.preg_replace('/>\s+</', '><', trim($html)), LIBXML_NONET);
                libxml_clear_errors();
                libxml_use_internal_errors($previous);

                return $dom->saveHTML();
            };
            $this->assertSame($canonical($before), $canonical($after), $variant);
        }
    }

    public function test_both_editors_save_reload_switch_and_restore_all_content_media_and_manual_settings(): void
    {
        Storage::fake('public');
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        $media = EditorialHeroExample::media($user);
        foreach (['hero_1', 'hero_2'] as $templateKey) {
            $data = EditorialHeroExample::data($media);
            unset($data['settings']['design_preset']);
            $data['template'] = $templateKey;
            $data['settings'] += ['background_treatment' => 'animated_paths', 'height' => ['desktop' => 650, 'mobile' => 510], 'alignment' => 'center', 'media' => ['desktop' => ['width' => ['value' => 90, 'unit' => '%'], 'fit' => 'cover']]];
            $blocks = [['type' => 'hero', 'data' => $data]];
            $page = Page::factory()->create(['blocks' => $blocks]);
            $template = Template::create(['title' => 'Editorial hero', 'slug' => 'editorial-hero-'.$templateKey, 'type' => 'service_single', 'status' => 'draft', 'blocks' => $blocks]);
            foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$class, $record]) {
                $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->call('save')->assertHasNoFormErrors();
                $baseline = $record->fresh()->blocks[0]['data'];
                $key = array_key_first($editor->get('data.blocks'));
                $path = "data.blocks.{$key}.data";
                $editor->set("{$path}.settings.design_preset", 'editorial_split_hero')->call('save')->assertHasNoFormErrors();
                $saved = $record->fresh()->blocks[0]['data'];
                $this->assertSame($baseline['content'], $saved['content']);
                $this->assertSame($baseline['template'], $saved['template']);
                $this->assertSame($baseline['block_id'], $saved['block_id']);
                unset($saved['settings']['design_preset']);
                $this->assertSame($baseline, $saved);
                $editor = Livewire::test($class, ['record' => $record->getRouteKey()]);
                $key = array_key_first($editor->get('data.blocks'));
                $path = "data.blocks.{$key}.data";
                $editor->assertSet("{$path}.settings.design_preset", 'editorial_split_hero')->set("{$path}.settings.design_preset", '')->call('save')->assertHasNoFormErrors();
                $this->assertSame($baseline, $record->fresh()->blocks[0]['data']);
                $editor->set("{$path}.settings.design_preset", 'unknown')->call('save')->assertHasFormErrors([substr("{$path}.settings.design_preset", 5)]);
            }
        }
    }

    public function test_preview_production_library_media_actions_and_catalog_share_existing_paths(): void
    {
        Storage::fake('public');
        $media = EditorialHeroExample::media(User::factory()->create());
        $form = Form::create(['name' => 'Contact', 'slug' => 'editorial-hero-contact', 'status' => 'published', 'display_mode' => 'modal']);
        foreach (['default', 'hero_1', 'hero_2', 'hero_3'] as $template) {
            $data = EditorialHeroExample::data($media);
            $data['template'] = $template;
            $data['content']['secondary_cta'] = ['label' => 'Contact form', 'action' => ['type' => 'form', 'reference_id' => $form->id, 'display' => 'modal']];
            foreach ([false, true] as $preview) {
                $html = view('partials.page-blocks', ['blocks' => [['type' => 'hero', 'data' => $data]], 'context' => ['preview' => $preview]])->render();
                foreach (['data-design-preset="editorial_split_hero"', 'data-section-pattern="fading_blueprint"', 'alt="نمودار نمونه سازه سبک فولادی"', 'href="/example-estimate"', 'data-form-action-modal-url'] as $expected) {
                    $this->assertStringContainsString($expected, $html, $template);
                }
                $this->assertStringNotContainsString('background-image:', $html);
                $this->assertStringNotContainsString('data-hero-template-2-button', $html);
            }
        }
        foreach (['page', 'template'] as $context) {
            $schema = app(BlockCapabilityCatalog::class)->schema('hero', $context, $context === 'page' ? 'page' : 'service_single');
            $fields = collect($schema['fields'])->keyBy('path');
            $this->assertSame('complete', $schema['completeness']);
            $this->assertContains('editorial_split_hero', $fields['settings.design_preset']['allowed_values']);
            $this->assertArrayHasKey('settings.section_layout.pattern', $fields->all());
        }
    }
}
