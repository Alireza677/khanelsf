<?php

namespace Tests\Browser;

use App\CMS\Blocks\FeatureGrid\FeatureGridDesignPresets;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\TemplateResource\Pages\EditTemplate;
use App\Models\Page;
use App\Models\Template;
use App\Models\User;
use App\Services\SettingsService;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Browser geometry uses production Blade/CSS; editor saves use real Livewire. */
class SectionLayoutBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_renderer_spacing_surfaces_patterns_widths_contrast_and_interaction(): void
    {
        $browser = $this->browser();
        $evidence = [];
        $fixtures = $this->fixtures();
        // @once must run once for the whole composition, just as on a real page.
        $body = view('partials.page-blocks', ['blocks' => $fixtures])->render();
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $icons = file_get_contents(public_path('assets/iconsax/outline/style.css'));
        $iconFont = base64_encode(file_get_contents(public_path('assets/iconsax/outline/fonts/icomoon.woff')));
        $css .= preg_replace('/@font-face\s*\{[^}]+\}/s', '@font-face{font-family:icomoon;src:url(data:font/woff;base64,'.$iconFont.') format("woff");font-weight:normal;font-style:normal}', $icons, 1);
        $variables = [];
        foreach (app(SettingsService::class)->themeVariables() as $key => $value) {
            if ($key !== '--theme-font-family') {
                $variables[] = $key.':'.$value;
            }
        }
        $css .= ':root{'.implode(';', $variables).'}';
        try {
            $page = $browser->createPage();
            $page->setHtml($this->document($body, $css));
            foreach ([1440, 390] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir='.json_encode($direction))->getReturnValue();
                    $this->settle($page);
                    $metrics = $page->evaluate(<<<'JS'
(() => {
 const canvas=document.createElement('canvas');canvas.width=canvas.height=1;const ctx=canvas.getContext('2d');
 const rgb=color=>{ctx.clearRect(0,0,1,1);ctx.fillStyle=color;ctx.fillRect(0,0,1,1);return [...ctx.getImageData(0,0,1,1).data].map((n,i)=>i===3?n/255:n/255)};
 const background=el=>{const c=rgb(getComputedStyle(el).backgroundColor);return c[3]>.99?c:el.parentElement?background(el.parentElement):[1,1,1,1]};
 const lum=c=>c.slice(0,3).map(x=>x<=.04045?x/12.92:((x+.055)/1.055)**2.4).reduce((s,x,i)=>s+x*[.2126,.7152,.0722][i],0);
 const contrast=el=>{const a=lum(rgb(getComputedStyle(el).color)),b=lum(background(el));return (Math.max(a,b)+.05)/(Math.min(a,b)+.05)};
 return [...document.querySelectorAll('[data-section-layout]')].map(s=>{
  const st=getComputedStyle(s),box=s.getBoundingClientRect(),inner=s.querySelector(':scope > [class$="__inner"]'),ib=inner.getBoundingClientRect(),pattern=getComputedStyle(s,'::after');
  const texts=[...s.querySelectorAll('.block-title,h3,.block-card__description p,.block-heading p,.block-rich-text p,.block-faq__label,.block-faq__answer-content p,a')].filter(e=>e.getClientRects().length);
  const target=s.querySelector('a,summary');let clickable=true;if(target){const r=target.getBoundingClientRect();target.scrollIntoView({block:'center'});const t=target.getBoundingClientRect();clickable=target.contains(document.elementFromPoint(t.x+t.width/2,t.y+t.height/2));}
  return {spacing:s.dataset.sectionSpacing,surface:s.dataset.sectionSurface,pattern:s.dataset.sectionPattern,width:s.dataset.sectionWidth,padding:parseFloat(st.paddingTop),paddingBottom:parseFloat(st.paddingBottom),margin:parseFloat(st.marginBottom),left:box.left,right:box.right,innerWidth:ib.width,innerLeft:ib.left,innerRight:ib.right,direction:st.direction,background:st.backgroundColor,patternImage:pattern.backgroundImage,patternMask:pattern.maskImage,patternPointer:pattern.pointerEvents,patternColor:st.getPropertyValue('--section-pattern-color'),minContrast:Math.min(...texts.map(contrast)),clickable};
 });
})()
JS)->getReturnValue();
                    $this->assertCount(count($fixtures), $metrics);
                    foreach ($metrics as $index => $m) {
                        $label = $index.' '.$width.' '.$direction;
                        $spacing = ['compact' => [40, 24], 'standard' => [80, 48], 'spacious' => [112, 64]][$m['spacing']][$width === 390 ? 1 : 0];
                        $this->assertSame($spacing, (int) $m['padding'], $label);
                        $this->assertSame($m['padding'], $m['paddingBottom'], $label);
                        $this->assertEquals(0, $m['margin'], $label);
                        $this->assertEqualsWithDelta(0, $m['left'], 1, $label);
                        $this->assertEqualsWithDelta($width, $m['right'], 1, $label);
                        $this->assertSame($direction, $m['direction'], $label);
                        $cap = ['narrow' => 760, 'standard' => 1200, 'wide' => 1440][$m['width']];
                        $expected = $width === 390 ? 343 : min($width - 32, $cap);
                        $this->assertEqualsWithDelta($expected, $m['innerWidth'], 1, $label);
                        $this->assertGreaterThanOrEqual(15, $m['innerLeft'], $label);
                        $this->assertLessThanOrEqual($width - 15, $m['innerRight'], $label);
                        $this->assertGreaterThanOrEqual(4.5, $m['minContrast'], $label.' contrast');
                        $this->assertTrue($m['clickable'], $label.' pattern must not intercept');
                        if ($m['pattern'] !== 'none') {
                            $this->assertSame('none', $m['patternPointer'], $label);
                            $this->assertNotSame('none', $m['patternImage'], $label);
                        }
                        if ($m['pattern'] === 'fading_blueprint') {
                            $this->assertNotSame('none', $m['patternMask'], $label);
                        }
                    }
                    $this->assertFalse($page->evaluate('document.documentElement.scrollWidth>innerWidth+1')->getReturnValue());
                    $evidence[$direction][$width] = $metrics;
                    if ($direction === 'rtl') {
                        $page->evaluate('scrollTo(0,0)')->getReturnValue();
                        $page->screenshot()->saveToFile($this->directory().'/rhythm-'.$width.'.png');
                        // First section is the dark modern icon list, clipped without modifying markup.
                        $rect = $page->evaluate('(()=>{const r=document.querySelector("[data-section-layout]").getBoundingClientRect();return {y:r.y+scrollY,h:r.height}})()')->getReturnValue();
                        $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, $rect['y'], $width, ceil($rect['h']))])->saveToFile($this->directory().'/dark-pattern-'.$width.'.png');
                    }
                }
            }
            // Actual FAQ click through the independent pattern layer.
            $page->evaluate('document.querySelector(".block-faq__question").scrollIntoView({block:"center"})')->getReturnValue();
            $page->dom()->querySelector('.block-faq__question')->click();
            $this->assertTrue($page->evaluate('document.querySelector("details").open')->getReturnValue());
            $page->setViewport(1440, 1000)->await();
            $page->evaluate('Object.entries({"--theme-container-width":"980px","--theme-secondary":"#10283f","--theme-background":"#eef4f8"}).forEach(([k,v])=>document.documentElement.style.setProperty(k,v))')->getReturnValue();
            $this->settle($page);
            $themed = $page->evaluate(<<<'JS'
(() => ({width:document.querySelector('[data-section-width="standard"] > [class$="__inner"]').getBoundingClientRect().width,dark:getComputedStyle(document.querySelector('[data-section-surface="dark"]')).backgroundColor,muted:getComputedStyle(document.querySelector('[data-section-surface="muted"]')).backgroundColor}))()
JS)->getReturnValue();
            $this->assertEqualsWithDelta(980, $themed['width'], 1);
            $this->assertSame('rgb(16, 40, 63)', $themed['dark']);
            $this->assertSame('rgb(238, 244, 248)', $themed['muted']);
            $evidence['themeOverride'] = $themed;
            $page->close();
        } finally {
            $browser->close();
        }
        file_put_contents($this->directory().'/renderer-evidence.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public function test_actual_inspector_markup_after_save_in_both_editors(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $blocks = [$this->fixtures()[0]];
        $record = Page::factory()->create(['title' => 'چیدمان سکشن', 'blocks' => $blocks]);
        $template = Template::create(['title' => 'چیدمان سکشن', 'slug' => 'section-layout-inspector', 'type' => 'page', 'status' => 'draft', 'blocks' => $blocks]);
        $theme = view('filament.theme')->render();
        preg_match_all('/<style\b[^>]*>(.*?)<\/style>/si', $theme, $styles);
        $css = implode("\n", $styles[1]);
        foreach (['filament/filament/app.css', 'filament/forms/forms.css', 'filament/support/support.css'] as $file) {
            $css = file_get_contents(public_path('css/'.$file)).$css;
        }
        $browser = $this->browser();
        try {
            foreach ([['page-builder', EditPage::class, $record], ['template-editor', EditTemplate::class, $template]] as [$name, $class, $model]) {
                $editor = Livewire::test($class, ['record' => $model->getRouteKey()])->assertOk();
                $key = array_key_first($editor->get('data.blocks'));
                $editor->set("data.blocks.{$key}.data.settings.section_layout.pattern", 'fading_blueprint')->call('save')->assertHasNoFormErrors();
                $editor = Livewire::test($class, ['record' => $model->getRouteKey()])->assertOk();
                $this->assertSame('fading_blueprint', $model->fresh()->blocks[0]['data']['settings']['section_layout']['pattern']);
                $dom = new \DOMDocument;
                $previous = libxml_use_internal_errors(true);
                $dom->loadHTML('<?xml encoding="UTF-8">'.$editor->html(), LIBXML_NONET);
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
                $node = (new \DOMXPath($dom))->query('//*[contains(concat(" ",normalize-space(@class)," ")," block-builder-editor ")]')->item(0);
                $this->assertNotNull($node);
                $body = '<h1 style="font-size:22px;margin:20px">'.$name.' — چیدمان سکشن</h1>'.$dom->saveHTML($node);
                $body = preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $body);
                foreach (FeatureGridDesignPresets::all() as $preset) {
                    $body = str_replace(asset($preset['preview']), 'data:image/png;base64,'.base64_encode(file_get_contents(public_path($preset['preview']))), $body);
                }
                $html = $this->document($body, $css, true);
                file_put_contents($this->directory().'/'.$name.'-inspector.html', $html);
                $page = $browser->createPage();
                $page->setViewport(1440, 1500)->await();
                $page->setHtml($html);
                // Offline visual snapshot of real Inspector HTML; persistence is verified by Livewire above.
                $page->evaluate(<<<'JS'
document.querySelectorAll('[x-cloak]').forEach(e=>e.removeAttribute('x-cloak'));
document.querySelectorAll('[data-inspector-tab]').forEach(e=>e.style.display=e.dataset.inspectorTab==='design'?'grid':'none');
document.querySelectorAll('.block-builder-inspector__empty').forEach(e=>e.style.display='none');
document.querySelectorAll('.block-builder-inspector__tabs button').forEach((e,i)=>e.classList.toggle('is-active',i===1));
document.querySelectorAll('.fi-dropdown-panel').forEach(e=>e.style.display='none');
document.querySelectorAll('*').forEach(e=>{if([...e.attributes].some(a=>a.name.startsWith('wire:loading')&&!a.name.includes('.attr')&&!a.name.includes('.class')))e.style.display='none'});
JS)->getReturnValue();
                // Livewire normally hydrates native selects. Reflect the saved state in this offline snapshot.
                foreach (['spacing', 'width'] as $field) {
                    $value = $model->fresh()->blocks[0]['data']['settings']['section_layout'][$field];
                    $page->evaluate('document.querySelector(\'select[id$="section_layout.'.$field.'"]\').value='.json_encode($value))->getReturnValue();
                }
                $this->settle($page);
                $selected = $page->evaluate('[...document.querySelectorAll("[data-section-layout-picker]")].map(p=>({kind:p.dataset.sectionLayoutPicker,selected:p.querySelector("input:checked")?.value,swatches:p.querySelectorAll(".section-layout-swatch").length}))')->getReturnValue();
                $this->assertSame([['kind' => 'surface', 'selected' => 'dark', 'swatches' => 4], ['kind' => 'pattern', 'selected' => 'fading_blueprint', 'swatches' => 4]], $selected);
                $page->screenshot()->saveToFile($this->directory().'/'.$name.'-inspector.png');
                $page->close();
            }
        } finally {
            $browser->close();
        }
    }

    private function fixtures(): array
    {
        $items = [];
        foreach (['شناخت نیاز', 'انتخاب مسیر', 'انجام کار', 'بررسی نتیجه'] as $title) {
            $items[] = ['title' => $title, 'icon' => 'icon-map', 'description' => '<p>راهکاری روشن و هماهنگ برای رسیدن به نتیجه‌ای بهتر.</p>', 'button_label' => 'جزئیات بیشتر', 'action' => ['type' => 'custom_url', 'value' => '/details']];
        }
        $feature = ['type' => 'feature_grid', 'data' => ['content' => ['section_title' => 'از ایده تا نتیجه', 'section_description' => '<p>چیدمان سکشن؛ مستقل از طراحی داخلی و محتوا.</p>', 'items' => $items]]];
        $blocks = [];
        // Dark first for the delivery screenshots; all six presets on all four surfaces.
        foreach (['modern_icon_list', 'classic_cards', 'horizontal_cards', 'bento_grid', 'feature_cards', 'process_cards'] as $i => $preset) {
            foreach (['dark', 'white', 'muted', 'default'] as $j => $surface) {
                $block = $feature;
                $block['data']['settings'] = ['design_preset' => $preset, 'section_layout' => [
                    'spacing' => ['standard', 'compact', 'spacious'][$i % 3], 'surface' => $surface,
                    'pattern' => ['blueprint', 'fading_blueprint', 'dots', 'none'][$j],
                    'width' => ['wide', 'narrow', 'standard'][$i % 3],
                ]];
                $blocks[] = $block;
            }
        }
        foreach (['text_image', 'faq'] as $type) {
            foreach (['dark', 'white', 'muted', 'default'] as $i => $surface) {
                foreach (['none', 'blueprint', 'fading_blueprint', 'dots'] as $j => $pattern) {
                    $blocks[] = ['type' => $type, 'data' => [
                        'content' => ['title' => 'پاسخی روشن برای نیاز شما', 'description' => '<p>ظاهر بیرونی سکشن با رنگ‌ها و عرض استاندارد سایت هماهنگ است.</p>', 'items' => [['question' => 'چگونه شروع کنیم؟', 'answer' => '<p>مسیر مناسب را انتخاب کنید و با ما همراه شوید.</p>']]],
                        'settings' => ['section_layout' => ['spacing' => ['compact', 'standard', 'spacious'][$j % 3], 'surface' => $surface, 'pattern' => $pattern, 'width' => ['narrow', 'standard', 'wide'][$j % 3]]],
                    ]];
                }
            }
        }

        return $blocks;
    }

    private function document(string $body, string $css, bool $inspector = false): string
    {
        $font = view('partials.site-font-styles')->render();
        $path = public_path('fonts/cms-default-persian.woff2');
        if (is_file($path)) {
            $font = str_replace('/fonts/cms-default-persian.woff2', 'data:font/woff2;base64,'.base64_encode(file_get_contents($path)), $font);
        }

        return '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.'</style>'.$font.'<style>body{margin:0;font-family:var(--site-font-family);background:var(--theme-background,#f8fafc)}:root{--primary-600:37,99,235}main{'.($inspector ? 'max-width:1180px;margin:auto;padding:20px 16px' : 'max-width:var(--theme-container-width,1200px);padding:0 16px;margin:auto;box-sizing:border-box').'}</style></head><body><main>'.$body.'</main></body></html>';
    }

    private function browser()
    {
        $binary = getenv('CHROME_PATH') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Local Chrome is required for screenshots.');
        }

        return (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
    }

    private function settle($page): void
    {
        $page->evaluate('document.fonts.ready.then(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(()=>setTimeout(resolve,150)))))')->getReturnValue();
    }

    private function directory(): string
    {
        $path = storage_path('framework/testing/section-layout-v1');
        if (! is_dir($path)) {
            mkdir($path, 0777, true);
        }

        return $path;
    }
}
