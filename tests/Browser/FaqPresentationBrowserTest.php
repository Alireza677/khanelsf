<?php

namespace Tests\Browser;

use App\Models\Media;
use App\Models\User;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use HeadlessChromium\Communication\Message;
use HeadlessChromium\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Real Blade, built CSS, the existing production accordion, and native keyboard input. */
class FaqPresentationBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_layout_native_fallback_keyboard_multi_open_isolation_focus_and_reduced_motion(): void
    {
        $binary = getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Set CHROME_PATH to run the real-browser preview.');
        }
        Storage::fake('public');
        $user = User::factory()->create();
        $svg = file_get_contents(base_path('tests/Fixtures/faq-engineering-plan.svg'));
        $media = Media::query()->create(['model_type' => User::class, 'model_id' => $user->id, 'collection_name' => 'media_library', 'name' => 'Engineering plan',
            'file_name' => 'plan.svg', 'mime_type' => 'image/svg+xml', 'disk' => 'public', 'size' => strlen($svg), 'manipulations' => [],
            'custom_properties' => ['alt_text' => 'نمای آزمایشی قاب سازه و شبکه اعضای آن'], 'generated_conversions' => [], 'responsive_images' => []]);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), $svg);
        $sample = require base_path('tests/Fixtures/faq-phase-4-preview.php');
        $sample['content']['media_id'] = $media->id;
        $fixtures = [];
        foreach (['default', 'split'] as $variant) {
            $fixtures[] = ['data' => [...$sample, 'template' => $variant], 'preview' => $variant];
        }
        foreach (['start', 'end'] as $position) {
            foreach ([0, 1, 7] as $count) {
                $items = [];
                for ($i = 0; $i < $count; $i++) {
                    $items[] = ['question' => str_repeat('LongUnbrokenQuestion', 8), 'answer' => '<p>'.str_repeat('LongUnbrokenAnswer', 15).'</p><p><a href="/answer">Details link</a></p>'];
                }
                $fixtures[] = ['data' => ['template' => 'split', 'content' => ['title' => 'A useful introduction', 'items' => $items],
                    'settings' => ['intro_position' => $position, 'first_open' => true]], 'preview' => null];
            }
        }
        $fixtures[] = ['data' => ['template' => 'split', 'content' => ['media_id' => 99999, 'items' => [['question' => 'Only questions', 'answer' => 'Available answer']]]], 'preview' => null];
        $body = '';
        foreach ($fixtures as $fixture) {
            $body .= '<div data-faq-fixture'.($fixture['preview'] ? ' data-preview-template="'.$fixture['preview'].'"' : '').'>'
                .view('partials.blocks.faq', ['data' => $fixture['data']])->render().'</div>';
        }
        $body .= view('partials.blocks.content_tabs', ['data' => ['content' => ['items' => [['title' => 'One', 'description' => 'First panel'], ['title' => 'Two', 'description' => 'Second panel']]]]])->render();
        // Only this offline review document embeds the image; actual CMS stores its ID.
        $body = str_replace($media->getUrl(), 'data:image/svg+xml;base64,'.base64_encode($svg), $body);
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $html = '<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.'</style>'
            .'<style>:root{--theme-primary:#176b57;--theme-secondary:#182c24;--theme-text:#34463e;--theme-heading:#182c24;--theme-background:#fff;--theme-button-radius:12px}body{margin:0;font-family:Tahoma,Arial,sans-serif;background:#fff}.preview{max-width:1180px;margin:auto;padding:32px 16px}[data-faq-fixture]{margin-bottom:4rem}</style></head><body><main class="preview">'.$body.'</main></body></html>';
        // Exercise the existing controller verbatim; no parallel FAQ implementation.
        $app = file_get_contents(resource_path('js/app.js'));
        $start = strpos($app, 'const initFaqAccordions =');
        $controller = substr($app, $start, strpos($app, "if (document.querySelector('[data-hero-dotted-surface]'))", $start) - $start);
        $tabs = str_replace('export const initContentTabs', 'const initContentTabs', file_get_contents(resource_path('js/components/content-tabs.js')));
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents($directory.'/faq-phase-4-preview.html', str_replace('</body>', '<script>'.$controller.$tabs.';initFaqAccordions();initContentTabs();</script></body>', $html));
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
        try {
            $page = $browser->createPage();
            $page->setHtml($html);
            // Without JS, summary remains a native keyboard control and answers are SSR.
            $this->assertSame(23, $page->evaluate('document.querySelectorAll("details").length')->getReturnValue());
            $this->assertSame(23, $page->evaluate('document.querySelectorAll(".block-faq__answer-content").length')->getReturnValue());
            $page->evaluate('document.querySelector("summary").focus()')->getReturnValue();
            $this->pressKey($page, 'Enter');
            $page->evaluate('new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))')->getReturnValue();
            $this->assertFalse($page->evaluate('document.querySelector("details").open')->getReturnValue());
            $this->pressKey($page, ' ');
            $page->evaluate('new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))')->getReturnValue();
            $this->assertTrue($page->evaluate('document.querySelector("details").open')->getReturnValue());
            $this->assertGreaterThan(0, $page->evaluate('document.querySelector(".block-faq__answer-content").getBoundingClientRect().height')->getReturnValue());
            $page->evaluate($controller.$tabs.';initFaqAccordions();initFaqAccordions();initContentTabs();')->getReturnValue();
            $this->assertTrue($page->evaluate('[...document.querySelectorAll("summary")].every(el=>el.getAttribute("aria-expanded")===String(el.parentElement.open))')->getReturnValue());
            $this->assertTrue($page->evaluate('document.querySelectorAll("[id]").length===new Set([...document.querySelectorAll("[id]")].map(el=>el.id)).size')->getReturnValue());
            $this->assertTrue($page->evaluate('[...document.querySelectorAll("summary[aria-controls]")].every(el=>document.getElementById(el.getAttribute("aria-controls")).getAttribute("aria-labelledby")===el.id)')->getReturnValue());
            foreach ([1440, 1024, 768, 560, 390, 320] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir='.json_encode($direction))->getReturnValue();
                    $this->assertSame([], $page->evaluate($this->geometryAssertions())->getReturnValue(), "{$width}px {$direction}");
                }
                $page->evaluate('document.documentElement.dir="rtl";document.activeElement.blur();window.scrollTo(0,0)')->getReturnValue();
                if (in_array($width, [1440, 390], true)) {
                    foreach (['default', 'split'] as $variant) {
                        $bounds = $page->evaluate('document.querySelector("[data-preview-template='.$variant.']").getBoundingClientRect().toJSON()')->getReturnValue();
                        $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, max(0, $bounds['y']), $width, ceil($bounds['height']) + 32)])
                            ->saveToFile($directory."/faq-{$variant}-{$width}.png");
                    }
                }
            }
            $page->setViewport(1440, 1000)->await();
            $page->evaluate('document.querySelector("[data-preview-template=split] summary").focus()')->getReturnValue();
            $this->assertSame('2px', $page->evaluate('getComputedStyle(document.activeElement).outlineWidth')->getReturnValue());
            $this->pressKey($page, 'Enter');
            $this->assertSame('false', $page->evaluate('document.activeElement.getAttribute("aria-expanded")')->getReturnValue());
            $this->assertTrue($page->evaluate('document.querySelector("[data-preview-template=split] .block-faq__answer").inert')->getReturnValue());
            $page->evaluate('new Promise(resolve=>setTimeout(resolve,240))')->getReturnValue();
            $this->assertFalse($page->evaluate('document.querySelector("[data-preview-template=split] details").open')->getReturnValue());
            $this->pressKey($page, ' ');
            $page->evaluate('new Promise(resolve=>setTimeout(resolve,240))')->getReturnValue();
            $this->pressKey($page, 'Tab');
            $this->pressKey($page, 'Enter');
            $page->evaluate('new Promise(resolve=>setTimeout(resolve,240))')->getReturnValue();
            $this->assertSame(2, $page->evaluate('document.querySelectorAll("[data-preview-template=split] details[open]").length')->getReturnValue());
            $this->assertSame(1, $page->evaluate('document.querySelectorAll("[data-preview-template=default] details[open]").length')->getReturnValue());
            $this->assertSame('true', $page->evaluate('document.querySelector("[role=tab]").getAttribute("aria-selected")')->getReturnValue());
            $page->evaluate('document.querySelectorAll("[role=tab]")[1].click()')->getReturnValue();
            $this->assertSame(2, $page->evaluate('document.querySelectorAll("[data-preview-template=split] details[open]").length')->getReturnValue());
            $page->getSession()->sendMessageSync(new Message('Emulation.setEmulatedMedia', ['features' => [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]]));
            $page->evaluate('document.querySelector("[data-preview-template=split] summary").click()')->getReturnValue();
            $this->assertFalse($page->evaluate('document.querySelector("[data-preview-template=split] details").open')->getReturnValue());
            $this->assertSame(0, $page->evaluate('document.querySelectorAll("[data-preview-template=split] details")[0].getAnimations({subtree:true}).length')->getReturnValue());
            $this->assertSame('0s', $page->evaluate('getComputedStyle(document.querySelector("[data-preview-template=split] details")).transitionDuration')->getReturnValue());
        } finally {
            $browser->close();
        }
    }

    private function pressKey(Page $page, string $key): void
    {
        // Native summary activation needs complete CDP key data. The library's
        // raw-key helper omits virtual key codes and Enter's character event.
        [$code, $number, $text] = match ($key) {
            'Enter' => ['Enter', 13, "\r"],
            ' ' => ['Space', 32, ' '],
            'Tab' => ['Tab', 9, null],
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
    const errors = [];
    const near = (a,b) => Math.abs(a-b)<1.1;
    for (const section of document.querySelectorAll('.block-faq-section')) {
        const inner = section.querySelector('.block-faq-section__inner');
        const intro = section.querySelector('.block-faq-section__heading');
        const list = section.querySelector('.block-faq-section__items');
        for (const el of section.querySelectorAll('*')) {
            if (el.scrollWidth>el.clientWidth+1 && el.getClientRects().length && el.clientWidth) errors.push('content overflow: '+el.className);
        }
        if (!section.classList.contains('block-faq-section--split')) continue;
        if (getComputedStyle(section).direction!==document.documentElement.dir) errors.push('direction');
        const box = list.getBoundingClientRect();
        if (!intro) {
            if (!near(box.width,inner.getBoundingClientRect().width)) errors.push('empty intro width');
            continue;
        }
        const lead = intro.getBoundingClientRect();
        if (innerWidth>900) {
            if (!near(lead.top,box.top) || Math.abs(lead.width/box.width-5/7)>.01) errors.push('desktop split');
            const end = section.classList.contains('block-faq-section--intro-end');
            const introAtRight = document.documentElement.dir==='rtl' ? !end : end;
            if (introAtRight ? lead.left<box.right-1 : lead.right>box.left+1) errors.push('logical order');
        } else if (lead.bottom>box.top+1 || !near(lead.width,box.width)) errors.push('mobile intro order');
    }
    if (document.documentElement.scrollWidth>document.documentElement.clientWidth+1) errors.push('page overflow');
    return [...new Set(errors)];
})()
JS;
    }
}
