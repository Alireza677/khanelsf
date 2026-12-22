<?php

namespace App\CMS\Blocks\ContentTabs;

use App\CMS\Actions\Data\ActionDestination;
use App\CMS\Blocks\Contracts\BlockNormalizer;
use App\CMS\Blocks\Support\HeadingLevel;
use App\CMS\Blocks\Support\SectionLayout;
use App\CMS\Editorial\EditorialLayouts;
use Illuminate\Support\Str;

final class ContentTabsDataNormalizer implements BlockNormalizer
{
    public const SCHEMA_VERSION = 1;

    public function normalize(array $data): array
    {
        if (EditorialLayouts::supports('content_tabs', $data)) {
            return EditorialLayouts::normalize($data, self::SCHEMA_VERSION);
        }
        $content = is_array($data['content'] ?? null) ? $data['content'] : [];
        $settings = is_array($data['settings'] ?? null) ? $data['settings'] : [];
        $items = $this->items($content['items'] ?? []);
        $active = $this->text($settings['default_item_id'] ?? null);

        return [
            'block_id' => $this->text($data['block_id'] ?? null),
            'schema_version' => self::SCHEMA_VERSION,
            'template' => $this->choice($data, 'template', ['default', 'steps'], 'default'),
            'content' => [
                'eyebrow' => $this->text($content['eyebrow'] ?? null),
                'title' => $this->text($content['title'] ?? null),
                'description' => $this->text($content['description'] ?? null),
                'items' => $items,
            ],
            'settings' => [
                ...SectionLayout::settings($settings),
                ...(($settings['design_preset'] ?? null) === 'interactive_split_tabs' ? ['design_preset' => 'interactive_split_tabs'] : []),
                'heading_tag' => HeadingLevel::normalize($settings['heading_tag'] ?? null),
                'default_item_id' => in_array($active, array_column($items, 'id'), true) ? $active : ($items[0]['id'] ?? null),
                'image_position' => $this->choice($settings, 'image_position', ['start', 'end'], 'end'),
                'section_background' => $this->choice($settings, 'section_background', ['default', 'muted', 'dark'], 'default'),
            ],
        ];
    }

    private function items(mixed $items): array
    {
        $normalized = [];
        $seen = [];
        foreach (is_array($items) ? $items : [] as $item) {
            if (! is_array($item)) {
                continue;
            }
            // Same ULID convention as block identity and footer items. Repair only
            // missing/invalid/duplicate IDs; existing IDs survive edits and reorder.
            $id = $this->text($item['id'] ?? null);
            if ($id === null || ! preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/i', $id) || isset($seen[strtoupper($id)])) {
                do {
                    $id = (string) Str::ulid();
                } while (isset($seen[strtoupper($id)]));
            }
            $seen[strtoupper($id)] = true;
            $mediaId = filter_var($item['media_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $normalized[] = [
                'id' => $id,
                'title' => $this->text($item['title'] ?? null),
                'badge' => $this->text($item['badge'] ?? null),
                'icon' => $this->text($item['icon'] ?? null),
                'panel_title' => $this->text($item['panel_title'] ?? null),
                'description' => $this->text($item['description'] ?? null),
                'highlight' => $this->text($item['highlight'] ?? null),
                'media_id' => $mediaId === false ? null : $mediaId,
                'button' => $this->button($item['button'] ?? null),
                'secondary_button' => $this->button($item['secondary_button'] ?? null),
            ];
        }

        return $normalized;
    }

    private function button(mixed $value): array
    {
        $button = is_array($value) ? $value : [];
        $action = ActionDestination::fromArray(is_array($button['action'] ?? null) ? $button['action'] : []);

        return ['label' => $this->text($button['label'] ?? null), 'action' => $action->type === null ? null : $action->toArray()];
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function choice(array $data, string $key, array $choices, string $default): string
    {
        return in_array($data[$key] ?? null, $choices, true) ? $data[$key] : $default;
    }
}
