<?php

namespace App\CMS\Blocks\InteractiveSteps;

use App\CMS\Blocks\ContentTabs\ContentTabsDataNormalizer;
use App\CMS\Blocks\Support\SectionLayout;

final class InteractiveStepsDataNormalizer
{
    public function __construct(private readonly ContentTabsDataNormalizer $tabs) {}

    public function normalize(array $data): array
    {
        // Reuse the established item identity, media ID, rich text and Action contract.
        $block = $this->tabs->normalize($data);
        $content = is_array($data['content'] ?? null) ? $data['content'] : [];
        $input = is_array($content['items'] ?? null) ? array_values(array_filter($content['items'], 'is_array')) : [];
        $items = [];
        foreach ($block['content']['items'] as $index => $item) {
            $icon = $item['icon'];
            $items[] = [
                'id' => $item['id'], 'title' => $item['title'], 'description' => $item['description'],
                'icon' => is_string($icon) && preg_match('/^(?:icon-[a-z0-9-]+|heroicon-[oms]-[a-z0-9-]+)$/i', $icon) ? $icon : null,
                'media_id' => $item['media_id'], 'panel_title' => $item['panel_title'],
                'panel_description' => is_string($input[$index]['panel_description'] ?? null) && trim($input[$index]['panel_description']) !== '' ? trim($input[$index]['panel_description']) : null,
                'button' => $item['button'],
            ];
        }

        return [
            'block_id' => $block['block_id'], 'schema_version' => 1, 'template' => 'default',
            'content' => ['eyebrow' => $block['content']['eyebrow'], 'title' => $block['content']['title'], 'description' => $block['content']['description'], 'items' => $items],
            'settings' => ['heading_tag' => $block['settings']['heading_tag'], ...SectionLayout::settings(is_array($data['settings'] ?? null) ? $data['settings'] : [])],
        ];
    }
}
