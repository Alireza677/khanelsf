<?php

namespace App\CMS\Blocks\CustomHtml;

use App\CMS\Blocks\Support\AbstractBlock;
use App\CMS\Blocks\Support\BlockTemplate;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;

/** Trusted-admin code keeps its existing flat payload and raw renderer. */
final class CustomHtmlBlock extends AbstractBlock
{
    public function key(): string
    {
        return 'custom_html';
    }

    public function label(): string
    {
        return __('Trusted: Custom HTML / CSS / JS');
    }

    public function icon(): ?string
    {
        return 'heroicon-o-code-bracket-square';
    }

    public function templates(): array
    {
        return ['default' => new BlockTemplate('default', 'Default', 'partials.blocks.custom_html')];
    }

    public function defaultTemplate(): string
    {
        return 'default';
    }

    public function filamentSchema(string $context): array
    {
        // Supply missing publication metadata for legacy flat documents on load.
        // Preserve supplied values so publication validation still rejects invalid ones.
        return [
            Hidden::make('block_id'),
            Hidden::make('schema_version')->default($this->version())
                ->afterStateHydrated(static fn (Hidden $component, $state) => $state === null ? $component->state(1) : null),
            Hidden::make('template')->default($this->defaultTemplate())
                ->afterStateHydrated(static fn (Hidden $component, $state) => $state === null ? $component->state('default') : null),
            Textarea::make('code')
                ->label(__('Code'))
                ->rows(18)
                ->required()
                ->helperText(__('Trusted admins only. This code is rendered raw and can include HTML, CSS, and JavaScript.'))
                ->columnSpanFull(),
        ];
    }
}
