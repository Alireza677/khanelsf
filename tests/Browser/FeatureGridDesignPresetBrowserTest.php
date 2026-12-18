<?php

namespace Tests\Browser;

use App\CMS\Blocks\FeatureGrid\FeatureGridDesignPresets;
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
use Livewire\Livewire;
use Tests\TestCase;

class FeatureGridDesignPresetBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_renderer_for_all_presets_in_rtl_ltr_and_two_viewports(): void
    {
        $browser = $this->browser();
        $evidence = [];
        try {
            foreach (array_keys(FeatureGridDesignPresets::all()) as $id) {
                $data = ['content' => $this->content(), 'settings' => ['design_preset' => $id]];
                $body = view('partials.blocks.feature_grid', compact('data'))->render();
                foreach (['rtl', 'ltr'] as $direction) {
                    foreach ([1440, 390] as $width) {
                        $html = $this->document($body, $direction, $this->siteStyles());
                        $page = $browser->createPage();
                        $page->setViewport($width, 1000)->await();
                        $page->setHtml($html);
                        $this->settle($page);
                        $observed = $page->evaluate(<<<'JS'
(() => {
 const section=document.querySelector('[data-feature-design-preset]');
 const cards=[...section.querySelectorAll('article')],boxes=cards.map(c=>c.getBoundingClientRect());
 const icon=cards[0].querySelector('.block-card__icon').getBoundingClientRect();
 return {direction:getComputedStyle(section).direction,columns:boxes.filter(b=>Math.abs(b.top-boxes[0].top)<2).length,cards:cards.length,overflow:document.documentElement.scrollWidth>innerWidth+1,iconWidth:icon.width,iconHeight:icon.height,alignment:getComputedStyle(cards[0].querySelector('.block-card__description')).textAlign,numbers:section.querySelectorAll('.feature-grid-card__number').length,height:Math.ceil(document.querySelector('main').getBoundingClientRect().bottom+16)};
})()
JS)->getReturnValue();
                        $this->assertSame($direction, $observed['direction'], $id);
                        $this->assertFalse($observed['overflow'], $id.' '.$width);
                        $this->assertSame(4, $observed['cards']);
                        $this->assertSame($width === 390 ? 1 : (in_array($id, ['classic_cards', 'connected_grid'], true) ? 3 : 2), $observed['columns'], $id);
                        $this->assertSame(in_array($id, ['process_cards', 'editorial_grid'], true) ? 4 : 0, $observed['numbers']);
                        if ($id === 'modern_icon_list') {
                            $this->assertSame(48, $observed['iconWidth']);
                            $this->assertSame(48, $observed['iconHeight']);
                            $this->assertSame('start', $observed['alignment']);
                        }
                        if ($direction === 'rtl') {
                            file_put_contents($this->directory().'/'.$id.'.html', $html);
                            $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, 0, $width, $observed['height'])])->saveToFile($this->directory().'/'.$id.'-'.$width.'.png');
                        }
                        $evidence[$id][$direction][$width] = $observed;
                        $page->close();
                    }
                }
            }
        } finally {
            $browser->close();
        }
        file_put_contents($this->directory().'/renderer-evidence.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    public function test_both_real_editor_inspectors_show_all_images_and_selected_radio(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $blocks = [['type' => 'feature_grid', 'data' => ['content' => $this->content(), 'settings' => ['design_preset' => 'modern_icon_list']]]];
        $pageRecord = Page::factory()->create(['title' => 'نمونه طرح آماده', 'blocks' => $blocks]);
        $template = Template::create(['title' => 'نمونه قالب طرح آماده', 'slug' => 'preset-inspector', 'type' => 'page', 'status' => 'draft', 'blocks' => $blocks]);
        $theme = view('filament.theme')->render();
        preg_match_all('/<style\b[^>]*>(.*?)<\/style>/si', $theme, $styles);
        $css = implode("\n", $styles[1]);
        foreach (['filament/filament/app.css', 'filament/forms/forms.css', 'filament/support/support.css'] as $file) {
            $css = file_get_contents(public_path('css/'.$file)).$css;
        }
        $css = $this->embedPublicImages($css);
        $browser = $this->browser();
        try {
            foreach ([['page-builder', EditPage::class, $pageRecord], ['template-editor', EditTemplate::class, $template]] as [$name, $editorClass, $record]) {
                $editor = Livewire::test($editorClass, ['record' => $record->getRouteKey()])->assertOk();
                $key = array_key_first($editor->get('data.blocks'));
                $editor->set("data.blocks.{$key}.data.settings.design_preset", 'connected_grid')->call('save')->assertHasNoFormErrors();
                $this->assertSame('connected_grid', $record->fresh()->blocks[0]['data']['settings']['design_preset']);
                $markup = $editor->html();
                $dom = new \DOMDocument;
                $previous = libxml_use_internal_errors(true);
                $dom->loadHTML('<?xml encoding="UTF-8">'.$markup, LIBXML_NONET);
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
                $xpath = new \DOMXPath($dom);
                $node = $xpath->query('//*[contains(concat(" ",normalize-space(@class)," ")," block-builder-editor ")]')->item(0);
                $this->assertNotNull($node);
                $body = '<h1 style="font-size:22px;margin-bottom:24px">'.($name === 'page-builder' ? 'Page Builder — انتخاب طرح Feature Grid' : 'Template Editor — انتخاب طرح Feature Grid').'</h1>'.$dom->saveHTML($node);
                $body = preg_replace('/<script\b[^>]*>.*?<\/script>/si', '', $body);
                $html = $this->embedPublicImages($this->document($body, 'rtl', $css));
                file_put_contents($this->directory().'/'.$name.'-inspector.html', $html);
                $page = $browser->createPage();
                // A tall viewport keeps the entire real Inspector picker inside its scroll frame.
                $page->setViewport(1440, 4000)->await();
                $page->setHtml($html);
                // Select the real Design tab for an offline visual snapshot. Save/reload
                // behavior is exercised above through Livewire, not mocked browser requests.
                $page->evaluate(<<<'JS'
document.querySelectorAll('[x-cloak]').forEach(e=>e.removeAttribute('x-cloak'));
document.querySelectorAll('[data-inspector-tab]').forEach(e=>e.style.display=e.dataset.inspectorTab==='design'?'grid':'none');
document.querySelectorAll('.block-builder-inspector__empty').forEach(e=>e.style.display='none');
document.querySelectorAll('.block-builder-inspector__tabs button').forEach((e,i)=>e.classList.toggle('is-active',i===1));
document.querySelectorAll('.fi-dropdown-panel').forEach(e=>e.style.display='none');
document.querySelectorAll('*').forEach(e=>{if([...e.attributes].some(a=>a.name.startsWith('wire:loading')&&!a.name.includes('.attr')&&!a.name.includes('.class')))e.style.display='none'});
JS)->getReturnValue();
                $this->settle($page);
                $observed = $page->evaluate(<<<'JS'
(() => {
 const picker=document.querySelector('[data-feature-grid-preset-picker]');
 const rect=picker.getBoundingClientRect();
 return {pickerTop:rect.top+scrollY,pickerHeight:rect.height,images:picker.querySelectorAll('img').length,loaded:[...picker.querySelectorAll('img')].every(i=>i.complete&&i.naturalWidth>0),selected:picker.querySelector('input:checked')?.value,height:Math.ceil(document.querySelector('main').getBoundingClientRect().bottom+16)};
})()
JS)->getReturnValue();
                $this->assertSame(8, $observed['images']);
                $this->assertTrue($observed['loaded']);
                $this->assertSame('connected_grid', $observed['selected']);
                $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, 0, 1440, min(1500, $observed['height']))])->saveToFile($this->directory().'/'.$name.'-inspector.png');
                $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, max(0, floor($observed['pickerTop']) - 16), 1440, ceil($observed['pickerHeight']) + 220)])->saveToFile($this->directory().'/'.$name.'-presets.png');
                $page->close();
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
        $path = storage_path('framework/testing/feature-grid-presets-v1');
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

        return '<!doctype html><html lang="fa" dir="'.$direction.'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.'</style>'.$this->embedPublicImages($font).'<style>body{margin:0;font-family:var(--site-font-family);background:#f8fafc}:root{--primary-600:37,99,235}main{max-width:1180px;margin:auto;padding:32px 16px}</style></head><body><main>'.$body.'</main></body></html>';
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
        foreach (FeatureGridDesignPresets::all() as $preset) {
            $markup = str_replace(asset($preset['preview']), 'data:image/png;base64,'.base64_encode(file_get_contents(public_path($preset['preview']))), $markup);
        }
        $font = public_path('fonts/cms-default-persian.woff2');
        if (is_file($font)) {
            $markup = str_replace('/fonts/cms-default-persian.woff2', 'data:font/woff2;base64,'.base64_encode(file_get_contents($font)), $markup);
        }

        return $markup;
    }

    private function content(): array
    {
        $items = [];
        foreach (['شناخت نیاز', 'انتخاب مسیر', 'انجام کار', 'بررسی نتیجه'] as $title) {
            $items[] = ['title' => $title, 'icon' => 'icon-map', 'icon_size' => 32, 'description' => '<p>اطلاعات را روشن و منظم کنید و مسیر کار را با توجه به زمان و امکانات دنبال کنید.</p>', 'button_label' => 'جزئیات بیشتر', 'action' => ['type' => 'custom_url', 'value' => '#']];
        }

        return ['section_title' => 'از ایده تا نتیجه', 'section_description' => '<p>چهار گام روشن؛ محتوای یکسان برای مقایسه طرح‌ها.</p>', 'items' => $items];
    }
}
