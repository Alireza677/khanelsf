<?php

namespace App\CMS\Editorial;

use App\CMS\Blocks\CTA\CTADataNormalizer;
use App\CMS\Blocks\Hero\HeroDataNormalizer;
use App\CMS\Blocks\Pricing\PricingCardsDataNormalizer;
use App\CMS\Blocks\SiteFooter\SiteFooterDataNormalizer;
use App\Models\Category;
use App\Models\Form;
use App\Models\Menu;
use App\Models\Post;
use App\Models\Template;
use Filament\Forms\Components as F;
use Filament\Forms\Get;

/** Opt-in layouts on existing King blocks; legacy payloads are never migrated. */
final class EditorialLayouts
{
    public const PAGE = 'editorial_industrial_v2';

    public static function options(string $type): array
    {
        return match ($type) {
            'hero' => ['lead' => 'تیتر اصلی و سه پرسش'],
            'feature_grid' => ['editors' => 'انتخاب تحریریه', 'building' => 'فصل روزنامه‌ای', 'energy' => 'فصل دو ستونه', 'industry' => 'پرونده سه ستونه', 'field' => 'گزارش میدانی', 'sponsored' => 'گزارش تجاری', 'latest' => 'جریان جدیدترین‌ها'],
            'content_tabs' => ['decision' => 'مسیر تصمیم'],
            'cta' => ['advertising' => 'همکاری تبلیغاتی'],
            'site_header' => ['header' => 'هدر رسانه‌ای'],
            'site_footer' => ['footer' => 'فوتر رسانه‌ای'],
            'editorial_calculators' => ['calculators' => 'ابزارهای مهندسی'],
            'pricing_cards' => ['comparison' => 'جدول مقایسه فنی تب‌بندی‌شده'],
            default => [],
        };
    }

    public static function isEditorial(array $data): bool
    {
        return in_array(data_get($data, 'settings.editorial_layout'), ['lead', 'editors', 'building', 'energy', 'industry', 'field', 'sponsored', 'latest', 'decision', 'advertising', 'header', 'footer', 'calculators', 'comparison'], true);
    }

    public static function supports(string $type, array $data): bool
    {
        $layout = data_get($data, 'settings.editorial_layout');

        return is_string($layout) && array_key_exists($layout, self::options($type));
    }

    public static function version(string $type): int
    {
        return match ($type) {
            'hero' => HeroDataNormalizer::SCHEMA_VERSION,
            'cta' => CTADataNormalizer::SCHEMA_VERSION,
            'site_footer' => SiteFooterDataNormalizer::SCHEMA_VERSION,
            'pricing_cards' => PricingCardsDataNormalizer::SCHEMA_VERSION,
            default => 1,
        };
    }

    public static function normalize(array $data, int $version = 1): array
    {
        return [
            'block_id' => $data['block_id'] ?? null,
            'schema_version' => $version,
            'template' => 'editorial_industrial',
            'content' => is_array($data['content'] ?? null) ? $data['content'] : [],
            'settings' => is_array($data['settings'] ?? null) ? $data['settings'] : [],
        ];
    }

