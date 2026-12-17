<?php

namespace App\CMS\Blocks\FeatureGrid;

/** Feature Grid presentation only. Stored content and manual settings remain intact. */
final class FeatureGridDesignPresets
{
    public const PRESENTATION_DEFAULTS = [
        'variant' => 'default', 'show_numbers' => false, 'icon_number_layout' => 'stacked',
        'icon_size' => 32, 'card_background_color' => null, 'number_size' => null,
        'number_color' => null, 'number_background_color' => null,
        'cta_style' => null, 'cta_separator' => false, 'cta_position' => null,
        'heading_alignment' => null, 'section_background' => 'default', 'alignment' => 'center',
        'columns_desktop' => null, 'columns_tablet' => null, 'columns_mobile' => null,
        'card_height' => null, 'incomplete_row_alignment' => null, 'gap' => null, 'card_padding' => null,
    ];

    public static function all(): array
    {
        $cards = [
            'heading_alignment' => 'center', 'columns_desktop' => 2, 'columns_tablet' => 2,
            'columns_mobile' => 1, 'card_height' => 'equal_height', 'incomplete_row_alignment' => 'center',
            'gap' => 24, 'card_padding' => 24, 'cta_style' => 'text_link',
            'cta_separator' => true, 'cta_position' => 'bottom',
        ];

        return [
            'classic_cards' => self::preset('classic_cards', 'کارت‌های کلاسیک', 'Classic Cards', 'کارت‌های عمودی با رسانه، عنوان و دکمه؛ سه ستون در دسکتاپ.', 'default'),
            'modern_icon_list' => self::preset('modern_icon_list', 'فهرست مدرن آیکن‌دار', 'Modern Icon List', 'فهرست دو ستونی بدون قاب، با آیکن ۴۸ پیکسلی و جداکننده ظریف.', 'icon_list', ['icon_size' => null]),
            'horizontal_cards' => self::preset('horizontal_cards', 'کارت‌های افقی', 'Horizontal Cards', 'رسانه کنار متن در کارت‌های دو ستونی؛ مناسب توضیحات کوتاه.', 'horizontal_cards'),
            'bento_grid' => self::preset('bento_grid', 'شبکه بنتو', 'Bento Grid', 'کارت‌های عریض و معمولی با الگوی خودکار و حداکثر دو کارت در ردیف.', 'bento_grid'),
            'feature_cards' => self::preset('feature_cards', 'کارت‌های ویژگی', 'Feature Cards', 'کارت‌های دو ستونی با آیکن، لینک متنی و خط جداکننده اقدام.', 'default', [...$cards, 'card_background_color' => '#ffffff']),
            'process_cards' => self::preset('process_cards', 'کارت‌های فرایندی', 'Process Cards', 'مراحل شماره‌دار با آیکن و شماره در یک ردیف و لینک متنی.', 'horizontal_cards', [
                ...$cards, 'card_background_color' => '#f8fafc', 'show_numbers' => true,
                'icon_number_layout' => 'row', 'number_size' => 48, 'number_color' => '#64748b',
                'number_background_color' => 'transparent',
            ]),
        ];
    }

    public static function find(mixed $id): ?array
    {
        return is_string($id) ? (self::all()[$id] ?? null) : null;
    }

    public static function options(): array
    {
        return ['' => 'تنظیمات دستی / حفظ ظاهر قبلی'] + array_map(fn (array $preset): string => $preset['name_fa'], self::all());
    }

    /** A complete presentation replaces stale design keys, never functional/SEO keys. */
    public static function resolve(array $settings): array
    {
        $preset = self::find($settings['design_preset'] ?? null);

        return $preset ? array_replace($settings, $preset['settings']) : $settings;
    }

    private static function preset(string $id, string $fa, string $en, string $description, string $variant, array $settings = []): array
    {
        return [
            'id' => $id, 'name_fa' => $fa, 'name_en' => $en, 'description' => $description,
            'preview' => "assets/design-presets/feature-grid/{$id}.png", 'base_variant' => $variant,
            'settings' => array_replace(self::PRESENTATION_DEFAULTS, ['variant' => $variant], $settings),
        ];
    }
}
