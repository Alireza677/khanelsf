<?php

require __DIR__.'/../../vendor/autoload.php';

use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Communication\Message;

$browser = (new BrowserFactory('C:/Program Files/Google/Chrome/Application/chrome.exe'))->createBrowser(['headless' => true]);
$browser->getConnection()->sendMessageSync(new Message('Browser.grantPermissions', [
    'origin' => 'http://127.0.0.1:8137', 'permissions' => ['clipboardReadWrite', 'clipboardSanitizedWrite'],
]));
$evidence = [];
$captureDirectory = __DIR__.'/verified';
if (! is_dir($captureDirectory)) mkdir($captureDirectory, 0777, true);
$assert = static function (bool $passed, string $label) use (&$evidence): void {
    $evidence['checks'][$label] = $passed;
    if (! $passed) throw new RuntimeException($label);
};
$js = static fn ($page, string $script) => $page->evaluate($script)->getReturnValue();
$wait = static fn ($page, string $test) => $page->evaluate('(async()=>{for(let i=0;i<100;i++){if('.$test.')return true;await new Promise(r=>setTimeout(r,100));}return false;})()')->getReturnValue(15000);
$newPage = static function (int $width, string $path) use ($browser, $js) {
    $page = $browser->createPage();
    $page->setViewport($width, 1000)->await();
    $page->addPreScript('window.__qaErrors=[];addEventListener("error",e=>window.__qaErrors.push(e.message));addEventListener("unhandledrejection",e=>window.__qaErrors.push(String(e.reason)));');
    $page->navigate('http://127.0.0.1:8137/'.$path)->waitForNavigation();
    $page->getSession()->sendMessageSync(new Message('Page.bringToFront'));
    $js($page, 'document.fonts.ready');
    return $page;
};

