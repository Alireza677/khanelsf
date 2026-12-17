<?php

// Review artifacts only. No migrations, application records, or source writes.
declare(strict_types=1);

use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\FeatureGrid\FeatureGridDataNormalizer;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Support\Facades\DB;

$root = dirname(__DIR__, 2);
$out = __DIR__;
foreach (['.runtime/views', '.runtime/cache', 'images', 'json', 'html'] as $directory) {
    if (!is_dir($out.'/'.$directory)) mkdir($out.'/'.$directory, 0777, true);
}
foreach ([
    'APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:',
    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
    'APP_CONFIG_CACHE' => 'output/design-preset-catalog/.runtime/cache/config.php',
    'APP_PACKAGES_CACHE' => 'output/design-preset-catalog/.runtime/cache/packages.php',
    'APP_SERVICES_CACHE' => 'output/design-preset-catalog/.runtime/cache/services.php',
] as $key => $value) {
    putenv($key.'='.$value); $_ENV[$key] = $_SERVER[$key] = $value;
}
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->afterBootstrapping(LoadConfiguration::class, function ($app) use ($out): void {
    $app['config']->set('database.default', 'sqlite');
    $app['config']->set('database.connections', ['sqlite' => [
        'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
    ]]);
    $app['config']->set('view.compiled', $out.'/.runtime/views');
    $app['config']->set('cache.default', 'array');
    $app['config']->set('session.driver', 'array');
    $app['config']->set('logging.default', 'single');
    $app['config']->set('logging.channels.single.path', $out.'/.runtime/render.log');
    $app['config']->set('app.url', 'http://localhost');
});
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('database.connections.sqlite.database') !== ':memory:') throw new RuntimeException('Unsafe database');
DB::connection()->beforeExecuting(function (string $sql): void {
    if (!preg_match('/^\s*(select|pragma)\b/i', $sql)) throw new RuntimeException('Preview prohibits database writes');
});

