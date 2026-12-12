<?php

namespace Tests\Feature;

use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\CTA\CTADataNormalizer;
use App\Filament\Forms\Components\BlockBuilder;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Form;
use App\Models\Page;
use App\Models\Product;
use App\Models\Project;
use App\Models\Service;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

class CTABlueprintPresentationTest extends TestCase
{
    use RefreshDatabase;

    private const ID = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

    public function test_both_editors_save_reload_and_keep_all_hidden_image_and_action_data_across_templates(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $legacy = $this->legacy('image');
        $blocks = [['type' => 'cta', 'data' => $legacy]];
        $page = Page::factory()->create(['blocks' => $blocks]);
        $template = Template::query()->create(['title' => 'CTA', 'slug' => 'blueprint-template', 'type' => 'service_single', 'status' => 'draft', 'blocks' => $blocks]);
        $registry = app(BlockRegistry::class);
        foreach (array_keys(Template::TYPES) as $target) {
            $this->assertContains('cta', $registry->templateKeys($target));
        }
        foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$class, $record]) {
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            $builder = collect($editor->instance()->form->getFlatComponents())->first(fn ($field) => $field instanceof BlockBuilder);
            $this->assertContains('cta', array_map(fn ($block) => $block->getName(), $builder->getBlockPickerBlocks()));
            $this->assertSame($blocks, $record->fresh()->blocks, 'Opening the editor must not rewrite persisted data.');
            $original = app(CTADataNormalizer::class)->normalize($legacy);
            foreach (['blueprint', 'classic', 'image', 'blueprint'] as $variant) {
                $key = array_key_first($editor->get('data.blocks'));
                $path = "data.blocks.{$key}.data";
                $editor->set("{$path}.template", $variant);
                $components = collect($editor->instance()->form->getFlatComponents(withHidden: true));
                $selector = $components->first(fn ($field) => $field->getStatePath() === "{$path}.template");
                $this->assertContains('blueprint', array_keys($selector->getOptions()));
                foreach (['content.media.url' => $variant !== 'image', 'settings.content_width' => $variant !== 'image',
                    'content.eyebrow' => $variant === 'image', 'settings.background' => $variant === 'image',
                    'settings.alignment' => $variant === 'image', 'content.secondary_cta.label' => $variant === 'classic'] as $field => $hidden) {
                    $component = $components->first(fn ($component) => $component->getStatePath() === "{$path}.{$field}");
                    $this->assertNotNull($component, $field);
                    $this->assertSame($hidden, $component->isHidden(), $field);
                }
                $editor->call('save')->assertHasNoFormErrors();
                $saved = $record->fresh()->blocks[0]['data'];
                $this->assertSame($variant, $saved['template']);
                $this->assertSame($original['content'], $saved['content']);
                $this->assertSame($original['settings'], $saved['settings']);
                $this->assertSame(self::ID, $saved['block_id']);
                $this->assertSame(2, $saved['schema_version']);
                $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            }
            $key = array_key_first($editor->get('data.blocks'));
            $editor->set("data.blocks.{$key}.data.settings.background", 'dark')
                ->set("data.blocks.{$key}.data.settings.alignment", 'left')->call('save')->assertHasNoFormErrors();
            $this->assertSame('dark', $record->fresh()->blocks[0]['data']['settings']['background']);
            $this->assertSame('left', $record->fresh()->blocks[0]['data']['settings']['alignment']);
        }
    }

    public function test_classic_and_image_match_frozen_renderer_for_legacy_and_v2_data(): void
    {
        foreach (['classic', 'image'] as $variant) {
            foreach (['default', 'muted', 'dark'] as $background) {
                foreach (['left', 'center'] as $alignment) {
                    $legacy = [...$this->legacy($variant), 'section_background' => $background, 'alignment' => $alignment];
                    foreach ([$legacy, app(CTADataNormalizer::class)->normalize($legacy)] as $data) {
                        $old = Blade::render(file_get_contents(base_path('tests/Fixtures/cta-v2-before-blueprint.blade.php')), ['data' => $data]);
                        $new = $this->render($data);
                        $compact = fn ($html) => preg_replace('/>\s+</u', '><', trim($html));
                        $this->assertSame($compact($old), $compact($new));
                        $this->assertStringNotContainsString('block-cta-blueprint', $new);
                    }
                }
            }
        }
    }

    public function test_blueprint_renders_optional_content_and_omits_empty_or_unavailable_controls(): void
    {
        $normalizer = app(CTADataNormalizer::class);
        $data = $normalizer->normalize($this->legacy('classic'));
        $data['template'] = 'blueprint';
        foreach (['default', 'muted', 'dark'] as $background) {
            foreach (['left', 'center'] as $alignment) {
                $data['settings']['background'] = $background;
                $data['settings']['alignment'] = $alignment;
                $html = $this->render($data);
                foreach (['block-cta-blueprint--'.$background, 'Eyebrow', 'CTA title', 'CTA description', 'href="/primary"', 'href="/secondary"'] as $expected) {
                    $this->assertStringContainsString($expected, $html);
                }
                $this->assertStringNotContainsString('/retained.jpg', $html);
                $this->assertStringNotContainsString('max-width: 640px', $html);
            }
        }
        $data['content'] = ['title' => 'Safe <title>', 'description' => '<p>Read <strong>this</strong></p><script>unsafe()</script>',
            'primary_cta' => ['label' => 'Unsafe', 'action' => ['type' => 'custom_url', 'value' => 'javascript:alert(1)']]];
        $html = $this->render($data);
        $this->assertStringContainsString('Safe &lt;title&gt;', $html);
        $this->assertStringContainsString('<strong>this</strong>', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('__actions', $html);
        $this->assertStringNotContainsString('>Unsafe<', $html);
        $this->assertStringNotContainsString('block-eyebrow', $html);
        $draft = Page::factory()->draft()->create();
        foreach ([null, ['type' => 'page', 'reference_id' => 99999], ['type' => 'page', 'reference_id' => $draft->id], ['type' => 'unsupported']] as $action) {
            $html = $this->render(['schema_version' => 2, 'template' => 'blueprint', 'content' => ['title' => 'Still visible', 'primary_cta' => ['label' => 'Unavailable', 'action' => $action],
                'secondary_cta' => ['label' => 'Secondary', 'action' => ['type' => 'custom_url', 'value' => '/secondary']]]]);
            $this->assertStringContainsString('Still visible', $html);
            $this->assertStringNotContainsString('Unavailable', $html);
            $this->assertStringContainsString('href="/secondary"', $html);
        }
        foreach ([[], ['media' => ['url' => '/hidden.jpg']], ['description' => '<p>&nbsp;</p>'], ['primary_cta' => ['label' => 'Invalid', 'action' => null]]] as $content) {
            $html = $this->render(['schema_version' => 2, 'template' => 'blueprint', 'content' => $content]);
            $this->assertStringNotContainsString('<section', $html);
        }
    }

    public function test_blueprint_uses_existing_entity_value_preview_and_form_page_modal_contracts(): void
    {
        $page = Page::factory()->published()->create();
        $project = Project::factory()->published()->create();
        $product = Product::factory()->published()->create();
        $service = Service::query()->create(['name' => 'CTA Service', 'slug' => 'blueprint-service', 'status' => Service::STATUS_ACTIVE]);
        $targets = [
            'page' => ['reference_id' => $page->id], 'project' => ['reference_id' => $project->id],
            'product' => ['reference_id' => $product->id], 'service' => ['reference_id' => $service->id],
            'anchor' => ['value' => 'engineering-roadmap'], 'custom_url' => ['value' => '/details'],
            'email' => ['value' => 'info@example.com'], 'phone' => ['value' => '+989121234567'],
        ];
        foreach ($targets as $type => $target) {
            $data = ['schema_version' => 2, 'template' => 'blueprint', 'content' => ['title' => 'Title', 'primary_cta' => ['label' => 'Open '.$type, 'action' => ['type' => $type, ...$target]]]];
            $blueprint = $this->render($data);
            $classic = $this->render([...$data, 'template' => 'classic']);
            preg_match('/href="([^"]+)"/', $blueprint, $newLink);
            preg_match('/href="([^"]+)"/', $classic, $oldLink);
            $this->assertSame($oldLink[1], $newLink[1], $type);
            $this->assertStringContainsString('>Open '.$type.'</a>', $blueprint);
        }
        $previewData = ['schema_version' => 2, 'template' => 'blueprint', 'content' => ['title' => 'Preview', 'primary_cta' => ['label' => 'Page', 'action' => ['type' => 'page', 'reference_id' => $page->id]]]];
        $this->assertStringContainsString(route('admin.preview.pages.show', $page, absolute: false), $this->render($previewData, true));
        foreach (['page', 'modal'] as $display) {
            $form = Form::query()->create(['name' => 'Blueprint form', 'slug' => 'blueprint-'.$display, 'status' => 'published', 'display_mode' => $display,
                'schema_version' => 1, 'schema' => ['fields' => [['name' => 'email', 'label' => 'Email', 'type' => 'email']]]]);
            $data = ['block_id' => self::ID, 'schema_version' => 2, 'template' => 'blueprint', 'content' => ['title' => 'Form',
                'primary_cta' => ['label' => 'Open form', 'action' => ['type' => 'form', 'reference_id' => $form->id, 'display' => $display]]]];
            $html = $this->render($data);
            $this->assertStringContainsString('action="'.route('forms.context', $form->slug).'"', $html);
            $this->assertStringContainsString('name="_context_block_id" value="'.self::ID.'"', $html);
            $this->assertStringContainsString('name="_context_page_url" value="/blueprint-source"', $html);
            $this->assertStringContainsString('>Open form</button>', $html);
            $this->assertSame($display === 'modal', str_contains($html, 'data-form-action-modal-url'));
            if ($display === 'modal') {
                $this->assertStringContainsString('aria-haspopup="dialog"', $html);
                $this->post(route('forms.modal', $form->slug), ['_context_page_id' => $page->id, '_context_page_url' => '/blueprint-source', '_context_block_id' => self::ID])
                    ->assertOk()->assertSee('name="email"', false);
            } else {
                $this->post(route('forms.context', $form->slug), ['_context_page_id' => $page->id, '_context_page_url' => '/blueprint-source', '_context_block_id' => self::ID])
                    ->assertRedirect(route('forms.show', $form->slug));
            }
            $this->assertSame(self::ID, session("forms.attribution.{$form->id}.block_id"));
        }
    }

    private function render(array $data, bool $preview = false): string
    {
        return view('partials.blocks.cta', ['data' => $data, 'context' => ['page_url' => '/blueprint-source', 'preview' => $preview]])->render();
    }

    private function legacy(string $template): array
    {
        return ['block_id' => self::ID, 'cta_template' => $template, 'title' => 'CTA title', 'eyebrow' => 'Eyebrow', 'description' => 'CTA description',
            'button_label' => 'Primary', 'button_url' => '/primary', 'secondary_button_label' => 'Secondary', 'secondary_button_url' => '/secondary',
            'background_image' => '/retained.jpg', 'content_width' => 640, 'section_background' => 'muted', 'alignment' => 'center', 'heading_tag' => 'h3',
            'background_image_width_value' => 85, 'background_image_width_unit' => '%', 'background_image_height_value' => 460, 'background_image_height_unit' => 'px', 'background_image_fit' => 'contain',
            'background_image_mobile_width_value' => 100, 'background_image_mobile_width_unit' => '%', 'background_image_mobile_height_value' => 320, 'background_image_mobile_height_unit' => 'px', 'background_image_mobile_fit' => 'cover'];
    }
}
