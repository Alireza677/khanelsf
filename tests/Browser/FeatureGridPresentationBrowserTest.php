<?php

namespace Tests\Browser;

use App\Models\Media;
use App\Models\User;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use HeadlessChromium\Communication\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FeatureGridPresentationBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_variants_respect_geometry_dom_order_media_and_keyboard_across_breakpoints(): void
    {
        $binary = getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Set CHROME_PATH for the browser preview.');
        }
        Storage::fake('public');
        $user = User::factory()->create();
        $media = Media::query()->create(['model_type' => User::class, 'model_id' => $user->id, 'collection_name' => 'media_library', 'name' => 'Guide preview',
            'file_name' => 'guide.svg', 'mime_type' => 'image/svg+xml', 'disk' => 'public', 'size' => 100, 'manipulations' => [],
            'custom_properties' => ['alt_text' => 'کتابچه نمونه راهنمای مهندسی'], 'generated_conversions' => [], 'responsive_images' => []]);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="240" height="280" viewBox="0 0 240 280"><rect width="240" height="280" rx="16" fill="#eef2f0"/><path d="M52 32h136v216H52z" fill="#fff" stroke="#597367" stroke-width="2"/><path d="M65 32v216M87 71h73M87 85h54M87 196h73M87 210h49" stroke="#597367" stroke-width="3"/><path d="M87 171v-50h73v50m-61 0v-38h17v38m12 0v-25h20v25" fill="none" stroke="#597367" stroke-width="2"/><text x="86" y="58" font-size="9" font-family="Arial" fill="#597367">FIELD GUIDE</text></svg>';
        Storage::disk('public')->put($media->getPathRelativeToRoot(), $svg);
        $samples = require base_path('tests/Fixtures/feature-grid-phase-3-preview.php');
        $samples['bento_grid']['content']['items'][0]['media_id'] = $media->id;
        $samples['bento_grid']['content']['items'][0]['image'] = $media->getUrl();
        $body = '';
        foreach ($samples as $variant => $data) {
            $body .= '<div data-feature-fixture data-preview-variant="'.$variant.'" data-count="4">'.$this->render($data).'</div>';
        }
        foreach (['horizontal_cards', 'bento_grid'] as $variant) {
            foreach ([1, 2, 3, 4, 5, 7] as $count) {
                $items = [];
                foreach (range(1, $count) as $index) {
                    $items[] = ['title' => $index === 2 ? str_repeat('LongUnbrokenTitle', 5) : 'Card '.$index,
                        'description' => $index === 2 ? str_repeat('متن بلند و خوانا درباره خدمات. ', 6) : 'متن کوتاه',
                        'card_background' => $index % 3 === 0 ? 'dark' : ($index % 2 === 0 ? 'muted' : 'default'),
                        'icon' => $index % 2 === 0 ? 'heroicon-o-home' : null,
                        'button_label' => $index === 2 ? 'عنوان طولانی دکمه مشاهده جزئیات و درخواست راهنمایی بیشتر' : 'Details '.$index,
                        'action' => ['type' => 'custom_url', 'value' => '/preview/card-'.$index]];
                }
                $data = ['content' => ['section_title' => $count.' / '.$variant, 'items' => $items], 'settings' => ['variant' => $variant, 'columns_desktop' => 2, 'columns_mobile' => 2]];
                $body .= '<div data-feature-fixture data-count="'.$count.'">'.$this->render($data).'</div>';
            }
        }
        // A narrow desktop container exercises the existing ResizeObserver's effective columns.
        $body .= '<div data-feature-fixture data-count="7" style="max-width:380px;margin-inline:auto">'.$this->render($data).'</div>';
        $body = str_replace($media->getUrl(), 'data:image/svg+xml;base64,'.base64_encode($svg), $body);
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $icons = file_get_contents(public_path('assets/iconsax/outline/style.css'));
        $font = base64_encode(file_get_contents(public_path('assets/iconsax/outline/fonts/icomoon.woff')));
        $icons = preg_replace('/@font-face\s*\{[^}]+\}/s', "@font-face{font-family:icomoon;src:url(data:font/woff;base64,{$font}) format('woff');font-weight:normal;font-style:normal}", $icons, 1);
        $html = '<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.$icons.'</style><style>:root{--theme-primary:#176b57;--theme-secondary:#182c24;--theme-heading:#182c24;--theme-text:#26352f;--color-surface:#fff;--theme-button-radius:12px}body{margin:0;font-family:Tahoma,Arial,sans-serif;background:#f8faf9}.preview{max-width:1180px;margin:auto;padding:32px 16px}.feature-grid-card{padding:1.5rem}</style></head><body><main class="preview">'.$body.'</main></body></html>';
        $directory = storage_path('framework/testing');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        file_put_contents($directory.'/feature-grid-phase-3-preview.html', $html);
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
        try {
            $page = $browser->createPage();
            $page->setHtml(preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $html));
            $this->assertSame(4, $page->evaluate('document.querySelectorAll("[data-preview-variant=bento_grid] article a").length')->getReturnValue());
            $this->assertSame([], $page->evaluate($this->geometry())->getReturnValue());
            $page->setHtml($html);
            $page->evaluate('document.fonts.ready')->getReturnValue();
            foreach ([1440, 1024, 900, 768, 560, 390, 320] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir = '.json_encode($direction).';new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))')->getReturnValue();
                    $this->assertSame([], $page->evaluate($this->geometry())->getReturnValue(), "{$width}px {$direction}");
                }
                if (in_array($width, [1440, 390], true)) {
                    $page->evaluate('document.documentElement.dir="rtl";window.scrollTo(0,0);new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))')->getReturnValue();
                    foreach (['horizontal_cards', 'bento_grid'] as $variant) {
                        $bounds = $page->evaluate('document.querySelector("[data-preview-variant='.$variant.']").getBoundingClientRect().toJSON()')->getReturnValue();
                        $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, max(0, $bounds['y']), $width, ceil($bounds['height']) + 32)])
                            ->saveToFile($directory."/feature-grid-{$variant}-{$width}.png");
                    }
                }
            }
            $page->evaluate('document.querySelector("[data-preview-variant=bento_grid] article a").focus()')->getReturnValue();
            $this->assertSame('3px', $page->evaluate('getComputedStyle(document.activeElement).outlineWidth')->getReturnValue());
            foreach (['/preview/compare', '/preview/estimate', '/preview/consult'] as $href) {
                $page->keyboard()->typeRawKey('Tab');
                $this->assertSame($href, $page->evaluate('document.activeElement.getAttribute("href")')->getReturnValue());
            }
            $page->getSession()->sendMessageSync(new Message('Emulation.setEmulatedMedia', ['features' => [['name' => 'prefers-reduced-motion', 'value' => 'reduce']]]));
            $this->assertSame('0s', $page->evaluate('getComputedStyle(document.querySelector(".feature-grid-card")).transitionDuration')->getReturnValue());
            $this->assertSame('rgb(243, 244, 246)', $page->evaluate('getComputedStyle(document.querySelector("[data-preview-variant=bento_grid] .feature-grid-card--dark h3")).color')->getReturnValue());
        } finally {
            $browser->close();
        }
    }

    public function test_optional_heading_alignment_icon_sizes_and_number_rows_in_rtl_and_ltr(): void
    {
        $binary = getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Set CHROME_PATH for the browser preview.');
        }
        $items = [
            ['title' => 'First card', 'description' => '<p>Card description</p>', 'icon' => 'heroicon-o-home', 'icon_size' => 16],
            ['title' => 'Second card', 'description' => '<p>'.str_repeat('Longer card description. ', 12).'</p>', 'icon' => 'icon-clock', 'icon_size' => 24],
            ['title' => 'Third card', 'icon' => 'heroicon-o-home'],
            ['title' => 'Fourth card', 'icon' => 'icon-clock'],
        ];
        $base = ['content' => ['section_title' => 'Section heading', 'section_description' => '<p>Section description</p>', 'items' => $items],
            'settings' => ['variant' => 'horizontal_cards', 'show_numbers' => true, 'columns_desktop' => 4, 'columns_tablet' => 2, 'columns_mobile' => 1]];
        $body = '<div id="legacy">'.$this->render($base).'</div>';
        foreach (['right', 'center', 'left'] as $alignment) {
            foreach (['auto', 'equal_height'] as $height) {
                $data = $base;
                $data['settings'] += ['heading_alignment' => $alignment, 'icon_size' => 40, 'icon_number_layout' => 'row', 'card_height' => $height, 'gap' => 24, 'card_padding' => 24];
                $body .= '<div data-align="'.$alignment.'" data-height="'.$height.'">'.$this->render($data).'</div>';
            }
        }
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $html = '<!doctype html><html dir="rtl"><head><meta charset="utf-8"><style>'.$css.'</style></head><body><main style="padding:16px">'.$body.'</main></body></html>';
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
        try {
            $page = $browser->createPage();
            $page->setHtml(preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $html));
            foreach ([1440, 768, 390] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir='.json_encode($direction).';new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))')->getReturnValue();
                    $errors = $page->evaluate(<<<'JS'
(() => {
    const errors=[];
    for(const fixture of document.querySelectorAll('[data-align]')) {
        const heading=fixture.querySelector('.block-heading');
        for(const element of [heading, heading.querySelector('h2'), heading.querySelector('p')]) {
            if(getComputedStyle(element).textAlign!==fixture.dataset.align) errors.push('heading '+fixture.dataset.align);
        }
        const cards=[...fixture.querySelectorAll('article')];
        const first=cards[0].getBoundingClientRect();
        const columns=cards.filter(card=>Math.abs(card.getBoundingClientRect().top-first.top)<1).length;
        const expected=innerWidth>900?4:(innerWidth>560?2:1);
        if(columns!==expected) errors.push('columns '+columns);
        if(fixture.dataset.height==='auto') {
            if(cards[1].getBoundingClientRect().height<=first.height+1) errors.push('content height');
        } else {
            const natural=[...document.querySelector(`[data-align="${fixture.dataset.align}"][data-height="auto"]`).querySelectorAll('article')];
            const rows=[];
            cards.forEach((card,index)=>{
                const box=card.getBoundingClientRect();
                let row=rows.find(row=>Math.abs(row.top-box.top)<1);
                if(!row) rows.push(row={top:box.top,indices:[]});
                row.indices.push(index);
            });
            for(const row of rows) {
                const tallest=Math.max(...row.indices.map(index=>natural[index].getBoundingClientRect().height));
                for(const index of row.indices) {
                    if(Math.abs(cards[index].getBoundingClientRect().height-tallest)>1) errors.push('tallest card in same row');
                }
            }
            for(let index=0;index<cards.length;index++) {
                for(const selector of ['.feature-grid-card__media','h3','.block-card__description']) {
                    const element=cards[index].querySelector(selector), original=natural[index].querySelector(selector);
                    if(element && original && Math.abs((element.getBoundingClientRect().top-cards[index].getBoundingClientRect().top)-(original.getBoundingClientRect().top-natural[index].getBoundingClientRect().top))>1) errors.push('content position changed');
                }
            }
        }
        for(const card of cards) {
            const icon=card.querySelector('.block-card__icon');
            const number=card.querySelector('.feature-grid-card__number');
            const i=icon.getBoundingClientRect(), n=number.getBoundingClientRect();
            if(Math.abs((i.top+i.height/2)-(n.top+n.height/2))>1) errors.push('not same row');
            if(document.documentElement.dir==='rtl' ? i.left<n.right : i.right>n.left) errors.push('icon/number order');
            const media=card.querySelector('.feature-grid-card__media').getBoundingClientRect();
            const content=card.querySelector('.feature-grid-card__content').getBoundingClientRect();
            const title=card.querySelector('h3');
            const heading=title.getBoundingClientRect();
            if(heading.top<media.bottom-1 || Math.abs(heading.width-content.width)>1 || Math.abs(content.width-media.width)>1) errors.push('full-width title below media');
            const description=card.querySelector('.block-card__description');
            if(description) {
                const box=description.getBoundingClientRect();
                if(box.top<heading.bottom-1 || Math.abs(box.width-content.width)>1) errors.push('full-width description below title');
                for(const element of [title, description]) {
                    const alignment=getComputedStyle(element).textAlign;
                    if(alignment!=='start' && alignment!==(document.documentElement.dir==='rtl'?'right':'left')) errors.push('card text alignment');
                }
            }
            const glyph=icon.firstElementChild;
            const size=getComputedStyle(glyph);
            if(glyph.tagName.toLowerCase()==='svg' ? Math.abs(glyph.getBoundingClientRect().width-40)>1 : size.fontSize!=='40px') errors.push('uniform size');
            if(card.scrollWidth>card.clientWidth+1) errors.push('overflow');
        }
    }
    const legacy=document.querySelector('#legacy');
    if(getComputedStyle(legacy.querySelector('h2')).textAlign!=='center') errors.push('legacy heading');
    const number=legacy.querySelector('.feature-grid-card__number').getBoundingClientRect();
    const icon=legacy.querySelector('.block-card__icon').getBoundingClientRect();
    if(number.bottom>icon.top+1) errors.push('legacy number moved');
    return errors;
})()
JS)->getReturnValue();
                    $this->assertSame([], $errors, "{$width}px {$direction}");
                }
            }
        } finally {
            $browser->close();
        }
    }

    public function test_optional_card_appearance_and_cta_alignment_across_responsive_rows(): void
    {
        $binary = getenv('CHROME_PATH') ?: 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Set CHROME_PATH for the browser preview.');
        }
        $items = [];
        foreach ([1, 8, 3, 5] as $index => $length) {
            $items[] = ['title' => 'Stage '.($index + 1), 'description' => '<p>'.str_repeat('Description text. ', $length).'</p>',
                'icon' => 'icon-clock', 'button_label' => $index === 1 ? str_repeat('Longer link label ', 5) : 'Details', 'button_url' => '/details'];
        }
        $data = ['settings' => ['variant' => 'horizontal_cards', 'columns_desktop' => 2, 'columns_tablet' => 2, 'columns_mobile' => 1,
            'card_height' => 'equal_height', 'show_numbers' => true, 'icon_number_layout' => 'row', 'heading_alignment' => 'right',
            'card_background_color' => '#f8fafc', 'number_size' => 56, 'number_color' => '#cbd5e1', 'number_background_color' => 'transparent',
            'cta_style' => 'text_link', 'cta_separator' => true, 'cta_position' => 'bottom', 'card_padding' => 24, 'gap' => 24],
            'content' => ['section_title' => 'Section', 'items' => $items]];
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $html = '<!doctype html><html dir="rtl"><head><meta charset="utf-8"><style>'.$css.'</style></head><body><main style="padding:16px">'.$this->render($data).'</main></body></html>';
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
        try {
            $page = $browser->createPage();
            $page->setHtml(preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $html));
            foreach ([1440, 768, 390] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir='.json_encode($direction).';new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))')->getReturnValue();
                    $errors = $page->evaluate(<<<'JS'
(() => {
    const errors=[], rows=[];
    for(const card of document.querySelectorAll('article')) {
        const box=card.getBoundingClientRect(), number=card.querySelector('.feature-grid-card__number');
        const link=card.querySelector('.feature-grid-card__link'), cta=card.querySelector('.feature-grid-card__cta');
        const numberStyle=getComputedStyle(number), linkStyle=getComputedStyle(link);
        if(getComputedStyle(card).backgroundColor!=='rgb(248, 250, 252)') errors.push('card background');
        if(numberStyle.fontSize!=='56px' || numberStyle.color!=='rgb(203, 213, 225)' || numberStyle.backgroundColor!=='rgba(0, 0, 0, 0)') errors.push('number appearance');
        if(link.classList.contains('button') || linkStyle.backgroundColor!=='rgba(0, 0, 0, 0)' || link.getAttribute('href')!=='/details') errors.push('link contract');
        if(getComputedStyle(cta).borderTopWidth!=='1px') errors.push('separator');
        const arrow=getComputedStyle(link,'::after').content;
        if(!arrow.includes(document.documentElement.dir==='rtl'?'←':'→')) errors.push('arrow direction');
        if(Math.abs(link.getBoundingClientRect().bottom-(box.bottom-parseFloat(getComputedStyle(card).paddingBottom)-parseFloat(getComputedStyle(card).borderBottomWidth)))>1) errors.push('CTA not at bottom');
        let row=rows.find(row=>Math.abs(row.top-box.top)<1);
        if(!row) rows.push(row={top:box.top,heights:[],bottoms:[]});
        row.heights.push(box.height); row.bottoms.push(link.getBoundingClientRect().bottom);
        const media=card.querySelector('.feature-grid-card__media').getBoundingClientRect(), title=card.querySelector('h3').getBoundingClientRect();
        if(title.top<media.bottom-1 || Math.abs(title.width-media.width)>1) errors.push('content layout');
        if(card.scrollWidth>card.clientWidth+1) errors.push('overflow');
    }
    if(rows[0].heights.length!==(innerWidth>560?2:1)) errors.push('columns');
    for(const row of rows) {
        if(Math.max(...row.heights)-Math.min(...row.heights)>1 || Math.max(...row.bottoms)-Math.min(...row.bottoms)>1) errors.push('row alignment');
    }
    return errors;
})()
JS)->getReturnValue();
                    $this->assertSame([], $errors, "{$width}px {$direction}");
                }
            }
        } finally {
            $browser->close();
        }
    }

    private function render(array $data): string
    {
        return view('partials.blocks.feature_grid', compact('data'))->render();
    }

    private function geometry(): string
    {
        return <<<'JS'
(() => {
    const errors = [];
    const near=(a,b)=>Math.abs(a-b)<1.2;
    for (const [index,fixture] of [...document.querySelectorAll('[data-feature-fixture]')].entries()) {
        const grid=fixture.querySelector('.block-grid');
        const cards=[...grid.children];
        const section=fixture.querySelector('section');
        const fail=reason=>errors.push(`${index}: ${reason}`);
        if(cards.length!==Number(fixture.dataset.count)) fail('count');
        if(getComputedStyle(section).direction!==document.documentElement.dir) fail('direction');
        if(grid.scrollWidth>grid.clientWidth+1) fail('grid overflow');
        const rows=[];
        cards.forEach((card,i)=>{
            const box=card.getBoundingClientRect();
            if(card.scrollWidth>card.clientWidth+1) fail('card overflow');
            if(i && box.top<cards[i-1].getBoundingClientRect().top-1) fail('DOM reordered');
            let row=rows.find(row=>near(row.top,box.top));
            if(!row) rows.push(row={top:box.top,cards:[]});
            row.cards.push(card);
            for(const child of card.querySelectorAll('*')) {
                const r=child.getBoundingClientRect();
                if(r.left<box.left-1 || r.right>box.right+1) fail('child overflow '+child.className);
            }
        });
        rows.forEach(row=>{
            const rects=row.cards.map(card=>card.getBoundingClientRect());
            if(!rects.every(r=>near(r.height,rects[0].height))) fail('row heights');
            if(document.documentElement.clientWidth<=560 && row.cards.length!==1) fail('mobile columns');
            for(let i=1;i<rects.length;i++) if(document.documentElement.dir==='rtl' ? rects[i].right>rects[i-1].left+1 : rects[i].left<rects[i-1].right-1) fail('visual order');
        });
        if(fixture.dataset.previewVariant==='bento_grid' && document.documentElement.clientWidth>900) {
            const rects=cards.map(card=>card.getBoundingClientRect());
            if(!near(rects[0].width/rects[1].width,7/5) || !near(rects[3].width/rects[2].width,7/5)) fail('bento ratio');
            if(!near(rects[0].top,rects[1].top) || !near(rects[2].top,rects[3].top)) fail('bento rows');
        }
    }
    if(document.documentElement.scrollWidth>document.documentElement.clientWidth+1) errors.push('page overflow');
    return [...new Set(errors)];
})()
JS;
    }
}
