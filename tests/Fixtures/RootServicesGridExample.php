<?php

namespace Tests\Fixtures;

use App\Models\Service;

final class RootServicesGridExample
{
    public static function data(): array
    {
        return ['service_layout' => 'root_grid', 'title' => 'خدمات مهندسی و مدیریت خانه LSF', 'heading_tag' => 'h2',
            'columns_desktop' => 2, 'columns_tablet' => 2, 'image_ratio' => '16:9', 'presentation_variant' => 'clean_grid',
            'show_image' => true, 'show_icon' => true, 'show_excerpt' => true, 'show_action' => true, 'action_label' => 'مشاهده جزئیات',
            'settings' => ['section_layout' => ['spacing' => 'spacious', 'surface' => 'muted', 'pattern' => 'none', 'width' => 'standard']]];
    }

    public static function services(int $count = 4): array
    {
        if ($count === 0) {
            return [];
        }
        $examples = [
            ['خدمات جامع طراحی مهندسی', 'design', 'ما با بهره‌گیری از آخرین استانداردهای طراحی در نرم‌افزارهای CAD و Revit، تمام اجزای ساختمان شما (سازه، معماری، نما و تاسیسات) را پیش از اجرای حتی یک پیچ، با هم هماهنگ می‌کنیم.'],
            ['مشاوره و امکان‌سنجی', 'feasibility', 'آیا پروژه شما با سیستم LSF توجیه‌پذیر است؟ ما به شما می‌گوییم کدام روش اجرا، بالاترین سرعت و کمترین هزینه را برای زمین شما به ارمغان می‌آورد.'],
            ['متره و برآورد', 'estimating', 'تعیین ساختار، متره، برنامه زمان‌بندی و برآورد'],
            ['نظارت و مدیریت یکپارچه اجرا', 'supervision', 'کنترل کیفی خط تولید اتصالات LSF، نظارت بر مونتاژ و نصب در کارگاه، کنترل عایق‌بندی و پوشش‌ها بدون دوباره‌کاری.'],
        ];

        return array_map(fn ($row, $index) => Service::create(['name' => $row[0], 'slug' => $row[1], 'excerpt' => $row[2],
            'status' => Service::STATUS_PUBLISHED, 'sort_order' => $index, 'icon' => $index === 2 ? null : 'icon-rulerpen']), array_slice($examples, 0, $count), range(0, $count - 1));
    }
}
