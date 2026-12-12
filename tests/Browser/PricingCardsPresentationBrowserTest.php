<?php

namespace Tests\Browser;

use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use HeadlessChromium\Communication\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Real Blade and built CSS; fixtures never enter the site's database. */
class PricingCardsPresentationBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_templates_keep_rows_buttons_optional_content_and_long_titles_usable_in_rtl_and_ltr(): void
    {
        $binary = getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Set CHROME_PATH to run the real-browser preview.');
        }
        $sample = require base_path('tests/Fixtures/pricing-cards-preview.php');
        $fixtures = [];
        foreach (['default', 'pricing_models'] as $template) {
            $data = $sample;
            $data['template'] = $template;
            $fixtures[] = ['data' => $data, 'preview' => true];
        }
        foreach (['default', 'pricing_models'] as $template) {
            foreach ([1, 2, 3, 4, 7] as $count) {
                $cards = [];
                for ($i = 0; $i < $count; $i++) {
                    $cards[] = [
                        'title' => $i === 1 ? str_repeat('LongUnbrokenTitle', 5) : 'راهکار حرفه‌ای '.$i,
                        'subtitle' => $i === 0 ? null : 'زیرعنوان عمومی برای معرفی خدمات',
                        'icon' => $i % 2 === 0 ? 'icon-ruler' : null,
                        'description' => $i === 1 ? str_repeat('توضیح خوانا درباره خدمات حرفه‌ای. ', 6) : 'توضیح کوتاه و روشن.',
                        'badge' => $i === 1 ? 'یک برچسب طولانی برای آزمون چیدمان کارت' : null,
                        'featured' => $i === 1,
                        'price_display_mode' => ['amount', 'inquiry', 'hidden'][$i % 3], 'amount' => '1250000',
                        'outputs' => $i === 0 ? '۳ خروجی قابل تحویل' : null,
                        'features' => $i === 0 ? [['text' => 'بررسی و پشتیبانی']] : [],
                        'button_label' => $i === 1 ? 'یک عنوان بلند برای دکمه مشاهده جزئیات و درخواست خدمات' : 'مشاهده جزئیات',
                        'action' => ['type' => 'custom_url', 'value' => '/preview/details-'.$i],
                    ];
                }
                $fixtures[] = ['data' => ['template' => $template, 'content' => ['title' => "{$count} cards / {$template}", 'cards' => $cards]], 'preview' => false];
            }
        }
        $fixtures[] = ['data' => ['template' => 'pricing_models', 'content' => ['cards' => [['title' => 'فقط عنوان', 'price_display_mode' => 'hidden']]]], 'preview' => false];
        $body = '';
        foreach ($fixtures as $fixture) {
            $body .= '<div data-pricing-fixture data-count="'.count($fixture['data']['content']['cards']).'"'
                .($fixture['preview'] ? ' data-preview-template="'.$fixture['data']['template'].'"' : '').'>'
                .view('partials.blocks.pricing_cards', ['data' => $fixture['data']])->render().'</div>';
        }
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $icons = file_get_contents(public_path('assets/iconsax/outline/style.css'));
        $font = base64_encode(file_get_contents(public_path('assets/iconsax/outline/fonts/icomoon.woff')));
        $icons = preg_replace('/@font-face\s*\{[^}]+\}/s', "@font-face{font-family:icomoon;src:url(data:font/woff;base64,{$font}) format('woff');font-weight:normal;font-style:normal;font-display:block}", $icons, 1);
        $html = '<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.$icons.'</style>'
            .'<style>:root{--theme-primary:#176b57;--theme-primary-hover:#115040;--theme-heading:#182c24;--theme-text:#26352f;--theme-background:#f8faf9;--color-surface:#fff;--theme-button-radius:12px}body{margin:0;font-family:Tahoma,Arial,sans-serif}.preview{max-width:1180px;margin:auto;padding:16px}.block-pricing-cards{margin-block:2rem 3rem}</style></head><body><main class="preview">'.$body.'</main></body></html>';
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents($directory.'/pricing-cards-phase-2-preview.html', $html);
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
        try {
            $page = $browser->createPage();
            $page->setHtml($html);
            $page->evaluate('document.fonts.ready')->getReturnValue();
            $this->assertSame(0, $page->evaluate('document.querySelectorAll("[data-preview-template] .block-pricing-cards__price").length')->getReturnValue());
            foreach ([1440, 1024, 900, 768, 640, 560, 390, 320] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir = '.json_encode($direction))->getReturnValue();
                    $this->assertSame([], $page->evaluate($this->geometryAssertions())->getReturnValue(), "{$width}px {$direction}");
                }
                $page->evaluate('document.documentElement.dir="rtl";window.scrollTo(0,0)')->getReturnValue();
                if (in_array($width, [1440, 390], true)) {
                    foreach (['default', 'pricing_models'] as $template) {
                        $bounds = $page->evaluate('document.querySelector("[data-preview-template='.$template.']").getBoundingClientRect().toJSON()')->getReturnValue();
                        $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, max(0, $bounds['y']), $width, ceil($bounds['height']) + 32)])
                            ->saveToFile($directory."/pricing-cards-{$template}-{$width}.png");
                    }
                }
            }
            $this->assertLessThan(160, $page->evaluate('document.querySelector("[data-pricing-fixture]:last-child article").getBoundingClientRect().height')->getReturnValue(), 'A minimal card should not reserve empty price or features space.');
            $page->evaluate('document.querySelector(".block-pricing-cards__button").focus()')->getReturnValue();
            $this->assertSame('3px', $page->evaluate('getComputedStyle(document.activeElement).outlineWidth')->getReturnValue());
            $page->keyboard()->typeRawKey('Tab');
            $this->assertSame('/preview/custom-package', $page->evaluate('document.activeElement.getAttribute("href")')->getReturnValue());
            $page->getSession()->sendMessageSync(new Message('Emulation.setEmulatedMedia', ['features' => [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]]));
            $this->assertSame('0s', $page->evaluate('getComputedStyle(document.querySelector(".block-pricing-cards--models article")).transitionDuration')->getReturnValue());
        } finally {
            $browser->close();
        }
    }

    private function geometryAssertions(): string
    {
        return <<<'JS'
(() => {
    const errors = [];
    const near = (a,b) => Math.abs(a-b) < 1.1;
    for (const fixture of document.querySelectorAll('[data-pricing-fixture]')) {
        const section = fixture.querySelector('.block-pricing-cards');
        const grid = fixture.querySelector('.block-pricing-cards__grid');
        const cards = [...grid.children];
        const styles = getComputedStyle(section);
        const columns = Number(styles.getPropertyValue('--pricing-columns'));
        if (cards.length !== Number(fixture.dataset.count)) errors.push('card count');
        if (styles.direction !== document.documentElement.dir) errors.push('direction');
        if (grid.scrollWidth > grid.clientWidth + 1) errors.push('grid overflow');
        const rows = [];
        cards.forEach(card => {
            const rect = card.getBoundingClientRect();
            let row = rows.find(row => near(row.top, rect.top));
            if (!row) rows.push(row = {top: rect.top, cards: []});
            row.cards.push(card);
            if (card.scrollWidth > card.clientWidth + 1) errors.push('card overflow');
            for (const el of card.querySelectorAll('*')) {
                const box = el.getBoundingClientRect();
                if (box.left < rect.left - 1 || box.right > rect.right + 1) errors.push('child overflow: ' + el.className);
            }
        });
        for (const row of rows) {
            if (row.cards.length > columns) errors.push('column count');
            const rects = row.cards.map(card => card.getBoundingClientRect());
            if (!rects.every(rect => near(rect.height, rects[0].height))) errors.push('unequal row height');
            const actions = row.cards.map(card => card.querySelector('.block-pricing-cards__button')).filter(Boolean);
            if (actions.length > 1 && !actions.every(action => near(action.getBoundingClientRect().bottom, actions[0].getBoundingClientRect().bottom))) errors.push('button alignment');
        }
    }
    if (document.documentElement.scrollWidth > document.documentElement.clientWidth + 1) errors.push('page overflow');
    return [...new Set(errors)];
})()
JS;
    }
}
