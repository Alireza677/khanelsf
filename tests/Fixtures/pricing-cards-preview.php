<?php

// Review-only sample content. Never used as CMS defaults or written to site data.
return [
    'template' => 'pricing_models',
    'content' => [
        'eyebrow' => 'مدل‌های همکاری',
        'title' => 'روش مناسب همکاری با پروژه شما',
        'description' => '<p>مدل ارائه خدمات را متناسب با ابعاد و نیازهای پروژه انتخاب کنید.</p>',
        'cards' => [
            [
                'title' => 'تعرفه متری',
                'subtitle' => 'مبتنی بر زیربنا برای طراحی، مدل‌سازی سازه و برآورد',
                'description' => 'مناسب سازندگان تک‌پروژه‌ای که نقشه‌های دقیق و دفترچه محاسبات تأییدشده می‌خواهند.',
                'icon' => 'icon-ruler', 'price_display_mode' => 'hidden',
                'button_label' => 'انتخاب برای برآورد بر اساس زیربنا',
                'action' => ['type' => 'custom_url', 'value' => '/preview/area-estimate'],
            ],
            [
                'title' => 'پکیج‌های اختصاصی',
                'subtitle' => 'بر اساس پیچیدگی معماری و طراحی',
                'description' => 'ویژه پروژه‌های خاص، اضافه‌اشکوب‌های حساس یا سازه‌های ترکیبی.',
                'icon' => 'icon-buildings', 'price_display_mode' => 'hidden', 'featured' => true,
                'button_label' => 'استعلام پکیج مهندسی پروژه خاص',
                'action' => ['type' => 'custom_url', 'value' => '/preview/custom-package'],
            ],
            [
                'title' => 'درصدی از هزینه ساخت',
                'subtitle' => 'مدیریت پیمان و نظارت',
                'description' => 'مناسب سرمایه‌گذاران و شرکت‌های پیمانکاری که خواهان مدیریت صفر تا صد پروژه با گزارش‌دهی ریالی شفاف هستند.',
                'icon' => 'icon-chart-2', 'price_display_mode' => 'hidden',
                'button_label' => 'بررسی مدل مدیریت پیمان و نظارت',
                'action' => ['type' => 'custom_url', 'value' => '/preview/management-model'],
            ],
        ],
    ],
];
