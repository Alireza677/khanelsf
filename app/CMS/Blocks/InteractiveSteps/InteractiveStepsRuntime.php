<?php

namespace App\CMS\Blocks\InteractiveSteps;

use App\CMS\Blocks\ContentTabs\ContentTabsRuntime;

final class InteractiveStepsRuntime
{
    public function __construct(private readonly InteractiveStepsDataNormalizer $normalizer, private readonly ContentTabsRuntime $tabs) {}

    public function prepare(array $data, array $context = [], bool $preview = false): array
    {
        $block = $this->normalizer->normalize($data);
        // Use the same library availability checks, image alt and Action resolution as Content Tabs.
        $resolved = $this->tabs->prepare($block, $context, $preview);
        $block['dom_id'] = str_replace('content-tabs-', 'interactive-steps-', $resolved['dom_id']);
        foreach ($block['content']['items'] as $index => &$item) {
            $item['image'] = $resolved['content']['items'][$index]['image'];
            $item['button']['presentation'] = $resolved['content']['items'][$index]['button']['presentation'];
        }
        unset($item);

        return $block;
    }
}
