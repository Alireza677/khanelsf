<?php

namespace Tests\Browser;

use App\CMS\Blocks\ContentTabs\ContentTabsBlock;
use App\CMS\Blocks\ContentTabs\ContentTabsDataNormalizer;
use App\CMS\Blocks\Pricing\PricingCardsBlock;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use App\Services\SettingsService;
use HeadlessChromium\Browser;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use HeadlessChromium\Communication\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Fixtures\EditorialPatternsExample;
use Tests\Fixtures\InteractiveStepsExample;
use Tests\TestCase;

class EditorialContentPresetsBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_tabs_isolation_keyboard_fallback_geometry_comparison_and_theme(): void
    {
        Storage::fake('public');
        $media = InteractiveStepsExample::media(User::factory()->create());
        $normalizer = app(ContentTabsDataNormalizer::class);
        $tabs = $normalizer->normalize(EditorialPatternsExample::data('content_tabs'));
        $dark = $tabs;
        $dark['settings']['section_layout']['surface'] = 'dark';
        $dark['settings']['section_layout']['pattern'] = 'fading_blueprint';
        $many = $tabs;
        $many['settings']['section_layout'] = ['spacing' => 'compact', 'surface' => 'muted', 'pattern' => 'dots', 'width' => 'wide'];
        $many['content']['items'] = [];
        foreach (range(1, 10) as $index) {
            $item = $tabs['content']['items'][$index % 4];
            $item['id'] = null;
            $item['title'] = 'گزینه '.$index.' LongUnbrokenTitleForResponsiveLayout';
            $many['content']['items'][] = $item;
        }
        $single = $tabs;
        $single['content']['items'] = [$tabs['content']['items'][0]];
        $legacy = $tabs;
        unset($legacy['settings']['design_preset'], $legacy['settings']['section_layout']);
        $steps = $legacy;
        $steps['template'] = 'steps';
        $withMedia = $tabs;
        $withMedia['settings']['image_position'] = 'start';
        $withMedia['settings']['section_layout'] = ['spacing' => 'spacious', 'surface' => 'white', 'pattern' => 'blueprint', 'width' => 'narrow'];
        $withMedia['content']['items'][0]['media_id'] = $media[0]->id;
        $blocks = array_map(fn ($data) => ['type' => 'content_tabs', 'data' => $data], [$tabs, $tabs, $dark, $many, $single, ['content' => ['title' => 'بدون گزینه']], $legacy, $steps, $withMedia]);
        foreach (['white', 'dark'] as $surface) {
            $blocks[] = ['type' => 'pricing_cards', 'data' => EditorialPatternsExample::data('pricing_cards', $surface)];
        }
        $extra = EditorialPatternsExample::data('pricing_cards');
        $extra['content']['cards'][0]['features'][0]['marker'] = 'neutral';
        $extra['content']['cards'][0]['features'][1]['marker'] = 'none';
        $blocks[] = ['type' => 'pricing_cards', 'data' => $extra];
        $body = InteractiveStepsExample::embedImages(view('partials.page-blocks', ['blocks' => $blocks])->render(), $media);
        $html = $this->document($body, 'rtl', $this->siteStyles());
        $controller = str_replace('export const initContentTabs', 'const initContentTabs', file_get_contents(resource_path('js/components/content-tabs.js')));
        file_put_contents($this->directory().'/examples.html', str_replace('</body>', '<script>'.$controller.';initContentTabs();</script></body>', $html));
        $browser = $this->browser();
        $evidence = [];
        try {
            $page = $browser->createPage();
            $page->setHtml($html);
            $this->assertSame(35, $page->evaluate('document.querySelectorAll("[data-tabs-panel]:not([hidden])").length')->getReturnValue());
            $this->assertSame(0, $page->evaluate('document.querySelectorAll("[role=tab]").length')->getReturnValue());
            $this->assertSame(35, $page->evaluate('document.querySelectorAll("[data-tabs-panel] a").length')->getReturnValue());
            $page->evaluate($controller.';initContentTabs();initContentTabs();')->getReturnValue();
            $this->assertTrue($page->evaluate('document.querySelectorAll("[id]").length===new Set([...document.querySelectorAll("[id]")].map(e=>e.id)).size')->getReturnValue());
            $this->assertTrue($page->evaluate('[...document.querySelectorAll("[role=tab]")].every(t=>document.getElementById(t.getAttribute("aria-controls")).getAttribute("aria-labelledby")===t.id)')->getReturnValue());
            $this->assertSame(8, $page->evaluate('document.querySelectorAll("[role=tab][aria-selected=true]").length')->getReturnValue());
            foreach ([1440, 1024, 1023, 768, 390, 320] as $width) {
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
 return {overflow:document.documentElement.scrollWidth>innerWidth+1,blocks:[...document.querySelectorAll('[data-design-preset]')].map(s=>{
  const list=s.querySelector('[data-tabs-list]'), panel=s.querySelector('[role=tabpanel]:not([hidden])'),head=s.querySelector('.content-tabs__heading,.comparison-layout__heading'), ib=s.firstElementChild.getBoundingClientRect(),r=s.getBoundingClientRect();
  const lb=list?.getBoundingClientRect(),pb=panel?.getBoundingClientRect(),columns=[...s.querySelectorAll('.comparison-layout__column')],cb=columns.map(c=>c.getBoundingClientRect()),cs=columns.length?getComputedStyle(columns[0]):null;
  return {cellGap:cb.length>1?(Math.abs(cb[0].top-cb[1].top)<1?(document.dir==='rtl'?cb[0].left-cb[1].right:cb[1].left-cb[0].right):cb[1].top-cb[0].bottom):null,lowContrast:[...s.querySelectorAll('h2,h3,p,a')].filter(e=>e.getClientRects().length&&contrast(e)<4.5).map(e=>({tag:e.tagName,cls:e.className,color:getComputedStyle(e).color,bg:bg(e)})),preset:s.dataset.designPreset,direction:getComputedStyle(s).direction,width:ib.width,left:r.left,right:r.right,padding:parseFloat(getComputedStyle(s).paddingTop),minContrast:Math.min(...[...s.querySelectorAll('h2,h3,p,a')].filter(e=>e.getClientRects().length).map(contrast)),orientation:list?.getAttribute('aria-orientation'),ratio:lb&&pb?lb.width/pb.width:null,listStart:lb&&pb?(document.dir==='rtl'?lb.left>pb.left:lb.left<pb.left):null,mobileDistance:lb&&pb?pb.top-lb.bottom:null,selected:list?.querySelectorAll('[aria-selected=true]').length,tabStops:list?.querySelectorAll('[tabindex="0"]').length,numbers:list?[...list.querySelectorAll('.content-tabs__number')].map(e=>e.textContent):[],columns:cb.filter(c=>Math.abs(c.top-cb[0].top)<1).length,borderStart:cs?.borderInlineStartWidth,borderEnd:cs?.borderInlineEndWidth,gap:columns.length?getComputedStyle(columns[0].parentElement).gap:null,shadow:cs?.boxShadow};
 })};
})()
JS)->getReturnValue();
                    $this->assertFalse($m['overflow'], "$width $direction");
                    foreach ($m['blocks'] as $index => $b) {
                        $label = "$index $width $direction";
                        $this->assertSame($direction, $b['direction'], $label);
                        $this->assertGreaterThanOrEqual(4.5, $b['minContrast'], $label.json_encode($b['lowContrast']));
                        $this->assertEqualsWithDelta(0, $b['left'], 1, $label);
                        $this->assertEqualsWithDelta($width, $b['right'], 1, $label);
                        $this->assertEqualsWithDelta($width < 768 ? min($width - 32, 343) : min($width - 32, $index === 3 ? 1440 : ($index === 5 ? 760 : 1200)), $b['width'], 1, $label);
                        $this->assertEquals($width < 768 ? ($index === 3 ? 24 : ($index === 5 ? 64 : 48)) : ($index === 3 ? 40 : ($index === 5 ? 112 : 80)), $b['padding'], $label);
                        if ($b['preset'] === 'interactive_split_tabs') {
                            $this->assertSame(1, $b['selected'], $label);
                            $this->assertSame(1, $b['tabStops'], $label);
                            $this->assertSame($width >= 1024 ? 'vertical' : 'horizontal', $b['orientation'], $label);
                            if ($width >= 1024) {
                                $this->assertTrue($b['listStart'], $label);
                                $this->assertEqualsWithDelta(5 / 7, $b['ratio'], .01, $label);
                            } else {
                                $this->assertEqualsWithDelta($width <= 767 ? 12 : 16, $b['mobileDistance'], 1, $label);
                            }
                            $this->assertSame(array_map('strval', range(1, count($b['numbers']))), $b['numbers']);
                        } else {
                            $this->assertSame($width >= 768 ? 2 : 1, $b['columns'], $label);
                            $this->assertSame('0px', $b['gap'], $label);
                            $this->assertEqualsWithDelta(0, $b['cellGap'], 1, $label);
                            $this->assertSame('0px', $b['borderStart'], $label);
                            $this->assertSame('1px', $b['borderEnd'], $label);
                            $this->assertSame('none', $b['shadow'], $label);
                        }
                    }
                    $evidence[$direction][$width] = $m;
                    $page->evaluate('document.querySelector("[role=tab]").focus()')->getReturnValue();
                    $page->keyboard()->typeRawKey('Home')->typeRawKey($width >= 1024 ? 'ArrowDown' : ($direction === 'rtl' ? 'ArrowLeft' : 'ArrowRight'));
                    $this->assertSame([1, 0], $page->evaluate('[...document.querySelectorAll("[data-content-tabs]")].slice(0,2).map(s=>[...s.querySelectorAll("[role=tab]")].findIndex(t=>t.getAttribute("aria-selected")==="true"))')->getReturnValue());
                    $page->keyboard()->typeRawKey('End')->typeRawKey('Enter')->typeRawKey(' ');
                    $this->assertSame('true', $page->evaluate('document.querySelectorAll("[role=tab]")[3].getAttribute("aria-selected")')->getReturnValue());
                    $page->keyboard()->typeRawKey($width >= 1024 ? 'ArrowDown' : ($direction === 'rtl' ? 'ArrowLeft' : 'ArrowRight'));
                    $this->assertSame('true', $page->evaluate('document.querySelector("[role=tab]").getAttribute("aria-selected")')->getReturnValue());
                    $page->keyboard()->typeRawKey($width >= 1024 ? 'ArrowUp' : ($direction === 'rtl' ? 'ArrowRight' : 'ArrowLeft'));
                    $this->assertSame('true', $page->evaluate('document.querySelectorAll("[role=tab]")[3].getAttribute("aria-selected")')->getReturnValue());
                    $this->assertNotSame('none', $page->evaluate('getComputedStyle(document.activeElement).outlineStyle')->getReturnValue());
                    $page->keyboard()->typeRawKey('Home');
                    if ($direction === 'rtl' && in_array($width, [1440, 390], true)) {
                        $page->evaluate('document.activeElement.blur()')->getReturnValue();
                        $this->settle($page);
                        foreach (['[data-design-preset="interactive_split_tabs"]' => 'interactive_split_tabs', '[data-design-preset="comparison_layout"]' => 'comparison_layout', '[data-design-preset="interactive_split_tabs"].content-block--dark' => 'interactive_split_tabs-dark', '[data-design-preset="comparison_layout"].content-block--dark' => 'comparison_layout-dark'] as $selector => $name) {
                            $rect = $page->evaluate('(()=>{const s=document.querySelector('.json_encode($selector).');const r=s.getBoundingClientRect();return {top:r.top+scrollY,height:Math.ceil(r.height)}})()')->getReturnValue();
                            $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, $rect['top'], $width, $rect['height'])])->saveToFile($this->directory().'/'.$name.'-'.$width.'.png');
                        }
                    }
                }
            }
            $page->evaluate('document.querySelector(".content-tabs__media img").scrollIntoView({block:"center"})')->getReturnValue();
            $this->settle($page);
            $this->assertTrue($page->evaluate('(()=>{const i=document.querySelector(".content-tabs__media img");return i.complete&&i.naturalWidth>0})()')->getReturnValue());
            $page->getSession()->sendMessageSync(new Message('Emulation.setEmulatedMedia', ['features' => [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]]));
            $this->assertSame('none', $page->evaluate('getComputedStyle(document.querySelector("[data-tabs-panel]")).animationName')->getReturnValue());
            $this->assertSame('0s', $page->evaluate('getComputedStyle(document.querySelector("[data-tabs-tab]")).transitionDuration')->getReturnValue());
            $page->setViewport(1440, 1000)->await();
            $page->dom()->querySelector('[data-content-tabs] [data-tabs-tab]:nth-child(3)')->click();
            $this->assertSame([2, 0], $page->evaluate('[...document.querySelectorAll("[data-content-tabs]")].slice(0,2).map(s=>[...s.querySelectorAll("[role=tab]")].findIndex(t=>t.getAttribute("aria-selected")==="true"))')->getReturnValue());
            $page->evaluate('Object.entries({"--theme-container-width":"980px","--theme-primary":"#176b57","--theme-heading":"#183747","--theme-text":"#24354b","--theme-secondary":"#10283f"}).forEach(([k,v])=>document.documentElement.style.setProperty(k,v))')->getReturnValue();
            $this->settle($page);
            $themed = $page->evaluate('(()=>({width:document.querySelector(".content-tabs__inner").getBoundingClientRect().width,heading:getComputedStyle(document.querySelector(".content-tabs .block-title")).color,link:getComputedStyle(document.querySelector(".comparison-layout__link")).color,dark:getComputedStyle(document.querySelector(".comparison-layout.content-block--dark")).backgroundColor}))()')->getReturnValue();
            $this->assertEqualsWithDelta(980, $themed['width'], 1);
            $this->assertSame('rgb(24, 55, 71)', $themed['heading']);
            $this->assertSame('rgb(23, 107, 87)', $themed['link']);
            $this->assertSame('rgb(16, 40, 63)', $themed['dark']);
            $page->close();
        } finally {
            $browser->close();
        }
        file_put_contents($this->directory().'/renderer-evidence.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public function test_both_real_inspectors_show_the_saved_presets_and_existing_content_controls(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $theme = view('filament.theme')->render();
        preg_match_all('/<style\b[^>]*>(.*?)<\/style>/si', $theme, $styles);
        $css = implode("\n", $styles[1]);
        foreach (['filament/filament/app.css', 'filament/forms/forms.css', 'filament/support/support.css'] as $file) {
            $css = file_get_contents(public_path('css/'.$file)).$css;
        }
        $browser = $this->browser();
        try {
            foreach (['content_tabs', 'pricing_cards'] as $type) {
                $blocks = [['type' => $type, 'data' => EditorialPatternsExample::data($type)]];
                $record = Page::factory()->create(['title' => 'نمونه آزمایشی الگوها', 'blocks' => $blocks]);
                $template = Template::create(['title' => 'نمونه الگوها', 'slug' => 'editorial-inspector-'.$type, 'type' => 'service_single', 'status' => 'draft', 'blocks' => $blocks]);
                foreach ([['page-builder', EditPage::class, $record], ['template-editor', EditTemplate::class, $template]] as [$name, $class, $model]) {
                    $editor = Livewire::test($class, ['record' => $model->getRouteKey()])->assertOk()->call('save')->assertHasNoFormErrors();
                    $editor = Livewire::test($class, ['record' => $model->getRouteKey()])->assertOk();
                    $this->assertSame($blocks[0]['data']['settings']['design_preset'], $model->fresh()->blocks[0]['data']['settings']['design_preset']);
                    $dom = new \DOMDocument;
                    $previous = libxml_use_internal_errors(true);
                    $dom->loadHTML('<?xml encoding="UTF-8">'.$editor->html(), LIBXML_NONET);
                    libxml_clear_errors();
                    libxml_use_internal_errors($previous);
                    $node = (new \DOMXPath($dom))->query('//*[contains(concat(" ",normalize-space(@class)," ")," block-builder-editor ")]')->item(0);
                    $this->assertNotNull($node);
                    $markup = preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $dom->saveHTML($node));
                    $html = $this->embedPublicImages($this->document('<h1 style="margin:20px;font-size:22px">'.$name.' — '.$type.'</h1>'.$markup, 'rtl', $css));
                    file_put_contents($this->directory().'/'.$name.'-'.$type.'-inspector.html', $html);
                    $page = $browser->createPage();
                    $page->setViewport(1440, 2600)->await();
                    $page->setHtml($html);
                    foreach (['content', 'design'] as $tab) {
                        // Snapshot real server markup; Livewire save/reload runs above, without mocked network requests.
                        $page->evaluate('document.querySelectorAll("[x-cloak]").forEach(e=>e.removeAttribute("x-cloak"));document.querySelectorAll("[data-inspector-tab]").forEach(e=>e.style.display=e.dataset.inspectorTab==='.json_encode($tab).' ? "grid":"none");document.querySelectorAll(".block-builder-inspector__empty,.fi-dropdown-panel").forEach(e=>e.style.display="none");document.querySelectorAll(".block-builder-inspector__tabs button").forEach((e,i)=>e.classList.toggle("is-active",i==='.($tab === 'content' ? '0' : '1').'));document.querySelectorAll("*").forEach(e=>{if([...e.attributes].some(a=>a.name.startsWith("wire:loading")&&!a.name.includes(".attr")&&!a.name.includes(".class")))e.style.display="none"})')->getReturnValue();
                        $raw = $editor->get('data');
                        $page->evaluate('(()=>{const saved='.json_encode($raw, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).';document.querySelectorAll("input[id],select[id],textarea[id]").forEach(el=>{if(el.type==="radio")return;const path=el.id.split(".");if(path.shift()!=="data")return;let v=saved;for(const k of path)v=v?.[k];if(typeof v==="string"||typeof v==="number")el.value=v})})()')->getReturnValue();
                        $this->settle($page);
                        if ($tab === 'design') {
                            $picker = $page->evaluate('(()=>{const p=document.querySelector("[data-design-preset-picker]");return {selected:p.querySelector("input:checked")?.value,loaded:[...p.querySelectorAll("img")].every(i=>i.complete&&i.naturalWidth>0),images:p.querySelectorAll("img").length}})()')->getReturnValue();
                            $this->assertSame($blocks[0]['data']['settings']['design_preset'], $picker['selected']);
                            $this->assertTrue($picker['loaded']);
                            $this->assertSame(1, $picker['images']);
                        }
                        $height = $page->evaluate('Math.ceil(document.querySelector("main").getBoundingClientRect().height)')->getReturnValue();
                        $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, 0, 1440, min(2600, $height))])->saveToFile($this->directory().'/'.$name.'-'.$type.'-'.$tab.'.png');
                    }
                    $page->close();
                }
            }
        } finally {
            $browser->close();
        }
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
        $path = storage_path('framework/testing/editorial-content-presets-v1');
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

        return '<!doctype html><html lang="fa" dir="'.$direction.'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.'</style>'.$this->embedPublicImages($font).'<style>body{margin:0;font-family:var(--site-font-family);background:#f8fafc}:root{--primary-600:37,99,235}main{max-width:var(--theme-container-width,1200px);box-sizing:border-box;margin:auto;padding:0 16px}</style></head><body><main>'.$body.'</main></body></html>';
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
        foreach ([...ContentTabsBlock::designPresets(), ...PricingCardsBlock::designPresets()] as $preset) {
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
