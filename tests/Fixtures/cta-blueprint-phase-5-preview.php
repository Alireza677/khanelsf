<?php

// Review-only samples; never used as CMS defaults or production records.
return [
    'light' => [
        'schema_version' => 2,
        'template' => 'blueprint',
        'content' => [
            'eyebrow' => 'مدیریت بهینه سرمایه',
            'title' => 'در خانه LSF، مهندسی فقط رسم نقشه نیست؛ مدیریت بهینه سرمایه شماست.',
            'description' => 'ما فرآیند مهندسی را به یک خط تولید دقیق و کنترل‌شده با مدل‌سازی نرم‌افزاری پیشرفته تبدیل کرده‌ایم تا قبل از ورود حتی یک قطعه فولاد به کارگاه، تمام هزینه‌ها و زمان‌بندی شفاف شده باشد.',
            'primary_cta' => [
                'label' => 'مشاهده راه‌حل مهندسی چهارمرحله‌ای',
                'action' => ['type' => 'anchor', 'value' => 'engineering-roadmap'],
            ],
        ],
        'settings' => ['background' => 'muted', 'alignment' => 'left'],
    ],
    'dark' => [
        'schema_version' => 2,
        'template' => 'blueprint',
        'content' => [
            'eyebrow' => 'شروع همکاری شفاف و مهندسی‌شده',
            'title' => 'هنوز مطمئن نیستید از کجا شروع کنید؟',
            'description' => 'اطلاعات اولیه پروژه خود را در کمتر از ۳ دقیقه ثبت کنید تا تیم فنی خانه LSF مناسب‌ترین فرآیند ساخت و برآورد اولیه را در اختیارتان بگذارد.',
            'primary_cta' => [
                'label' => 'درخواست جلسه مشاوره تخصصی و بررسی مدارک',
                // reference_id is supplied by the isolated test's published Form.
                'action' => ['type' => 'form', 'display' => 'modal'],
            ],
        ],
        'settings' => ['background' => 'dark', 'alignment' => 'center'],
    ],
];