    public static function schema(string $type, bool $editorialOnly = false): array
    {
        $options = self::options($type);
        if (! $options) {
            return [];
        }
        $post = fn (string $name, bool $multiple = false) => F\Select::make($name)->label('انتخاب مقاله واقعی')
            ->options(fn () => Post::query()->orderByDesc('id')->limit(50)->pluck('title', 'id'))
            ->getSearchResultsUsing(fn (string $search) => Post::query()->where('title', 'like', '%'.$search.'%')->orderByDesc('id')->limit(50)->pluck('title', 'id')->all())
            ->getOptionLabelsUsing(fn (array $values) => Post::query()->whereIn('id', $values)->pluck('title', 'id')->all())
            ->searchable()->multiple($multiple);

        return [
            F\Select::make('settings.editorial_layout')->label('Editorial Industrial | چیدمان')->options($editorialOnly ? $options : ['' => 'طرح فعلی King', ...$options])->default($editorialOnly || $type === 'editorial_calculators' ? array_key_first($options) : null)->live(),
            F\Section::make('Editorial Industrial')->visible(fn (Get $get): bool => filled($get('settings.editorial_layout')))->schema([
                F\Hidden::make('block_id'),
                F\Hidden::make('schema_version')->default(self::version($type)),
                F\Hidden::make('template')->default('editorial_industrial'),
                F\Toggle::make('settings.enabled')->label('نمایش بخش')->default(true),
                F\TextInput::make('content.title')->label('عنوان')->maxLength(255),
                F\Textarea::make('content.description')->label('توضیح')->maxLength(2000),
                F\TextInput::make('content.anchor')->label('شناسه لنگر')->regex('/^[a-z][a-z0-9-]*$/')->maxLength(60),
                F\TextInput::make('content.index')->label('شماره فصل')->maxLength(10),
                $post('content.post_ids', true)->label('گزینش دستی؛ ترتیب با کشیدن')->helperText('اولویت: تیتر اصلی، انتخاب‌های دستی و سپس پیشنهاد خودکار.')->visible(in_array($type, ['hero', 'feature_grid'])),
                F\Select::make('content.category_id')->label('دسته واقعی')->options(fn () => Category::query()->published()->pluck('title', 'id'))->searchable()->visible($type === 'feature_grid'),
                F\Toggle::make('settings.automatic')->label('تکمیل با مطالب عمومی')->default(true)->visible(in_array($type, ['hero', 'feature_grid'])),
                F\TextInput::make('settings.limit')->label('تعداد')->numeric()->minValue(1)->maxValue(12)->default(3)->visible($type === 'feature_grid'),
                F\Select::make('content.form_id')->label('فرم همکاری King')->options(fn () => Form::query()->published()->pluck('name', 'id'))->searchable()->visible($type === 'cta'),
                F\Repeater::make('content.items')->label('مسیرها / مقایسه‌ها')->schema([
                    F\TextInput::make('title')->label('عنوان')->required()->maxLength(255),
                    F\Textarea::make('description')->label('توضیح')->maxLength(1000),
                    F\Textarea::make('checklist')->label('چک‌لیست؛ هر سطر یک مورد')->maxLength(3000),
                    $post('post_ids', true)->label('مقاله‌های مرتبط'),
                    F\Select::make('tool')->label('ابزار مرتبط')->options(['shed' => 'هزینه سوله', 'heating' => 'گرمایش', 'steel' => 'وزن فولاد', 'comparison' => 'مقایسه']),
                    F\TextInput::make('left_title')->label('عنوان گزینه اول')->maxLength(120),
                    F\TextInput::make('right_title')->label('عنوان گزینه دوم')->maxLength(120),
                    F\Repeater::make('rows')->label('ردیف‌های مقایسه')->schema([
                        F\TextInput::make('label')->label('معیار')->required()->maxLength(150),
                        F\Textarea::make('left')->label('گزینه اول')->maxLength(500),
                        F\Textarea::make('right')->label('گزینه دوم')->maxLength(500),
                    ])->columns(3)->defaultItems(0),
                ])->reorderable()->collapsible()->defaultItems(0)->visible(in_array($type, ['content_tabs', 'pricing_cards'])),
                F\TextInput::make('settings.heating_coefficient')->label('ضریب اتلاف حرارتی تأییدشده (W/m³.K)')->numeric()->minValue(0.01)->maxValue(20)->visible($type === 'editorial_calculators'),
                F\TextInput::make('settings.steel_density')->label('چگالی تأییدشده فولاد (kg/m³)')->numeric()->minValue(1000)->maxValue(30000)->visible($type === 'editorial_calculators'),
                F\Toggle::make('settings.coefficients_approved')->label('تأیید ضرایب توسط مسئول فنی')->default(false)->visible($type === 'editorial_calculators'),
                F\TextInput::make('content.brand_en')->label('نام لاتین برند')->maxLength(80)->visible($type === 'site_header'),
                F\TextInput::make('content.brand_fa')->label('نام نمایشی برند')->maxLength(80)->visible(in_array($type, ['site_header', 'site_footer'])),
                F\TextInput::make('content.tagline')->label('شعار برند')->maxLength(255)->visible($type === 'site_header'),
                F\TextInput::make('content.issue')->label('شماره / تاریخ معتبر نشریه')->maxLength(120)->visible($type === 'site_header'),
                F\Select::make('content.menu_id')->label('منوی King')->options(fn () => Menu::query()->where('status', 'active')->pluck('title', 'id'))->visible(in_array($type, ['site_header', 'site_footer'])),
                F\Select::make('content.template_id')->label('قالب مدیریت‌شده هدر / فوتر')->options(fn () => Template::query()->where('type', $type)->pluck('title', 'id'))->visible(in_array($type, ['site_header', 'site_footer']))->helperText('در صورت انتخاب، داده از این قالب خوانده می‌شود؛ انتخاب‌های سراسری سایت تغییر نمی‌کنند.'),
                ...array_map(fn ($tool, $label) => F\Toggle::make('settings.enable_'.$tool)->label($label)->default(true)->visible($type === 'editorial_calculators'), ['shed', 'heating', 'steel'], ['ابزار هزینه فعال', 'ابزار گرمایش فعال', 'ابزار وزن فعال']),
                F\Select::make('settings.font')->label('فونت')->options(['vazirmatn' => 'وزیرمتن محلی', 'king' => 'فونت تنظیمات King'])->default('vazirmatn')->visible($type === 'site_header'),
                F\ColorPicker::make('settings.paper')->label('کاغذ')->default('#F4F2EC')->visible($type === 'site_header'),
                F\ColorPicker::make('settings.ink')->label('جوهر')->default('#11161C')->visible($type === 'site_header'),
                F\ColorPicker::make('settings.accent')->label('رنگ تأکید')->default('#C95B12')->visible($type === 'site_header'),
                F\ColorPicker::make('settings.blueprint')->label('نقشه مهندسی')->default('#0C1824')->visible($type === 'site_header'),
            ])->columns(2),
        ];
    }
}
