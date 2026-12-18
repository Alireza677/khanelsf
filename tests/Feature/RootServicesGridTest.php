<?php

namespace Tests\Feature;

use App\CMS\Capabilities\BlockCapabilityCatalog;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use App\Services\ServiceTemplateContextBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Fixtures\RootServicesGridExample;
use Tests\TestCase;

class RootServicesGridTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_grid_uses_root_pagination_visibility_order_and_real_links_while_children_remain_on_parent(): void
    {
        $roots = RootServicesGridExample::services();
        $child = Service::create(['name' => 'Child must stay on parent', 'slug' => 'child-design', 'parent_id' => $roots[0]->id, 'status' => Service::STATUS_PUBLISHED]);
        Service::create(['name' => 'Hidden draft root', 'slug' => 'hidden-root', 'status' => Service::STATUS_DRAFT]);
        Service::create(['name' => 'Future root', 'slug' => 'future-root', 'status' => Service::STATUS_PUBLISHED, 'published_at' => now()->addDay()]);
        Setting::updateOrCreate(['key' => 'services_per_page'], ['value' => '2']);
        $template = $this->template(RootServicesGridExample::data());
        $first = $this->get('/services')->assertOk()->assertSeeInOrder([$roots[0]->name, $roots[1]->name])
            ->assertDontSee($child->name)->assertDontSee('Hidden draft root')->assertDontSee('Future root')
            ->assertDontSee($roots[2]->name)->assertDontSee('service-archive-group__header', false)
            ->assertSee('data-section-surface="muted"', false)->assertSee('page=2', false);
        $this->assertSame(2, substr_count($first->getContent(), '<article class="shared-collection-card">'));
        $this->assertSame(1, substr_count($first->getContent(), 'shared-collection__pagination"'));
        foreach (array_slice($roots, 0, 2) as $root) {
            $first->assertSee($root->resolveNavigationUrl(), false);
        }
        $this->get('/services?page=2')->assertOk()->assertSee($roots[2]->name)->assertSee($roots[3]->name)->assertDontSee($roots[0]->name);
        $parentContext = app(ServiceTemplateContextBuilder::class)->build($roots[0]);
        $this->assertSame($child->name, $parentContext['relatedServices']->items[0]->title);
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.preview.templates.show', $template))
            ->assertOk()->assertSee('template-content-grid--root-services', false)->assertDontSee($child->name);
    }

    public function test_legacy_grouped_and_other_archive_contexts_ignore_root_settings(): void
    {
        $roots = RootServicesGridExample::services(1);
        $child = Service::create(['name' => 'Grouped child', 'slug' => 'grouped-child', 'parent_id' => $roots[0]->id, 'status' => Service::STATUS_PUBLISHED]);
        $data = RootServicesGridExample::data();
        unset($data['service_layout']);
        $template = $this->template($data);
        foreach ([null, 'grouped', 'invalid'] as $mode) {
            $blocks = $template->blocks;
            $blocks[0]['data']['service_layout'] = $mode;
            $template->update(['blocks' => $blocks]);
            $this->get('/services')->assertOk()->assertSee($child->name)->assertSee('service-archive-group__header', false)
                ->assertDontSee('template-content-grid--root-services', false)->assertDontSee('data-section-layout', false);
        }
        $this->assertStringNotContainsString('data-section-layout', view('partials.blocks.template_content_grid', ['data' => RootServicesGridExample::data(), 'context' => ['type' => 'posts', 'items' => collect()]])->render());
        $schema = app(BlockCapabilityCatalog::class)->schema('template_content_grid', 'template', 'blog_index');
        $this->assertNotContains('service_layout', array_column($schema['fields'], 'path'));
    }

    public function test_editor_saves_reloads_validates_and_switches_modes_without_changing_content(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $template = $this->template(RootServicesGridExample::data(), 'draft');
        $editor = Livewire::test(EditTemplate::class, ['record' => $template->id])->call('save')->assertHasNoFormErrors();
        $saved = $template->fresh()->blocks[0]['data'];
        $this->assertSame(RootServicesGridExample::data()['settings'], $saved['settings']);
        $key = array_key_first($editor->get('data.blocks'));
        $path = "data.blocks.$key.data";
        $editor->set("$path.service_layout", 'grouped')->call('save')->assertHasNoFormErrors();
        $this->assertSame($saved['settings'], $template->fresh()->blocks[0]['data']['settings']);
        $this->assertSame($saved['block_id'], $template->fresh()->blocks[0]['data']['block_id']);
        $editor->set("$path.service_layout", 'root_grid')->call('save')->assertHasNoFormErrors();
        $reload = Livewire::test(EditTemplate::class, ['record' => $template->id]);
        $this->assertSame('root_grid', array_values($reload->get('data.blocks'))[0]['data']['service_layout']);
        $editor->set("$path.service_layout", 'invalid')->call('save')->assertHasFormErrors();
    }

    protected function template(array $data, string $status = 'published'): Template
    {
        return Template::create(['title' => 'Root service example', 'slug' => 'root-service-example', 'type' => 'service_index', 'status' => $status,
            'is_default' => true, 'blocks' => [['type' => 'template_content_grid', 'data' => $data]]]);
    }
}
