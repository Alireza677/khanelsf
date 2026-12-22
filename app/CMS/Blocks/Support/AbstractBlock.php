<?php

namespace App\CMS\Blocks\Support;

use App\CMS\Blocks\Contracts\BlockDefinition;
use App\CMS\Blocks\Contracts\HasTemplateTargets;
use App\CMS\Editorial\EditorialLayouts;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Get;
use LogicException;

abstract class AbstractBlock implements BlockDefinition, HasTemplateTargets
{
    public function templateTargets(): ?array
    {
        return null;
    }

    public function icon(): ?string
    {
        return null;
    }

    public function version(): int
    {
        return 1;
    }

    public function capabilities(): array
    {
        return [];
    }

    public function filamentBlock(string $context): Block
    {
        $editorialOnly = $context === 'page' && in_array($this->key(), ['site_header', 'site_footer'], true);
        $schema = $editorialOnly ? [] : $this->filamentSchema($context);
        if (in_array($this->key(), SectionLayout::BLOCKS, true)) {
            foreach ($schema as $index => $field) {
                if (method_exists($field, 'getName') && $field->getName() === 'settings.section_background') {
                    // Keep legacy paint for restoring the previous appearance, without a second surface control.
                    $schema[$index] = Hidden::make('settings.section_background')
                        ->default('default')->dehydratedWhenHidden();
                }
            }
            // One schema serves both inspectors. Keep it outside preset visibility rules.
            array_unshift($schema, SectionLayout::schema());
        }
        $editorial = EditorialLayouts::schema($this->key(), $editorialOnly);
        if ($editorial) {
            $schema = [...$editorial, Group::make($schema)
                ->visible(fn (Get $get): bool => blank($get('settings.editorial_layout')))];
        }

        $block = Block::make($this->key())
            ->label($this->label())
            ->schema($schema);

        if ($icon = $this->icon()) {
            $block->icon($icon);
        }

        return $block;
    }

    public function renderView(array $data): string
    {
        if (EditorialLayouts::supports($this->key(), $data)) {
            return 'editorial.block';
        }
        $templates = $this->templates();
        $templateKey = is_string($data['template'] ?? null)
            ? $data['template']
            : $this->defaultTemplate();
        $template = $templates[$templateKey]
            ?? $templates[$this->defaultTemplate()]
            ?? collect($templates)->first();

        if (! $template instanceof BlockTemplate) {
            throw new LogicException("Block [{$this->key()}] has no runtime template.");
        }

        return $template->view;
    }
}
