<?php

namespace Tests\Feature;

use App\Filament\Forms\Components\BlockBuilder;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Template;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Fixtures\CachedBlockBuilderComponent;
use Tests\TestCase;

class BlockBuilderSchemaCacheTest extends TestCase
{
    use RefreshDatabase;

    private function host(): CachedBlockBuilderComponent
    {
        $host = new CachedBlockBuilderComponent;
        $host->form->fill(['target' => 'first', 'blocks' => [
            ['type' => 'card', 'data' => ['title' => 'First', 'secret' => 'hidden-first', 'show_secret' => false, 'requires_action' => true, 'action' => ['type' => 'custom_url', 'value' => '/first']]],
            ['type' => 'card', 'data' => ['title' => 'Second', 'secret' => 'hidden-second', 'show_secret' => false, 'requires_action' => false, 'action' => null]],
        ]]);

        return $host;
    }

    private function builder(CachedBlockBuilderComponent $host): BlockBuilder
    {
        return $host->form->getComponents()[0];
    }

    public function test_schema_is_built_once_per_context_and_copies_are_independent(): void
    {
        $host = $this->host();
        $builder = $this->builder($host);
        $built = $host->schemaBuilds;
        $first = $builder->getChildComponents()[0];
        $second = $builder->getChildComponents()[0];
        $this->assertSame($built, $host->schemaBuilds);
        $this->assertNotSame($first, $second);
        $fields = $first->getChildComponents();
        $otherFields = $second->getChildComponents();
        $this->assertNotSame($fields[0], $otherFields[0]);
        $fields[0]->label('Mutated copy');
        $this->assertNotSame('Mutated copy', $otherFields[0]->getLabel());
        $firstActionContainer = $fields[5]->getChildComponents()[0];
        $otherActionContainer = $otherFields[5]->getChildComponents()[0];
        $firstAction = $firstActionContainer->getAction('marker');
        $otherAction = $otherActionContainer->getAction('marker');
        $this->assertNotSame($firstAction, $otherAction);
        $this->assertSame($firstActionContainer, $firstAction->getComponent());
        $this->assertSame($otherActionContainer, $otherAction->getComponent());
        $firstAction->label('Changed action');
        $this->assertSame('Original action', $otherAction->getLabel());

        $host->data['target'] = 'second';
        $builder->getChildComponents();
        $this->assertSame(++$built, $host->schemaBuilds);
        $host->data['blocks']['new'] = ['type' => 'legacy', 'data' => []];
        $builder->getChildComponents();
        $this->assertSame(++$built, $host->schemaBuilds);
        config(['cms.hero_v2_editor_runtime' => ! config('cms.hero_v2_editor_runtime')]);
        $builder->getChildComponents();
        $this->assertSame(++$built, $host->schemaBuilds);

        $clone = $builder->getClone();
        $clone->getChildComponents();
        $this->assertSame(++$built, $host->schemaBuilds);
        $builder->getChildComponents();
        $this->assertSame($built, $host->schemaBuilds);

        $request = app('request');
        try {
            app()->instance('request', Request::create('/another-request'));
            $builder->getChildComponents();
            $this->assertSame(++$built, $host->schemaBuilds);
        } finally {
            app()->instance('request', $request);
        }

        $otherHost = $this->host();
        $this->assertSame('First', array_values($otherHost->data['blocks'])[0]['data']['title']);
        $builder->blocks([TextInput::make('replacement')]);
        $this->assertSame('replacement', $builder->getChildComponents()[0]->getName());
    }

    public function test_hidden_values_and_component_bound_validation_closures_use_the_correct_item(): void
    {
        $host = $this->host();
        $keys = array_keys($host->data['blocks']);
        $state = $host->form->getState();
        $this->assertSame(['First', 'Second'], array_column(array_column($state['blocks'], 'data'), 'title'));
        $this->assertSame(['hidden-first', 'hidden-second'], array_column(array_column($state['blocks'], 'data'), 'secret'));
        $this->assertSame('/first', $state['blocks'][0]['data']['action']['value']);
        $this->assertNull($state['blocks'][1]['data']['action']);

        $host->data['blocks'][$keys[1]]['data']['requires_action'] = true;
        try {
            $host->form->getState();
            $this->fail('Conditional validation must still run for the second block.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey("data.blocks.{$keys[1]}.data.action.type", $exception->errors());
            $this->assertArrayNotHasKey("data.blocks.{$keys[0]}.data.action.type", $exception->errors());
        }
    }

    public function test_replacing_an_item_type_uses_its_new_schema_without_affecting_its_neighbor(): void
    {
        $host = $this->host();
        $builder = $this->builder($host);
        $keys = array_keys($host->data['blocks']);
        $built = $host->schemaBuilds;
        $host->data['blocks'][$keys[0]] = ['type' => 'alternate', 'data' => ['other' => 'Alternate value']];
        $containers = $builder->getChildComponentContainers();
        $this->assertSame($built + 1, $host->schemaBuilds);
        $this->assertSame('other', $containers[$keys[0]]->getComponents()[0]->getName());
        $this->assertSame('Alternate value', $containers[$keys[0]]->getComponents()[0]->getState());
        $this->assertSame('Second', $containers[$keys[1]]->getComponents()[0]->getState());
        $this->assertCount(2, $containers);
    }

    public function test_template_hidden_hero_data_survives_save_reload_and_revisions_remain_correct(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $template = Template::create([
            'title' => 'Cache integration', 'slug' => 'cache-integration', 'type' => 'service_index', 'status' => 'published',
            'conditions' => ['type' => 'all'],
            'blocks' => array_map(fn (string $name): array => ['type' => 'hero', 'data' => [
                'schema_version' => 2, 'template' => 'hero_1',
                'content' => ['title' => $name, 'stats' => [['value' => '42', 'label' => $name.' hidden stat']]],
                'settings' => ['height' => ['desktop' => 600, 'mobile' => 420]],
            ]], ['First', 'Second']),
        ]);
        $editor = Livewire::test(EditTemplate::class, ['record' => $template->id]);
        $editor->call('save')->assertHasNoFormErrors();
        $baseline = $template->fresh()->blocks;
        $revisionCount = $template->revisions()->count();
        $keys = array_keys($editor->get('data.blocks'));
        $editor->set("data.blocks.{$keys[0]}.data.content.title", 'Changed first')
            ->call('save')->assertHasNoFormErrors();
        $saved = $template->fresh()->blocks;
        $this->assertSame('Changed first', $saved[0]['data']['content']['title']);
        $this->assertSame($baseline[1], $saved[1]);
        $this->assertSame($baseline[0]['data']['content']['stats'], $saved[0]['data']['content']['stats']);
        $this->assertSame($baseline[0]['data']['settings'], $saved[0]['data']['settings']);
        $this->assertSame($revisionCount + 1, $template->revisions()->count());
        $this->assertSame($saved, $template->revisions()->latest('revision_number')->first()->snapshot['blocks']);
        $editor->set('blockInspectorSelections.'.sha1('data.blocks'), $keys[1])->call('save')->assertHasNoFormErrors();
        $this->assertSame($revisionCount + 1, $template->revisions()->count());
        $reloaded = Livewire::test(EditTemplate::class, ['record' => $template->id]);
        $secondHero = array_values($reloaded->get('data.blocks'))[1];
        $this->assertSame('Second hidden stat', array_values($secondHero['data']['content']['stats'])[0]['label']);
    }
}
