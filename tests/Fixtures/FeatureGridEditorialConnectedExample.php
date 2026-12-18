<?php

namespace Tests\Fixtures;

/** Local demonstration content adapted from the supplied Concept 02; never persisted. */
final class FeatureGridEditorialConnectedExample
{
    public static function data(string $preset, string $surface = 'white', int $columns = 3): array
    {
        $editorial = $preset === 'editorial_grid';
        $rows = $editorial ? [
            ['برآوردهای مالی غیرواقعی', 'بودجه پیش‌بینی‌شده در میانه راه تمام می‌شود چون دفتر مهندسی، آنالیز دقیق متریال و پرت مصالح را محاسبه نکرده است.', 'icon-calculator'],
            ['دوباره‌کاری‌های هزینه‌بر', 'عدم تطابق نقشه‌های سازه و معماری با خط تولید و شرایط واقعی اجرا.', 'icon-ruler'],
            ['تأخیر در تحویل نقشه‌ها و مجوزها', 'کندی در فرآیند تصویب نظام مهندسی و سردرگمی در مدیریت فازها.', 'icon-clock'],
            ['پرت سنگین مصالح', 'عدم استفاده از سیستم‌های مدولار و صنعتی‌سازی مانند LSF که سرمایه پروژه را هدر می‌دهد.', 'icon-box'],
        ] : [
            ['مبتنی بر زیربنا', 'تعرفه متری برای طراحی، مدل‌سازی سازه و برآورد؛ مناسب سازندگان تک‌پروژه‌ای که نقشه‌های دقیق و دفترچه محاسبات تأییدشده می‌خواهند.', 'icon-ruler', 'برآورد متری'],
            ['پروژه‌های خاص و ترکیبی', 'پکیج اختصاصی بر اساس پیچیدگی معماری؛ ویژه پروژه‌های خاص، اضافه‌اشکوب‌های حساس یا سازه‌های ترکیبی Hybrid.', 'icon-layer', 'استعلام پکیج'],
            ['مدیریت پیمان و نظارت', 'درصدی از هزینه ساخت؛ مناسب سرمایه‌گذاران و پیمانکارانی که مدیریت صفر تا صد پروژه با گزارش‌دهی ریالی شفاف می‌خواهند.', 'icon-chart', 'مشاوره اجرا'],
        ];

        return [
            'content' => [
                'section_title' => $editorial ? 'چرا بیشتر پروژه‌های ساختمانی دچار کسری بودجه و تأخیر می‌شوند؟' : 'مدل‌های قیمت‌گذاری خدمات مهندسی در خانه LSF چگونه است؟',
                'section_description' => '<p>'.($editorial ? 'در سیستم سنتی ساخت‌وساز، کارفرمایان معمولاً با چهار دردسر تکراری روبه‌رو هستند. شناخت این گلوگاه‌ها، نخستین گام کنترل بودجه و زمان‌بندی پروژه است.' : 'ما به ساختار هزینه‌ای شفاف و قابل پیش‌بینی معتقدیم. سه مدل منعطف، متناسب با ماهیت پروژه شما.').'</p>',
                'items' => array_map(fn (array $row): array => [
                    'title' => $row[0], 'description' => '<p>'.$row[1].'</p>', 'icon' => $row[2],
                    'button_label' => $row[3] ?? 'بررسی راهکار',
                    'action' => ['type' => 'custom_url', 'value' => '/example-engineering-estimate'],
                ], $rows),
            ],
            'settings' => [
                'design_preset' => $preset, 'connected_grid_columns' => $columns,
                'eyebrow' => $editorial ? '۰۲ / چالش‌های ساخت' : '۰۴ / شفافیت مالی',
                'section_layout' => ['spacing' => 'standard', 'surface' => $surface, 'pattern' => $surface === 'dark' ? 'fading_blueprint' : 'none', 'width' => 'standard'],
            ],
        ];
    }
}
