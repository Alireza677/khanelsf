<?php

namespace Tests\Browser;

use App\Models\Form;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use HeadlessChromium\Communication\Message;
use HeadlessChromium\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Real Blade and built CSS; only the existing shared modal script enhances form actions. */
class CTABlueprintBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_themes_layout_contrast_keyboard_actions_and_instances_across_six_widths(): void
    {
        $binary = getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Set CHROME_PATH to run the real-browser preview.');
        }
        $form = Form::query()->create(['name' => 'Review form', 'slug' => 'blueprint-review', 'status' => 'published', 'display_mode' => 'modal']);
        $samples = require base_path('tests/Fixtures/cta-blueprint-phase-5-preview.php');
        $samples['dark']['content']['primary_cta']['action']['reference_id'] = $form->id;
        $fixtures = [];
        foreach ($samples as $mode => $sample) {
            $fixtures[] = ['data' => $sample, 'preview' => $mode];
        }
        foreach (['default', 'muted', 'dark'] as $background) {
            foreach (['left', 'center'] as $alignment) {
                $fixtures[] = ['data' => ['schema_version' => 2, 'template' => 'blueprint', 'content' => [
                    'eyebrow' => 'Optional introduction', 'title' => str_repeat('LongUnbrokenTitle', 12),
                    'description' => '<p>'.str_repeat('LongUnbrokenDescription', 20).'</p>',
                    'primary_cta' => ['label' => str_repeat('LongUnbrokenButton', 10), 'action' => ['type' => 'custom_url', 'value' => '/review']],
                    'secondary_cta' => ['label' => 'Secondary destination', 'action' => ['type' => 'form', 'reference_id' => $form->id, 'display' => 'page']],
                ], 'settings' => ['background' => $background, 'alignment' => $alignment]], 'preview' => null];
            }
        }
        $fixtures[] = ['data' => ['schema_version' => 2, 'template' => 'blueprint', 'content' => ['title' => 'Only a title'], 'settings' => ['alignment' => 'center', 'background' => 'default']], 'preview' => 'minimal'];
        $fixtures[] = ['data' => ['schema_version' => 2, 'template' => 'blueprint', 'content' => ['primary_cta' => ['label' => 'Only an action', 'action' => ['type' => 'custom_url', 'value' => '/review']]], 'settings' => ['alignment' => 'center']], 'preview' => null];
        $body = '';
        foreach ($fixtures as $index => $fixture) {
            $body .= '<div data-cta-fixture'.($fixture['preview'] ? ' data-preview-mode="'.$fixture['preview'].'"' : '').'>'
                .view('partials.blocks.cta', ['data' => [...$fixture['data'], 'block_id' => sprintf('01ARZ3NDEKTSV4RRFFQ69G%04d', $index)], 'context' => ['page_url' => '/review/blueprint']])->render().'</div>';
        }
        $body .= '<div id="engineering-roadmap" tabindex="-1">Engineering roadmap / review anchor destination</div>';
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $html = '<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.'</style>'
            .'<style>:root{--theme-primary:#176b57;--theme-primary-hover:#115040;--theme-secondary:#182c24;--theme-text:#34463e;--theme-heading:#182c24;--theme-background:#fff;--theme-button-radius:12px}body{margin:0;font-family:Tahoma,Arial,sans-serif;background:#f8faf9}.preview{max-width:1180px;margin:auto;padding:32px 16px}[data-cta-fixture]{margin-bottom:3rem}</style></head><body><main class="preview">'.$body.'</main></body></html>';
        $modal = view('partials.action-form-modal-script')->render();
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents($directory.'/cta-blueprint-phase-5-preview.html', str_replace('</body>', $modal.'</body>', $html));
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
        try {
            $page = $browser->createPage();
            $page->setHtml($html);
            // No JS is necessary for the presentation, native links, or form-page fallback.
            $this->assertSame(count($fixtures), $page->evaluate('document.querySelectorAll(".block-cta-blueprint").length')->getReturnValue());
            $this->assertSame(0, $page->evaluate('document.scripts.length')->getReturnValue());
            $this->assertSame(0, $page->evaluate('document.querySelectorAll(".block-cta-blueprint img,.block-cta-blueprint svg,.block-cta-blueprint canvas").length')->getReturnValue());
            $this->assertSame('POST', $page->evaluate('document.querySelector("[data-preview-mode=dark] form").method.toUpperCase()')->getReturnValue());
            $this->assertStringContainsString('/forms/blueprint-review', $page->evaluate('document.querySelector("[data-preview-mode=dark] form").getAttribute("action")')->getReturnValue());
            foreach ([1440, 1024, 768, 560, 390, 320] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir='.json_encode($direction))->getReturnValue();
                    $this->assertSame([], $page->evaluate($this->geometryAssertions())->getReturnValue(), "{$width}px {$direction}");
                }
                $page->evaluate('document.documentElement.dir="rtl";document.activeElement.blur();window.scrollTo(0,0)')->getReturnValue();
                if (in_array($width, [1440, 390], true)) {
                    foreach (['light', 'dark'] as $mode) {
                        $bounds = $page->evaluate('document.querySelector("[data-preview-mode='.$mode.']").getBoundingClientRect().toJSON()')->getReturnValue();
                        $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, max(0, $bounds['y']), $width, ceil($bounds['height']) + 32)])
                            ->saveToFile($directory."/cta-blueprint-{$mode}-{$width}.png");
                    }
                }
            }
            $this->assertLessThan(160, $page->evaluate('document.querySelector("[data-preview-mode=minimal] section").getBoundingClientRect().height')->getReturnValue());
            $this->assertSame([], $page->evaluate($this->contrastAssertions())->getReturnValue(), 'Default theme contrast, including a conservative overlay bound.');
            $page->evaluate('document.documentElement.style.setProperty("--theme-primary","#294b88");document.documentElement.style.setProperty("--theme-primary-hover","#213c6d");document.documentElement.style.setProperty("--theme-secondary","#14233a")')->getReturnValue();
            $this->assertSame([], $page->evaluate($this->contrastAssertions())->getReturnValue(), 'Alternate theme contrast.');
            $page->evaluate('document.documentElement.style.removeProperty("--theme-primary");document.documentElement.style.removeProperty("--theme-primary-hover");document.documentElement.style.removeProperty("--theme-secondary")')->getReturnValue();
            $page->evaluate('document.querySelector("[data-preview-mode=light] a").focus()')->getReturnValue();
            $this->assertSame('3px', $page->evaluate('getComputedStyle(document.activeElement).outlineWidth')->getReturnValue());
            $this->pressKey($page, 'Tab');
            $this->assertTrue($page->evaluate('document.activeElement===document.querySelector("[data-preview-mode=dark] button")')->getReturnValue());
            $page->evaluate('document.querySelector("[data-preview-mode=light] a").focus()')->getReturnValue();
            $this->pressKey($page, 'Enter');
            $this->assertSame('#engineering-roadmap', $page->evaluate('location.hash')->getReturnValue());

            // Stub only the transport in this offline harness. HTTP integration is
            // covered separately; this is the unmodified shared production modal.
            $page->evaluate(<<<'JS'
window.reviewRequests=[];
window.fetch=async (url,options)=>{
    reviewRequests.push({url,method:options.method,block:options.body.get('_context_block_id')});
    return new Response('<h2 id="form-action-modal-title">Review consultation</h2><button data-form-action-modal-close>Close</button><input name="email" aria-label="Email">',{status:200});
};
JS)->getReturnValue();
            $page->evaluate(preg_replace('/^<script>|<\/script>$/', '', trim($modal)))->getReturnValue();
            $page->evaluate('document.querySelector("[data-preview-mode=dark] button").focus()')->getReturnValue();
            $this->assertSame('3px', $page->evaluate('getComputedStyle(document.activeElement).outlineWidth')->getReturnValue());
            $this->pressKey($page, 'Enter');
            $page->evaluate('new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))')->getReturnValue();
            $this->assertSame(1, $page->evaluate('document.querySelectorAll("[role=dialog]").length')->getReturnValue());
            $this->assertSame('POST', $page->evaluate('reviewRequests[0].method')->getReturnValue());
            $this->assertSame('01ARZ3NDEKTSV4RRFFQ69G0001', $page->evaluate('reviewRequests[0].block')->getReturnValue());
            $this->pressKey($page, 'Escape');
            $this->assertSame(0, $page->evaluate('document.querySelectorAll("[role=dialog]").length')->getReturnValue());
            $this->assertTrue($page->evaluate('document.activeElement===document.querySelector("[data-preview-mode=dark] button")')->getReturnValue());
            $page->evaluate('document.querySelector("[data-preview-mode=dark] button").click()')->getReturnValue();
            $page->evaluate('new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))')->getReturnValue();
            $page->evaluate('document.querySelector("[data-form-action-modal-close]").click()')->getReturnValue();
            $this->assertSame(0, $page->evaluate('document.querySelectorAll("[role=dialog]").length')->getReturnValue());
            $page->getSession()->sendMessageSync(new Message('Emulation.setEmulatedMedia', ['features' => [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]]));
            $this->assertSame(0, $page->evaluate('document.querySelector("[data-preview-mode=dark] section").getAnimations({subtree:true}).length')->getReturnValue());
        } finally {
            $browser->close();
        }
    }

    private function pressKey(Page $page, string $key): void
    {
        [$code, $number, $text] = match ($key) {
            'Enter' => ['Enter', 13, "\r"],
            'Tab' => ['Tab', 9, null],
            'Escape' => ['Escape', 27, null],
        };
        foreach (['keyDown', 'keyUp'] as $type) {
            $event = ['type' => $type, 'key' => $key, 'code' => $code, 'windowsVirtualKeyCode' => $number, 'nativeVirtualKeyCode' => $number];
            if ($type === 'keyDown' && $text !== null) {
                $event['text'] = $text;
            }
            $page->getSession()->sendMessageSync(new Message('Input.dispatchKeyEvent', $event));
        }
    }

    private function geometryAssertions(): string
    {
        return <<<'JS'
(() => {
    const errors=[];
    for (const section of document.querySelectorAll('.block-cta-blueprint')) {
        if (getComputedStyle(section).direction!==document.documentElement.dir) errors.push('direction');
        const content=section.querySelector('.block-cta-blueprint__content');
        const actions=section.querySelector('.block-cta-blueprint__actions');
        const pseudo=getComputedStyle(section,'::before');
        if (pseudo.pointerEvents!=='none' || !pseudo.backgroundImage.includes('linear-gradient') || !pseudo.backgroundImage.includes('radial-gradient')) errors.push('decoration');
        if (content && actions) {
            const text=content.getBoundingClientRect(), controls=actions.getBoundingClientRect();
            if (section.classList.contains('block-cta-blueprint--center') || innerWidth<=900) {
                if (text.bottom>controls.top+1) errors.push('stacked order');
            } else {
                if (Math.min(text.bottom,controls.bottom)<=Math.max(text.top,controls.top)) errors.push('desktop row');
                if (document.documentElement.dir==='rtl' ? text.left<controls.right-1 : text.right>controls.left+1) errors.push('logical order');
            }
        }
        for (const el of [section,...section.querySelectorAll('*')]) {
            if (el.scrollWidth>el.clientWidth+1 && el.getClientRects().length && el.clientWidth) errors.push('overflow: '+el.className);
        }
        if (innerWidth<=560 && actions) {
            for (const button of actions.querySelectorAll('.button')) {
                if (Math.abs(button.getBoundingClientRect().width-actions.getBoundingClientRect().width)>1.1) errors.push('mobile control width');
                if (button.getBoundingClientRect().height<44) errors.push('touch size');
            }
        }
    }
    if (document.documentElement.scrollWidth>document.documentElement.clientWidth+1) errors.push('page overflow');
    return [...new Set(errors)];
})()
JS;
    }

    private function contrastAssertions(): string
    {
        return <<<'JS'
(() => {
    const errors=[];
    const parse=value=>{
        if(value.startsWith('#')) return value.slice(1).match(/../g).map(x=>parseInt(x,16)/255);
        const parts=value.match(/[-+]?[0-9]*\.?[0-9]+/g).map(Number);
        return value.startsWith('rgb') ? parts.slice(0,3).map(x=>x/255) : parts.slice(0,3);
    };
    const blend=(fg,bg,a)=>fg.map((v,i)=>v*a+bg[i]*(1-a));
    const luminance=c=>c.map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4).reduce((s,v,i)=>s+v*[.2126,.7152,.0722][i],0);
    const ratio=(a,b)=>{const x=luminance(a),y=luminance(b);return (Math.max(x,y)+.05)/(Math.min(x,y)+.05)};
    for(const section of document.querySelectorAll('.block-cta-blueprint')) {
        const style=getComputedStyle(section), base=parse(style.backgroundColor);
        const primary=parse(style.getPropertyValue('--theme-primary').trim());
        const gridColor=parse(style.getPropertyValue(section.classList.contains('block-cta-blueprint--dark')?'--theme-background':'--theme-text').trim());
        const gridAlpha=section.classList.contains('block-cta-blueprint--dark')?.07:.06;
        // Bound both halo maxima and two intersecting grid lines; actual overlaps
        // are weaker. Test both the base surface and this conservative bound.
        let overlay=blend(primary,blend(primary,base,.12),.07);
        overlay=blend(gridColor,blend(gridColor,overlay,gridAlpha),gridAlpha);
        for(const el of section.querySelectorAll('.block-title,.block-eyebrow,.block-rich-text,.button')) {
            const s=getComputedStyle(el), ink=parse(s.color);
            const backgrounds=el.classList.contains('block-cta-blueprint__primary')?[parse(s.backgroundColor)]:[base,overlay];
            if(backgrounds.some(bg=>ratio(ink,bg)<4.5)) errors.push('contrast: '+el.className);
        }
    }
    return [...new Set(errors)];
})()
JS;
    }
}