$content = [
    'section_title' => 'از ایده تا نتیجه',
    'section_description' => '<p>چهار گام روشن برای سامان‌دهی یک کار؛ محتوای یکسان برای مقایسه طرح‌ها.</p>',
    'items_mode' => 'static',
    'items' => [
        ['title' => 'شناخت نیاز', 'icon' => 'icon-search-normal', 'description' => '<p>هدف را روشن کنید و اطلاعات مورد نیاز را در یک جای مشخص گردآوری کنید.</p>'],
        ['title' => 'انتخاب مسیر', 'icon' => 'icon-map', 'description' => '<p>گزینه‌ها را کنار هم بگذارید و با توجه به زمان و امکانات، مسیر مناسب را انتخاب کنید.</p>'],
        ['title' => 'انجام کار', 'icon' => 'icon-task-square', 'description' => '<p>کار را به گام‌های کوچک تقسیم کنید و پیشرفت هر گام را به‌سادگی دنبال کنید.</p>'],
        ['title' => 'بررسی نتیجه', 'icon' => 'icon-chart-2', 'description' => '<p>نتیجه را با هدف اولیه بسنجید و نکته‌های آموخته‌شده را برای ادامه ثبت کنید.</p>'],
    ],
];
foreach ($content['items'] as &$item) {
    $item += ['icon_size' => 32, 'button_label' => 'جزئیات بیشتر', 'action' => ['type' => 'custom_url', 'value' => '#']];
}
unset($item);
$samples = [
    'default' => ['label' => 'کارت‌های پیش‌فرض', 'settings' => ['variant' => 'default']],
    'icon_list' => ['label' => 'لیست ساده آیکن', 'settings' => ['variant' => 'icon_list']],
    'horizontal_cards' => ['label' => 'کارت‌های افقی', 'settings' => ['variant' => 'horizontal_cards']],
    'bento_grid' => ['label' => 'شبکه نامتقارن', 'settings' => ['variant' => 'bento_grid']],
    'feature_cards' => ['label' => 'Feature Cards — ترکیب تنظیمات موجود', 'settings' => [
        'variant' => 'default', 'heading_alignment' => 'center', 'icon_size' => 32,
        'columns_desktop' => 2, 'columns_tablet' => 2, 'columns_mobile' => 1,
        'card_height' => 'equal_height', 'incomplete_row_alignment' => 'center',
        'gap' => 24, 'card_padding' => 24, 'card_background_color' => '#ffffff',
        'cta_style' => 'text_link', 'cta_separator' => true, 'cta_position' => 'bottom',
    ]],
    'process_cards' => ['label' => 'Process Cards — ترکیب تنظیمات موجود', 'settings' => [
        'variant' => 'horizontal_cards', 'heading_alignment' => 'center', 'icon_size' => 32,
        'columns_desktop' => 2, 'columns_tablet' => 2, 'columns_mobile' => 1,
        'card_height' => 'equal_height', 'incomplete_row_alignment' => 'center',
        'gap' => 24, 'card_padding' => 24, 'card_background_color' => '#f8fafc',
        'show_numbers' => true, 'icon_number_layout' => 'row', 'number_size' => 48,
        'number_color' => '#64748b', 'number_background_color' => 'transparent',
        'cta_style' => 'text_link', 'cta_separator' => true, 'cta_position' => 'bottom',
    ]],
];
$json = fn ($data) => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
file_put_contents($out.'/json/shared-content.json', $json($content));
$manifest = json_decode(file_get_contents($root.'/public/build/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
$cssPath = $root.'/public/build/'.$manifest['resources/css/app.css']['file'];
$css = file_get_contents($cssPath);
foreach (['feature-grid-card--icon-number-row', 'data-feature-card-background', 'feature-grid-card__cta--separator'] as $selector) {
    if (!str_contains($css, $selector)) throw new RuntimeException('Existing CSS asset lacks '.$selector);
}
$icons = file_get_contents($root.'/public/assets/iconsax/outline/style.css');
foreach ($content['items'] as $item) {
    if (!str_contains($icons, '.'.$item['icon'].':before')) throw new RuntimeException('Missing icon '.$item['icon']);
}
$font = base64_encode(file_get_contents($root.'/public/assets/iconsax/outline/fonts/icomoon.woff'));
$icons = preg_replace('/@font-face\s*\{[^}]+\}/s', '@font-face{font-family:icomoon;src:url(data:font/woff;base64,'.$font.') format("woff");font-weight:normal;font-style:normal}', $icons, 1);
$theme = app(App\Services\SettingsService::class)->themeVariables();
$fontCss = app(App\Services\SiteFontStyleResolver::class)->css();
$fontFile = $root.'/public/fonts/cms-default-persian.woff2';
if (is_file($fontFile)) $fontCss = str_replace('/fonts/cms-default-persian.woff2', 'data:font/woff2;base64,'.base64_encode(file_get_contents($fontFile)), $fontCss);
$themeCss = ':root{';
foreach ($theme as $key => $value) if ($key !== '--theme-font-family') $themeCss .= $key.':'.$value.';';
$themeCss .= '}';
// These rules arrange the review document only; no block/card selector is overridden.
$shellCss = 'body{margin:0}.catalog-frame{max-width:1180px;margin:0 auto;padding:32px 16px}.catalog-label{margin:0 0 24px;font:14px var(--site-font-family);color:#64748b;direction:ltr;text-align:left}.catalog-links{display:flex;flex-wrap:wrap;gap:12px;margin:0 0 32px}.catalog-links a{padding:10px;border:1px solid #cbd5e1;border-radius:8px}.catalog-summary{padding:24px;border:1px solid #cbd5e1;margin-block:24px}.catalog-summary a{color:var(--theme-primary);text-decoration:underline}';
$head = '<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.$icons.$themeCss.$fontCss.$shellCss.'</style><title>Feature Grid — کاتالوگ محلی</title></head><body>';
$registry = app(BlockRegistry::class);
$normalizer = app(FeatureGridDataNormalizer::class);
$details = [];
$indexBody = '<main class="catalog-frame"><h1>کاتالوگ اولیه Feature Grid</h1><p>خروجی Renderer و CSS واقعی پروژه؛ چهار Variant موجود و دو ترکیب قابل ساخت با تنظیمات فعلی. هیچ طرح جدیدی در CMS ثبت نشده است.</p><nav class="catalog-links">';
foreach ($samples as $key => $sample) $indexBody .= '<a href="html/'.$key.'.html">'.e($key).'</a>';
$indexBody .= '</nav>';
$queries = [];
DB::listen(function ($query) use (&$queries): void { $queries[] = $query->sql; });
foreach ($samples as $key => $sample) {
    $data = $normalizer->normalize(['content' => $content, 'settings' => $sample['settings']]);
    $data['block_id'] = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
    $block = ['type' => 'feature_grid', 'data' => $data];
    file_put_contents($out.'/json/'.$key.'.json', $json($block));
    $html = view($registry->renderView('feature_grid', $data), ['data' => $data, 'context' => [], 'isPreview' => true])->render();
    file_put_contents($out.'/html/'.$key.'.html', $head.'<main class="catalog-frame"><p class="catalog-label">'.$key.' / '.e($sample['settings']['variant']).' / RTL</p>'.$html.'</main></body></html>');
    $details[$key] = ['label' => $sample['label'], 'base_variant' => $sample['settings']['variant'], 'input_settings' => $sample['settings'], 'normalized_settings' => $data['settings'], 'html' => 'html/'.$key.'.html', 'json' => 'json/'.$key.'.json'];
    $indexBody .= '<section class="catalog-summary"><h2>'.e($sample['label']).'</h2><p dir="ltr">'.$key.' → '.$sample['settings']['variant'].'</p><p><a href="html/'.$key.'.html">نمایش واقعی</a> · <a href="json/'.$key.'.json">JSON کامل</a> · <a href="images/'.$key.'-1440.png">دسکتاپ</a> · <a href="images/'.$key.'-390.png">موبایل</a></p><img src="images/'.$key.'-1440.png" alt="'.e($sample['label']).'" style="width:100%;height:auto"></section>';
}
if ($queries !== []) throw new RuntimeException('Unexpected DB queries while rendering: '.implode(';', $queries));
file_put_contents($out.'/index.html', $head.$indexBody.'</main></body></html>');
$binary = getenv('CHROME_PATH') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe';
$evidence = ['database' => 'sqlite :memory:', 'migrations' => false, 'render_queries' => count($queries), 'css_source' => str_replace($root.'/', '', $cssPath), 'css_sha256' => hash_file('sha256', $cssPath), 'renderer' => 'resources/views/partials/blocks/feature_grid.blade.php', 'theme_variables' => $theme, 'samples' => $details];
if (!is_file($binary)) {
    $evidence['browser'] = 'unavailable';
} else {
    $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000], 'userDataDir' => $out.'/.runtime/chrome']);
    try {
        foreach ($samples as $key => $sample) {
            foreach ([1440, 390] as $width) {
                $page = $browser->createPage();
                $page->setViewport($width, 1000)->await();
                $page->setHtml(file_get_contents($out.'/html/'.$key.'.html'));
                $page->evaluate('document.fonts.ready.then(()=>{window.scrollTo(0,0);return new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(()=>setTimeout(resolve,150))))})')->getReturnValue();
                $measurement = $page->evaluate(<<<'JS'
(() => {
 const section=document.querySelector('[data-feature-grid-section]');
 const cards=[...section.querySelectorAll('article')];
 const boxes=cards.map(card=>card.getBoundingClientRect());
 const first=boxes[0];
 const heading=section.querySelector('h2');
 return {width:innerWidth,height:Math.ceil(document.querySelector('main').getBoundingClientRect().bottom+16),cards:cards.length,columns:boxes.filter(box=>Math.abs(box.top-first.top)<2).length,numbers:[...section.querySelectorAll('.feature-grid-card__number')].map(n=>n.textContent),links:section.querySelectorAll('article a').length,overflow:document.documentElement.scrollWidth>innerWidth+1,fonts:document.fonts.status,headingFont:getComputedStyle(heading).fontFamily,titleSize:getComputedStyle(cards[0].querySelector('h3')).fontSize,cardHeights:boxes.map(box=>Math.round(box.height)),textLinks:section.querySelectorAll('.feature-grid-card__link').length,separators:section.querySelectorAll('.feature-grid-card__cta--separator').length};
})()
JS)->getReturnValue();
                if ($measurement['cards'] !== 4 || $measurement['links'] !== 4 || $measurement['overflow']) throw new RuntimeException('Visual smoke check failed: '.$key.' '.$width);
                $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, 0, $width, $measurement['height'])])->saveToFile($out.'/images/'.$key.'-'.$width.'.png');
                $evidence['samples'][$key]['screenshots'][(string)$width] = ['path' => 'images/'.$key.'-'.$width.'.png', 'observed' => $measurement];
                echo $key.' '.$width.'px: '.$measurement['columns'].' columns; '.$measurement['height'].'px tall'.PHP_EOL;
                $page->close();
            }
        }
        $evidence['browser'] = $binary;
    } finally { $browser->close(); }
}
file_put_contents($out.'/catalog.json', $json($evidence));
echo 'Catalog: '.$out.'/index.html'.PHP_EOL;
