<?php

namespace Tests\Browser;

use App\Filament\Widgets\ProductActionCenter;
use App\Models\Product;
use App\Models\ProductPackageItem;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Facades\FilamentAsset;
use HeadlessChromium\BrowserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductActionCenterBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_actual_widget_markup_fits_mobile_and_desktop_in_both_themes(): void
    {
        $binary = getenv('CHROME_PATH') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Local Chrome is required.');
        }
        $this->actingAs(User::factory()->admin()->create());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();
        $leaf = Product::factory()->published()->create(['title' => 'پروفیل گالوانیزه دیوار سازه‌ای LSF با عنوان طولانی برای بررسی نمایش موبایل', 'sku' => 'LSF-C150-075-EXAMPLE', 'sales_unit' => 'عدد', 'price' => 0]);
        $package = Product::factory()->published()->create(['title' => 'پکیج دیوار داخلی خانه LSF', 'product_type' => 'package', 'sales_unit' => 'مترمربع']);
        ProductPackageItem::create(['package_product_id' => $package->id, 'component_product_id' => $leaf->id, 'consumption' => '1']);
        $widget = Livewire::test(ProductActionCenter::class);
        $closed = $widget->html();
        $expanded = $widget->call('toggleAll')->html();
        $css = file_get_contents(public_path('css/filament/filament/app.css'));
        $css .= file_get_contents(public_path('css/filament/support/support.css'));
        preg_match_all('/<style\b[^>]*>(.*?)<\/style>/s', FilamentAsset::renderStyles(), $styles);
        $css .= implode('', $styles[1]);
        $css .= '@font-face{font-family:ActionCenterTest;src:url(data:font/woff2;base64,'.base64_encode(file_get_contents(public_path('fonts/cms-default-persian.woff2'))).')}body{font-family:ActionCenterTest,sans-serif;margin:0;padding:16px;background:#f3f4f6}.dark body{background:#030712}[x-cloak]{display:none!important}';
        $directory = storage_path('framework/testing/product-action-center');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true]);
        try {
            foreach ([1440, 375, 812] as $width) {
                foreach (['light', 'dark'] as $theme) {
                    $page = $browser->createPage();
                    $page->setViewport($width, 1000)->await();
                    $page->setHtml('<!doctype html><html lang="fa" dir="rtl" class="'.($theme === 'dark' ? 'dark' : '').'"><head><meta charset="utf-8"><style>'.$css.'</style></head><body>'.$expanded.'</body></html>');
                    $page->evaluate('document.fonts.ready')->getReturnValue();
                    $page->evaluate('document.querySelectorAll(".fi-modal").forEach(e=>e.remove())')->getReturnValue();
                    $page->evaluate('document.querySelectorAll("*").forEach(e=>{if([...e.attributes].some(a=>a.name.startsWith("wire:loading")&&!a.name.startsWith("wire:loading.attr")&&!a.name.startsWith("wire:loading.remove")))e.style.display="none"})')->getReturnValue();
                    $this->assertFalse($page->evaluate('document.documentElement.scrollWidth>innerWidth+1')->getReturnValue(), "$theme $width overflow");
                    $this->assertSame('rtl', $page->evaluate('getComputedStyle(document.querySelector(".king-product-actions")).direction')->getReturnValue());
                    $this->assertGreaterThan(0, $page->evaluate('document.querySelectorAll(".pac-component").length')->getReturnValue());
                    $this->assertNotSame('rgba(0, 0, 0, 0)', $page->evaluate('getComputedStyle(document.querySelector(".pac-item-actions .fi-color-primary")).backgroundColor')->getReturnValue());
                    $this->assertSame(0, $page->evaluate('document.querySelectorAll(".pac-group-toggle[aria-expanded=false]").length')->getReturnValue());
                    $this->assertGreaterThanOrEqual(4.5, $page->evaluate('(()=>{const el=document.querySelector(".pac-reasons"),rgb=s=>s.match(/[\d.]+/g).slice(0,3).map(Number),lum=c=>c.map(x=>{x/=255;return x<=.04045?x/12.92:((x+.055)/1.055)**2.4}).reduce((a,x,i)=>a+x*[.2126,.7152,.0722][i],0),a=lum(rgb(getComputedStyle(el).color)),b=lum(rgb(getComputedStyle(el.closest(".pac-item")).backgroundColor));return (Math.max(a,b)+.05)/(Math.min(a,b)+.05)})()')->getReturnValue());
                    $page->evaluate('document.querySelector(".pac-group-toggle").focus()')->getReturnValue();
                    $this->assertTrue($page->evaluate('document.activeElement.matches("button[aria-expanded]")')->getReturnValue());
                    if ($width === 375) {
                        $this->assertGreaterThanOrEqual(44, $page->evaluate('document.querySelector(".pac-filter").getBoundingClientRect().height')->getReturnValue());
                    }
                    $page->screenshot(['captureBeyondViewport' => true])->saveToFile($directory.'/widget-'.$theme.'-'.$width.'.png');
                    $page->close();
                }
            }
            $this->assertStringContainsString('aria-expanded="false"', $closed);
            $this->assertStringNotContainsString('class="pac-item"', $closed);
        } finally {
            $browser->close();
        }
    }
}
