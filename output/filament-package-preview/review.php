<?php

use App\Models\Product;
use App\Models\ProductPackageItem;
use App\Models\User;
use HeadlessChromium\BrowserFactory;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

require __DIR__.'/../../vendor/autoload.php';
$phase = $argv[1] ?? 'after';
if ($phase === 'before') {
    $original = shell_exec('git show HEAD:app/Filament/Support/ProductPackageEditor.php');
    if (! str_starts_with($original ?? '', '<?php')) {
        throw new RuntimeException('Baseline editor source is unavailable.');
    }
    eval(substr($original, 5));
}
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local')) {
    throw new RuntimeException('Local review only.');
}
$phase = $argv[1] ?? 'after';
if (! in_array($phase, ['before', 'after'], true)) {
    throw new RuntimeException('Invalid review phase.');
}
$snapshot = fn () => hash('sha256', json_encode([Product::orderBy('id')->get()->toArray(), ProductPackageItem::orderBy('id')->get()->toArray()]));
$before = $snapshot();
$package = Product::where('product_type', 'package')->firstOrFail();
Auth::setUser(User::where('is_admin', true)->where('status', 'active')->firstOrFail());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$request = Request::create(config('app.url').'/admin/products/'.$package->id.'/edit');
$response = $kernel->handle($request);
if ($response->getStatusCode() !== 200) {
    throw new RuntimeException('Admin page failed: '.$response->getStatusCode());
}
$html = $response->getContent();
$kernel->terminate($request, $response);
$selector = $phase === 'before' ? '.package-quote' : '[data-admin-package-preview]';
$dom = new DOMDocument;
$previous = libxml_use_internal_errors(true);
$dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
libxml_clear_errors();
libxml_use_internal_errors($previous);
$xpath = new DOMXPath($dom);
$node = $xpath->query($phase === 'before' ? '//*[contains(concat(" ",normalize-space(@class)," ")," package-quote ")]' : '//*[@data-admin-package-preview]')->item(0);
if (! $node) {
    throw new RuntimeException('Preview is missing from admin HTTP response.');
}
$css = '';
foreach (['filament/filament/app.css', 'filament/forms/forms.css', 'filament/support/support.css'] as $file) {
    $css .= file_get_contents(public_path('css/'.$file));
}
preg_match_all('/<style\b[^>]*>.*?<\/style>/si', $html, $themeStyles);
// Render the real form's preview markup with the panel's own published styles, without external resources or Livewire transport.
$html = '<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.'</style>'.implode('', $themeStyles[0]).'</head><body class="fi-body bg-gray-50 text-gray-950 dark:bg-gray-950 dark:text-white"><main style="padding:24px;max-width:1200px;margin:auto"><section class="rounded-xl bg-white p-6 ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"><h1 class="text-lg font-semibold text-gray-950 dark:text-white">ترکیب پکیج — پیش‌نمایش محاسبه</h1><div style="margin-top:16px;min-width:0">'.$dom->saveHTML($node).'</div></section></main></body></html>';
$browser = (new BrowserFactory('C:/Program Files/Google/Chrome/Application/chrome.exe'))->createBrowser(['headless' => true]);
$checks = [];
try {
    foreach ([1440, 390] as $width) {
        foreach ($phase === 'after' ? ['light', 'dark'] : ['light'] as $theme) {
            $page = $browser->createPage();
            $page->setViewport($width, 1000)->await();
            $page->navigate('http://localhost:8000/robots.txt')->waitForNavigation();
            $page->setHtml($html, 15000);
            $page->evaluate('document.fonts.ready')->getReturnValue();
            $page->evaluate('new Promise(r=>setTimeout(r,400))')->getReturnValue();
            $page->evaluate('document.documentElement.classList.toggle("dark",'.($theme === 'dark' ? 'true' : 'false').')')->getReturnValue();
            $page->evaluate('new Promise(r=>setTimeout(r,300))')->getReturnValue();
            $page->evaluate('document.querySelector('.json_encode($selector).')?.scrollIntoView({block:"start"})')->getReturnValue();
            $page->evaluate('new Promise(r=>setTimeout(r,200))')->getReturnValue();
            $check = $page->evaluate('(()=>{const p=document.querySelector('.json_encode($selector).');if(!p)throw new Error("Preview missing");return {visible:p.getBoundingClientRect().height>0,previewWidth:p.getBoundingClientRect().width,previewHeight:p.getBoundingClientRect().height,svgSizes:[...p.querySelectorAll("svg")].map(s=>({width:s.getBoundingClientRect().width,height:s.getBoundingClientRect().height})),tableRows:p.querySelectorAll("tbody tr").length,headers:[...p.querySelectorAll("thead th")].map(t=>t.textContent.trim()),frontendStylesLoaded:[...document.styleSheets].some(s=>s.href?.includes("/build/assets/app-")),pageOverflow:document.documentElement.scrollWidth>innerWidth+1}})()')->getReturnValue();
            if (! $check['visible']) {
                throw new RuntimeException('Package tab is hidden.');
            }
            if ($phase === 'after' && ($check['pageOverflow'] || count($check['svgSizes']) !== 0 || count($check['headers']) !== 6)) {
                throw new RuntimeException('Admin preview layout check failed.');
            }
            $checks[$width][$theme] = $check;
            $checks[$width][$theme]['theme'] = $page->evaluate('({rootClass:document.documentElement.className,rootDark:document.documentElement.matches(".dark"),bodyBg:getComputedStyle(document.body).backgroundColor,text:getComputedStyle(document.querySelector("main")).color,scrollY:scrollY,previewTop:document.querySelector('.json_encode($selector).').getBoundingClientRect().top})')->getReturnValue();
            $page->evaluate('window.scrollTo({top:0,behavior:"instant"})')->getReturnValue();
            $page->screenshot()->saveToFile(__DIR__.'/'.$phase.'-'.$width.'-'.$theme.'.png');
            $page->close();
        }
    }
} finally {
    $browser->close();
}
$checks['catalog_unchanged'] = $before === $snapshot();
if (! $checks['catalog_unchanged']) {
    throw new RuntimeException('Catalog changed during preview review.');
}
file_put_contents(__DIR__.'/'.$phase.'.json', json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL;
