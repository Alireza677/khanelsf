@php
    use App\Filament\Forms\Components\BlockInspectorTabs;

    $containers = $getChildComponentContainers();
    $blockPickerBlocks = $getBlockPickerBlocks();
    $blockPickerColumns = $getBlockPickerColumns();
    $blockPickerWidth = $getBlockPickerWidth();
    $builderState = $getState() ?? [];

    $addAction = $getAction($getAddActionName());
    $cloneAction = $getAction($getCloneActionName());
    $deleteAction = $getAction($getDeleteActionName());
    $reorderAction = $getAction($getReorderActionName());

    $isAddable = $isAddable();
    $isCloneable = $isCloneable();
    $isDeletable = $isDeletable();
    $isReorderableWithDragAndDrop = $isReorderableWithDragAndDrop();
    $statePath = $getStatePath();
    $selectionPath = $field->inspectorSelectionPath();
    $initialItem = $field->selectedInspectorKey($containers);
    $inspectorContainers = $selectionPath
        ? ($initialItem === null ? [] : [$initialItem => $containers[$initialItem]])
        : $containers;
    $blockErrors = [];
    foreach ($containers as $uuid => $item) {
        $prefix = $item->getStatePath().'.';
        $blockErrors[$uuid] = array_filter($errors->getMessages(), fn ($path) => str_starts_with($path, $prefix), ARRAY_FILTER_USE_KEY);
    }
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:key="block-builder-editor-{{ $statePath }}"
        x-data="{
            activeItem: {{ $selectionPath ? '$wire.$entangle('.Illuminate\Support\Js::from($selectionPath).')' : Illuminate\Support\Js::from($initialItem) }},
            switching: false,
            uploads: 0,
            pendingItem: undefined,
            async selectBlock(key) {
                if (this.uploads || this.hasPendingAttachments() || this.switching) {
                    this.pendingItem = key
                    return
                }
                if (this.activeItem === key) return
                const previous = this.activeItem
                this.activeItem = key
                @if ($selectionPath)
                    this.switching = true
                    try {
                        await this.$nextTick()
                        await $wire.$set(@js($selectionPath), key)
                    } catch (error) {
                        this.activeItem = previous
                    } finally {
                        this.switching = false
                        this.flushSelection()
                    }
                @endif
            },
            hasPendingAttachments() {
                return Array.from(this.$el.querySelectorAll('trix-editor')).some(editor =>
                    editor.editor?.getDocument().getAttachments().some(attachment => attachment.file &amp;&amp; !attachment.getURL())
                )
            },
            flushSelection() {
                if (!this.uploads &amp;&amp; !this.hasPendingAttachments() &amp;&amp; !this.switching &amp;&amp; this.pendingItem !== undefined) {
                    const key = this.pendingItem
                    this.pendingItem = undefined
                    this.selectBlock(key)
                }
            },
            clearSelection() {
                if (this.uploads || this.hasPendingAttachments() || this.switching) { this.pendingItem = null; return }
                this.activeItem = null
            },
        }"
        x-on:form-validation-error.window="if ($event.detail.livewireId === @js($this->getId())) $nextTick(() => { const summary = $el.querySelector('[data-block-error-summary]'); if (summary) { summary.scrollIntoView({ block: 'nearest' }); summary.focus({ preventScroll: true }) } })"
        x-on:trix-change="$nextTick(() => flushSelection())"
        x-on:livewire-upload-start="uploads++"
        x-on:livewire-upload-finish="uploads = Math.max(0, uploads - 1); flushSelection()"
        x-on:livewire-upload-error="uploads = Math.max(0, uploads - 1); flushSelection()"
        x-on:livewire-upload-cancel="uploads = Math.max(0, uploads - 1); flushSelection()"
        data-form-builder-select-overlays
        {{ $attributes->merge($getExtraAttributes(), escape: false)->class(['block-builder-editor']) }}
    >
        <aside class="block-builder-inspector" aria-label="{{ __('Selected Block Inspector') }}">
            @if (array_filter($blockErrors))
                <div role="alert" tabindex="-1" data-block-error-summary class="text-danger-600 p-3">
                    @foreach ($blockErrors as $errorKey => $messages)
                        @if ($messages)
                            <button type="button" class="block underline" x-on:click="selectBlock(@js($errorKey))">
                                {{ array_search($errorKey, array_keys($containers), true) + 1 }}: {{ implode(' ', array_merge(...array_values($messages))) }}
                            </button>
                        @endif
                    @endforeach
                </div>
            @endif
            <div wire:loading.delay role="status" class="p-3" aria-label="{{ __('Selected Block Inspector') }}"><x-filament::loading-indicator class="h-5 w-5" /></div>
            @if (count($inspectorContainers))
                @foreach ($inspectorContainers as $uuid => $item)
                    @php
                        $itemState = $item->getRawState();
                        $itemState = $itemState instanceof \Illuminate\Contracts\Support\Arrayable ? $itemState->toArray() : $itemState;
                        $itemState = is_array($itemState) ? $itemState : [];
                        $block = $item->getParentComponent();
                        $type = data_get($builderState, "{$uuid}.type", $block->getName());
                        $label = $block->getLabel($itemState, $uuid);
                        $groups = BlockInspectorTabs::components($item);
                        $errorTab = BlockInspectorTabs::CONTENT;
                        foreach ($groups as $tabKey => $tabComponents) {
                            foreach ($tabComponents as $tabComponent) {
                                $prefix = $tabComponent->getStatePath();
                                if (array_filter(array_keys($blockErrors[$uuid]), fn ($path) => $path === $prefix || str_starts_with($path, $prefix.'.'))) {
                                    $errorTab = $tabKey;
                                    break 2;
                                }
                            }
                        }
                    @endphp

                    <section
                        x-data="{ activeInspectorTab: @js($errorTab) }"
                        x-show="{{ $selectionPath ? 'activeItem !== null' : 'activeItem === '.Illuminate\Support\Js::from($uuid) }}"
                        x-cloak
                        class="block-builder-inspector__selection"
                        wire:key="{{ $this->getId() }}.{{ $item->getStatePath() }}.inspector.{{ sha1(json_encode($blockErrors[$uuid])) }}"
                    >
                        <header class="block-builder-inspector__header">
                            <span>{{ __('Selected Block') }}</span>
                            <strong>{{ $label }}</strong>
                            @if (app()->environment('local'))
                                <small>{{ $type }}</small>
                            @endif
                        </header>

                        <nav class="block-builder-inspector__tabs" role="tablist" aria-label="{{ __('Block settings tabs') }}">
                            @foreach ([
                                BlockInspectorTabs::CONTENT => __('Content tab'),
                                BlockInspectorTabs::DESIGN => __('Design tab'),
                                BlockInspectorTabs::ADVANCED => __('Advanced tab'),
                            ] as $tab => $tabLabel)
                                <button
                                    type="button"
                                    role="tab"
                                    x-on:click="activeInspectorTab = @js($tab)"
                                    x-bind:aria-selected="activeInspectorTab === @js($tab)"
                                    x-bind:class="{ 'is-active': activeInspectorTab === @js($tab) }"
                                >
                                    {{ $tabLabel }}
                                </button>
                            @endforeach
                        </nav>

                        <div class="block-builder-inspector__body">
                            @foreach ($groups as $tab => $components)
                                <div
                                    x-show="activeInspectorTab === @js($tab)"
                                    x-cloak
                                    class="block-builder-inspector__group"
                                    data-inspector-tab="{{ $tab }}"
                                >
                                    @forelse ($components as $formComponent)
                                        @php
                                            $isHidden = $formComponent->isHidden();
                                        @endphp
                                        <div
                                            @if ($formComponent instanceof \Filament\Forms\Components\Field)
                                                wire:key="{{ $this->getId() }}.{{ $formComponent->getStatePath() }}.{{ $formComponent::class }}"
                                            @endif
                                            @class(['hidden' => $isHidden])
                                        >
                                            @if (! $isHidden)
                                                {{ $formComponent }}
                                            @endif
                                        </div>
                                    @empty
                                        <p class="block-builder-inspector__empty-tab">
                                            {{ __('No settings in this tab.') }}
                                        </p>
                                    @endforelse
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @endif

            <div x-show="activeItem === null || activeItem === ''" x-cloak class="block-builder-inspector__empty">
                <x-filament::icon icon="heroicon-o-cursor-arrow-rays" />
                <strong>{{ __('Selected Block') }}</strong>
                <p>{{ __('Select a block from the canvas to show its settings.') }}</p>
            </div>
        </aside>

        <section class="block-builder-canvas" aria-label="{{ __('Block Canvas') }}" x-on:click.self="clearSelection()">
            <header class="block-builder-canvas__header" x-on:click.self="clearSelection()">
                <div>
                    <h3>{{ __('Block Canvas') }}</h3>
                    <p>{{ __('Block structure and order') }}</p>
                </div>
                <span>{{ __(':count blocks', ['count' => count($containers)]) }}</span>
            </header>

            @if (count($containers))
                <ul
                    class="block-builder-canvas__items"
                    wire:end.stop="mountFormComponentAction('{{ $statePath }}', 'reorder', { items: $event.target.sortable.toArray() })"
                    x-sortable
                    data-sortable-animation-duration="{{ $getReorderAnimationDuration() }}"
                    x-on:click.self="clearSelection()"
                >
                    @foreach ($containers as $uuid => $item)
                        @php
                            $itemState = $item->getRawState();
                            $itemState = $itemState instanceof \Illuminate\Contracts\Support\Arrayable ? $itemState->toArray() : $itemState;
                            $itemState = is_array($itemState) ? $itemState : [];
                            $block = $item->getParentComponent();
                            $type = data_get($builderState, "{$uuid}.type", $block->getName());
                            $label = $block->getLabel($itemState, $uuid);
                            $icon = $block->getIcon();
                            $itemCloneAction = $cloneAction(['item' => $uuid]);
                            $itemDeleteAction = $deleteAction(['item' => $uuid]);
                        @endphp

                        <li
                            wire:ignore.self
                            wire:key="{{ $this->getId() }}.{{ $item->getStatePath() }}.canvas"
                            x-sortable-item="{{ $uuid }}"
                            x-on:click="selectBlock(@js($uuid))"
                            x-on:keydown.enter.self.prevent="selectBlock(@js($uuid))"
                            x-on:keydown.space.self.prevent="selectBlock(@js($uuid))"
                            tabindex="0"
                            data-block-key="{{ $uuid }}"
                            x-bind:class="{ 'is-selected': activeItem === @js($uuid) }"
                            class="block-builder-card"
                        >
                            @if ($isReorderableWithDragAndDrop && $reorderAction->isVisible())
                                <span class="block-builder-card__handle" x-sortable-handle x-on:click.stop>
                                    {{ $reorderAction }}
                                </span>
                            @endif

                            <span class="block-builder-card__icon">
                                <x-filament::icon :icon="$icon ?: 'heroicon-o-cube'" />
                            </span>

                            <span class="block-builder-card__identity">
                                <strong>{{ $label }}</strong>
                                @if ($blockErrors[$uuid])
                                    <span class="text-danger-600" role="status">{{ count($blockErrors[$uuid]) }} <x-filament::icon icon="heroicon-o-exclamation-triangle" class="inline h-4 w-4" /></span>
                                @endif
                                @if (app()->environment('local'))
                                    <small>{{ $type }}</small>
                                @endif
                            </span>

                            <span class="block-builder-card__actions">
                                @if ($isCloneable && $itemCloneAction->isVisible())
                                    <span x-on:click.stop>{{ $itemCloneAction }}</span>
                                @endif

                                @if ($isDeletable && $itemDeleteAction->isVisible())
                                    <span x-on:click.stop="if (activeItem === @js($uuid)) clearSelection()">
                                        {{ $itemDeleteAction }}
                                    </span>
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <div class="block-builder-canvas__empty">
                    <x-filament::icon icon="heroicon-o-squares-plus" />
                    <strong>{{ __('No blocks added yet.') }}</strong>
                </div>
            @endif

            @if ($isAddable && $addAction->isVisible())
                <footer class="block-builder-canvas__footer">
                    <x-filament-forms::builder.block-picker
                        :action="$addAction"
                        :blocks="$blockPickerBlocks"
                        :columns="$blockPickerColumns"
                        :state-path="$statePath"
                        :width="$blockPickerWidth"
                    >
                        <x-slot name="trigger">
                            {{ $addAction }}
                        </x-slot>
                    </x-filament-forms::builder.block-picker>
                </footer>
            @endif
        </section>
    </div>
</x-dynamic-component>
