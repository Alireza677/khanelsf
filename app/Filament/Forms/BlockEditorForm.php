<?php

namespace App\Filament\Forms;

use App\Filament\Forms\Components\BlockBuilder;
use Closure;
use Filament\Forms\ComponentContainer;
use Filament\Forms\Form;
use WeakMap;

/** Shares only search containers during a single native dehydration pass. */
class BlockEditorForm extends Form
{
    private bool $dehydrating = false;

    private bool $searchingDehydratedState = false;

    private ?WeakMap $blockSearchContainers = null;

    private mixed $searchState = null;

    public function dehydrateState(array &$state = [], bool $isDehydrated = true): array
    {
        $this->dehydrating = true;
        try {
            return parent::dehydrateState($state, $isDehydrated);
        } finally {
            $this->dehydrating = $this->searchingDehydratedState = false;
            $this->blockSearchContainers = null;
            $this->searchState = null;
        }
    }

    public function hasDehydratedComponent(string $statePath): bool
    {
        if (! $this->dehydrating) {
            return parent::hasDehydratedComponent($statePath);
        }

        // Get/Set callbacks still see live state. Rebuild search containers if a
        // dehydration callback changes it; never memoize visibility or results.
        $state = $this->getRawState();
        if ($this->blockSearchContainers === null || $state !== $this->searchState) {
            $this->blockSearchContainers = new WeakMap;
            $this->searchState = $state;
        }
        $this->searchingDehydratedState = true;
        try {
            return $this->searchDehydratedPath($this, $statePath);
        } finally {
            $this->searchingDehydratedState = false;
        }
    }

    private function searchDehydratedPath(ComponentContainer $container, string $statePath): bool
    {
        // Filament composes absolute child paths by prefixing the container
        // path. A sibling item cannot own the same absolute field path. Keep
        // duplicate paths and pathless layouts; evaluate all native flags live.
        if ($container !== $this && $container::class !== ComponentContainer::class) {
            return $container->hasDehydratedComponent($statePath);
        }

        $prefix = $container->getStatePath();
        if ($prefix !== '' && $prefix !== $statePath && ! str_starts_with($statePath, $prefix.'.')) {
            return false;
        }

        foreach ($container->getComponents(withHidden: true) as $component) {
            if (! $component->isDehydrated()) {
                continue;
            }
            if ($component->hasStatePath() && $component->getStatePath() === $statePath) {
                return true;
            }
            foreach ($component->getChildComponentContainers(withHidden: true) as $child) {
                if ($this->searchDehydratedPath($child, $statePath)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function blockSearchContainers(BlockBuilder $builder, bool $withHidden, Closure $build): array
    {
        if (! $this->searchingDehydratedState) {
            return $build();
        }

        $context = [$withHidden, $builder->searchContainerContext()];
        $entry = $this->blockSearchContainers[$builder] ?? null;
        if ($entry === null || $entry[0] !== $context) {
            $entry = [$context, $build()];
            $this->blockSearchContainers[$builder] = $entry;
        }

        return $entry[1];
    }
}
