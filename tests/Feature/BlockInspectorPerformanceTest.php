<?php

namespace Tests\Feature;

use App\Filament\Forms\BlockEditorForm;
use App\Filament\Forms\Components\BlockBuilder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Fixtures\CachedBlockBuilderComponent;
use Tests\TestCase;

class BlockInspectorPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_selected_inspector_renders_and_deferred_changes_survive_switches(): void
    {
        $component = Livewire::test(CachedBlockBuilderComponent::class)->set('data', ['blocks' => [
            'first' => ['type' => 'card', 'data' => ['title' => 'First', 'secret' => 'keep-first', 'show_secret' => false, 'requires_action' => false]],
            'second' => ['type' => 'card', 'data' => ['title' => 'Second', 'secret' => 'keep-second', 'show_secret' => false, 'requires_action' => false]],
        ]]);
        $selection = 'blockInspectorSelections.'.sha1('data.blocks');
        $component->assertSeeHtml('data.blocks.first.data.title')->assertDontSeeHtml('data.blocks.second.data.title');
        $component->update(updates: ['data.blocks.first.data.title' => 'Unsaved edit', $selection => 'second'])->assertSeeHtml('data.blocks.second.data.title')->assertDontSeeHtml('data.blocks.first.data.title')
            ->set($selection, 'first')->assertSet('data.blocks.first.data.title', 'Unsaved edit')
            ->assertSet('data.blocks.first.data.secret', 'keep-first')->assertSet('data.blocks.second.data.secret', 'keep-second');
        $component->set($selection, ['malformed'])->assertSeeHtml('data.blocks.first.data.title');
        $component->set($selection, 'missing')->assertSeeHtml('data.blocks.first.data.title');
    }

    public function test_first_add_selects_an_inspector_and_explicit_clear_stays_clear(): void
    {
        $selection = 'blockInspectorSelections.'.sha1('data.blocks');
        $component = Livewire::test(CachedBlockBuilderComponent::class)->assertSet($selection, '')
            ->callFormComponentAction('blocks', 'add', arguments: ['block' => 'alternate'])
            ->assertHasNoFormComponentActionErrors();
        $key = array_key_first($component->get('data.blocks'));
        $component->assertSet($selection, $key)->assertSeeHtml("data.blocks.{$key}.data.other")
            ->set($selection, null)->assertDontSeeHtml("data.blocks.{$key}.data.other")
            ->set($selection, $key)->assertSeeHtml("data.blocks.{$key}.data.other");
    }

    public function test_inactive_block_validation_remains_enforced_and_errors_are_reachable(): void
    {
        $component = Livewire::test(CachedBlockBuilderComponent::class)->set('data', ['blocks' => [
            'first' => ['type' => 'card', 'data' => ['title' => 'First', 'requires_action' => false]],
            'second' => ['type' => 'card', 'data' => ['title' => '', 'requires_action' => true]],
        ]]);
        $selection = 'blockInspectorSelections.'.sha1('data.blocks');
        $component->call('save')->assertHasFormErrors(['blocks.second.data.title' => 'required', 'blocks.second.data.action.type' => 'required'])
            ->assertSeeHtml('role="alert"')->assertDontSeeHtml('data.blocks.second.data.title');
        $component->set($selection, 'second')->assertSeeHtml('data.blocks.second.data.title')
            ->set('data.blocks.second.data.title', 'Fixed')
            ->set('data.blocks.second.data.action', ['type' => 'custom_url', 'value' => '/second'])
            ->call('save')->assertHasNoFormErrors();
    }

    public function test_picker_assets_are_delivered_when_first_mounted_after_selection(): void
    {
        $component = Livewire::test(CachedBlockBuilderComponent::class)->set('data', ['blocks' => [
            'plain' => ['type' => 'alternate', 'data' => ['other' => 'Plain first']],
            'picker' => ['type' => 'card', 'data' => ['title' => 'Picker second', 'requires_action' => false]],
        ]]);
        $component->assertDontSeeHtml('__mediaLibraryImageItems');
        $component->set('blockInspectorSelections.'.sha1('data.blocks'), 'picker');
        $state = (new \ReflectionProperty($component, 'lastState'))->getValue($component);
        $assets = implode('', $state->getResponse()->json('assets') ?? []);
        $this->assertStringContainsString('__mediaLibraryImageItems', $assets);
        $this->assertStringContainsString('__iconsaxIconPickerSelectionUrl', $assets);
        $component->set('blockInspectorSelections.'.sha1('data.blocks'), 'plain')
            ->set('blockInspectorSelections.'.sha1('data.blocks'), 'picker');
        $state = (new \ReflectionProperty($component, 'lastState'))->getValue($component);
        $this->assertEmpty($state->getResponse()->json('assets'));
    }

    public function test_search_matches_native_hidden_duplicate_and_sibling_path_semantics(): void
    {
        $host = new CachedBlockBuilderComponent;
        $host->data = ['blocks' => [
            'one' => ['type' => 'card', 'data' => ['title' => 'One', 'keep' => 'keep-one', 'drop' => 'drop-one', 'shared' => 'shared-one', 'choice' => true, 'conditional' => 'conditional-one']],
            'two' => ['type' => 'card', 'data' => ['title' => 'Two', 'keep' => 'keep-two', 'drop' => 'drop-two', 'shared' => 'shared-two', 'choice' => false, 'conditional' => 'conditional-two']],
        ]];
        $schema = fn () => [BlockBuilder::make('blocks')->blocks([Block::make('card')->schema([
            TextInput::make('title'), TextInput::make('keep')->hidden()->dehydratedWhenHidden(),
            TextInput::make('drop')->hidden(), TextInput::make('shared')->dehydrated(false),
            Group::make([TextInput::make('shared')]),
            Group::make([TextInput::make('drop')])->dehydrated(false),
            TextInput::make('choice'), TextInput::make('conditional')->hidden(fn (Get $get) => ! $get('choice')),
        ])])];
        $native = Form::make($host)->statePath('data')->schema($schema());
        $optimized = BlockEditorForm::make($host)->statePath('data')->schema($schema());
        $before = $after = ['data' => $host->data];
        $native->dehydrateState($before);
        $optimized->dehydrateState($after);
        $this->assertSame($before, $after);
        $this->assertSame('keep-one', $after['data']['blocks']['one']['data']['keep']);
        $this->assertSame('shared-two', $after['data']['blocks']['two']['data']['shared']);
        $this->assertArrayNotHasKey('drop', $after['data']['blocks']['one']['data']);
        $this->assertArrayNotHasKey('conditional', $after['data']['blocks']['two']['data']);
        $host->data['blocks']['two']['data']['choice'] = true;
        $before = $after = ['data' => $host->data];
        $native->dehydrateState($before);
        $optimized->dehydrateState($after);
        $this->assertSame($before, $after);
        $this->assertSame('conditional-two', $after['data']['blocks']['two']['data']['conditional']);
    }

    public function test_search_cache_is_invalidated_after_set_callbacks_and_released_on_exception(): void
    {
        $host = new CachedBlockBuilderComponent;
        $host->data = ['switch' => false, 'blocks' => ['one' => ['type' => 'card', 'data' => ['drop' => 'remove']]]];
        $schema = fn () => [
            BlockBuilder::make('blocks')->blocks([Block::make('card')->schema([TextInput::make('drop')->dehydrated(false)])]),
            TextInput::make('switch')->dehydrateStateUsing(function (Set $set) {
                $set('switch', true);

                return true;
            }),
            TextInput::make('conditional')->dehydrated(false),
            TextInput::make('conditional')->dehydrated(fn (Get $get) => (bool) $get('switch')),
        ];
        $native = Form::make($host)->statePath('data')->schema($schema());
        $optimized = BlockEditorForm::make($host)->statePath('data')->schema($schema());
        $before = ['data' => $host->data];
        $native->dehydrateState($before);
        $host->data['switch'] = false;
        $after = ['data' => $host->data];
        $optimized->dehydrateState($after);
        $this->assertSame($before, $after);
        $property = new \ReflectionProperty($optimized, 'blockSearchContainers');
        $this->assertNull($property->getValue($optimized));
        $optimized->schema([TextInput::make('fail')->dehydrateStateUsing(fn () => throw new \RuntimeException('expected'))]);
        try {
            $optimized->dehydrateState($after);
            $this->fail('The exception must propagate.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('expected', $exception->getMessage());
        }
        $this->assertNull($property->getValue($optimized));
        $optimized->schema($schema());
        $optimized->dehydrateState($after);
        $this->assertNull($property->getValue($optimized));
    }
}
