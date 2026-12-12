<?php

// Review-only fixtures, never CMS defaults or production content.
return [
    'horizontal_cards' => [
        'settings' => ['variant' => 'horizontal_cards', 'show_numbers' => true, 'columns_desktop' => 2],
        'content' => [
            'section_title' => 'چرا بیشتر پروژه‌های ساختمانی دچار کسری بودجه و تأخیر می‌شوند؟',
            'section_description' => 'در سیستم سنتی ساخت‌وساز و مهندسی، کارفرمایان معمولاً با چهار دردسر تکراری روبرو هستند.',
            'items' => [
                ['title' => 'برآوردهای مالی غیرواقعی', 'icon' => 'icon-chart-2', 'description' => 'بودجه پیش‌بینی‌شده در میانه راه تمام می‌شود چون دفتر مهندسی، آنالیز دقیق متریال و پرت مصالح را محاسبه نکرده است.'],
                ['title' => 'دوباره‌کاری‌های هزینه‌بر', 'icon' => 'icon-rulerpen', 'description' => 'عدم تطابق نقشه‌های سازه و معماری با خط تولید و شرایط واقعی اجرا.'],
                ['title' => 'تأخیر در تحویل نقشه‌ها و مجوزها', 'icon' => 'icon-timer', 'description' => 'کندی در فرآیند تصویب نظام مهندسی و سردرگمی در مدیریت فازها.'],
                ['title' => 'پرت سنگین مصالح', 'icon' => 'icon-buildings', 'description' => 'عدم استفاده از سیستم‌های مدولار و صنعتی‌سازی مانند LSF که سالانه میلیاردها تومان سرمایه را می‌سوزاند.'],
            ],
        ],
    ],
    'bento_grid' => [
        'settings' => ['variant' => 'bento_grid'],
        'content' => [
            'section_title' => 'نقشه راه مهندسی خود را همین حالا مشخص کنید',
            'items' => [
                ['title' => 'راهنمای جامع انتخاب مناسب‌ترین روش ساخت ساختمان LSF', 'description' => 'بررسی مراحل طراحی، مجوزها، الزامات فونداسیون و نکات کلیدی کنترل کیفیت پیش از آغاز ساخت.', 'button_label' => 'مشاهده راهنما', 'action' => ['type' => 'custom_url', 'value' => '/preview/guide']],
                ['title' => 'ابزار مقایسه سیستم‌های ساختمانی', 'icon' => 'icon-ruler', 'description' => 'بررسی تفاوت سیستم LSF با اسکلت بتنی، فلزی و روش‌های متداول ساخت.', 'button_label' => 'مشاهده مقایسه', 'action' => ['type' => 'custom_url', 'value' => '/preview/compare']],
                ['title' => 'برآوردگر آنلاین', 'icon' => 'icon-chart-2', 'description' => 'تخمین تقریبی بودجه و زمان‌بندی ساخت بر اساس متراژ.', 'button_label' => 'شروع برآورد', 'action' => ['type' => 'custom_url', 'value' => '/preview/estimate']],
                ['title' => 'جلسه ارزیابی فنی', 'card_background' => 'dark', 'description' => '۳۰ دقیقه گفتگو با مهندس طراح و مشاور ارشد برای بررسی شرایط پروژه.', 'button_label' => 'درخواست مشاوره تخصصی', 'action' => ['type' => 'custom_url', 'value' => '/preview/consult']],
            ],
        ],
    ],
];
