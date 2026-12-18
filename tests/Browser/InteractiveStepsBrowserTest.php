<?php

namespace Tests\Browser;

use App\CMS\Blocks\InteractiveSteps\InteractiveStepsDataNormalizer;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use App\Services\SettingsService;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use HeadlessChromium\Communication\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Fixtures\InteractiveStepsExample;
use Tests\TestCase;

class InteractiveStepsBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_interaction_keyboard_isolation_responsive_section_layout_and_real_screenshots(): void
    {
        Storage::fake('public');
        $media = InteractiveStepsExample::media(User::factory()->create());
        $data = app(InteractiveStepsDataNormalizer::class)->normalize(InteractiveStepsExample::data(array_column($media, 'id')));
        $light = $data;
        $light['settings']['section_layout'] = ['spacing' => 'compact', 'surface' => 'white', 'pattern' => 'blueprint', 'width' => 'narrow'];
        $light['content']['items'][2]['media_id'] = null;
        $light['content']['items'][2]['panel_title'] = null;
        $light['content']['items'][2]['panel_description'] = null;
        $single = $light;
        $single['content']['items'] = [$light['content']['items'][2]];
        $empty = ['content' => ['title' => 'فرایند بدون مرحله']];
        $many = $data;
        $many['settings']['section_layout'] = ['spacing' => 'spacious', 'surface' => 'muted', 'pattern' => 'dots', 'width' => 'wide'];
        $many['content']['items'] = [];
        foreach (range(1, 10) as $index) {
            $item = $data['content']['items'][$index % 4];
            $item['id'] = null;
            $item['title'] = 'مرحله '.$index.' LongUnbrokenTitleForResponsiveLayout';
            $many['content']['items'][] = $item;
        }
        $body = view('partials.page-blocks', ['blocks' => array_map(fn ($value) => ['type' => 'interactive_steps', 'data' => $value], [$data, $data, $light, $single, $empty, $many])])->render();
        $body = InteractiveStepsExample::embedImages($body, $media);
        $html = $this->document($body, $this->siteStyles());
        $controller = str_replace('export const initContentTabs', 'const initContentTabs', file_get_contents(resource_path('js/components/content-tabs.js')));
        file_put_contents($this->directory().'/engineering-workflow.html', str_replace('</body>', '<script>'.$controller.';initContentTabs();</script></body>', $html));
        $browser = $this->browser();
        $evidence = [];
        try {
            $page = $browser->createPage();
            $page->setHtml($html);
            $this->assertSame(23, $page->evaluate('document.querySelectorAll("[data-tabs-panel]:not([hidden])").length')->getReturnValue());
            $this->assertSame(23, $page->evaluate('document.querySelectorAll("[data-tabs-panel] a").length')->getReturnValue());
            $this->assertSame(0, $page->evaluate('document.querySelectorAll("[role=tab]").length')->getReturnValue());
            $page->evaluate($controller.';initContentTabs();initContentTabs();')->getReturnValue();
            $this->assertSame([0, 0, 0, 0, -1, 0], $page->evaluate($this->selection())->getReturnValue());
            $this->assertTrue($page->evaluate('document.querySelectorAll("[id]").length===new Set([...document.querySelectorAll("[id]")].map(e=>e.id)).size')->getReturnValue());
            $this->assertTrue($page->evaluate('[...document.querySelectorAll("[role=tab]")].every(t=>document.getElementById(t.getAttribute("aria-controls")).getAttribute("aria-labelledby")===t.id)')->getReturnValue());
            foreach ([1440, 1024, 1023, 768, 390, 320] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir='.json_encode($direction))->getReturnValue();
                    $this->settle($page);
                    $metrics = $page->evaluate(<<<'JS'
(() => {
 const canvas=document.createElement('canvas');canvas.width=canvas.height=1;const ctx=canvas.getContext('2d');
 const rgb=c=>{ctx.clearRect(0,0,1,1);ctx.fillStyle=c;ctx.fillRect(0,0,1,1);return [...ctx.getImageData(0,0,1,1).data].map(n=>n/255)};
 const bg=e=>{const c=rgb(getComputedStyle(e).backgroundColor);return c[3]>.99?c:e.parentElement?bg(e.parentElement):[1,1,1,1]};
 const lum=c=>c.slice(0,3).map(x=>x<=.04045?x/12.92:((x+.055)/1.055)**2.4).reduce((s,x,i)=>s+x*[.2126,.7152,.0722][i],0);
 const contrast=e=>{const a=lum(rgb(getComputedStyle(e).color)),b=lum(bg(e));return (Math.max(a,b)+.05)/(Math.min(a,b)+.05)};
 return [...document.querySelectorAll('[data-interactive-steps]')].map(root=>{
 const list=root.querySelector('[data-tabs-list]'),panel=root.querySelector('[data-tabs-panel]:not([hidden])'),media=panel?.querySelector('figure'),box=root.getBoundingClientRect();
 const text=[...root.querySelectorAll('.block-title,.block-eyebrow,.interactive-steps__step-title,.interactive-steps__summary,.interactive-steps__panel-title,.interactive-steps__details p,.interactive-steps__action')].filter(e=>e.getClientRects().length);
 return {minContrast:Math.min(...text.map(contrast)),direction:getComputedStyle(root).direction,orientation:list?.getAttribute('aria-orientation')??null,padding:parseFloat(getComputedStyle(root).paddingTop),sectionWidth:box.width,innerWidth:root.firstElementChild.getBoundingClientRect().width,mediaHeight:media?.getBoundingClientRect().height??0,gap:list&&media?media.getBoundingClientRect().top-list.getBoundingClientRect().bottom:null,overflow:document.documentElement.scrollWidth>document.documentElement.clientWidth+1,visible:root.querySelectorAll('[data-tabs-panel]:not([hidden])').length};
 });
})()
JS)->getReturnValue();
                    foreach ($metrics as $index => $m) {
                        $label = "$width $direction $index";
                        $this->assertFalse($m['overflow'], $label);
                        $this->assertSame($direction, $m['direction'], $label);
                        $this->assertGreaterThanOrEqual(4.5, $m['minContrast'], $label.' contrast');
                        $this->assertSame($index === 4 ? 0 : 1, $m['visible'], $label);
                        if ($index !== 4) {
                            $this->assertSame($width >= 1024 ? 'vertical' : 'horizontal', $m['orientation'], $label);
                            $this->assertEqualsWithDelta($page->evaluate('document.documentElement.clientWidth')->getReturnValue(), $m['sectionWidth'], 1, $label);
                            if ($width < 1024) {
                                $this->assertEqualsWithDelta($width <= 767 ? 12 : 16, $m['gap'], 1, $label.' media stays next to controls');
                            }
                        }
                    }
                    $this->assertEquals($width <= 767 ? 48 : 80, $metrics[0]['padding']);
                    $this->assertEqualsWithDelta(min($width - 32, $width <= 767 ? 343 : 760), $metrics[2]['innerWidth'], 1);
                    $page->evaluate('document.querySelector("[role=tab]").focus()')->getReturnValue();
                    $page->keyboard()->typeRawKey('Home')->typeRawKey($width >= 1024 ? 'ArrowDown' : ($direction === 'rtl' ? 'ArrowLeft' : 'ArrowRight'));
                    $this->assertSame([1, 0, 0, 0, -1, 0], $page->evaluate($this->selection())->getReturnValue());
                    $page->keyboard()->typeRawKey('End');
                    $this->assertSame([3, 0, 0, 0, -1, 0], $page->evaluate($this->selection())->getReturnValue());
                    $page->keyboard()->typeRawKey($width >= 1024 ? 'ArrowDown' : ($direction === 'rtl' ? 'ArrowLeft' : 'ArrowRight'));
                    $this->assertSame([0, 0, 0, 0, -1, 0], $page->evaluate($this->selection())->getReturnValue());
                    $page->keyboard()->typeRawKey(' ')->typeRawKey('Enter');
                    $this->assertSame('3px', $page->evaluate('getComputedStyle(document.activeElement).outlineWidth')->getReturnValue());
                    $initialHeight = $page->evaluate('document.querySelector("[data-tabs-panel]:not([hidden]) figure").getBoundingClientRect().height')->getReturnValue();
                    $page->evaluate('document.querySelectorAll("[data-interactive-steps]")[0].querySelectorAll("[role=tab]")[2].click()')->getReturnValue();
                    $this->assertSame([2, 0, 0, 0, -1, 0], $page->evaluate($this->selection())->getReturnValue());
                    $this->assertEqualsWithDelta($initialHeight, $page->evaluate('document.querySelector("[data-tabs-panel]:not([hidden]) figure").getBoundingClientRect().height')->getReturnValue(), .5);
                    $page->evaluate('document.querySelector("[role=tab]").click();scrollTo(0,0)')->getReturnValue();
                    $evidence[$direction][$width] = $metrics;
                }
            }
            $this->assertSame('', $page->evaluate('location.hash')->getReturnValue());
            $page->evaluate('document.querySelectorAll("[data-interactive-steps]")[2].querySelectorAll("[role=tab]")[2].click()')->getReturnValue();
            $this->assertTrue($page->evaluate('document.querySelectorAll("[data-interactive-steps]")[2].querySelector("[data-tabs-panel]:not([hidden]) .interactive-steps__placeholder")!==null')->getReturnValue());
            $ax = $page->getSession()->sendMessageSync(new Message('Accessibility.getFullAXTree'))->getResultData('nodes');
            $this->assertSame(23, count(array_filter($ax, fn ($node) => ($node['role']['value'] ?? null) === 'tab')));
            $this->assertSame(5, count(array_filter($ax, fn ($node) => ($node['role']['value'] ?? null) === 'tabpanel')));
            $this->assertSame(5, count(array_filter($ax, fn ($node) => count(array_filter($node['properties'] ?? [], fn ($property) => $property['name'] === 'selected' && ($property['value']['value'] ?? false) === true)) > 0)));
            $page->getSession()->sendMessageSync(new Message('Emulation.setEmulatedMedia', ['features' => [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]]));
            $this->assertSame('none', $page->evaluate('getComputedStyle(document.querySelector("[data-tabs-panel]")).animationName')->getReturnValue());
            $this->assertSame('0s', $page->evaluate('getComputedStyle(document.querySelector("[data-tabs-tab]")).transitionDuration')->getReturnValue());
            $page->getSession()->sendMessageSync(new Message('Emulation.setEmulatedMedia', ['features' => []]));
            // A long process keeps its selected control visible when crossing the desktop breakpoint.
            $page->setViewport(1440, 1000)->await();
            $page->evaluate('document.querySelectorAll("[data-interactive-steps]")[5].querySelectorAll("[role=tab]")[9].click()')->getReturnValue();
            $page->setViewport(320, 1000)->await();
            $this->settle($page);
            $this->assertTrue($page->evaluate('(()=>{const root=document.querySelectorAll("[data-interactive-steps]")[5],a=root.querySelector("[aria-selected=true]").getBoundingClientRect(),b=root.querySelector("[data-tabs-list]").getBoundingClientRect();return a.left>=b.left-1&&a.right<=b.right+1})()')->getReturnValue());
            foreach ([1440, 390] as $width) {
                $page->setViewport($width, 1000)->await();
                $page->evaluate('document.documentElement.dir="rtl";document.querySelector("[role=tab]").click();document.activeElement?.blur();scrollTo(0,0)')->getReturnValue();
                $this->settle($page);
                $rect = $page->evaluate('(()=>{const r=document.querySelector("[data-interactive-steps]").getBoundingClientRect();return {y:r.y+scrollY,h:r.height}})()')->getReturnValue();
                $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, $rect['y'], $width, ceil($rect['h']))])->saveToFile($this->directory().'/workflow-'.$width.'.png');
                if ($width === 1440) {
                    $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, $rect['y'], $width, ceil($rect['h']))])->saveToFile($this->directory().'/preview.png');
                    $lightRect = $page->evaluate('(()=>{const r=document.querySelectorAll("[data-interactive-steps]")[2].getBoundingClientRect();return {y:r.y+scrollY,h:r.height}})()')->getReturnValue();
                    $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, $lightRect['y'], $width, ceil($lightRect['h']))])->saveToFile($this->directory().'/light-no-media-1440.png');
                }
                $page->evaluate('document.querySelectorAll("[role=tab]")[2].click()')->getReturnValue();
                $this->settle($page);
                $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, $rect['y'], $width, ceil($rect['h']))])->saveToFile($this->directory().'/workflow-active-3-'.$width.'.png');
            }
            $page->close();
        } finally {
            $browser->close();
        }
        file_put_contents($this->directory().'/renderer-evidence.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public function test_real_editor_content_and_design_inspectors_after_save_reload(): void
    {
        Storage::fake('public');
        $this->actingAs($user = User::factory()->admin()->create());
        $media = InteractiveStepsExample::media($user);
        $data = InteractiveStepsExample::data(array_column($media, 'id'));
        $blocks = [['type' => 'interactive_steps', 'data' => $data]];
        $record = Page::factory()->create(['title' => 'مراحل تعاملی', 'blocks' => $blocks]);
        $template = Template::create(['title' => 'مراحل تعاملی', 'slug' => 'interactive-steps-preview', 'type' => 'page', 'status' => 'draft', 'blocks' => $blocks]);
        preg_match_all('/<style\b[^>]*>(.*?)<\/style>/si', view('filament.theme')->render(), $styles);
        $css = implode("\n", $styles[1]);
        foreach (['filament/filament/app.css', 'filament/forms/forms.css', 'filament/support/support.css'] as $file) {
            $css = file_get_contents(public_path('css/'.$file)).$css;
        }
        $browser = $this->browser();
        try {
            foreach ([['page-builder', EditPage::class, $record], ['template-editor', EditTemplate::class, $template]] as [$name, $class, $model]) {
                $editor = Livewire::test($class, ['record' => $model->getRouteKey()])->assertOk()->call('save')->assertHasNoFormErrors();
                $editor = Livewire::test($class, ['record' => $model->getRouteKey()])->assertOk();
                $this->assertCount(4, $model->fresh()->blocks[0]['data']['content']['items']);
                $dom = new \DOMDocument;
                $previous = libxml_use_internal_errors(true);
                $dom->loadHTML('<?xml encoding="UTF-8">'.$editor->html(), LIBXML_NONET);
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
                $node = (new \DOMXPath($dom))->query('//*[contains(concat(" ",normalize-space(@class)," ")," block-builder-editor ")]')->item(0);
                $this->assertNotNull($node);
                $markup = preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $dom->saveHTML($node));
                $markup = InteractiveStepsExample::embedImages($markup, $media);
                $preview = public_path('assets/blocks/interactive-steps/preview.png');
                if (! is_file($preview)) {
                    $preview = $this->directory().'/preview.png';
                }
                $markup = str_replace(asset('assets/blocks/interactive-steps/preview.png'), 'data:image/png;base64,'.base64_encode(file_get_contents($preview)), $markup);
                $html = $this->document('<h1 style="margin:20px;font-size:22px">'.$name.' — مراحل تعاملی</h1>'.$markup, $css, true);
                file_put_contents($this->directory().'/'.$name.'-inspector.html', $html);
                $page = $browser->createPage();
                $page->setViewport(1440, 1500)->await();
                $page->setHtml($html);
                foreach (['content', 'design'] as $tab) {
                    // Offline snapshot: expose only the actual inspector tab; native form state remains verified by Livewire.
                    $page->evaluate('document.querySelectorAll("[x-cloak]").forEach(e=>e.removeAttribute("x-cloak"));document.querySelectorAll("[data-inspector-tab]").forEach(e=>e.style.display=e.dataset.inspectorTab==='.json_encode($tab).' ? "grid":"none");document.querySelectorAll(".block-builder-inspector__empty,.fi-dropdown-panel").forEach(e=>e.style.display="none");document.querySelectorAll(".block-builder-inspector__tabs button").forEach((e,i)=>e.classList.toggle("is-active",i==='.($tab === 'content' ? '0' : '1').'));document.querySelectorAll("*").forEach(e=>{if([...e.attributes].some(a=>a.name.startsWith("wire:loading")&&!a.name.includes(".attr")&&!a.name.includes(".class")))e.style.display="none"})')->getReturnValue();
                    $key = array_key_first($editor->get('data.blocks'));
                    // Reflect saved input/select values that Livewire normally initializes in the browser.
                    $raw = $editor->get('data');
                    $page->evaluate('(()=>{const saved='.json_encode($raw, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).';document.querySelectorAll("input[id],select[id],textarea[id]").forEach(el=>{if(el.type==="radio")return;const path=el.id.split(".");if(path.shift()!=="data")return;let v=saved;for(const k of path)v=v?.[k];if(typeof v==="string"||typeof v==="number")el.value=v})})()')->getReturnValue();
                    $this->settle($page);
                    $this->assertTrue($page->evaluate('(()=>{const img=document.querySelector("[data-interactive-steps-preview] img");return img.complete&&img.naturalWidth>0})()')->getReturnValue());
                    $page->screenshot()->saveToFile($this->directory().'/'.$name.'-'.$tab.'.png');
                }
                $page->close();
            }
        } finally {
            $browser->close();
        }
    }

    private function selection(): string
    {
        return '[...document.querySelectorAll("[data-interactive-steps]")].map(root=>[...root.querySelectorAll("[role=tab]")].findIndex(t=>t.getAttribute("aria-selected")==="true"))';
    }

    private function siteStyles(): string
    {
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $variables = [];
        foreach (app(SettingsService::class)->themeVariables() as $key => $value) {
            if ($key !== '--theme-font-family') {
                $variables[] = $key.':'.$value;
            }
        }

        return $css.':root{'.implode(';', $variables).'}';
    }

    private function document(string $body, string $css, bool $inspector = false): string
    {
        $font = view('partials.site-font-styles')->render();
        $path = public_path('fonts/cms-default-persian.woff2');
        if (is_file($path)) {
            $font = str_replace('/fonts/cms-default-persian.woff2', 'data:font/woff2;base64,'.base64_encode(file_get_contents($path)), $font);
        }

        return '<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.'</style>'.$font.'<style>body{margin:0;font-family:var(--site-font-family);background:#f8fafc}:root{--primary-600:37,99,235}main{max-width:'.($inspector ? '1180px' : 'var(--theme-container-width,1200px)').';box-sizing:border-box;margin:auto;padding:'.($inspector ? '20px 16px' : '0 16px').'}</style></head><body><main>'.$body.'</main></body></html>';
    }

    private function browser()
    {
        $binary = getenv('CHROME_PATH') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Local Chrome is required.');
        }

        return (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
    }

    private function settle($page): void
    {
        $page->evaluate('document.fonts.ready.then(()=>new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(()=>setTimeout(r,180)))))')->getReturnValue();
    }

    private function directory(): string
    {
        $path = storage_path('framework/testing/interactive-steps-v1');
        if (! is_dir($path)) {
            mkdir($path, 0777, true);
        }

        return $path;
    }
}
