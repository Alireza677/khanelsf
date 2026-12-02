<?php

namespace Tests\Browser;

use App\Models\Post;
use HeadlessChromium\BrowserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/** Real renderer and production CSS; geometry assertions intentionally run in a browser. */
class FeatureGridLayoutBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_card_counts_breakpoints_row_alignment_and_height_in_both_directions(): void
    {
        $binary = getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Set CHROME_PATH to run the browser harness.');
        }
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        Post::factory()->count(7)->published()->create();
        $fixtures = $this->fixtures();
        $body = Blade::render(<<<'BLADE'
@foreach ($fixtures as $fixture)
<div data-fixture="{{ $loop->index }}" data-count="{{ count($fixture['data']['content']['items']) }}"
    @class(['fixture', 'product-standard' => $fixture['product']]) style="max-width: {{ $fixture['width'] }}px">
    @include('partials.blocks.feature_grid', ['data' => $fixture['data'], 'context' => ['isProductStandard' => $fixture['product']]])
</div>
@endforeach
BLADE, compact('fixtures'));
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
        try {
            $page = $browser->createPage();
            $page->setHtml('<!doctype html><html dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
                .'<style>'.$css.'</style><style>body{margin:0}.fixture{width:calc(100% - 32px);margin:0 auto 32px}</style></head><body>'.$body.'</body></html>');
            foreach ([1440, 1024, 900, 768, 640, 560, 375, 320] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir = document.body.style.direction = '.json_encode($direction).'; new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))')->getReturnValue();
                    $failures = $page->evaluate($this->geometryAssertions())->getReturnValue();
                    $this->assertSame([], $failures, "{$width}px {$direction}: ".json_encode($failures));
                }
                if (in_array($width, [1440, 375], true)) {
                    $page->evaluate('document.querySelectorAll("[data-fixture]")[6].scrollIntoView()')->getReturnValue();
                    $page->screenshot()->saveToFile(storage_path("framework/testing/feature-grid-{$width}.png"));
                }
            }
        } finally {
            $browser->close();
        }
    }

    private function fixtures(): array
    {
        $fixtures = [];
        foreach (['default', 'icon_list', 'product'] as $variant) {
            foreach (['equal_height', 'auto'] as $height) {
                foreach (['start', 'center', 'end'] as $alignment) {
                    foreach (range(1, 7) as $count) {
                        $fixtures[] = $this->fixture($variant, $count, [
                            'columns_desktop' => 3, 'columns_tablet' => 2, 'columns_mobile' => 2,
                            'card_height' => $height, 'incomplete_row_alignment' => $alignment,
                            'gap' => 16, 'card_padding' => 12,
                        ]);
                    }
                }
            }
        }
        // Every allowed column count, zero and large spacing, plus a narrow desktop container.
        foreach (range(1, 6) as $columns) {
            $fixtures[] = $this->fixture('default', 7, [
                'columns_desktop' => $columns, 'columns_tablet' => min(4, $columns), 'columns_mobile' => min(2, $columns),
                'card_height' => 'equal_height', 'incomplete_row_alignment' => 'center', 'gap' => 0, 'card_padding' => 0,
            ]);
        }
        $fixtures[] = $this->fixture('default', 7, [
            'columns_desktop' => 6, 'columns_tablet' => 4, 'columns_mobile' => 2,
            'gap' => 96, 'card_padding' => 96, 'card_height' => 'equal_height',
        ]);
        $narrow = $this->fixture('icon_list', 7, [
            'columns_desktop' => 6, 'columns_tablet' => 4, 'columns_mobile' => 2,
            'gap' => 24, 'card_padding' => 20, 'card_height' => 'auto',
        ]);
        $narrow['width'] = 500;
        $fixtures[] = $narrow;
        $fixtures[] = $this->fixture('default', 7, ['gap' => 0]);
        $fixtures[] = $this->fixture('product', 7, ['gap' => 0]);
        $fixtures[] = $this->fixture('icon_list', 7, ['card_height' => 'auto']);
        foreach (['equal_height', 'auto'] as $height) {
            foreach (['start', 'center', 'end'] as $alignment) {
                $dynamic = $this->fixture('default', 7, [
                    'columns_desktop' => 6, 'columns_tablet' => 4, 'columns_mobile' => 2,
                    'dynamic_rows' => 3, 'dynamic_columns' => 3,
                    'gap' => 16, 'card_padding' => 12, 'card_height' => $height, 'incomplete_row_alignment' => $alignment,
                ]);
                $dynamic['data']['content']['items_mode'] = 'dynamic';
                $fixtures[] = $dynamic;
            }
        }

        return $fixtures;
    }

    private function fixture(string $variant, int $count, array $settings): array
    {
        $items = [];
        for ($index = 0; $index < $count; $index++) {
            $items[] = [
                'title' => $index === 1 ? str_repeat('LongUnbrokenTitle', 5) : 'ویژگی Feature '.($index + 1),
                'description' => $index === 1 ? str_repeat('توضیحات بلند و خوانا Long description. ', 12) : 'متن کوتاه Short text.',
                'icon' => $index % 3 === 0 ? 'heroicon-o-home' : null,
                'icon_size' => 36,
                'image' => $index === 2 ? 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" width="320" height="160"><rect width="320" height="160" fill="#d1fae5"/></svg>') : null,
                'button_label' => $index % 3 === 0 ? 'مشاهده جزئیات Open details' : null,
                'action' => $index % 3 === 0 ? ['type' => 'custom_url', 'value' => '/details'] : null,
            ];
        }

        return [
            'product' => $variant === 'product', 'width' => 1180,
            'data' => [
                'content' => ['section_title' => "{$count} cards / {$variant}", 'items' => $items],
                'settings' => ['variant' => $variant === 'product' ? 'icon_list' : $variant, ...$settings],
            ],
        ];
    }

    private function geometryAssertions(): string
    {
        return <<<'JS'
(() => {
    const failures = [];
    const near = (a, b) => Math.abs(a - b) < 1.1;
    for (const fixture of document.querySelectorAll('[data-fixture]')) {
        const grid = fixture.querySelector('.block-grid');
        const cards = [...grid.children];
        const rect = grid.getBoundingClientRect();
        const styles = getComputedStyle(grid);
        const gap = parseFloat(styles.columnGap);
        const requested = Number(styles.getPropertyValue('--feature-grid-requested-columns'));
        const padding = parseFloat(getComputedStyle(cards[0]).paddingInlineStart);
        const minWidth = Math.max(160, padding * 2 + 82, parseFloat(styles.getPropertyValue('--feature-grid-item-width')) || 0);
        const columns = Math.max(1, Math.min(requested, Math.floor((rect.width + gap) / (minWidth + gap))));
        const expectedWidth = (rect.width - (columns - 1) * gap) / columns;
        const boxes = cards.map(card => card.getBoundingClientRect());
        const rows = [];
        boxes.forEach((box, index) => {
            let row = rows.find(row => near(row.top, box.top));
            if (!row) rows.push(row = { top: box.top, indices: [] });
            row.indices.push(index);
        });
        const fail = message => failures.push(`${fixture.dataset.fixture}: ${message}`);
        if (cards.length !== Number(fixture.dataset.count)) fail('card count changed');
        if (!boxes.every(box => near(box.width, expectedWidth))) fail(`width expected ${expectedWidth}, got ${boxes.map(box => box.width)}`);
        if (rows.some(row => row.indices.length > columns)) fail('too many columns');
        if (cards.some(card => card.scrollWidth > card.clientWidth + 1)) fail('card content overflow');
        if (grid.scrollWidth > grid.clientWidth + 1) fail('grid overflow');
        if (styles.direction !== document.documentElement.dir) fail('direction not inherited');
        if (getComputedStyle(fixture.querySelector('.block-card__description')).textAlign !== 'start') fail('text alignment');
        const alignment = styles.justifyContent;
        for (const row of rows) {
            const left = Math.min(...row.indices.map(index => boxes[index].left));
            const right = Math.max(...row.indices.map(index => boxes[index].right));
            if (alignment === 'center' && !near((left + right) / 2, (rect.left + rect.right) / 2)) fail('center alignment');
            const startsLeft = styles.direction === 'ltr';
            if (alignment === 'flex-start' && !near(startsLeft ? left : right, startsLeft ? rect.left : rect.right)) fail('start alignment');
            if (alignment === 'flex-end' && !near(startsLeft ? right : left, startsLeft ? rect.right : rect.left)) fail('end alignment');
            if (row.indices.length > 1) {
                const ordered = row.indices.map(index => boxes[index]).sort((a, b) => a.left - b.left);
                if (!near(ordered[1].left - ordered[0].right, gap)) fail('gap');
            }
        }
        if (grid.dataset.featureCardHeight !== 'auto') {
            grid.style.alignItems = 'flex-start';
            const natural = cards.map(card => card.getBoundingClientRect().height);
            grid.style.removeProperty('align-items');
            for (const row of rows) {
                const tallest = Math.max(...row.indices.map(index => natural[index]));
                if (!row.indices.every(index => near(boxes[index].height, tallest))) fail('height differs from tallest in same row');
            }
        } else if (styles.alignItems !== 'flex-start') fail('auto height should not stretch');
        if (failures.length > 20) break;
    }
    if (document.documentElement.scrollWidth > document.documentElement.clientWidth + 1) {
        const overflow = [...document.querySelectorAll('body *')].filter(el => el.getBoundingClientRect().left < -1 || el.getBoundingClientRect().right > document.documentElement.clientWidth + 1);
        failures.push('page overflow: ' + overflow.slice(0, 5).map(el => `${el.className} ${JSON.stringify(el.getBoundingClientRect().toJSON())}`).join('; '));
    }
    return failures;
})()
JS;
    }
}
