<?php

namespace Tests\Browser;

use App\Models\Media;
use App\Models\Service;
use App\Services\ServiceArchiveContextBuilder;
use App\Services\SettingsService;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\RootServicesGridExample;
use Tests\TestCase;

class RootServicesGridBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_collection_renderer_one_to_four_roots_fallback_responsive_directions_and_section_layout(): void
    {
        Storage::fake('public');
        $roots = RootServicesGridExample::services();
        $child = Service::create(['name' => 'Child excluded from grid', 'slug' => 'child-excluded', 'parent_id' => $roots[0]->id, 'status' => Service::STATUS_PUBLISHED]);
        $file = storage_path('app/public/media/01M6JGSER2HYSD8NNMAF2ZAXWV/01M6JGSER2HYSD8NNMAF2ZAXWV.webp');
        if (! is_file($file)) {
            $file = base_path('tests/Fixtures/editorial-hero/structural-plate.png');
        }
        $bytes = file_get_contents($file);
        $mediaMap = [];
        foreach (array_slice($roots, 0, 2) as $service) {
            $media = Media::create(['model_type' => Service::class, 'model_id' => $service->id, 'collection_name' => 'featured_image',
                'name' => $service->name, 'file_name' => basename($file), 'mime_type' => mime_content_type($file), 'disk' => 'public', 'size' => strlen($bytes),
                'manipulations' => [], 'custom_properties' => [], 'generated_conversions' => [], 'responsive_images' => []]);
            Storage::disk('public')->put($media->getPathRelativeToRoot(), $bytes);
            $mediaMap[$media->getUrl()] = 'data:'.$media->mime_type.';base64,'.base64_encode($bytes);
        }
        $css = $this->styles();
        $body = '';
        foreach ([0, 1, 2, 3, 4] as $count) {
            $paginator = new LengthAwarePaginator(collect($roots)->take($count), $count, 12, 1);
            $archive = app(ServiceArchiveContextBuilder::class)->build($paginator, collect([$child]), 'خدمات مهندسی خانه LSF', null);
            $body .= '<div data-example-count="'.$count.'">'.view('partials.page-blocks', ['blocks' => [['type' => 'template_content_grid', 'data' => RootServicesGridExample::data()]], 'context' => ['type' => 'services', 'serviceArchive' => $archive]])->render().'</div>';
        }
        $html = $this->document(strtr($body, $mediaMap), $css);
        file_put_contents($this->directory().'/examples.html', $html);
        $browser = (new BrowserFactory(getenv('CHROME_PATH') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe'))->createBrowser(['headless' => true]);
        $evidence = [];
        try {
            $page = $browser->createPage();
            $page->setHtml($html);
            $page->evaluate('document.querySelectorAll("img").forEach(i=>i.loading="eager");Promise.all([...document.images].map(i=>i.decode()))')->getReturnValue();
            foreach ([1440, 900, 768, 767, 390, 320] as $width) {
                $page->setViewport($width, 1000)->await();
                foreach (['rtl', 'ltr'] as $direction) {
                    $page->evaluate('document.documentElement.dir='.json_encode($direction))->getReturnValue();
                    $page->evaluate('document.fonts.ready.then(()=>new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(r))))')->getReturnValue();
                    $metrics = $page->evaluate(<<<'JS'
(() => ({overflow:document.documentElement.scrollWidth>innerWidth+1,blocks:[...document.querySelectorAll('[data-example-count]')].map(e=>{
 const section=e.querySelector('section'),g=e.querySelector('.shared-collection__grid'),cards=[...e.querySelectorAll('article')],box=x=>{const r=x.getBoundingClientRect();return {x:r.x,y:r.y,w:r.width,h:r.height,b:r.bottom}};
 return {count:Number(e.dataset.exampleCount),direction:getComputedStyle(section).direction,section:box(section),inner:box(section.firstElementChild),padding:parseFloat(getComputedStyle(section).paddingTop),surface:section.dataset.sectionSurface,grid:g?box(g):null,columns:g?getComputedStyle(g).gridTemplateColumns.split(' ').length:0,cards:cards.map(c=>({box:box(c),media:box(c.querySelector('.shared-collection-card__media')),shadow:getComputedStyle(c).boxShadow,radius:parseFloat(getComputedStyle(c).borderRadius),titleMinHeight:getComputedStyle(c.querySelector('h2')).minHeight,action:box(c.querySelector('.shared-collection-card__action')),href:c.querySelector('.shared-collection-card__action').getAttribute('href')})),loaded:[...e.querySelectorAll('img')].every(i=>i.complete&&i.naturalWidth>0),fallback:e.querySelectorAll('.shared-collection-card__image-fallback').length,icon:e.querySelectorAll('.shared-collection-card__icon').length};
})}))()
JS)->getReturnValue();
                    $this->assertFalse($metrics['overflow'], "$width $direction");
                    foreach ($metrics['blocks'] as $m) {
                        $this->assertCount($m['count'], $m['cards']);
                        $this->assertSame($direction, $m['direction']);
                        $this->assertTrue($m['loaded']);
                        $this->assertEqualsWithDelta($width > 767 ? 112 : 64, $m['padding'], 1);
                        $this->assertSame('muted', $m['surface']);
                        if (! $m['count']) {
                            continue;
                        }
                        $this->assertSame($width > 767 ? 2 : 1, $m['columns']);
                        $this->assertEqualsWithDelta($m['inner']['w'], $m['grid']['w'], 1);
                        foreach ($m['cards'] as $i => $card) {
                            $this->assertSame('none', $card['shadow']);
                            $this->assertLessThanOrEqual(6, $card['radius']);
                            $this->assertEqualsWithDelta(16 / 9, $card['media']['w'] / $card['media']['h'], .01);
                            $this->assertStringStartsWith('/services/', $card['href']);
                            $this->assertGreaterThan($width > 767 ? $m['grid']['w'] * .45 : $m['grid']['w'] * .98, $card['box']['w']);
                            if ($width > 767 && $i % 2 === 1) {
                                $this->assertEqualsWithDelta($m['cards'][$i - 1]['box']['h'], $card['box']['h'], 1);
                                $this->assertEqualsWithDelta($m['cards'][$i - 1]['action']['b'], $card['action']['b'], 1);
                            }
                        }
                        $this->assertSame($m['count'] >= 3 ? 1 : 0, $m['fallback']);
                        $this->assertSame($m['count'] === 4 ? 1 : 0, $m['icon']);
                    }
                    $evidence[$direction][$width] = $metrics;
                    if ($direction === 'rtl' && in_array($width, [1440, 390])) {
                        foreach ([1, 2, 3, 4] as $count) {
                            $box = $page->evaluate('(()=>{const r=document.querySelector("[data-example-count=\"'.$count.'\"]").getBoundingClientRect();return {y:r.y+scrollY,h:r.height}})()')->getReturnValue();
                            $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, $box['y'], $width, ceil($box['h']))])->saveToFile($this->directory().'/roots-'.$count.'-'.$width.'.png');
                        }
                    }
                }
            }
        } finally {
            $browser->close();
        }
        file_put_contents($this->directory().'/renderer-evidence.json', json_encode($evidence, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    private function directory(): string
    {
        $path = storage_path('framework/testing/root-services-grid-v1');
        if (! is_dir($path)) {
            mkdir($path, 0777, true);
        }

        return $path;
    }

    private function document(string $body, string $css): string
    {
        return '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><style>'.$css.'</style></head><body style="margin:0"><main class="services-archive" style="max-width:1200px;margin:auto">'.$body.'</main></body></html>';
    }

    private function styles(): string
    {
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $variables = ':root{';
        foreach (app(SettingsService::class)->themeVariables() as $key => $value) {
            $variables .= $key.':'.$value.';';
        }
        $font = base64_encode(file_get_contents(public_path('fonts/cms-default-persian.woff2')));
        $icons = file_get_contents(public_path('assets/iconsax/outline/style.css'));
        $iconFont = base64_encode(file_get_contents(public_path('assets/iconsax/outline/fonts/icomoon.woff')));
        $icons = preg_replace('/@font-face\s*\{[^}]+\}/s', '@font-face{font-family:icomoon;src:url(data:font/woff;base64,'.$iconFont.') format("woff")}', $icons, 1);

        return $css.$icons.$variables.'--theme-font-family:"CMS Default Persian";}@font-face{font-family:"CMS Default Persian";src:url(data:font/woff2;base64,'.$font.')}body{font-family:var(--theme-font-family)}';
    }
}
