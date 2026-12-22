<?php

namespace App\CMS\Editorial;

use App\CMS\Templates\Recipes\Contracts\TemplateRecipe;
use App\Services\FormSchemaIdentityManager;

/** Brand-neutral, opt-in starting point for the shared King design family. */
class EditorialHomepageRecipe implements TemplateRecipe
{
    public function key(): string
    {
        return 'editorial-industrial-v2';
    }

    public function label(): string
    {
        return 'Editorial Industrial | صفحه رسانه‌ای';
    }

    public function version(): int
    {
        return 1;
    }

    public function targetType(): string
    {
        return 'page';
    }

    public function description(): string
    {
        return 'Editorial Industrial: دوازده بخش مستقل با داده واقعی و بدون انتشار مقاله نمونه.';
    }

    public function compatibility(): array
    {
        return ['blocks' => collect($this->blocks())->pluck('type')->unique()->mapWithKeys(fn ($key) => [$key => ['min_version' => 1, 'capabilities' => []]])->all()];
    }

    public static function block(string $type, string $layout, array $content = [], array $settings = []): array
    {
        return ['type' => $type, 'data' => ['block_id' => null, 'schema_version' => EditorialLayouts::version($type), 'template' => 'editorial_industrial',
            'content' => $content, 'settings' => ['editorial_layout' => $layout, 'enabled' => true, 'automatic' => true, 'limit' => 3, ...$settings]]];
    }

    public function blocks(): array
    {
        return [
            self::block('hero', 'lead', ['title' => 'مطالب برگزیده', 'anchor' => 'editorial-lead']),
            self::block('content_tabs', 'decision', ['title' => 'راهنمای تصمیم', 'index' => '01', 'anchor' => 'decision-discovery', 'items' => []]),
            self::block('feature_grid', 'editors', ['title' => 'انتخاب تحریریه', 'index' => '02', 'anchor' => 'editors-picks'], ['limit' => 4]),
            self::block('editorial_calculators', 'calculators', ['title' => 'ابزارها و محاسبه‌گرها', 'index' => '03', 'anchor' => 'calculators']),
            self::block('feature_grid', 'building', ['title' => 'ساختمان و سازه', 'index' => '04', 'anchor' => 'building-section']),
            self::block('feature_grid', 'energy', ['title' => 'انرژی و تأسیسات', 'index' => '05', 'anchor' => 'energy-section']),
            self::block('feature_grid', 'industry', ['title' => 'صنعت و تجهیزات', 'index' => '06', 'anchor' => 'industry-section']),
            self::block('pricing_cards', 'comparison', ['title' => 'مقایسه فنی', 'index' => '07', 'anchor' => 'buying-guides', 'items' => []], ['enabled' => false]),
            self::block('feature_grid', 'field', ['title' => 'گزارش‌های میدانی', 'index' => '08', 'anchor' => 'field-reports'], ['automatic' => false]),
            self::block('feature_grid', 'sponsored', ['title' => 'محتوای حمایت‌شده', 'anchor' => 'sponsored-content'], ['limit' => 1, 'automatic' => false]),
            self::block('feature_grid', 'latest', ['title' => 'جدیدترین مطالب', 'index' => '09', 'anchor' => 'latest-articles']),
            self::block('cta', 'advertising', ['title' => 'همکاری تجاری', 'anchor' => 'advertising']),
        ];
    }

    public function pageBlocks(): array
    {
        return [self::block('site_header', 'header'), ...$this->blocks(), self::block('site_footer', 'footer')];
    }

    public static function mediaKitFields(): array
    {
        return app(FormSchemaIdentityManager::class)->canonicalize([
            ['type' => 'text', 'key' => 'name', 'label' => 'نام و نام خانوادگی', 'required' => true],
            ['type' => 'email', 'key' => 'email', 'label' => 'ایمیل کاری', 'required' => true],
            ['type' => 'textarea', 'key' => 'message', 'label' => 'موضوع همکاری', 'required' => true],
        ]);
    }
}
