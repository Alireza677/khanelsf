<?php

namespace App\CMS\Blocks\Support;

use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;

/** Optional outer presentation; block content and design presets never own it. */
final class SectionLayout
{
    public const BLOCKS = ['feature_grid', 'text_image', 'faq', 'interactive_steps', 'content_tabs', 'pricing_cards'];

    public const OPTIONS = [
        'spacing' => ['compact' => 'فشرده / Compact', 'standard' => 'استاندارد / Standard', 'spacious' => 'باز / Spacious'],
        'surface' => ['default' => 'پیش‌فرض / ارث‌بری', 'white' => 'سفید / White', 'muted' => 'ملایم / Muted', 'dark' => 'تیره / Dark'],
        'pattern' => ['none' => 'بدون الگو / None', 'blueprint' => 'شبکه مهندسی / Blueprint Grid', 'fading_blueprint' => 'شبکه محوشونده / Fading Blueprint Grid', 'dots' => 'شبکه نقطه‌ای / Dot Grid'],
        'width' => ['narrow' => 'باریک / Narrow', 'standard' => 'استاندارد / Standard', 'wide' => 'عریض / Wide'],
    ];

    public static function normalize(mixed $value): array
    {
        $result = [];
        foreach (self::OPTIONS as $key => $options) {
            $choice = is_array($value) ? ($value[$key] ?? null) : null;
            if (is_string($choice) && array_key_exists($choice, $options)) {
                $result[$key] = $choice;
            }
        }

        return $result;
    }

    /** No defaults are inserted into legacy JSON. */
    public static function settings(array $settings): array
    {
        $layout = self::normalize($settings['section_layout'] ?? null);

        return $layout === [] ? [] : ['section_layout' => $layout];
    }

    public static function background(array $settings): string
    {
        return self::normalize($settings['section_layout'] ?? null)['surface']
            ?? ($settings['section_background'] ?? 'default');
    }

    public static function schema(): Section
    {
        $fields = [];
        foreach (self::OPTIONS as $key => $options) {
            $labels = ['spacing' => 'فاصله عمودی', 'surface' => 'زمینه سکشن', 'pattern' => 'الگوی پس‌زمینه', 'width' => 'عرض محتوا'];
            $field = in_array($key, ['surface', 'pattern'], true)
                ? Radio::make('settings.section_layout.'.$key)
                    ->view('filament.forms.components.section-layout-options')->viewData(['kind' => $key])
                    ->afterStateHydrated(fn (Radio $component, mixed $state) => $component->state($state ?? ''))
                : Select::make('settings.section_layout.'.$key)->placeholder('حفظ ظاهر فعلی');
            $fields[] = $field->label($labels[$key])->options($field instanceof Radio ? ['' => 'حفظ ظاهر فعلی', ...$options] : $options)
                ->nullable()->in(['', ...array_keys($options)])->columnSpanFull();
        }

        return Section::make('چیدمان سکشن')->description('مستقل از طرح داخلی بلوک؛ گزینه خالی ظاهر فعلی را حفظ می‌کند.')
            ->schema($fields)->columnSpanFull();
    }
}