try {
    foreach ([1440, 390, 320] as $width) {
        foreach (['qa-original-pure', 'qa-standalone'] as $mode) {
            $page = $newPage($width, $mode);
            $metrics = $js($page, <<<'JS'
                (()=>{const root=document.querySelector('#aa-portfolio-root'), nav=root.querySelector('.aa-subnav'); const rect=root.getBoundingClientRect();const style=getComputedStyle(root);return {
                  viewport:innerWidth, scrollWidth:document.documentElement.scrollWidth, rootLeft:rect.left, rootWidth:rect.width,
                  font:style.fontFamily, colors:['--aa-bg-canvas','--aa-accent-navy','--aa-accent-amber'].map(k=>style.getPropertyValue(k).trim()),
                  mainPadding:document.querySelector('main')?getComputedStyle(document.querySelector('main')).padding:'0px', mainMargin:document.querySelector('main')?getComputedStyle(document.querySelector('main')).margin:'0px',
                  typography:Array.from(root.querySelectorAll('h1,h2,h3,h4')).map(n=>{const s=getComputedStyle(n);return [s.fontSize,s.fontWeight,s.lineHeight]}),
                  geometry:Array.from(root.querySelectorAll(':scope > header, :scope > section:not(#aa-contact), .aa-project-card')).map(n=>{const r=n.getBoundingClientRect();return [r.x,r.y,r.width,r.height]}),
                  controls:['.aa-scenario-tab','.aa-preset-btn','.aa-scope-chip','#aa-lsf-area'].map(q=>{const s=getComputedStyle(root.querySelector(q));return [s.fontSize,s.lineHeight,s.margin,s.padding,s.textAlign,s.direction]}),
                  navHeight:nav.getBoundingClientRect().height, hiddenCopy:getComputedStyle(document.querySelector('#aa-copy-brief-btn')).display,
                  menuBounds:(()=>{const r=document.querySelector('#aa-menu-toggle').getBoundingClientRect();return [r.left,r.right]})(),
                  headings:Array.from(root.querySelectorAll('h1,h2,h3')).map(n=>n.textContent.trim()), errors:window.__qaErrors
                };})()
                JS);
            $evidence['layouts'][$width][$mode] = $metrics;
            $assert($metrics['scrollWidth'] <= $width, $mode.' '.$width.' no document horizontal overflow');
            $assert(abs($metrics['rootLeft']) < 1 && abs($metrics['rootWidth'] - $width) < 1, $mode.' '.$width.' full viewport width');
            $assert($metrics['errors'] === [], $mode.' '.$width.' no JavaScript errors');
            $page->screenshot()->saveToFile($captureDirectory.'/'.$mode.'-'.$width.'.png');
            if ($mode === 'qa-standalone') {
                $assert($metrics['hiddenCopy'] === 'none', $width.' copy hidden before generation');
                $assert($metrics['mainPadding'] === '0px' && $metrics['mainMargin'] === '0px', $width.' no main spacing');
                if ($width < 1024) $assert($metrics['menuBounds'][0] >= 0 && $metrics['menuBounds'][1] <= $width, $width.' mobile menu remains on screen');
                foreach (['aa-king', 'aa-contact'] as $id) {
                    // The section ID may vary; use the actual element around the simulator.
                    $selector = $id === 'aa-king' ? '.aa-king-studio' : '#aa-contact';
                    $js($page, '(function(){const n=document.querySelector('.json_encode($selector).');if(n)scrollTo(0,n.getBoundingClientRect().top+scrollY-80);})()');
                    $page->screenshot()->saveToFile($captureDirectory.'/'.$id.'-'.$width.'.png');
                }
                $js($page, 'scrollTo(0,document.querySelector("#aa-brief-form").closest(".aa-contact-card").getBoundingClientRect().top+scrollY-80)');
                $page->screenshot()->saveToFile($captureDirectory.'/aa-brief-'.$width.'.png');
            }
            $page->close();
        }
        $before = $evidence['layouts'][$width]['qa-original-pure'];
        $after = $evidence['layouts'][$width]['qa-standalone'];
        $assert($before['colors'] === $after['colors'], $width.' original palette preserved');
        $assert($before['headings'] === $after['headings'], $width.' original headings preserved');
        $assert($before['font'] === $after['font'], $width.' global font matches original inherited font');
        $assert($before['typography'] === $after['typography'], $width.' original typography preserved');
        $relativeGeometry = static fn (array $items): array => array_map(static fn ($r): array => [$r[0], $r[1] - $items[0][1], $r[2], $r[3]], $items);
        $assert($relativeGeometry($before['geometry']) === $relativeGeometry($after['geometry']), $width.' original section and card geometry preserved');
        $assert($before['controls'] === $after['controls'], $width.' original control styles preserved');
    }

    foreach ([1440, 390] as $width) {
        $page = $newPage($width, 'qa-standalone');
        $interactions = $js($page, <<<'JS'
            (()=>{
              const q=s=>document.querySelector(s), click=s=>q(s).click(), results={};
              let before=q('#aa-bp-arch-title').textContent; click('[data-scenario="pricing"]');
              results.blueprint=q('[data-scenario="pricing"]').getAttribute('aria-selected')==='true' && q('#aa-bp-arch-title').textContent!==before;
              before=q('#aa-sol-heading').textContent;click('[data-solution-idx="5"]');
              results.ledger=q('[data-solution-idx="5"]').getAttribute('aria-selected')==='true' && q('#aa-sol-heading').textContent!==before;
              click('[data-king-preset="editorial"]');click('[data-king-block="specs"]');
              results.simulator=q('#aa-king-frame').dataset.preset==='editorial' && q('[data-king-rendered="specs"]').hidden;
              click('[data-king-block="specs"]');click('[data-mcp-cmd="seo"]');
              results.simulator=results.simulator && !q('[data-king-rendered="specs"]').hidden && q('#aa-mcp-console-log').textContent.includes('update_block_seo');
              const lead=q('.aa-crm-lead-title').textContent, stage=q('.aa-crm-lead-title').closest('.aa-crm-col').querySelector('.aa-crm-col-head').textContent;
              click('.aa-crm-move-btn');
              const moved=Array.from(document.querySelectorAll('.aa-crm-lead-title')).find(n=>n.textContent===lead);
              results.crm=moved.closest('.aa-crm-col').querySelector('.aa-crm-col-head').textContent!==stage && q('#aa-crm-status-bar').textContent.includes(lead);
              before=q('#aa-lsf-steel').textContent;
              const area=q('#aa-lsf-area');area.value='250';area.dispatchEvent(new Event('input',{bubbles:true}));
              results.lsf=q('#aa-lsf-steel').textContent!==before;
              q('#aa-contact-name').value='QA Browser Fixture';q('#aa-contact-way').value='qa@example.test';q('#aa-contact-notes').value='QA project brief';
              click('[data-scope="CRM و اتوماسیون فروش"]');q('#aa-brief-form').dispatchEvent(new Event('submit',{bubbles:true,cancelable:true}));
              results.brief=!q('#aa-brief-output').hidden && q('#aa-brief-output').textContent.includes('CRM') && !q('#aa-copy-brief-btn').hidden;
              results.errors=window.__qaErrors;
              return results;
            })()
            JS);
        $evidence['interactions'][$width] = $interactions;
        foreach (['blueprint', 'ledger', 'simulator', 'crm', 'lsf', 'brief'] as $feature) {
            $assert($interactions[$feature], $width.' '.$feature);
        }
        $assert($interactions['errors'] === [], $width.' interactions no JavaScript errors');

        $js($page, <<<'JS'
            document.querySelector('#aa-menu-toggle').click();
            document.querySelector('#aa-mobile-drawer a').click();
            JS);
        $assert($wait($page, '(function(){const nav=document.querySelector(".aa-subnav").getBoundingClientRect(),link=document.querySelector("#aa-mobile-drawer a"),target=document.querySelector(link.getAttribute("href")).getBoundingClientRect();return Math.abs(nav.top)<1 && target.top>=nav.height && target.top<=nav.height+18;})()'), $width.' sticky navigation and anchor offset');
        $assert($js($page, 'document.querySelector("#aa-menu-toggle").getAttribute("aria-expanded")==="false" && !document.querySelector("#aa-mobile-drawer").classList.contains("is-open")'), $width.' mobile navigation closes after selection');

        $js($page, 'document.querySelector("#aa-copy-brief-btn").click()');
        $evidence['clipboard'][$width] = $js($page, '(async()=>{await new Promise(r=>setTimeout(r,500));return {message:document.querySelector("#aa-toast-msg").textContent,focused:document.hasFocus(),secure:isSecureContext};})()');
        $assert($wait($page, 'document.querySelector("#aa-toast-msg").textContent.includes("کلیپ‌بورد")'), $width.' native clipboard success');
        $js($page, <<<'JS'
            Object.defineProperty(navigator,'clipboard',{value:{writeText:()=>Promise.reject(new Error('QA denied'))},configurable:true});
            document.execCommand=()=>false;document.querySelector('#aa-copy-brief-btn').click();
            JS);
        $assert($wait($page, 'document.querySelector("#aa-toast-msg").dataset.state==="error"'), $width.' clipboard rejection has no false success');

        // The UI performs genuine same-origin requests against the isolated testing database.
        $js($page, 'document.querySelector("#aa-send-brief-btn").click()');
        $assert($wait($page, '!document.querySelector("#aa-send-brief-btn").disabled && document.querySelector("#aa-toast-msg").textContent.includes("ثبت شد")'), $width.' real form success');
        $js($page, <<<'JS'
            window.__qaFetch=window.fetch;
            window.fetch=(url,options)=>{options.body.set('email','invalid');return window.__qaFetch(url,options);};
            document.querySelector('#aa-send-brief-btn').click();
            JS);
        $assert($wait($page, '!document.querySelector("#aa-send-brief-btn").disabled && document.querySelector("#aa-contact-way").getAttribute("aria-invalid")==="true"'), $width.' server validation error shown inline');
        $js($page, 'window.fetch=window.__qaFetch;document.querySelector("#aa-website").value="bot.example";document.querySelector("#aa-send-brief-btn").click()');
        $assert($wait($page, '!document.querySelector("#aa-send-brief-btn").disabled && document.querySelector("#aa-toast-msg").dataset.state==="error"'), $width.' honeypot rejected');
        $js($page, 'document.querySelector("#aa-website").value="";window.fetch=()=>Promise.resolve(new Response("{}",{status:429}));document.querySelector("#aa-send-brief-btn").click()');
        $assert($wait($page, '!document.querySelector("#aa-send-brief-btn").disabled && document.querySelector("#aa-toast-msg").textContent.includes("بیش از حد")'), $width.' rate limit feedback');
        $page->close();
    }

    $page = $newPage(390, 'qa-preview');
    $js($page, <<<'JS'
        window.__qaRequests=0;window.fetch=()=>{window.__qaRequests++;throw new Error('Preview must not submit');};
        document.querySelector('#aa-contact-name').value='QA Preview';document.querySelector('#aa-contact-way').value='qa@example.test';
        document.querySelector('#aa-send-brief-btn').click();
        JS);
    $assert($js($page, 'window.__qaRequests===0 && document.querySelector("#aa-toast-msg").dataset.state==="error"'), 'preview never submits real data');
    $page->close();
} finally {
    $browser->close();
    file_put_contents(__DIR__.'/browser-evidence.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}
echo count($evidence['checks'])." browser checks passed.\n";
