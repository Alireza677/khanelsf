<?php

use HeadlessChromium\BrowserFactory;

require __DIR__.'/../../vendor/autoload.php';
$browser = (new BrowserFactory('C:/Program Files/Google/Chrome/Application/chrome.exe'))->createBrowser(['headless' => true]);
$checks = [];
try {
    foreach (['all', 'simple', 'package', 'package-estimate', 'legacy'] as $mode) {
        if (! is_file(__DIR__.'/'.$mode.'.html')) {
            continue;
        }
        foreach ([1440, 390] as $width) {
            $page = $browser->createPage();
            $page->setViewport($width, 1100)->await();
            // Establish the local origin so module scripts and root-relative fonts load normally.
            $page->navigate('http://localhost:8000/robots.txt')->waitForNavigation();
            $html = file_get_contents(__DIR__.'/'.$mode.'.html');
            $page->setHtml($html, 15000);
            $page->evaluate('document.fonts.ready')->getReturnValue();
            $page->evaluate('Promise.race([Promise.all([...document.images].map(i=>{i.loading="eager";return i.decode().catch(()=>{})})),new Promise(r=>setTimeout(r,5000))])')->getReturnValue();
            if ($mode !== 'legacy') {
                $page->evaluate('new Promise((resolve,reject)=>{let n=0;const t=setInterval(()=>{if(document.querySelector("[data-composite-commerce]")?.dataset.ready){clearInterval(t);resolve(true)}else if(++n>100){clearInterval(t);reject(new Error("Composite script did not initialize"))}},20)})')->getReturnValue();
            }
            $page->evaluate('new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)))')->getReturnValue();
            $checks[$mode][$width] = $page->evaluate('({overflow:document.documentElement.scrollWidth>innerWidth+1, shopWidth:document.querySelector(".composite-commerce")?.getBoundingClientRect().width, simpleColumns:getComputedStyle(document.querySelector(".cc-grid--simple") || document.body).gridTemplateColumns, packageColumns:getComputedStyle(document.querySelector(".cc-grid--package") || document.body).gridTemplateColumns, imageCount:document.querySelectorAll(".cc-card-image img").length, brokenImages:[...document.querySelectorAll(".cc-card-image img")].filter(i=>i.complete&&!i.naturalWidth).length, bottomHeight:document.querySelector("[data-cc-bottom]")?.getBoundingClientRect().height, bodyPadding:parseFloat(getComputedStyle(document.body).paddingBottom)})')->getReturnValue();
            if ($width === 390 && $mode !== 'legacy') {
                $page->evaluate('document.querySelector("[data-cc-open]").click()')->getReturnValue();
                $checks[$mode][$width]['drawer'] = $page->evaluate('({open:document.querySelector("[data-cc-open]").getAttribute("aria-expanded"), modal:document.querySelector("#cc-filters").getAttribute("aria-modal"), focused:document.activeElement.id})')->getReturnValue();
                $page->evaluate('document.querySelector("[data-cc-close]").click()')->getReturnValue();
                $checks[$mode][$width]['focusReturned'] = $page->evaluate('document.activeElement.hasAttribute("data-cc-open")')->getReturnValue();
                if ($checks[$mode][$width]['drawer']['open'] !== 'true' || ! $checks[$mode][$width]['focusReturned']) {
                    throw new RuntimeException('Drawer interaction failed.');
                }
                if ($checks[$mode][$width]['bodyPadding'] < $checks[$mode][$width]['bottomHeight']) {
                    throw new RuntimeException('Bottom bar overlaps content.');
                }
                $page->evaluate('document.querySelector("[data-cc-open]").click();document.querySelector("#cc-filters").focus()')->getReturnValue();
                $page->keyboard()->typeRawKey('Tab');
                $checks[$mode][$width]['tabInsideDrawer'] = $page->evaluate('document.querySelector("#cc-filters").contains(document.activeElement)')->getReturnValue();
                $page->keyboard()->typeRawKey('Escape');
                $checks[$mode][$width]['escapeClosesDrawer'] = $page->evaluate('!document.querySelector("#cc-filters").classList.contains("is-open")')->getReturnValue();
                if (! $checks[$mode][$width]['tabInsideDrawer'] || ! $checks[$mode][$width]['escapeClosesDrawer']) {
                    throw new RuntimeException('Drawer keyboard check failed.');
                }
                $page->evaluate('document.activeElement.blur()')->getReturnValue();
            }
            $page->screenshot()->saveToFile(__DIR__.'/'.($width === 390 ? 'mobile' : 'desktop').'-'.$mode.'.png');
            $page->screenshot(['captureBeyondViewport' => true, 'clip' => $page->getFullPageClip()])->saveToFile(__DIR__.'/'.($width === 390 ? 'mobile' : 'desktop').'-'.$mode.'-full.png');
            if ($mode !== 'legacy') {
                if ($mode === 'package-estimate') {
                    $checks[$mode][$width]['invalidatedEstimate'] = $page->evaluate('(()=>{const i=document.querySelector("[name=area]");i.value="0";i.dispatchEvent(new Event("input",{bubbles:true}));return [...document.querySelectorAll("[data-cc-estimate]")].every(e=>e.textContent.includes("مقدار جدید"))&&![...document.querySelectorAll(".cc-card--package a")].some(a=>a.href.includes("package_quantity"))})()')->getReturnValue();
                    $checks[$mode][$width]['quickAreaSubmits'] = $page->evaluate('(()=>{let submitted=false;const i=document.querySelector("[name=area]");i.form.addEventListener("submit",e=>{e.preventDefault();submitted=true},{once:true});document.querySelector("[data-cc-area=\\"25\\"]").click();return submitted&&i.value==="25"})()')->getReturnValue();
                    if (! $checks[$mode][$width]['invalidatedEstimate'] || ! $checks[$mode][$width]['quickAreaSubmits']) {
                        throw new RuntimeException('Estimator interaction failed.');
                    }
                }
                $page->evaluate('document.documentElement.dir="ltr"')->getReturnValue();
                $checks[$mode][$width]['ltrOverflow'] = $page->evaluate('document.documentElement.scrollWidth>innerWidth+1')->getReturnValue();
                $checks[$mode][$width]['ltrDirection'] = $page->evaluate('getComputedStyle(document.querySelector(".composite-commerce")).direction')->getReturnValue();
                if ($checks[$mode][$width]['overflow'] || $checks[$mode][$width]['ltrOverflow'] || $checks[$mode][$width]['ltrDirection'] !== 'ltr') {
                    throw new RuntimeException('Layout direction or overflow check failed.');
                }
            }
            $page->close();
        }
    }
} finally {
    $browser->close();
}
file_put_contents(__DIR__.'/browser-checks.json', json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo json_encode($checks, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
