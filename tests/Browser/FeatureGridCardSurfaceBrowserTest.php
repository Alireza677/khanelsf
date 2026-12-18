<?php

namespace Tests\Browser;

use App\CMS\Blocks\FeatureGrid\FeatureGridDesignPresets;
use App\Services\SettingsService;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fixtures\FeatureGridEditorialConnectedExample;
use Tests\TestCase;

class FeatureGridCardSurfaceBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_surfaces_patterns_tokens_and_legacy_appearance(): void
    {
        $binary = getenv('CHROME_PATH') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Local Chrome is required.');
        }
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true]);
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $baseline = $this->directory().'/before.css';
        $before = is_file($baseline) ? file_get_contents($baseline) : null;
        $evidence = [];
        $cardPresets = ['classic_cards', 'horizontal_cards', 'bento_grid', 'feature_cards', 'process_cards', 'connected_grid'];
        try {
            foreach (['white', 'muted', 'dark'] as $surface) {
                foreach (['blueprint', 'fading_blueprint', 'dots'] as $pattern) {
                    $blocks = [];
                    foreach (array_keys(FeatureGridDesignPresets::all()) as $preset) {
                        $data = FeatureGridEditorialConnectedExample::data($preset, $surface, 4);
                        if (count($data['content']['items']) === 3) {
                            $data['content']['items'][] = $data['content']['items'][0];
                        }
                        $data['settings']['section_layout']['pattern'] = $pattern;
                        $blocks[] = ['type' => 'feature_grid', 'data' => $data];
                    }
                    $body = view('partials.page-blocks', compact('blocks'))->render();
                    $page = $browser->createPage();
                    $page->setHtml($this->document($body, $css));
                    foreach ([1440, 390] as $width) {
                        $page->setViewport($width, 1000)->await();
                        foreach (['rtl', 'ltr'] as $direction) {
                            $page->evaluate('document.documentElement.dir='.json_encode($direction))->getReturnValue();
                            $this->settle($page);
                            foreach ($this->measure($page) as $m) {
                                $label = "$m[preset] $surface $pattern $width $direction";
                                $this->assertFalse($m['overflow'], $label);
                                $this->assertSame('none', $m['patternPointer'], $label);
                                $this->assertNotSame('none', $m['patternImage'], $label);
                                $this->assertGreaterThanOrEqual(4.5, $m['contrast'], $label);
                                foreach ($m['alphas'] as $alpha) {
                                    $this->assertSame(in_array($m['preset'], $cardPresets, true) ? 255 : 0, $alpha, $label);
                                }
                                if ($m['preset'] === 'connected_grid') {
                                    $this->assertSame('0px', $m['gap'], $label);
                                    $this->assertSame('0px', $m['radius'], $label);
                                    $this->assertSame('none', $m['shadow'], $label);
                                    $this->assertSame(['0px', '1px', '1px'], $m['separators'], $label);
                                    $this->assertSame($width === 390 ? 1 : 4, $m['columns'], $label);
                                }
                                $evidence['matrix'][] = ['surface' => $surface, 'pattern' => $pattern, 'width' => $width, 'direction' => $direction, ...$m];
                            }
                        }
                    }
                    $page->close();
                }
            }
            // Actual token changes, inherited/no section surface, and explicit manual paint.
            $blocks = [];
            foreach (array_keys(FeatureGridDesignPresets::all()) as $preset) {
                $data = FeatureGridEditorialConnectedExample::data($preset);
                unset($data['settings']['section_layout']);
                $blocks[] = ['type' => 'feature_grid', 'data' => $data];
            }
            foreach (['default', 'horizontal_cards', 'bento_grid'] as $variant) {
                $data = FeatureGridEditorialConnectedExample::data('classic_cards', 'white');
                unset($data['settings']['design_preset']);
                $data['settings'] += ['variant' => $variant, 'card_background_color' => '#dcefe4'];
                $blocks[] = ['type' => 'feature_grid', 'data' => $data];
            }
            $page = $browser->createPage();
            $body = view('partials.page-blocks', compact('blocks'))->render();
            $page->setHtml($this->document($body, $css));
            $this->settle($page);
            $this->assertSame(['rgb(220, 239, 228)', 'rgb(220, 239, 228)', 'rgb(220, 239, 228)'], $page->evaluate('[...document.querySelectorAll("[data-feature-grid-section]:not([data-feature-design-preset])")].map(s=>getComputedStyle(s.querySelector("article")).backgroundColor)')->getReturnValue());
            $initial = $this->measure($page);
            $page->evaluate('document.documentElement.style.setProperty("--color-surface", "#fffdf7");document.documentElement.style.setProperty("--color-surface-muted", "#eef4f8")')->getReturnValue();
            foreach ($this->measure($page) as $m) {
                if (in_array($m['preset'], $cardPresets, true)) {
                    $this->assertSame($m['preset'] === 'process_cards' ? 'rgb(238, 244, 248)' : 'rgb(255, 253, 247)', $m['background'], $m['preset']);
                }
            }
            $page->close();
            $evidence['without_section_layout'] = $initial;

            $blocks = [];
            foreach ([['default', 'none'], ['default', 'blueprint'], ['default', 'fading_blueprint'], ['default', 'dots'], ['white', 'none'], ['muted', 'none'], ['dark', 'none']] as [$surface, $pattern]) {
                $data = FeatureGridEditorialConnectedExample::data('connected_grid', $surface);
                $data['settings']['section_layout']['pattern'] = $pattern;
                $blocks[] = ['type' => 'feature_grid', 'data' => $data];
            }
            $page = $browser->createPage();
            $page->setHtml($this->document(view('partials.page-blocks', compact('blocks'))->render(), $css));
            $this->settle($page);
            foreach ($this->measure($page) as $m) {
                $this->assertSame([255, 255, 255], $m['alphas']);
                $this->assertGreaterThanOrEqual(4.5, $m['contrast']);
            }
            $page->close();

            // Compare real compiled before/after CSS with the same Blade and content.
            $blocks = [$this->tools('white'), $this->tools('dark')];
            $body = view('partials.page-blocks', compact('blocks'))->render();
            foreach (array_filter(['before' => $before, 'after' => $css]) as $phase => $styles) {
                $page = $browser->createPage();
                $page->setHtml($this->document($body, $styles));
                foreach ([1440, 390] as $width) {
                    $page->setViewport($width, 1000)->await();
                    $this->settle($page);
                    $measurements = $this->measure($page);
                    $evidence['comparison'][$phase][$width] = $measurements;
                    foreach ($measurements as $index => $m) {
                        $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, $m['top'], $width, $m['height'])])->saveToFile($this->directory().'/'.$phase.'-'.($index === 0 ? 'white' : 'dark').'-'.$width.'.png');
                    }
                }
                $page->close();
            }
            if ($before !== null) {
                foreach ([1440, 390] as $width) {
                    foreach ([0, 1] as $index) {
                        $old = $evidence['comparison']['before'][$width][$index];
                        $new = $evidence['comparison']['after'][$width][$index];
                        foreach (['columns', 'gap', 'radius', 'shadow', 'separators', 'padding', 'height'] as $key) {
                            $this->assertSame($old[$key], $new[$key], $key);
                        }
                        $this->assertSame([0, 0, 0, 0], $old['alphas']);
                        $this->assertSame([255, 255, 255, 255], $new['alphas']);
                    }
                }
            }
        } finally {
            $browser->close();
        }
        file_put_contents($this->directory().'/renderer-evidence.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function tools(string $surface): array
    {
        $data = FeatureGridEditorialConnectedExample::data('connected_grid', $surface, 4);
        $data['settings']['eyebrow'] = null;
        $data['settings']['section_layout']['pattern'] = 'fading_blueprint';
        $data['content']['section_title'] = 'نقشه راه مهندسی خود را همین حالا مشخص کنید';
        $data['content']['section_description'] = null;
        $data['content']['items'] = array_map(fn ($row) => ['title' => $row[0], 'description' => $row[1], 'icon' => $row[2]], [
            ['راهنمای جامع', 'فرآیند انتخاب مناسب‌ترین روش ساخت ساختمان LSF', 'icon-book'],
            ['ابزار مقایسه‌گر', 'آیا زمین شما برای سیستم LSF مناسب است یا اسکلت بتنی/فلزی/شناژی؟', 'icon-judge'],
            ['برآوردگر آنلاین', 'تخمین تقریبی بودجه و زمان‌بندی ساخت بر اساس متراژ.', 'icon-calculator'],
            ['جلسه ارزیابی فنی', '۳۰ دقیقه گفتگو با مهندس طراح و مشاور ارشد.', 'icon-messages'],
        ]);

        return ['type' => 'feature_grid', 'data' => $data];
    }

    private function measure($page): array
    {
        return $page->evaluate(<<<'JS'
(() => {
 const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d');canvas.width=canvas.height=1;
 const rgba=c=>{ctx.clearRect(0,0,1,1);ctx.fillStyle=c;ctx.fillRect(0,0,1,1);return [...ctx.getImageData(0,0,1,1).data]};
 const bg=e=>{const c=rgba(getComputedStyle(e).backgroundColor);return c[3]===255?c:e.parentElement?bg(e.parentElement):[255,255,255,255]};
 const lum=c=>c.slice(0,3).map(n=>n/255).map(x=>x<=.04045?x/12.92:((x+.055)/1.055)**2.4).reduce((a,x,i)=>a+x*[.2126,.7152,.0722][i],0);
 const contrast=e=>{const a=lum(rgba(getComputedStyle(e).color)),b=lum(bg(e));return (Math.max(a,b)+.05)/(Math.min(a,b)+.05)};
 return [...document.querySelectorAll('[data-feature-design-preset]')].map(s=>{
  const cards=[...s.querySelectorAll('article')],g=s.querySelector('.block-grid'),cs=getComputedStyle(cards[0]),b=s.getBoundingClientRect(),boxes=cards.map(c=>c.getBoundingClientRect());
  return {preset:s.dataset.featureDesignPreset,background:cs.backgroundColor,alphas:cards.map(c=>rgba(getComputedStyle(c).backgroundColor)[3]),contrast:Math.min(...[...s.querySelectorAll('h2,h3,p,a')].filter(e=>e.getClientRects().length).map(contrast)),overflow:document.documentElement.scrollWidth>innerWidth+1,patternImage:getComputedStyle(s,'::after').backgroundImage,patternPointer:getComputedStyle(s,'::after').pointerEvents,columns:boxes.filter(r=>Math.abs(r.top-boxes[0].top)<1).length,gap:getComputedStyle(g).gap,radius:cs.borderRadius,shadow:cs.boxShadow,separators:[cs.borderInlineStartWidth,cs.borderInlineEndWidth,cs.borderBottomWidth],padding:cs.padding,top:Math.ceil(b.top+scrollY),height:Math.ceil(b.height)};
 });
})()
JS)->getReturnValue();
    }

    private function document(string $body, string $css): string
    {
        $variables = ':root{';
        foreach (app(SettingsService::class)->themeVariables() as $key => $value) {
            $variables .= $key.':'.$value.';';
        }
        $icons = file_get_contents(public_path('assets/iconsax/outline/style.css'));
        $woff = base64_encode(file_get_contents(public_path('assets/iconsax/outline/fonts/icomoon.woff')));
        $icons = preg_replace('/@font-face\s*\{[^}]+\}/s', '@font-face{font-family:icomoon;src:url(data:font/woff;base64,'.$woff.') format("woff")}', $icons, 1);
        $font = view('partials.site-font-styles')->render();
        $fontPath = public_path('fonts/cms-default-persian.woff2');
        if (is_file($fontPath)) {
            $font = str_replace('/fonts/cms-default-persian.woff2', 'data:font/woff2;base64,'.base64_encode(file_get_contents($fontPath)), $font);
        }

        return '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.$icons.$variables.'}body{margin:0}main{padding:0}</style>'.$font.'</head><body><main>'.$body.'</main></body></html>';
    }

    private function settle($page): void
    {
        $page->evaluate('document.fonts.ready.then(()=>new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(r))))')->getReturnValue();
    }

    private function directory(): string
    {
        $directory = storage_path('framework/testing/feature-grid-card-surfaces-v1');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        return $directory;
    }
}
