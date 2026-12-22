<?php

namespace App\CMS\Editorial;

use App\CMS\Blocks\Support\AbstractBlock;
use App\CMS\Blocks\Support\BlockTemplate;

final class CalculatorsBlock extends AbstractBlock
{
    public function key(): string
    {
        return 'editorial_calculators';
    }

    public function label(): string
    {
        return 'Editorial Industrial | محاسبه‌گرها';
    }

    public function defaultTemplate(): string
    {
        return 'editorial_industrial';
    }

    public function templates(): array
    {
        return ['editorial_industrial' => new BlockTemplate('editorial_industrial', $this->label(), 'editorial.block')];
    }

    public function filamentSchema(string $context): array
    {
        return [];
    }
}
