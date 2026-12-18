<?php

namespace Tests\Browser;

use App\CMS\Blocks\FeatureGrid\FeatureGridDesignPresets;
use App\Services\SettingsService;
use HeadlessChromium\Browser;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\FeatureGridEditorialConnectedExample;
use Tests\TestCase;

class FeatureGridEditorialConnectedBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_examples_geometry_borders_surfaces_direction_and_focus(): void
    {
        $browser = $this->browser();
        $evidence = [];
        try {
            foreach (['editorial_grid', 'connected_grid'] as $preset) {
                foreach (['white', 'dark'] as $surface) {
                    $data = FeatureGridEditorialConnectedExample::data($preset, $surface);
                    $body = view('partials.page-blocks', ['blocks' => [['type' => 'feature_grid', 'data' => $data]]])->render();
                    $page = $browser->createPage();
                    $page->setHtml($this->document($body, 'rtl', $this->siteStyles()));
                    file_put_contents($this->directory().'/'.$preset.'-'.$surface.'.html', $this->document($body, 'rtl', $this->siteStyles()));
                    foreach ([1440, 1024, 900, 768, 390, 320] as $width) {
                        $page->setViewport($width, 1000)->await();
                        foreach (['rtl', 'ltr'] as $direction) {
                            $page->evaluate('document.documentElement.dir='.json_encode($direction))->getReturnValue();
                            $this->settle($page);
                            $m = $page->evaluate(<<<'JS'
(() => {
 const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d');canvas.width=canvas.height=1;
 const rgb=c=>{ctx.clearRect(0,0,1,1);ctx.fillStyle=c;ctx.fillRect(0,0,1,1);return [...ctx.getImageData(0,0,1,1).data].map(n=>n/255)};
 const bg=e=>{const c=rgb(getComputedStyle(e).backgroundColor);return c[3]>.99?c:e.parentElement?bg(e.parentElement):[1,1,1,1]};
 const lum=c=>c.slice(0,3).map(x=>x<=.04045?x/12.92:((x+.055)/1.055)**2.4).reduce((a,x,i)=>a+x*[.2126,.7152,.0722][i],0);
 const contrast=e=>{const a=lum(rgb(getComputedStyle(e).color)),b=lum(bg(e));return (Math.max(a,b)+.05)/(Math.min(a,b)+.05)};
 const s=document.querySelector('[data-feature-design-preset]'),h=s.querySelector('.block-heading'),g=s.querySelector('.block-grid'),cards=[...g.querySelectorAll('article')], hb=h.getBoundingClientRect(),gb=g.getBoundingClientRect(),cb=cards.map(c=>c.getBoundingClientRect()),cs=getComputedStyle(cards[0]),gs=getComputedStyle(g);
 return {minContrast:Math.min(...[...s.querySelectorAll('h2,h3,p,a')].filter(e=>e.getClientRects().length).map(contrast)),overflow:document.documentElement.scrollWidth>innerWidth+1,columns:cb.filter(r=>Math.abs(r.top-cb[0].top)<1).length,headingFirst:hb.bottom<=gb.top+1,headingStart:document.dir==='rtl'?hb.left>gb.left:hb.left<gb.left,ratio:hb.width/gb.width,gap:gs.gap,borderStart:cs.borderInlineStartWidth,borderEnd:cs.borderInlineEndWidth,borderBottom:cs.borderBottomWidth,radius:cs.borderRadius,shadow:cs.boxShadow,headingColor:getComputedStyle(h.querySelector('h2')).color,textColor:getComputedStyle(cards[0].querySelector('p')).color,numbers:s.querySelectorAll('.feature-grid-card__number').length,patternPointer:getComputedStyle(s,'::after').pointerEvents,height:Math.ceil(s.getBoundingClientRect().height),cardWidths:cb.map(r=>r.width)};
})()
JS)->getReturnValue();
                            $label = "$preset $surface $width $direction";
                            $this->assertFalse($m['overflow'], $label);
                            $this->assertGreaterThanOrEqual(4.5, $m['minContrast'], $label);
                            $this->assertSame($width < 768 ? 1 : ($preset === 'connected_grid' && $width >= 1024 ? 3 : 2), $m['columns'], $label);
                            $this->assertSame('0px', $m['gap'], $label);
                            $this->assertSame('0px', $m['borderStart'], $label);
                            $this->assertSame('1px', $m['borderEnd'], $label);
                            $this->assertSame('1px', $m['borderBottom'], $label);
                            $this->assertSame('0px', $m['radius'], $label);
                            $this->assertSame('none', $m['shadow'], $label);
                            $this->assertSame($preset === 'editorial_grid' ? 4 : 0, $m['numbers'], $label);
                            $this->assertLessThan(1, max($m['cardWidths']) - min($m['cardWidths']), $label);
                            if ($preset === 'editorial_grid' && $width >= 1024) {
                                $this->assertTrue($m['headingStart'], $label);
                                $this->assertEqualsWithDelta(5 / 7, $m['ratio'], .01, $label);
                            } else {
                                $this->assertTrue($m['headingFirst'], $label);
                            }
                            if ($surface === 'dark') {
                                $this->assertSame('rgb(255, 255, 255)', $m['textColor'], $label);
                                $this->assertSame('none', $m['patternPointer'], $label);
                            }
                            $evidence[$preset][$surface][$direction][$width] = $m;
                            if ($direction === 'rtl' && in_array($width, [1440, 390])) {
                                $page->evaluate('scrollTo(0,0)')->getReturnValue();
                                $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, 0, $width, $m['height'])])->saveToFile($this->directory().'/'.$preset.'-'.$surface.'-'.$width.'.png');
                            }
                        }
                    }
                    $page->setViewport(1440, 1000)->await();
                    $page->evaluate('document.querySelector(".feature-grid-card__link").focus()')->getReturnValue();
                    $this->assertTrue($page->evaluate('document.activeElement.matches(".feature-grid-card__link")')->getReturnValue());
                    $page->close();
                }
            }
            // Incomplete rows and all allowed desktop column counts retain equal cells.
            foreach ([2, 3, 4] as $columns) {
                $data = FeatureGridEditorialConnectedExample::data('connected_grid', 'white', $columns);
                $data['content']['items'] = array_slice(array_merge($data['content']['items'], $data['content']['items'], $data['content']['items']), 0, 7);
                $page = $browser->createPage();
                $page->setViewport(1440, 1000)->await();
                $page->setHtml($this->document(view('partials.page-blocks', ['blocks' => [['type' => 'feature_grid', 'data' => $data]]])->render(), 'rtl', $this->siteStyles()));
                $this->settle($page);
                $observed = $page->evaluate('(()=>{const cards=[...document.querySelectorAll("article")].map(c=>c.getBoundingClientRect());return {columns:cards.filter(r=>Math.abs(r.top-cards[0].top)<1).length,spread:Math.max(...cards.map(r=>r.width))-Math.min(...cards.map(r=>r.width)),overflow:document.documentElement.scrollWidth>innerWidth+1}})()')->getReturnValue();
                $this->assertSame($columns, $observed['columns']);
                $this->assertLessThan(1, $observed['spread']);
                $this->assertFalse($observed['overflow']);
                $page->close();
            }
        } finally {
            $browser->close();
        }
        file_put_contents($this->directory().'/renderer-evidence.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function browser(): Browser
    {
        $binary = getenv('CHROME_PATH') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Local Chrome is required for preset screenshots.');
        }

        return (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
    }

    private function directory(): string
    {
        $path = storage_path('framework/testing/feature-grid-editorial-connected-v1');
        if (! is_dir($path)) {
            mkdir($path, 0777, true);
        }

        return $path;
    }

    private function settle($page): void
    {
        $page->evaluate('document.fonts.ready.then(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(()=>setTimeout(resolve,150)))))')->getReturnValue();
    }

    private function document(string $body, string $direction, string $css): string
    {
        $font = view('partials.site-font-styles')->render();

        return '<!doctype html><html lang="fa" dir="'.$direction.'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.'</style>'.$this->embedPublicImages($font).'<style>body{margin:0;font-family:var(--site-font-family);background:#f8fafc}:root{--primary-600:37,99,235}main{margin:0;padding:0}</style></head><body><main>'.$body.'</main></body></html>';
    }

    private function siteStyles(): string
    {
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $icons = file_get_contents(public_path('assets/iconsax/outline/style.css'));
        $font = base64_encode(file_get_contents(public_path('assets/iconsax/outline/fonts/icomoon.woff')));
        $icons = preg_replace('/@font-face\s*\{[^}]+\}/s', '@font-face{font-family:icomoon;src:url(data:font/woff;base64,'.$font.') format("woff");font-weight:normal;font-style:normal}', $icons, 1);
        $variables = ':root{';
        foreach (app(SettingsService::class)->themeVariables() as $key => $value) {
            if ($key !== '--theme-font-family') {
                $variables .= $key.':'.$value.';';
            }
        }

        return $css.$icons.$variables.'}';
    }

    private function embedPublicImages(string $markup): string
    {
        foreach (FeatureGridDesignPresets::all() as $preset) {
            if (! is_file(public_path($preset['preview']))) {
                continue;
            }
            $markup = str_replace(asset($preset['preview']), 'data:image/png;base64,'.base64_encode(file_get_contents(public_path($preset['preview']))), $markup);
        }
        $font = public_path('fonts/cms-default-persian.woff2');
        if (is_file($font)) {
            $markup = str_replace('/fonts/cms-default-persian.woff2', 'data:font/woff2;base64,'.base64_encode(file_get_contents($font)), $markup);
        }

        return $markup;
    }
}
