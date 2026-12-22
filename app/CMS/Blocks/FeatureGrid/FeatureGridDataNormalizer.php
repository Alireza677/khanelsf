<?php

namespace App\CMS\Blocks\FeatureGrid;

use App\CMS\Blocks\Contracts\BlockNormalizer;
use App\CMS\Blocks\Support\HeadingLevel;
use App\CMS\Blocks\Support\SectionLayout;
use App\CMS\Editorial\EditorialLayouts;

final class FeatureGridDataNormalizer implements BlockNormalizer
{
    public const SCHEMA_VERSION = 1;

    public const VARIANTS = ['default', 'icon_list', 'horizontal_cards', 'bento_grid'];

    public function __construct(
        private readonly FeatureGridLegacyActionAdapter $actions,
    ) {}

    public function normalize(array $data): array
    {
        if (EditorialLayouts::supports('feature_grid', $data)) {
            return EditorialLayouts::normalize($data, self::SCHEMA_VERSION);
        }
        $canonical = is_array($data['content'] ?? null)
            || is_array($data['settings'] ?? null);
        $content = $canonical ? ($data['content'] ?? []) : $data;
        $settings = $canonical ? ($data['settings'] ?? []) : $data;
        $mode = ($content['items_mode'] ?? null) === 'dynamic' ? 'dynamic' : 'static';

        return [
            'block_id' => $this->stringOrNull($data['block_id'] ?? null),
            'schema_version' => self::SCHEMA_VERSION,
            'template' => 'default',
            'content' => [
                'section_title' => $this->stringOrNull($content['section_title'] ?? null),
                'section_description' => $this->stringOrNull($content['section_description'] ?? null),
                'items_mode' => $mode,
                'dynamic_source' => in_array($content['dynamic_source'] ?? null, ['projects', 'videos'], true)
                    ? $content['dynamic_source'] : 'posts',
                'video_category_id' => $this->positiveId($content['video_category_id'] ?? null),
                'video_sort' => in_array($content['video_sort'] ?? null, ['oldest', 'manual'], true)
                    ? $content['video_sort'] : 'newest',
                'dynamic_button_label' => $this->stringOrNull(
                    $content['dynamic_button_label'] ?? null,
                ) ?? 'مشاهده بیشتر',
                'dynamic_button_overrides' => $this->overrides(
                    $content['dynamic_button_overrides'] ?? [],
                ),
                'items' => $this->items($content['items'] ?? []),
            ],
            'settings' => [
                ...SectionLayout::settings($settings),
                // Omit absent/unknown IDs: legacy payloads retain their existing contract.
                ...(FeatureGridDesignPresets::find($settings['design_preset'] ?? null)
                    ? ['design_preset' => $settings['design_preset']] : []),
                ...(FeatureGridDesignPresets::connectedColumns($settings['connected_grid_columns'] ?? null) !== null
                    ? ['connected_grid_columns' => FeatureGridDesignPresets::connectedColumns($settings['connected_grid_columns'])] : []),
                'variant' => in_array($settings['variant'] ?? null, self::VARIANTS, true)
                    ? $settings['variant']
                    : 'default',
                'show_numbers' => filter_var($settings['show_numbers'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'icon_number_layout' => ($settings['icon_number_layout'] ?? null) === 'row' ? 'row' : 'stacked',
                'icon_size' => $this->optionalInteger($settings['icon_size'] ?? null, 1, 240),
                'card_background_color' => $this->color($settings['card_background_color'] ?? null),
                'number_size' => $this->optionalInteger($settings['number_size'] ?? null, 12, 120),
                'number_color' => $this->color($settings['number_color'] ?? null),
                'number_background_color' => ($settings['number_background_color'] ?? null) === 'transparent'
                    ? 'transparent' : $this->color($settings['number_background_color'] ?? null),
                'cta_style' => in_array($settings['cta_style'] ?? null, ['button', 'text_link'], true)
                    ? $settings['cta_style'] : null,
                'cta_separator' => filter_var($settings['cta_separator'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'cta_position' => ($settings['cta_position'] ?? null) === 'bottom' ? 'bottom' : null,
                'heading_alignment' => in_array($settings['heading_alignment'] ?? null, ['right', 'center', 'left'], true)
                    ? $settings['heading_alignment'] : null,
                'eyebrow' => $this->stringOrNull($settings['eyebrow'] ?? null),
                'heading_tag' => HeadingLevel::normalize($settings['heading_tag'] ?? null),
                'section_background' => in_array(
                    $settings['section_background'] ?? null,
                    ['muted', 'dark'],
                    true,
                ) ? $settings['section_background'] : 'default',
                'alignment' => ($settings['alignment'] ?? null) === 'left'
                    ? 'left'
                    : 'center',
                // Null is intentional: opening/saving legacy blocks must not opt them into a new layout.
                'columns_desktop' => $this->optionalInteger($settings['columns_desktop'] ?? null, 1, 6),
                'columns_tablet' => $this->optionalInteger($settings['columns_tablet'] ?? null, 1, 4),
                'columns_mobile' => $this->optionalInteger($settings['columns_mobile'] ?? null, 1, 2),
                'card_height' => in_array($settings['card_height'] ?? null, ['equal_height', 'auto'], true)
                    ? $settings['card_height'] : null,
                'incomplete_row_alignment' => in_array($settings['incomplete_row_alignment'] ?? null, ['start', 'center', 'end'], true)
                    ? $settings['incomplete_row_alignment'] : null,
                'gap' => $this->optionalInteger($settings['gap'] ?? null, 0, 96),
                'card_padding' => $this->optionalInteger($settings['card_padding'] ?? null, 0, 96),
                'dynamic_rows' => $this->boundedInteger(
                    $settings['dynamic_rows'] ?? 1,
                    1,
                    6,
                    1,
                ),
                'video_limit' => $this->boundedInteger($settings['video_limit'] ?? 6, 1, 72, 6),
                'dynamic_columns' => $this->boundedInteger(
                    $settings['dynamic_columns'] ?? 3,
                    1,
                    12,
                    3,
                ),
                'dynamic_grid_width' => $this->boundedInteger(
                    $settings['dynamic_grid_width'] ?? 1180,
                    240,
                    2400,
                    1180,
                ),
                'dynamic_item_width' => $this->boundedInteger(
                    $settings['dynamic_item_width'] ?? 280,
                    120,
                    800,
                    280,
                ),
            ],
        ];
    }

    private function items(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $destination = $this->actions->adapt($item);
            $mediaId = $this->positiveId($item['media_id'] ?? null);
            $normalizedItem = [
                'media_type' => ($item['media_type'] ?? null) === 'video' ? 'video' : 'image',
                'video_id' => $this->positiveId($item['video_id'] ?? null),
                'video_text_mode' => ($item['video_text_mode'] ?? null) === 'custom' ? 'custom' : 'dynamic',
                'title' => $this->stringOrNull($item['title'] ?? null),
                'description' => $this->stringOrNull($item['description'] ?? null),
                'icon' => $this->stringOrNull($item['icon'] ?? null),
                'icon_size' => $this->positiveNumberOrNull($item['icon_size'] ?? null),
                'image' => $this->stringOrNull($item['image'] ?? null),
                ...($mediaId !== null ? ['media_id' => $mediaId] : []),
                'card_background' => in_array($item['card_background'] ?? null, ['muted', 'dark'], true)
                    ? $item['card_background'] : 'default',
                ...$this->imageSettings($item),
                'button_label' => $this->stringOrNull($item['button_label'] ?? null),
                'action' => $destination->type === null ? null : $destination->toArray(),
            ];

            if ($this->itemIsEmpty($normalizedItem)) {
                continue;
            }

            $normalized[] = $normalizedItem;
        }

        return $normalized;
    }

    private function imageSettings(array $item): array
    {
        $settings = [];

        foreach (['image', 'image_mobile'] as $prefix) {
            $settings["{$prefix}_width_value"] = $this->positiveNumberOrNull(
                $item["{$prefix}_width_value"] ?? null,
            );
            $settings["{$prefix}_width_unit"] = in_array(
                $item["{$prefix}_width_unit"] ?? null,
                ['%', 'px'],
                true,
            ) ? $item["{$prefix}_width_unit"] : null;
            $settings["{$prefix}_height_value"] = $this->positiveNumberOrNull(
                $item["{$prefix}_height_value"] ?? null,
            );
            $settings["{$prefix}_height_unit"] = in_array(
                $item["{$prefix}_height_unit"] ?? null,
                ['%', 'px'],
                true,
            ) ? $item["{$prefix}_height_unit"] : null;
            $settings["{$prefix}_fit"] = in_array(
                $item["{$prefix}_fit"] ?? null,
                ['normal', 'cover', 'contain'],
                true,
            ) ? $item["{$prefix}_fit"] : 'normal';
        }

        return $settings;
    }

    private function overrides(mixed $overrides): array
    {
        if (! is_array($overrides)) {
            return [];
        }

        $normalized = [];

        foreach ($overrides as $override) {
            if (! is_array($override)
                || ! is_numeric($override['record_id'] ?? null)
                || (int) $override['record_id'] <= 0
                || blank($override['button_label'] ?? null)) {
                continue;
            }

            $normalized[] = [
                'record_id' => (int) $override['record_id'],
                'button_label' => $this->stringOrNull($override['button_label']),
            ];
        }

        return $normalized;
    }

    private function itemIsEmpty(array $item): bool
    {
        return $item['media_type'] !== 'video'
            && blank($item['title'])
            && blank($item['description'])
            && blank($item['icon'])
            && blank($item['image'])
            && ($item['media_id'] ?? null) === null
            && blank($item['button_label'])
            && $item['action'] === null;
    }

    private function color(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/D', $value)
            ? strtolower($value) : null;
    }

    private function positiveId(mixed $value): ?int
    {
        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false
            ? (int) $value : null;
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : null;
    }

    private function positiveNumberOrNull(mixed $value): int|float|null
    {
        if (! is_numeric($value) || (float) $value < 0) {
            return null;
        }

        return (float) $value === (float) (int) $value
            ? (int) $value
            : (float) $value;
    }

    private function boundedInteger(
        mixed $value,
        int $minimum,
        int $maximum,
        int $default,
    ): int {
        if (! is_numeric($value)) {
            return $default;
        }

        return max($minimum, min((int) $value, $maximum));
    }

    private function optionalInteger(mixed $value, int $minimum, int $maximum): ?int
    {
        if ((! is_int($value) && ! is_string($value)) || filter_var($value, FILTER_VALIDATE_INT) === false) {
            return null;
        }

        return max($minimum, min((int) $value, $maximum));
    }
}
