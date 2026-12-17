<?php

namespace App\Filament\Forms\Components;

use App\CMS\Blocks\BlockRegistry;
use App\Filament\Forms\BlockEditorForm;
use Closure;
use Filament\Forms\ComponentContainer;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Component;
use Filament\Notifications\Notification;

final class BlockBuilder extends Builder
{
    protected string $view = 'filament.forms.components.block-builder-editor';

    protected string|Closure|null $templateTarget = null;

    protected bool $filtersTemplateTargets = false;

    protected ?Closure $blockDefinitionsCacheKey = null;

    /** @var array<BlockSchemaPrototype>|null Unbound definitions, never handed to a container. */
    protected ?array $cachedBlockDefinitions = null;

    protected ?array $cachedBlockDefinitionsContext = null;

    protected int $schemaGeneration = 0;

    /**
     * Opt in only for factories whose shape depends on this key. Field value,
     * visibility and validation closures still evaluate against the live form.
     */
    public function cacheBlockDefinitionsUsing(Closure $key): static
    {
        $this->blockDefinitionsCacheKey = $key;
        $this->clearBlockDefinitionsCache();

        return $this;
    }

    public function childComponents(array|Closure $components): static
    {
        $this->clearBlockDefinitionsCache();

        return parent::childComponents($components);
    }

    public function getChildComponents(): array
    {
        if ($this->blockDefinitionsCacheKey === null) {
            return parent::getChildComponents();
        }

        return array_map(static fn (BlockSchemaPrototype $prototype): Component => $prototype->getClone(), $this->blockDefinitionPrototypes());
    }

    public function getBlock(string $name): ?Block
    {
        if ($this->blockDefinitionsCacheKey === null) {
            return parent::getBlock($name);
        }

        // A lookup needs one independent block, not copies of every picker
        // definition. Bind it exactly as getBlocks() does, to a fresh container.
        foreach ($this->blockDefinitionPrototypes() as $prototype) {
            if ($prototype->blockName() !== $name) {
                continue;
            }

            return ComponentContainer::make($this->getLivewire())
                ->parentComponent($this)
                ->components([$prototype->getClone()])
                ->getComponents()[0] ?? null;
        }

        return null;
    }

    /** @return array<BlockSchemaPrototype> */
    private function blockDefinitionPrototypes(): array
    {
        // No static/container singleton cache: even a retained builder must not
        // reuse definitions across requests, forms or record instances.
        // Filament creates fresh intermediate containers while walking a form;
        // their object identities are not a schema dependency. Use their logical
        // path/operation, alongside the actual request, owner and record instead.
        $context = [
            request(),
            $this->getLivewire(),
            $this->getRecord(),
            $this->getContainer()->getStatePath(),
            $this->getContainer()->getOperation(),
            $this->evaluate($this->blockDefinitionsCacheKey),
        ];

        if ($this->cachedBlockDefinitions === null || $this->cachedBlockDefinitionsContext !== $context) {
            $this->cachedBlockDefinitions = array_map(
                static fn (Component $component): BlockSchemaPrototype => new BlockSchemaPrototype($component),
                parent::getChildComponents(),
            );
            $this->cachedBlockDefinitionsContext = $context;
        }

        return $this->cachedBlockDefinitions;
    }

    protected function cloneChildComponents(): static
    {
        $this->clearBlockDefinitionsCache();

        return parent::cloneChildComponents();
    }

    private function clearBlockDefinitionsCache(): void
    {
        $this->schemaGeneration++;
        $this->cachedBlockDefinitions = null;
        $this->cachedBlockDefinitionsContext = null;
    }

    public function hasBlock(string $name): bool
    {
        if ($this->blockDefinitionsCacheKey === null) {
            return parent::hasBlock($name);
        }

        foreach ($this->blockDefinitionPrototypes() as $prototype) {
            if ($prototype->blockName() === $name) {
                return true;
            }
        }

        return false;
    }

    public function getChildComponentContainers(bool $withHidden = false): array
    {
        $root = $this->getContainer();
        while (! $root->isRoot()) {
            $root = $root->getParentComponent()->getContainer();
        }

        return $root instanceof BlockEditorForm
            ? $root->blockSearchContainers($this, $withHidden, fn (): array => parent::getChildComponentContainers($withHidden))
            : parent::getChildComponentContainers($withHidden);
    }

    public function searchContainerContext(): array
    {
        return [
            $this->schemaGeneration, $this->getStatePath(), $this->getContainer()->getOperation(),
            $this->blockDefinitionsCacheKey ? $this->evaluate($this->blockDefinitionsCacheKey) : null,
        ];
    }

    public function inspectorSelectionPath(): ?string
    {
        return property_exists($this->getLivewire(), 'blockInspectorSelections')
            ? 'blockInspectorSelections.'.sha1($this->getStatePath())
            : null;
    }

    public function selectedInspectorKey(array $containers): string|int|null
    {
        $path = $this->inspectorSelectionPath();
        if ($containers === []) {
            // An initialized empty selection must differ from explicitly
            // clearing an existing document. Entangle needs a defined value.
            if ($path) {
                $owner = $this->getLivewire();
                data_set($owner, $path, '');
            }

            return null;
        }
        $key = $path ? data_get($this->getLivewire(), $path, array_key_first($containers)) : array_key_first($containers);
        $key = (is_string($key) || is_int($key)) && array_key_exists($key, $containers)
            ? $key : ($key === null ? null : array_key_first($containers));
        if ($path) {
            $owner = $this->getLivewire();
            data_set($owner, $path, $key);
        }

        return $key;
    }

    public function templateTarget(string|Closure|null $target): static
    {
        $this->templateTarget = $target;
        $this->filtersTemplateTargets = true;

        return $this;
    }

    public function getBlockPickerBlocks(): array
    {
        $blocks = parent::getBlockPickerBlocks();

        return $this->filtersTemplateTargets
            ? app(BlockRegistry::class)->filterForTemplate($blocks, $this->evaluate($this->templateTarget))
            : $blocks;
    }

    public function canAddBlock(string $key): bool
    {
        $block = $this->getBlock($key);

        return $block !== null && (! $this->filtersTemplateTargets
            || app(BlockRegistry::class)->supportsTemplateTarget($key, $this->evaluate($this->templateTarget), $block));
    }

    public function getAddAction(): Action
    {
        return $this->guardAddition(parent::getAddAction());
    }

    public function getAddBetweenAction(): Action
    {
        return $this->guardAddition(parent::getAddBetweenAction());
    }

    public function getCloneAction(): Action
    {
        $action = parent::getCloneAction();

        if (! $this->filtersTemplateTargets) {
            return $action;
        }

        return $this->guardAddition($action, cloning: true)
            ->visible(function (array $arguments, BlockBuilder $component): bool {
                $key = $component->getState()[$arguments['item'] ?? '']['type'] ?? null;

                return $component->isCloneable() && is_string($key) && $component->canAddBlock($key);
            });
    }

    private function guardAddition(Action $action, bool $cloning = false): Action
    {
        if (! $this->filtersTemplateTargets) {
            return $action;
        }

        // Check at execution time too: a picker may have opened before the target changed.
        return $action->before(function (array $arguments, BlockBuilder $component, Action $action) use ($cloning): void {
            $key = $cloning
                ? ($component->getState()[$arguments['item'] ?? '']['type'] ?? null)
                : ($arguments['block'] ?? null);

            if (! is_string($key) || ! $component->canAddBlock($key)) {
                Notification::make()->warning()->title(__('This block is not available for the selected template type.'))->send();
                $action->cancel();
            }
        });
    }
}
