<?php

// Review-only composition. No operational records, media, destinations or claims
// are inferred from similar titles or from previous phases' artificial IDs/URLs.
$grid = require __DIR__.'/feature-grid-phase-3-preview.php';
$pricing = require __DIR__.'/pricing-cards-preview.php';
$faq = require __DIR__.'/faq-phase-4-preview.php';
$cta = require __DIR__.'/cta-blueprint-phase-5-preview.php';
$missingCopy = 'متن کامل تأییدشده کارفرما برای این بخش در منابع موجود نیست؛ این متن صرفاً نشانه جای خالی محتوا در پیش‌نمایش است.';

foreach ($pricing['content']['cards'] as &$card) {
    $card['price_display_mode'] = 'hidden';
    $card['amount'] = null;
    $card['action'] = null;
    $card['button_label'] = null;
}
unset($card);
foreach (['light', 'dark'] as $mode) {
    $cta[$mode]['content']['primary_cta'] = ['label' => null, 'action' => null];
    $cta[$mode]['content']['secondary_cta'] = ['label' => null, 'action' => null];
}
foreach ($grid['bento_grid']['content']['items'] as &$item) {
    $item['action'] = null;
    $item['button_label'] = null;
    $item['description'] = 'نیاز محتوایی یا عملیاتی باز: وجود و آمادگی این مقصد هنوز احراز نشده است؛ ابزار فعال یا امکان دریافت خدمت از این کارت ادعا نمی‌شود.';
}
unset($item);
$grid['bento_grid']['content']['items'][0]['title'] = 'راهنمای جامع انتخاب روش ساخت';
$grid['bento_grid']['content']['items'][2]['title'] = 'برآوردگر آنلاین هزینه و زمان';

$steps = [];
foreach ([
    ['مشاوره و امکان‌سنجی فنی-اقتصادی', 'icon-chart-2'],
    ['خدمات جامع طراحی مهندسی', 'icon-ruler'],
    ['تعیین ساختار، متره، برنامه زمان‌بندی و برآورد', 'icon-timer'],
    ['نظارت و مدیریت یکپارچه اجرا', 'icon-buildings'],
] as [$title, $icon]) {
    $steps[] = ['title' => $title, 'panel_title' => $title, 'icon' => $icon, 'description' => $missingCopy,
        'highlight' => 'پرسش محوری یا متن برجسته این مرحله نیز نیازمند دریافت متن تأییدشده است.'];
}
$personas = [];
foreach (['مالک ساختمان یا سازنده تک‌پروژه‌ای', 'شرکت پیمانکاری', 'سرمایه‌گذار غیرمتخصص', 'انبوه‌ساز'] as $title) {
    $personas[] = ['title' => $title, 'panel_title' => $title, 'description' => $missingCopy];
}

return [
    'review' => [
        'status' => 'review_only_not_import_ready',
        'target' => ['entity_type' => null, 'id' => null, 'slug' => null, 'url' => null, 'template' => null, 'publication_status' => null],
        'hero_is_confirmed_source_copy' => false,
        'tokens_source' => 'SettingsService code defaults; operational settings unavailable',
        'gemini_source' => null,
        'approved_complete_copy_source' => null,
        'media_references_verified' => 0,
        'action_destinations_verified' => 0,
        'blockers' => ['target_and_frozen_hero_unknown', 'local_database_offline', 'king_mcp_unavailable', 'gemini_missing',
            'approved_complete_copy_missing', 'services_forms_calculators_unverified', 'media_unverified', 'stable_roadmap_anchor_unavailable'],
    ],
    'sections' => [
        ['key' => 'hero', 'label' => '۱. Hero', 'copy_source' => 'Task title; review-only placeholder, not an existing approved Hero', 'block' => [
            'type' => 'hero', 'data' => ['schema_version' => 2, 'template' => 'default',
                'content' => ['title' => 'خدمات مهندسی و مدیریت', 'description' => 'Hero تأییدشده صفحه هدف هنوز شناسایی نشده است. این نمایش با Renderer موجود صرفاً جایگاه Hero را نشان می‌دهد و جایگزین Hero هیچ صفحه‌ای نیست.'],
                'settings' => ['heading_tag' => 'h1', 'alignment' => 'center']],
        ]],
        ['key' => 'pain-points', 'label' => '۲. مشکلات متداول', 'copy_source' => 'tests/Fixtures/feature-grid-phase-3-preview.php; sample, not confirmed approved copy', 'block' => [
            'type' => 'feature_grid', 'data' => $grid['horizontal_cards'],
        ]],
        ['key' => 'trust', 'label' => '۲B. پیام اعتماد', 'copy_source' => 'tests/Fixtures/cta-blueprint-phase-5-preview.php light; unresolved anchor action removed', 'block' => [
            'type' => 'cta', 'data' => $cta['light'],
        ]],
        ['key' => 'roadmap', 'label' => '۳. نقشه راه مهندسی', 'copy_source' => 'Four titles from Phase 6 request; full descriptions and highlights missing', 'block' => [
            'type' => 'content_tabs', 'data' => ['template' => 'steps', 'content' => ['eyebrow' => 'مسیر همکاری', 'title' => 'نقشه راه مهندسی', 'items' => $steps]],
        ]],
        ['key' => 'pricing', 'label' => '۴. مدل‌های همکاری', 'copy_source' => 'tests/Fixtures/pricing-cards-preview.php; no price amount or unverified actions', 'block' => [
            'type' => 'pricing_cards', 'data' => $pricing,
        ]],
        ['key' => 'personas', 'label' => '۵. انتخاب گروه مخاطب', 'copy_source' => 'Four titles from Phase 6 request; approved descriptions missing', 'block' => [
            'type' => 'content_tabs', 'data' => ['template' => 'default', 'content' => ['title' => 'مسیر متناسب با شرایط شما', 'items' => $personas]],
        ]],
        ['key' => 'fit', 'label' => '۵B. تناسب همکاری', 'copy_source' => 'Headings from Phase 6 request; criteria not supplied', 'block' => [
            'type' => 'feature_grid', 'data' => ['content' => ['section_title' => 'تناسب همکاری', 'items' => [
                ['title' => 'خانه LSF مناسب شماست اگر...', 'icon' => 'icon-buildings', 'description' => $missingCopy],
                ['title' => 'ما مناسب شما نیستیم اگر...', 'icon' => 'icon-ruler', 'description' => $missingCopy],
            ]], 'settings' => ['variant' => 'horizontal_cards', 'columns_desktop' => 2, 'columns_tablet' => 2, 'show_numbers' => false]],
        ]],
        ['key' => 'tools', 'label' => '۶. ابزارهای تصمیم‌گیری پیشنهادی', 'copy_source' => 'Phase 6 titles; explicit unavailable descriptions, no operational capability claim', 'block' => [
            'type' => 'feature_grid', 'data' => $grid['bento_grid'],
        ]],
        ['key' => 'faq', 'label' => '۷. پرسش‌های متداول', 'copy_source' => 'tests/Fixtures/faq-phase-4-preview.php; sample, claims need employer verification', 'block' => [
            'type' => 'faq', 'data' => $faq,
        ]],
        ['key' => 'final-cta', 'label' => '۸. فراخوان نهایی', 'copy_source' => 'tests/Fixtures/cta-blueprint-phase-5-preview.php dark; unresolved form action removed', 'block' => [
            'type' => 'cta', 'data' => $cta['dark'],
        ]],
    ],
];
