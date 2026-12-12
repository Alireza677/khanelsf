<?php

// Inspect generated output only. This script does not boot Laravel or a database.
require dirname(__DIR__, 2).'/vendor/autoload.php';

use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use HeadlessChromium\Communication\Message;

$root = dirname(__DIR__, 2);
$directory = $root.'/storage/framework/testing';
$html = file_get_contents($directory.'/engineering-services-hub-preview.html');
$binary = getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
if (! is_file($binary)) {
    throw new RuntimeException('Chrome is required for the integration review.');
}
$browser = (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
$errors = [];
$requests = [];
try {
    $page = $browser->createPage();
    $session = $page->getSession();
    $session->on('method:Runtime.exceptionThrown', function (array $event) use (&$errors): void {
        $errors[] = $event['exceptionDetails'] ?? $event;
    });
    $session->on('method:Network.requestWillBeSent', function (array $event) use (&$requests): void {
        $url = $event['request']['url'] ?? '';
        if (str_starts_with($url, 'http:') || str_starts_with($url, 'https:')) {
            $requests[] = $url;
        }
    });
    $session->sendMessageSync(new Message('Network.enable'));
    $page->setHtml($html);
    $page->evaluate('document.fonts.ready')->getReturnValue();
    $page->evaluate('new Promise(resolve=>setTimeout(resolve,300))')->getReturnValue();
    $states = $page->evaluate(<<<'JS'
(() => ({
    tabs:[...document.querySelectorAll('[data-content-tabs]')].map(el=>({tabs:el.querySelectorAll('[role=tab]').length,visible:el.querySelectorAll('[data-tabs-panel]:not([hidden])').length})),
    faq:document.querySelectorAll('[data-faq-ready=true]').length,
    uniqueIds:document.querySelectorAll('[id]').length===new Set([...document.querySelectorAll('[id]')].map(el=>el.id)).size,
    images:document.querySelectorAll('main img').length,
    outboundActions:document.querySelectorAll('main a:not([data-tabs-tab]),main form').length,
    h1:document.querySelectorAll('main h1').length,
    themeFont:getComputedStyle(document.body).fontFamily
}))()
JS)->getReturnValue();
    if (array_column($states['tabs'], 'tabs') !== [4, 4] || array_column($states['tabs'], 'visible') !== [1, 1] || $states['faq'] !== 3) {
        throw new RuntimeException('Existing application bundle did not initialize the actual tabs and FAQ.');
    }
    $layouts = [];
    foreach ([1440, 1024, 768, 560, 390, 320] as $width) {
        $page->setViewport($width, 1000)->await();
        $page->evaluate('new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))')->getReturnValue();
        $layouts[$width] = $page->evaluate(<<<'JS'
(() => {
    const rect=el=>{const r=el.getBoundingClientRect();return {x:r.x,y:r.y+scrollY,width:r.width,height:r.height,bottom:r.bottom+scrollY}};
    const sections=[...document.querySelectorAll('[data-review-section]')].map(wrapper=>{
        const block=wrapper.querySelector('.content-block');
        const heading=block.querySelector('h1,h2');
        const sample=block.querySelector('article,.content-tabs__panel,.block-faq');
        const styles=sample?getComputedStyle(sample):null;
        return {key:wrapper.dataset.reviewSection,rect:rect(block),heading:heading?{tag:heading.tagName,size:getComputedStyle(heading).fontSize,lineHeight:getComputedStyle(heading).lineHeight}:null,radius:getComputedStyle(block).borderRadius,card:styles?{radius:styles.borderRadius,shadow:styles.boxShadow}:null};
    });
    sections.forEach((section,i)=>{section.gapToNext=i+1<sections.length?sections[i+1].rect.y-section.rect.bottom:null});
    const overflow=[...document.querySelectorAll('main *')].filter(el=>el.getClientRects().length&&el.clientWidth&&el.scrollWidth>el.clientWidth+1)
        .map(el=>({section:el.closest('[data-review-section]')?.dataset.reviewSection,element:el.className,overflow:getComputedStyle(el).overflowX,client:el.clientWidth,scroll:el.scrollWidth}));
    return {width:innerWidth,pageWidth:document.documentElement.clientWidth,scrollWidth:document.documentElement.scrollWidth,height:document.documentElement.scrollHeight,bodySize:getComputedStyle(document.body).fontSize,sections,overflow};
})()
JS)->getReturnValue();
        if (in_array($width, [1440, 390], true)) {
            $page->evaluate('document.activeElement.blur();window.scrollTo(0,0)')->getReturnValue();
            $height = $layouts[$width]['height'];
            $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, 0, $width, $height)])
                ->saveToFile($directory."/engineering-services-hub-{$width}.png");
            foreach ($width === 1440 ? ['hero', 'roadmap', 'fit', 'tools'] : ['roadmap', 'pricing', 'personas', 'final-cta'] as $key) {
                $bounds = $page->evaluate('document.querySelector("[data-review-section='.$key.']").getBoundingClientRect().toJSON()')->getReturnValue();
                $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, max(0, $bounds['y']), $width, ceil($bounds['height']) + 32)])
                    ->saveToFile($directory."/engineering-services-hub-{$key}-{$width}.png");
            }
        }
    }
    $page->setViewport(390, 1000)->await();
    $page->evaluate('document.querySelector("#review-roadmap [role=tab]").focus()')->getReturnValue();
    $tabFocusOutline = $page->evaluate('getComputedStyle(document.activeElement).outlineWidth')->getReturnValue();
    $page->keyboard()->typeRawKey('ArrowLeft');
    $active = fn () => $page->evaluate('[...document.querySelectorAll("[data-content-tabs]")].map(section=>[...section.querySelectorAll("[role=tab]")].findIndex(tab=>tab.getAttribute("aria-selected")==="true"))')->getReturnValue();
    $afterArrow = $active();
    $page->keyboard()->typeRawKey('End');
    $afterEnd = $active();
    $page->evaluate('document.querySelectorAll("#review-personas [role=tab]")[2].click()')->getReturnValue();
    $afterPersona = $active();
    $page->evaluate('document.querySelectorAll("#review-faq summary")[1].click()')->getReturnValue();
    $page->evaluate('new Promise(resolve=>setTimeout(resolve,240))')->getReturnValue();
    $faqOpen = $page->evaluate('document.querySelectorAll("#review-faq details[open]").length')->getReturnValue();
    $session->sendMessageSync(new Message('Emulation.setEmulatedMedia', ['features' => [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]]));
    $page->evaluate('document.querySelectorAll("#review-faq summary")[1].click()')->getReturnValue();
    $reducedMotion = $page->evaluate('!document.querySelectorAll("#review-faq details")[1].open && document.querySelectorAll("#review-faq details")[1].getAnimations({subtree:true}).length===0')->getReturnValue();
    $fallback = $browser->createPage();
    $fallback->setHtml(preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $html));
    $noJs = $fallback->evaluate('({panels:document.querySelectorAll("[data-tabs-panel]:not([hidden])").length,answers:document.querySelectorAll(".block-faq__answer").length,forms:document.forms.length})')->getReturnValue();
    $result = compact('states', 'layouts', 'errors', 'requests', 'tabFocusOutline', 'afterArrow', 'afterEnd', 'afterPersona', 'faqOpen', 'reducedMotion', 'noJs');
    file_put_contents($directory.'/engineering-services-hub/browser-review.json', json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    echo json_encode(['states' => $states, 'heights' => array_map(fn ($layout) => $layout['height'], $layouts), 'page_overflow' => array_map(fn ($layout) => $layout['scrollWidth'] > $layout['pageWidth'], $layouts),
        'interactions' => compact('afterArrow', 'afterEnd', 'afterPersona', 'faqOpen', 'reducedMotion', 'noJs'), 'errors' => $errors, 'network_requests' => $requests], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n";
} finally {
    $browser->close();
}
