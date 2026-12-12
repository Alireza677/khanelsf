<?php

namespace Tests\Browser;

use App\CMS\Blocks\ContentTabs\ContentTabsDataNormalizer;
use App\Models\Media;
use App\Models\User;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Communication\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Local, self-contained preview: real Blade, built CSS and the production controller. */
class ContentTabsBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_progressive_tabs_keyboard_boundaries_isolation_layout_and_reduced_motion(): void
    {
        $binary = getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Set CHROME_PATH to run the browser harness.');
        }
        Storage::fake('public');
        $user = User::factory()->create();
        $media = Media::query()->create([
            'model_type' => User::class, 'model_id' => $user->id, 'collection_name' => 'media_library', 'name' => 'Preview',
            'file_name' => 'preview.png', 'mime_type' => 'image/png', 'disk' => 'public', 'size' => 100,
            'manipulations' => [], 'custom_properties' => ['alt_text' => 'نمودار نمونه'], 'generated_conversions' => [], 'responsive_images' => [],
        ]);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), 'preview');
        $items = [];
        foreach (range(1, 5) as $index) {
            $items[] = [
                'title' => $index === 3 ? 'عنوان طولانی برای آزمون نمایش واکنش‌گرا LongUnbrokenTitleWithoutAnySpaces' : 'مسیر '.$index,
                'badge' => 'انتخاب '.$index, 'panel_title' => 'راهکار متناسب با نیاز شما '.$index,
                'icon' => $index === 1 ? 'heroicon-o-squares-2x2' : null,
                'description' => '<p>این متن نمونه برای بررسی محتوای پنل، فاصله‌گذاری و دسترس‌پذیری است. Choose a path to explore its details.</p>',
                'highlight' => 'اطلاعات روشن، تصمیم آگاهانه', 'media_id' => $index === 1 ? $media->id : null,
                'button' => ['label' => 'مشاهده جزئیات', 'action' => ['type' => 'custom_url', 'value' => '/details-'.$index]],
                'secondary_button' => ['label' => 'ارتباط با ما', 'action' => ['type' => 'custom_url', 'value' => '/contact-'.$index]],
            ];
        }
        $data = app(ContentTabsDataNormalizer::class)->normalize(['content' => ['title' => 'مسیر مناسب خود را انتخاب کنید', 'eyebrow' => 'CONTENT TABS / DEFAULT', 'items' => $items]]);
        $steps = $data;
        $steps['template'] = 'steps';
        $steps['content']['eyebrow'] = 'CONTENT TABS / STEPS';
        $steps['content']['title'] = 'گام‌به‌گام تا نتیجه';
        $steps['settings']['default_item_id'] = $steps['content']['items'][1]['id'];
        $single = $steps;
        $single['content']['items'] = [$items[0]];
        $empty = ['content' => ['title' => 'بدون تب']];
        $body = view('partials.page-blocks', ['blocks' => array_map(fn ($value) => ['type' => 'content_tabs', 'data' => $value], [$data, $steps, $data, $single, $empty])])->render();
        // Embed the library image for an offline preview; persisted data still contains media_id only.
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="640" height="420" viewBox="0 0 640 420"><rect width="640" height="420" rx="24" fill="#f4f4f5"/><g fill="none" stroke="#777" stroke-width="2"><path d="M100 300V120h130v180m80 0V80h130v220m60 0V160h60v140M70 300h510"/><path d="M100 160h130m80-30h130m60 70h60"/></g></svg>';
        $body = str_replace($media->getUrl(), 'data:image/svg+xml;base64,'.base64_encode($svg), $body);
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $html = '<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.'</style>'
            .'<style>:root{--theme-primary:#176b57;--theme-primary-hover:#115040;--theme-text:#26352f;--theme-heading:#182c24;--theme-button-radius:12px;--color-surface:#fff}body{margin:0;background:#f8faf9;font-family:Tahoma,Arial,sans-serif}.preview{max-width:1180px;margin:auto;padding:24px 16px}.content-tabs{margin-bottom:3rem}</style></head><body><main class="preview">'.$body.'</main></body></html>';
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        $controller = str_replace('export const initContentTabs', 'const initContentTabs', file_get_contents(resource_path('js/components/content-tabs.js')));
        file_put_contents($directory.'/content-tabs-preview.html', str_replace('</body>', '<script>'.$controller.';initContentTabs();</script></body>', $html));
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
        try {
            $page = $browser->createPage();
            $page->setHtml($html);
            // With no controller, every panel and all its links are visible and usable.
            $this->assertSame(16, $page->evaluate('document.querySelectorAll("[data-tabs-panel]:not([hidden])").length')->getReturnValue());
            $this->assertSame(16, $page->evaluate('document.querySelectorAll("[data-tabs-panel] a[href^=\"/details-\"]").length')->getReturnValue());
            $page->evaluate($controller.';initContentTabs();initContentTabs();')->getReturnValue();
            $this->assertSame([0, 1, 0, 0, -1], $page->evaluate($this->selectedIndices())->getReturnValue());
            $this->assertTrue($page->evaluate('document.querySelectorAll("[id]").length === new Set([...document.querySelectorAll("[id]")].map(el => el.id)).size')->getReturnValue());
            $this->assertTrue($page->evaluate('[...document.querySelectorAll("[role=tab]")].every(tab => document.getElementById(tab.getAttribute("aria-controls")).getAttribute("aria-labelledby") === tab.id)')->getReturnValue());

            foreach ([1440, 1024, 768, 560, 390, 320] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir = '.json_encode($direction))->getReturnValue();
                    $this->assertTrue($page->evaluate('document.documentElement.scrollWidth <= document.documentElement.clientWidth')->getReturnValue(), "Page overflow at {$width}px {$direction}");
                    $this->assertTrue($page->evaluate('[...document.querySelectorAll("[data-tabs-tab], [data-tabs-panel]")].every(el => el.hidden || el.scrollWidth <= el.clientWidth + 1)')->getReturnValue(), "Content overflow at {$width}px {$direction}");
                    $page->evaluate('document.querySelector("[role=tab]").focus()')->getReturnValue();
                    $page->keyboard()->typeRawKey('Home')->typeRawKey($direction === 'rtl' ? 'ArrowLeft' : 'ArrowRight');
                    $this->assertSame([1, 1, 0, 0, -1], $page->evaluate($this->selectedIndices())->getReturnValue());
                    $page->keyboard()->typeRawKey('End');
                    $this->assertSame([4, 1, 0, 0, -1], $page->evaluate($this->selectedIndices())->getReturnValue());
                    $page->keyboard()->typeRawKey($direction === 'rtl' ? 'ArrowLeft' : 'ArrowRight');
                    $this->assertSame([0, 1, 0, 0, -1], $page->evaluate($this->selectedIndices())->getReturnValue());
                    $page->keyboard()->typeRawKey($direction === 'rtl' ? 'ArrowRight' : 'ArrowLeft');
                    $this->assertSame([4, 1, 0, 0, -1], $page->evaluate($this->selectedIndices())->getReturnValue());
                    $page->keyboard()->typeRawKey('Home')->typeRawKey(' ')->typeRawKey('Enter');
                    $this->assertSame([0, 1, 0, 0, -1], $page->evaluate($this->selectedIndices())->getReturnValue());
                }
                $page->evaluate('document.documentElement.dir="rtl";document.querySelectorAll("[data-tabs-tab]")[5].click();window.scrollTo(0,0)')->getReturnValue();
                if (in_array($width, [1440, 390], true)) {
                    $page->evaluate('new Promise(resolve => setTimeout(resolve, 220))')->getReturnValue();
                    $page->screenshot(['captureBeyondViewport' => true])->saveToFile($directory."/content-tabs-{$width}.png");
                }
                // Reset Steps to its second item for the next isolation check.
                $page->evaluate('document.querySelectorAll("[data-content-tabs]")[1].querySelectorAll("[data-tabs-tab]")[1].click()')->getReturnValue();
            }
            $this->assertTrue($page->evaluate('document.querySelectorAll("[data-content-tabs]")[3].querySelector("[data-tabs-previous]").disabled && document.querySelectorAll("[data-content-tabs]")[3].querySelector("[data-tabs-next]").disabled')->getReturnValue());
            $page->evaluate('document.querySelectorAll("[data-content-tabs]")[1].querySelector("[data-tabs-previous]").click()')->getReturnValue();
            $this->assertTrue($page->evaluate('document.querySelectorAll("[data-content-tabs]")[1].querySelector("[data-tabs-previous]").disabled')->getReturnValue());
            $this->assertSame('0%', $page->evaluate('document.querySelectorAll("[data-content-tabs]")[1].querySelector("[data-tabs-progress-fill]").style.inlineSize')->getReturnValue());
            $page->evaluate('const stepRoot=document.querySelectorAll("[data-content-tabs]")[1]; for(let i=0;i<6;i++)stepRoot.querySelector("[data-tabs-next]").click()')->getReturnValue();
            $this->assertSame([0, 4, 0, 0, -1], $page->evaluate($this->selectedIndices())->getReturnValue());
            $this->assertTrue($page->evaluate('document.querySelectorAll("[data-content-tabs]")[1].querySelector("[data-tabs-next]").disabled')->getReturnValue());
            $this->assertSame('100%', $page->evaluate('document.querySelectorAll("[data-content-tabs]")[1].querySelector("[data-tabs-progress-fill]").style.inlineSize')->getReturnValue());
            $page->getSession()->sendMessageSync(new Message('Emulation.setEmulatedMedia', ['features' => [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]]));
            $this->assertSame('none', $page->evaluate('getComputedStyle(document.querySelector("[data-tabs-panel]")).animationName')->getReturnValue());
            $this->assertSame('0s', $page->evaluate('getComputedStyle(document.querySelector("[data-tabs-tab]")).transitionDuration')->getReturnValue());
        } finally {
            $browser->close();
        }
    }

    private function selectedIndices(): string
    {
        return '[...document.querySelectorAll("[data-content-tabs]")].map(root => [...root.querySelectorAll("[data-tabs-tab]")].findIndex(tab => tab.getAttribute("aria-selected") === "true"))';
    }
}
