<?php

namespace Tests\Feature;

use App\CMS\Blocks\FeatureGrid\FeatureGridRuntime;
use App\Contracts\VideoProviderAdapter;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Media\BlockMediaReferences;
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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class FeatureGridPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_editors_keep_cards_media_and_dynamic_configuration_across_every_variant(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Storage::fake('public');
        $media = Media::query()->create(['model_type' => User::class, 'model_id' => auth()->id(), 'collection_name' => 'media_library', 'name' => 'Library',
            'file_name' => 'editor.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 100, 'manipulations' => [],
            'custom_properties' => [], 'generated_conversions' => [], 'responsive_images' => []]);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), 'image');
        $project = Project::factory()->published()->create();
        $data = ['section_title' => 'Section', 'items' => [['title' => 'Card', 'icon' => 'icon-ruler', 'image' => '/legacy.png',
            'card_background' => 'dark', 'button_label' => 'Open', 'button_url' => '/details'],
            ['title' => 'Library card', 'media_id' => $media->id, 'image' => $media->getUrl()]],
            'dynamic_source' => 'projects', 'dynamic_button_overrides' => [['record_id' => $project->id, 'button_label' => 'Specific']],
            'dynamic_rows' => 2, 'dynamic_columns' => 2, 'video_limit' => 9, 'video_sort' => 'oldest', 'show_numbers' => true,
        ];
        $blocks = [['type' => 'feature_grid', 'data' => $data]];
        $page = Page::factory()->create(['blocks' => $blocks]);
        $template = Template::query()->create(['title' => 'Grid', 'slug' => 'presentation-grid', 'type' => 'service_single', 'status' => 'draft', 'blocks' => $blocks]);
        foreach ([[EditPage::class, $page], [EditTemplate::class, $template]] as [$class, $record]) {
            $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            $this->assertSame($blocks, $record->fresh()->blocks);
            $canonical = null;
            foreach (['bento_grid', 'horizontal_cards', 'default', 'icon_list'] as $variant) {
                $key = array_key_first($editor->get('data.blocks'));
                $path = "data.blocks.{$key}.data";
                $editor->set("{$path}.settings.variant", $variant);
                $itemKey = array_key_first($editor->get("{$path}.content.items"));
                $backgroundField = collect($editor->instance()->form->getFlatComponents(withHidden: true))->first(fn ($field) => $field->getStatePath() === "{$path}.content.items.{$itemKey}.card_background");
                $this->assertNotNull($backgroundField);
                $this->assertSame($variant !== 'bento_grid', $backgroundField->isHidden());
                $editor->call('save')->assertHasNoFormErrors();
                $saved = $record->fresh()->blocks[0]['data'];
                $this->assertSame($variant, $saved['settings']['variant']);
                $this->assertTrue($saved['settings']['show_numbers']);
                $this->assertSame('dark', $saved['content']['items'][0]['card_background']);
                $this->assertSame('/legacy.png', $saved['content']['items'][0]['image']);
                $this->assertSame($media->id, $saved['content']['items'][1]['media_id']);
                $this->assertSame('projects', $saved['content']['dynamic_source']);
                $this->assertSame('Specific', $saved['content']['dynamic_button_overrides'][0]['button_label']);
                $this->assertSame(9, $saved['settings']['video_limit']);
                $this->assertSame('oldest', $saved['content']['video_sort']);
                if ($canonical !== null) {
                    $this->assertSame($canonical['content'], $saved['content']);
                    $this->assertSame($canonical['block_id'], $saved['block_id']);
                }
                $canonical = $saved;
                $editor = Livewire::test($class, ['record' => $record->getRouteKey()])->assertOk();
            }
            $key = array_key_first($editor->get('data.blocks'));
            $itemKeys = array_keys($editor->get("data.blocks.{$key}.data.content.items"));
            $editor->callFormComponentAction("blocks.{$key}.data.content.items", 'reorder', arguments: ['items' => array_reverse($itemKeys)])
                ->call('save')->assertHasNoFormErrors();
            $canonical['content']['items'] = array_reverse($canonical['content']['items']);
            $editor->set("data.blocks.{$key}.data.content.items_mode", 'dynamic')->set("data.blocks.{$key}.data.settings.variant", 'bento_grid')
                ->call('save')->assertHasNoFormErrors();
            $saved = $record->fresh()->blocks[0]['data'];
            $this->assertSame('dynamic', $saved['content']['items_mode']);
            $this->assertSame($canonical['content']['items'], $saved['content']['items']);
        }
    }

    public function test_library_references_alt_and_form_actions_survive_the_new_presentations(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $media = Media::query()->create(['model_type' => User::class, 'model_id' => $user->id, 'collection_name' => 'media_library', 'name' => 'Guide',
            'file_name' => 'guide.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 100, 'manipulations' => [],
            'custom_properties' => ['alt_text' => 'Shared guide alt'], 'generated_conversions' => [], 'responsive_images' => []]);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), 'image');
        $form = Form::query()->create(['name' => 'Contact', 'slug' => 'grid-contact', 'status' => 'published', 'display_mode' => 'modal']);
        $draft = Page::factory()->draft()->create();
        foreach (['horizontal_cards', 'bento_grid'] as $variant) {
            $data = ['block_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'settings' => ['variant' => $variant, 'show_numbers' => true], 'content' => ['items' => [
                ['title' => 'Library', 'image' => $media->getUrl(), 'media_id' => $media->id, 'card_background' => 'dark', 'button_label' => 'Contact', 'action' => ['type' => 'form', 'reference_id' => $form->id, 'display' => 'modal']],
                ['title' => 'Missing media', 'media_id' => 99999, 'image' => '/stale.png', 'button_label' => 'Unsafe', 'action' => ['type' => 'custom_url', 'value' => 'javascript:alert(1)']],
                ['title' => 'Draft target', 'button_label' => 'Unavailable', 'action' => ['type' => 'page', 'reference_id' => $draft->id]],
                ['title' => 'No optional content'],
            ]]];
            $html = $this->renderBlock($data);
            foreach (['alt="Shared guide alt"', 'Library', 'Missing media', 'Draft target', 'No optional content', 'data-form-action-modal-url'] as $expected) {
                $this->assertStringContainsString($expected, $html);
            }
            foreach (['/stale.png', '>Unsafe</', '>Unavailable</'] as $excluded) {
                $this->assertStringNotContainsString($excluded, $html);
            }
            $this->assertSame($variant === 'horizontal_cards' ? 4 : 0, substr_count($html, 'class="feature-grid-card__number"'));
            $data['settings']['show_numbers'] = false;
            $this->assertStringNotContainsString('class="feature-grid-card__number"', $this->renderBlock($data));
            $refs = app(BlockMediaReferences::class);
            $blocks = [['type' => 'feature_grid', 'data' => $data]];
            $this->assertSame([$media->id, 99999], $refs->referenceIds($blocks));
            $found = $refs->inspect($blocks, $media);
            $this->assertTrue($found[0]['supported']);
            $this->assertSame('0.data.content.items.0.image', $found[0]['paired_path']);
        }
        foreach (['default', 'icon_list'] as $variant) {
            $data['settings']['variant'] = $variant;
            $this->assertStringContainsString('alt="Shared guide alt"', $this->renderBlock($data));
        }
    }

    public function test_posts_projects_and_videos_support_both_variants_without_changing_query_limits_or_video_contract(): void
    {
        Post::factory()->count(3)->published()->create();
        Project::factory()->count(3)->published()->create();
        $real = new AparatVideoProvider;
        $this->mock(VideoProviderAdapter::class, function ($mock) use ($real): void {
            $mock->shouldReceive('parseUrl')->andReturnUsing($real->parseUrl(...));
            $mock->shouldReceive('trustedThumbnailUrl')->andReturnUsing($real->trustedThumbnailUrl(...));
            $mock->shouldReceive('embedUrl')->andReturnUsing($real->embedUrl(...));
            $mock->shouldReceive('fetchMetadata')->andReturn([]);
        });
        Http::fake();
        app(SettingsService::class)->set('video_library_enabled', true);
        foreach (range(1, 3) as $index) {
            Video::create(['title' => 'Video '.$index, 'slug' => 'grid-video-'.$index, 'source_url' => 'https://aparat.com/v/grid'.$index, 'status' => 'published', 'duration_seconds' => 65]);
        }
        foreach (['posts', 'projects', 'videos'] as $source) {
            $base = ['content' => ['items_mode' => 'dynamic', 'dynamic_source' => $source], 'settings' => ['dynamic_rows' => 1, 'dynamic_columns' => 2, 'video_limit' => 2]];
            $baseline = app(FeatureGridRuntime::class)->prepare($base);
            foreach (['horizontal_cards', 'bento_grid'] as $variant) {
                $base['settings']['variant'] = $variant;
                $grid = app(FeatureGridRuntime::class)->prepare($base);
                $this->assertCount(2, $grid['items']);
                $this->assertSame($baseline['items'], $grid['items']);
                $html = $this->renderBlock($base);
                $this->assertSame(2, substr_count($html, '<article'));
                if ($source === 'videos') {
                    $this->assertSame(2, substr_count($html, 'data-feature-video-play'));
                    $this->assertStringNotContainsString('<iframe', $html);
                    $static = ['content' => ['items' => [['media_type' => 'video', 'video_id' => Video::query()->first()->id, 'video_text_mode' => 'custom', 'title' => 'Custom video']]], 'settings' => ['variant' => $variant]];
                    $this->assertStringContainsString('Custom video', $this->renderBlock($static));
                }
            }
        }
        Http::assertNothingSent();
    }

    public function test_old_card_markup_remains_equal_and_new_counts_need_no_optional_media(): void
    {
        foreach (['default', 'icon_list'] as $variant) {
            $data = ['items' => [['title' => 'Existing', 'description' => '<p>Copy</p>', 'icon' => 'heroicon-o-home', 'button_label' => 'Open', 'button_url' => '/details']], 'variant' => $variant];
            $grid = app(FeatureGridRuntime::class)->prepare($data);
            $old = Blade::render(file_get_contents(base_path('tests/Fixtures/feature-grid-v1-cards.blade.php')), compact('grid'));
            $new = view('partials.blocks.feature-grid.cards', compact('grid'))->render();
            $compact = fn ($value) => preg_replace('/>\s+</u', '><', trim($value));
            $this->assertSame($compact($old), $compact($new));
        }
        foreach (['horizontal_cards', 'bento_grid'] as $variant) {
            foreach ([1, 2, 3, 4, 5, 7] as $count) {
                $html = $this->renderBlock(['settings' => ['variant' => $variant], 'content' => ['items' => array_fill(0, $count, ['title' => 'Only text'])]]);
                $this->assertSame($count, substr_count($html, '<article'));
                $this->assertStringNotContainsString('class="feature-grid-card__media"', $html);
            }
        }
    }

    private function renderBlock(array $data): string
    {
        return view('partials.blocks.feature_grid', ['data' => $data])->render();
    }
}
