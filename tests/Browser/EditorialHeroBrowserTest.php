<?php

namespace Tests\Browser;

use App\CMS\Blocks\Hero\HeroBlock;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use App\Services\SettingsService;
use HeadlessChromium\Browser;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Fixtures\EditorialHeroExample;
use Tests\TestCase;

class EditorialHeroBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_renderer_surfaces_patterns_geometry_transparency_responsive_and_existing_full_bleed(): void
    {
        Storage::fake('public');
        $media = EditorialHeroExample::media(User::factory()->create());
        $base = EditorialHeroExample::data($media);
        $fixtures = [$base];
        foreach (['white', 'muted', 'dark', 'default'] as $surface) {
            foreach (['none', 'blueprint', 'fading_blueprint', 'dots'] as $pattern) {
                $data = $base;
                $i = count($fixtures) % 3;
                $data['settings']['section_layout'] = ['spacing' => ['compact', 'standard', 'spacious'][$i], 'width' => ['narrow', 'standard', 'wide'][$i], 'surface' => $surface, 'pattern' => $pattern];
                $fixtures[] = $data;
            }
        }
        $noImage = $base;
        $noImage['content']['media'] = ['source_id' => 99999, 'url' => 'javascript:invalid'];
        $noImage['content']['primary_cta'] = ['label' => 'Invalid', 'action' => ['type' => 'custom_url', 'value' => 'javascript:invalid']];
        $fixtures[] = $noImage;
        $noActions = $base;
        $noActions['content']['primary_cta'] = [];
        $noActions['content']['secondary_cta'] = [];
        $fixtures[] = $noActions;
        $blocks = array_map(fn ($data) => ['type' => 'hero', 'data' => $data], $fixtures);
        foreach (['hero_1', 'hero_2', 'hero_3'] as $template) {
            $legacy = $base;
            $legacy['template'] = $template;
            unset($legacy['settings']['design_preset'], $legacy['settings']['section_layout']);
            $blocks[] = ['type' => 'hero', 'data' => $legacy];
        }
        $body = EditorialHeroExample::embed(view('partials.page-blocks', ['blocks' => $blocks])->render(), $media);
        $html = $this->document($body, 'rtl', $this->siteStyles());
        file_put_contents($this->directory().'/examples.html', $html);
        $browser = $this->browser();
        $evidence = [];
        try {
            $page = $browser->createPage();
            $page->setHtml($html);
            foreach ([1440, 1024, 1023, 768, 390, 320] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir='.json_encode($direction))->getReturnValue();
                    $this->settle($page);
                    $metrics = $page->evaluate(<<<'JS'
(() => {
 const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d');canvas.width=canvas.height=1;
 const rgb=c=>{ctx.clearRect(0,0,1,1);ctx.fillStyle=c;ctx.fillRect(0,0,1,1);return [...ctx.getImageData(0,0,1,1).data].map(n=>n/255)};
 const bg=e=>{const c=rgb(getComputedStyle(e).backgroundColor);return c[3]>.99?c:e.parentElement?bg(e.parentElement):[1,1,1,1]};
 const lum=c=>c.slice(0,3).map(x=>x<=.04045?x/12.92:((x+.055)/1.055)**2.4).reduce((a,x,i)=>a+x*[.2126,.7152,.0722][i],0);
 const contrast=e=>{const a=lum(rgb(getComputedStyle(e).color)),b=lum(bg(e));return (Math.max(a,b)+.05)/(Math.min(a,b)+.05)};
 return {overflow:document.documentElement.scrollWidth>innerWidth+1,blocks:[...document.querySelectorAll('[data-design-preset="editorial_split_hero"]')].map(s=>{
  const c=s.querySelector('.shared-hero__content'),m=s.querySelector('.shared-hero__media'),img=m?.querySelector('img'),r=s.getBoundingClientRect(),ib=s.firstElementChild.getBoundingClientRect(),cb=c.getBoundingClientRect(),mb=m?.getBoundingClientRect(),pattern=getComputedStyle(s,'::after');
  return {direction:getComputedStyle(s).direction,width:ib.width,left:r.left,right:r.right,padding:parseFloat(getComputedStyle(s).paddingTop),spacing:s.dataset.sectionSpacing,surface:s.dataset.sectionSurface,pattern:s.dataset.sectionPattern,container:s.dataset.sectionWidth,patternImage:pattern.backgroundImage,patternMask:pattern.maskImage,patternPointer:pattern.pointerEvents,media:!!img,ratio:mb?cb.width/mb.width:null,contentStart:mb?(document.dir==='rtl'?cb.left>mb.left:cb.left<mb.left):true,contentFirst:mb?cb.bottom<=mb.top+1:true,fit:img?getComputedStyle(img).objectFit:null,mediaPosition:img?getComputedStyle(img).position:null,fontSize:parseFloat(getComputedStyle(s.querySelector('.block-title')).fontSize),minContrast:Math.min(...[...s.querySelectorAll('h1,h2,p,a')].filter(e=>e.getClientRects().length).map(contrast)),actions:s.querySelectorAll('.shared-hero__actions a').length};
 }),legacyWidths:[...document.querySelectorAll('.hero-template-1,.hero-template-2,.hero-template-3')].map(s=>s.getBoundingClientRect().width)};
})()
JS)->getReturnValue();
                    $this->assertFalse($metrics['overflow'], "$width $direction");
                    foreach ($metrics['blocks'] as $index => $m) {
                        $label = "$index $width $direction";
                        $this->assertSame($direction, $m['direction'], $label);
                        $this->assertEqualsWithDelta(0, $m['left'], 1, $label);
                        $this->assertEqualsWithDelta($width, $m['right'], 1, $label);
                        $padding = ['compact' => [40, 24], 'standard' => [80, 48], 'spacious' => [112, 64]][$m['spacing']][$width < 768 ? 1 : 0];
                        $this->assertEquals($padding, $m['padding'], $label);
                        $maximum = ['narrow' => 760, 'standard' => 1200, 'wide' => 1440][$m['container']];
                        $this->assertEqualsWithDelta($width < 768 ? min($width - 32, 343) : min($width - 32, $maximum), $m['width'], 1, $label);
                        $this->assertGreaterThanOrEqual(4.5, $m['minContrast'], $label);
                        if ($m['media']) {
                            $this->assertSame('contain', $m['fit'], $label);
                            $this->assertSame('static', $m['mediaPosition'], $label);
                            if ($width >= 1024) {
                                $this->assertEqualsWithDelta(7 / 5, $m['ratio'], .01, $label);
                                $this->assertTrue($m['contentStart'], $label);
                            } else {
                                $this->assertTrue($m['contentFirst'], $label);
                            }
                        }
                        if ($m['pattern'] !== 'none') {
                            $this->assertSame('none', $m['patternPointer'], $label);
                            $this->assertNotSame('none', $m['patternImage'], $label);
                        }
                        if ($m['pattern'] === 'fading_blueprint') {
                            $this->assertNotSame('none', $m['patternMask'], $label);
                        }
                    }
                    $this->assertEqualsWithDelta($width, $metrics['legacyWidths'][2], 1, 'Existing Hero 3 full bleed');
                    $evidence[$direction][$width] = $metrics;
                    if ($direction === 'rtl' && in_array($width, [1440, 390])) {
                        foreach (['[data-design-preset="editorial_split_hero"]' => 'hero', '[data-design-preset="editorial_split_hero"].content-block--dark' => 'hero-dark'] as $selector => $name) {
                            $r = $page->evaluate('(()=>{const r=document.querySelector('.json_encode($selector).').getBoundingClientRect();return {y:r.top+scrollY,h:Math.ceil(r.height)}})()')->getReturnValue();
                            $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, $r['y'], $width, $r['h'])])->saveToFile($this->directory().'/'.$name.'-'.$width.'.png');
                        }
                    }
                }
            }
            $alpha = $page->evaluate('(()=>{const i=document.querySelector("[data-design-preset] img"),c=document.createElement("canvas");c.width=i.naturalWidth;c.height=i.naturalHeight;const x=c.getContext("2d");x.drawImage(i,0,0);return {corner:x.getImageData(0,0,1,1).data[3],loaded:i.complete,width:i.naturalWidth}})()')->getReturnValue();
            $this->assertSame(0, $alpha['corner']);
            $this->assertTrue($alpha['loaded']);
            $this->assertSame(840, $alpha['width']);
            $page->evaluate('document.querySelector("[data-design-preset] a").focus()')->getReturnValue();
            $this->assertNotSame('none', $page->evaluate('getComputedStyle(document.activeElement).outlineStyle')->getReturnValue());
            $page->setViewport(1440, 1000)->await();
            $page->evaluate('Object.entries({"--theme-container-width":"980px","--theme-heading":"#234567","--theme-secondary":"#10283f","--theme-primary":"#064e3b"}).forEach(([k,v])=>document.documentElement.style.setProperty(k,v))')->getReturnValue();
            $this->settle($page);
            $tokens = $page->evaluate('(()=>{const s=document.querySelector("[data-design-preset]"),d=document.querySelector("[data-design-preset].content-block--dark");return {width:s.firstElementChild.getBoundingClientRect().width,heading:getComputedStyle(s.querySelector(".block-title")).color,accent:getComputedStyle(s.querySelector(".shared-hero__eyebrow")).color,dark:getComputedStyle(d).backgroundColor}})()')->getReturnValue();
            $this->assertEqualsWithDelta(980, $tokens['width'], 1);
            $this->assertSame('rgb(35, 69, 103)', $tokens['heading']);
            $this->assertSame('rgb(6, 78, 59)', $tokens['accent']);
            $this->assertSame('rgb(16, 40, 63)', $tokens['dark']);
            $evidence['global_tokens'] = $tokens;

            // Selecting the internal preset alone must not require any outer layout selection.
            $withoutLayout = $base;
            unset($withoutLayout['settings']['section_layout']);
            $body = EditorialHeroExample::embed(view('partials.page-blocks', ['blocks' => [['type' => 'hero', 'data' => $withoutLayout]]])->render(), $media);
            $page->setHtml($this->document($body, 'ltr', $this->siteStyles()));
            foreach ([1440, 390] as $width) {
                $page->setViewport($width, 1000)->await();
                $this->settle($page);
                $m = $page->evaluate('(()=>{const s=document.querySelector("[data-design-preset]"),c=s.querySelector(".shared-hero__content").getBoundingClientRect(),m=s.querySelector(".shared-hero__media").getBoundingClientRect();return {outer:s.hasAttribute("data-section-layout"),padding:parseFloat(getComputedStyle(s).paddingTop),ratio:c.width/m.width,stacked:c.bottom<=m.top+1,overflow:document.documentElement.scrollWidth>innerWidth+1}})()')->getReturnValue();
                $this->assertFalse($m['outer']);
                $this->assertFalse($m['overflow']);
                $this->assertEquals($width < 768 ? 48 : 80, $m['padding']);
                if ($width >= 1024) {
                    $this->assertEqualsWithDelta(7 / 5, $m['ratio'], .01);
                } else {
                    $this->assertTrue($m['stacked']);
                }
                $evidence['preset_without_section_layout'][$width] = $m;
            }
            $page->close();
        } finally {
            $browser->close();
        }
        file_put_contents($this->directory().'/renderer-evidence.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public function test_both_real_inspectors_show_the_saved_presets_and_existing_content_controls(): void
    {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        Storage::fake('public');
        $media = EditorialHeroExample::media($user);
        $theme = view('filament.theme')->render();
        preg_match_all('/<style\b[^>]*>(.*?)<\/style>/si', $theme, $styles);
        $css = implode("\n", $styles[1]);
        foreach (['filament/filament/app.css', 'filament/forms/forms.css', 'filament/support/support.css'] as $file) {
            $css = file_get_contents(public_path('css/'.$file)).$css;
        }
        $browser = $this->browser();
        try {
            foreach (['hero'] as $type) {
                $blocks = [['type' => $type, 'data' => EditorialHeroExample::data($media)]];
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
                    $markup = EditorialHeroExample::embed($markup, $media);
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
        $path = storage_path('framework/testing/hero-editorial-v1');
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
        foreach (HeroBlock::designPresets() as $preset) {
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
