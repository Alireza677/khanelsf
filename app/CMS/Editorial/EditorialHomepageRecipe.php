<?php

namespace App\CMS\Editorial;

use App\CMS\Templates\Recipes\Contracts\TemplateRecipe;
use App\Services\FormSchemaIdentityManager;

final class EditorialHomepageRecipe implements TemplateRecipe
{
    public function key(): string
    {
        return 'editorial-industrial-v2';
    }

    public function label(): string
    {
        return 'شیفتن | صفحه اصلی رسانه‌ای V2';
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
            self::block('hero', 'lead', ['title' => 'پیش از ساخت، پیش از خرید، پیش از تصمیم', 'description' => 'رسانه تخصصی صنعت، ساختمان و انرژی', 'anchor' => 'editorial-lead']),
            self::block('content_tabs', 'decision', ['title' => 'در کدام مرحله از پروژه هستید؟', 'description' => 'مسیر پروژه را انتخاب کنید تا راهنما و ابزار مرتبط را ببینید.', 'index' => '01', 'anchor' => 'decision-discovery', 'items' => [
                ['title' => 'می‌خواهم بسازم', 'description' => 'طراحی و برآورد هزینه احداث', 'checklist' => "مطالعات خاک و طراحی فونداسیون\nکنترل اقلام پیش‌فاکتور\nانتخاب پوشش و کف‌سازی", 'post_ids' => [], 'tool' => 'shed'],
                ['title' => 'می‌خواهم تجهیز کنم', 'description' => 'انتخاب ماشین‌آلات و تأسیسات', 'checklist' => "تعریف نیازهای تولید\nبررسی تأمین انرژی\nکنترل شرایط تحویل تجهیزات", 'post_ids' => [], 'tool' => 'heating'],
                ['title' => 'می‌خواهم هزینه‌ها را کاهش دهم', 'description' => 'مصرف انرژی و نگهداری', 'checklist' => "شناسایی تلفات انرژی\nبررسی هزینه نگهداری\nاولویت‌بندی اقدامات اصلاحی", 'post_ids' => [], 'tool' => 'heating'],
                ['title' => 'می‌خواهم مقایسه کنم', 'description' => 'ارزیابی گزینه‌های فنی', 'checklist' => "یکسان‌سازی مشخصات فنی\nمقایسه شرایط بهره‌برداری\nکنترل وزن و اقلام پیشنهادی", 'post_ids' => [], 'tool' => 'steel'],
            ]]),
            self::block('feature_grid', 'editors', ['title' => 'انتخاب تحریریه', 'description' => 'تحلیل‌ها و راهنماهای منتخب برای تصمیم‌های صنعتی.', 'index' => '02', 'anchor' => 'editors-picks'], ['limit' => 4]),
            self::block('editorial_calculators', 'calculators', ['title' => 'ابزارها و محاسبه‌گرهای مهندسی', 'description' => 'محاسبات شفاف با نرخ و ضرایب ورودی شما.', 'index' => '03', 'anchor' => 'calculators']),
            self::block('feature_grid', 'building', ['title' => 'ساختمان و سازه', 'description' => 'مهندسی ارزش در زیرساخت و سازه‌های صنعتی.', 'index' => '04', 'anchor' => 'building-section']),
            self::block('feature_grid', 'energy', ['title' => 'انرژی و تأسیسات', 'description' => 'تأسیسات و مدیریت مصرف انرژی در صنعت.', 'index' => '05', 'anchor' => 'energy-section']),
            self::block('feature_grid', 'industry', ['title' => 'صنعت و تجهیزات', 'description' => 'ارزیابی فنی ماشین‌آلات و تجهیزات کارخانه.', 'index' => '06', 'anchor' => 'industry-section']),
            self::block('pricing_cards', 'comparison', ['title' => 'راهنمای خرید و مقایسه فنی', 'index' => '07', 'anchor' => 'buying-guides', 'items' => [
                ['title' => 'سوله تیرورقی و خرپایی', 'left_title' => 'تیرورقی', 'right_title' => 'خرپایی', 'rows' => []],
                ['title' => 'گرمایش تابشی و یونیت هیتر', 'left_title' => 'تابشی', 'right_title' => 'یونیت هیتر', 'rows' => []],
                ['title' => 'انواع ساندویچ پانل', 'left_title' => 'پلی‌یورتان', 'right_title' => 'پشم سنگ', 'rows' => []],
                ['title' => 'سازه LSF و اسکلت فلزی', 'left_title' => 'LSF', 'right_title' => 'اسکلت فلزی', 'rows' => []],
            ]], ['enabled' => false]),
            self::block('feature_grid', 'field', ['title' => 'گزارش‌های میدانی و مستندهای فنی', 'description' => 'گزارش مستقیم از کارگاه‌ها و خطوط تولید.', 'index' => '08', 'anchor' => 'field-reports']),
            self::block('feature_grid', 'sponsored', ['title' => 'محتوای حمایت‌شده', 'anchor' => 'sponsored-content'], ['limit' => 1, 'automatic' => false]),
            self::block('feature_grid', 'latest', ['title' => 'جدیدترین مطالب', 'description' => 'تحلیل‌ها و راهنماهای منتشرشده.', 'index' => '09', 'anchor' => 'latest-articles']),
            self::block('cta', 'advertising', ['title' => 'برندتان را به تصمیم‌گیرندگان صنعت معرفی کنید', 'description' => 'همکاری تجاری با حفظ شفافیت تحریریه.', 'anchor' => 'advertising']),
        ];
    }

    public function pageBlocks(): array
    {
        return [self::block('site_header', 'header', ['brand_fa' => 'شیفتن', 'brand_en' => 'SHIFTEN', 'tagline' => 'پیش از ساخت، پیش از خرید، پیش از تصمیم']), ...$this->blocks(), self::block('site_footer', 'footer', ['brand_fa' => 'شیفتن', 'title' => 'شیفتن (SHIFTEN)', 'description' => 'رسانه تخصصی صنعت، ساختمان و انرژی'])];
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
