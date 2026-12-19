<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductPackageItem;
use App\Models\Template;
use App\Models\User;
use HeadlessChromium\BrowserFactory;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local')) {
    throw new RuntimeException('Local review only.');
}
$fingerprint = fn () => hash('sha256', json_encode([
    Product::orderBy('id')->get()->toArray(),
    ProductCategory::orderBy('id')->get()->toArray(),
    ProductPackageItem::orderBy('id')->get()->toArray(),
    Template::orderBy('id')->get()->toArray(),
]));
$before = $fingerprint();
$template = Template::where('slug', 'composite-commerce-v1')->firstOrFail();
Auth::setUser(User::where('is_admin', true)->where('status', 'active')->firstOrFail());
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$package = Product::published()->where('product_type', 'package')->first();
$queries = ['all' => [], 'simple' => ['product_type' => 'simple'], 'package' => ['product_type' => 'package']];
if ($package) {
    $queries['estimate'] = ['product_type' => 'package', 'area' => '50', 'area_unit' => $package->sales_unit];
}
$html = [];
foreach ($queries as $mode => $query) {
    $request = Request::create(route('admin.preview.templates.show', $template), 'GET', $query);
    $response = $kernel->handle($request);
    if ($response->getStatusCode() !== 200) {
        throw new RuntimeException('Preview failed: '.$mode);
    }
    $html[$mode] = $response->getContent();
    $kernel->terminate($request, $response);
}
$request = Request::create(route('admin.preview.templates.show', 8));
$response = $kernel->handle($request);
if ($response->getStatusCode() !== 200 || str_contains($response->getContent(), 'data-composite-commerce')) {
    throw new RuntimeException('Classic preview unavailable.');
}
$html['classic'] = $response->getContent();
$kernel->terminate($request, $response);
$browser = (new BrowserFactory('C:/Program Files/Google/Chrome/Application/chrome.exe'))->createBrowser(['headless' => true]);
$checks = [];
try {
    foreach ($html as $mode => $document) {
        foreach ([1440, 390] as $width) {
            $page = $browser->createPage();
            $page->setViewport($width, 1000)->await();
            $page->navigate('http://localhost:8000/robots.txt')->waitForNavigation();
            $page->setHtml($document, 15000);
            $page->evaluate('document.fonts.ready')->getReturnValue();
            $page->evaluate('Promise.race([Promise.all([...document.images].map(i=>{i.loading="eager";return i.decode().catch(()=>{})})),new Promise(r=>setTimeout(r,5000))])')->getReturnValue();
            $page->evaluate('new Promise(r=>setTimeout(r,200))')->getReturnValue();
            $check = $page->evaluate('(()=>{const s=document.querySelector(".composite-commerce"),f=document.querySelector(".cc-filters"),u=document.querySelector("#cc-unit"),cards=[...document.querySelectorAll(".cc-path")];return {overflow:document.documentElement.scrollWidth>innerWidth+1,containerWidth:document.querySelector("main>.container").getBoundingClientRect().width,shopWidth:s?.getBoundingClientRect().width,pathHeights:cards.map(c=>c.getBoundingClientRect().height),pathBadges:document.querySelectorAll(".cc-path small").length,pathTitles:cards.map(c=>c.querySelector("strong").textContent),categoryImageHeight:document.querySelector(".cc-category-image")?.getBoundingClientRect().height,categoryFit:document.querySelector(".cc-categories img")?getComputedStyle(document.querySelector(".cc-categories img")).objectFit:null,estimatorHeight:document.querySelector(".cc-estimator")?.getBoundingClientRect().height,unitWidth:u?.getBoundingClientRect().width,unitWrap:u?getComputedStyle(u).whiteSpace:null,filterPosition:f?getComputedStyle(f).position:null,bottomHeight:document.querySelector("[data-cc-bottom]")?.getBoundingClientRect().height,bodyPadding:parseFloat(getComputedStyle(document.body).paddingBottom)}})()')->getReturnValue();
            if ($check['overflow']) {
                throw new RuntimeException('Page overflow: '.$mode.'/'.$width);
            }
            if ($mode !== 'classic') {
                if ($check['pathBadges'] !== 0 || count(array_unique($check['pathHeights'])) !== 1) {
                    throw new RuntimeException('Purchase cards are not equal and badge-free.');
                }
                $check['categoryImagesContained'] = $page->evaluate('[...document.querySelectorAll(".cc-categories img")].every(i=>{const r=i.getBoundingClientRect(),p=i.parentElement.getBoundingClientRect();return r.height<=p.height+1&&r.width<=p.width+1&&getComputedStyle(i).objectFit==="contain"})')->getReturnValue();
                if (! $check['categoryImagesContained']) {
                    throw new RuntimeException('Category image overlaps its title.');
                }
                if ($width === 390 && ($check['filterPosition'] !== 'fixed' || $check['bodyPadding'] < $check['bottomHeight'])) {
                    throw new RuntimeException('Mobile filter/dock regression.');
                }
                if ($width === 1440 && $check['filterPosition'] !== 'sticky') {
                    throw new RuntimeException('Desktop filter is not sticky.');
                }
            }
            $page->screenshot()->saveToFile(__DIR__.'/'.$mode.'-'.$width.'.png');
            if ($mode !== 'classic' && $width === 1440) {
                $page->evaluate('window.scrollTo(0,document.querySelector(".cc-layout").getBoundingClientRect().top+scrollY+180)')->getReturnValue();
                $page->evaluate('new Promise(r=>setTimeout(r,250))')->getReturnValue();
                $check['sticky'] = $page->evaluate('(()=>{const f=document.querySelector(".cc-filters"),r=f.getBoundingClientRect();f.scrollTop=f.scrollHeight;return {top:r.top,expectedTop:parseFloat(getComputedStyle(f).top),bottom:r.bottom,viewport:innerHeight,canScroll:f.scrollHeight>f.clientHeight,scrolled:f.scrollTop>0}})()')->getReturnValue();
                if (abs($check['sticky']['top'] - $check['sticky']['expectedTop']) > 2 || $check['sticky']['bottom'] > 1001) {
                    throw new RuntimeException('Sticky sidebar bounds failed.');
                }
                if ($mode === 'all') {
                    $page->screenshot()->saveToFile(__DIR__.'/sticky-1440.png');
                    // The local header is static; also verify the same header when sticky.
                    $page->evaluate('const h=document.querySelector(".site-header");h.style.position="sticky";h.style.top="0px";window.dispatchEvent(new Event("resize"))')->getReturnValue();
                    $page->evaluate('new Promise(r=>setTimeout(r,200))')->getReturnValue();
                    $check['stickyHeaderClearance'] = $page->evaluate('document.querySelector(".cc-filters").getBoundingClientRect().top-document.querySelector(".site-header").getBoundingClientRect().bottom')->getReturnValue();
                    if ($check['stickyHeaderClearance'] < 15) {
                        throw new RuntimeException('Sidebar overlaps sticky header.');
                    }
                    $page->setViewport(1920, 1000)->await();
                    $page->evaluate('window.scrollTo(0,0)')->getReturnValue();
                    $page->evaluate('new Promise(r=>setTimeout(r,200))')->getReturnValue();
                    $check['wide1920'] = $page->evaluate('({width:document.querySelector("main>.container").getBoundingClientRect().width,overflow:document.documentElement.scrollWidth>innerWidth+1})')->getReturnValue();
                    if ($check['wide1920']['overflow']) {
                        throw new RuntimeException('Large desktop overflow.');
                    }
                }
            }
            if ($mode === 'estimate' && $width === 390) {
                $page->setViewport(320, 1000)->await();
                $page->evaluate('new Promise(r=>setTimeout(r,200))')->getReturnValue();
                $check['narrow320'] = $page->evaluate('(()=>{const u=document.querySelector("#cc-unit"),c=document.createElement("canvas").getContext("2d");c.font=getComputedStyle(u).font;return {overflow:document.documentElement.scrollWidth>innerWidth+1,unitWidth:u.getBoundingClientRect().width,textWidth:c.measureText(u.selectedOptions[0].textContent).width}})()')->getReturnValue();
                if ($check['narrow320']['overflow'] || $check['narrow320']['unitWidth'] < $check['narrow320']['textWidth'] + 32) {
                    throw new RuntimeException('Unit label does not fit on narrow mobile.');
                }
                $page->screenshot()->saveToFile(__DIR__.'/estimate-320.png');
            }
            $checks[$mode][$width] = $check;
            $page->close();
        }
    }
} finally {
    $browser->close();
}
$checks['catalog_and_templates_unchanged'] = $before === $fingerprint();
if (! $checks['catalog_and_templates_unchanged']) {
    throw new RuntimeException('Data changed during review.');
}
file_put_contents(__DIR__.'/visual-checks.json', json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL;
