<?php

namespace Tests\Browser;

use App\Models\Product;
use App\Services\PackageCompositionService;
use App\Services\PackagePricingService;
use HeadlessChromium\BrowserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompositeProductCalculatorBrowserTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculator_updates_server_rendered_results_and_fits_mobile_in_both_directions(): void
    {
        $binary = getenv('CHROME_PATH') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe';
        if (! is_file($binary)) {
            $this->markTestSkipped('Local Chrome is required.');
        }
        $panel = Product::factory()->published()->create(['title' => 'پنل گچی معمولی — داده آزمون', 'sales_unit' => 'مترمربع', 'quantity_step' => '0.01', 'price' => '100', 'sale_price' => '80']);
        $screw = Product::factory()->published()->create(['title' => 'پیچ پنل — داده آزمون', 'sales_unit' => 'عدد', 'price' => '2']);
        $product = Product::factory()->published()->create(['product_type' => 'package', 'sales_unit' => 'مترمربع سطح پوشش']);
        app(PackageCompositionService::class)->sync($product, [
            ['component_product_id' => $panel->id, 'consumption' => '1.05'],
            ['component_product_id' => $screw->id, 'consumption' => '12.6'],
        ]);
        $packageQuote = app(PackagePricingService::class)->quote($product, '1');
        $body = view('shop.partials.package-calculator', ['product' => $product, 'packageQuote' => $packageQuote, 'packageQuantityInput' => '1'])->render();
        // HTTP route + pricing are exercised by the feature test. Here the browser
        // transport returns those actual route responses, without a second database.
        $responses = [];
        foreach (['1', '2.5', '-1'] as $quantity) {
            $responses[$quantity] = $this->get(route('shop.package-quote', ['slug' => $product->slug, 'package_quantity' => $quantity]))->assertOk()->getContent();
        }
        $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true);
        $css = file_get_contents(public_path('build/'.$manifest['resources/css/app.css']['file']));
        $css .= '@font-face{font-family:PackageTest;src:url(data:font/woff2;base64,'.base64_encode(file_get_contents(public_path('fonts/cms-default-persian.woff2'))).')}body{font-family:PackageTest,sans-serif}';
        $js = file_get_contents(resource_path('js/package-calculator.js'));
        $transport = 'const responses='.json_encode($responses, JSON_HEX_TAG | JSON_HEX_AMP).';window.fetch=async(url)=>({ok:true,text:async()=>responses[new URL(url).searchParams.get("package_quantity")]});';
        $html = '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>'.$css.'body{margin:0}main{padding:16px}</style></head><body><main>'.$body.'</main><script>'.$transport.$js.'</script></body></html>';
        $directory = storage_path('framework/testing/composite-products');
        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
        $browser = (new BrowserFactory($binary))->createBrowser(['headless' => true]);
        try {
            foreach ([1440, 390] as $width) {
                foreach (['rtl', 'ltr'] as $direction) {
                    $page = $browser->createPage();
                    $page->setViewport($width, 1000)->await();
                    $page->setHtml($html);
                    $page->evaluate('document.fonts.ready')->getReturnValue();
                    $page->evaluate('document.documentElement.dir='.json_encode($direction))->getReturnValue();
                    $this->assertSame('110.00', $page->evaluate('document.querySelector("[data-package-total]").dataset.packageTotal')->getReturnValue());
                    $this->assertFalse($page->evaluate('document.querySelector("[data-package-add]").disabled')->getReturnValue());
                    $page->evaluate('(()=>{const i=document.querySelector("[data-package-quantity]");i.value="2.5";i.dispatchEvent(new Event("input",{bubbles:true}));})()')->getReturnValue();
                    $this->assertTrue($page->evaluate('document.querySelector("[data-package-add]").disabled')->getReturnValue());
                    $this->assertTrue($page->evaluate('new Promise(resolve=>{let attempts=0;const t=setInterval(()=>{if(document.querySelector("[data-package-total]")?.dataset.packageTotal==="274.40"){clearInterval(t);resolve(true)}else if(++attempts>60){clearInterval(t);resolve(false)}},25)})')->getReturnValue());
                    $this->assertFalse($page->evaluate('document.documentElement.scrollWidth>innerWidth+1')->getReturnValue());
                    $this->assertFalse($page->evaluate('document.querySelector("[data-package-add]").disabled')->getReturnValue());
                    $this->assertSame('2.500000', $page->evaluate('document.querySelector("[data-package-purchase-quantity]").value')->getReturnValue());
                    $this->assertStringContainsString('۲۷۴.۴', $page->evaluate('document.querySelector("[data-package-display-total]").innerText')->getReturnValue());
                    $this->assertGreaterThanOrEqual(44, $page->evaluate('document.querySelector("[data-package-quantity]").getBoundingClientRect().height')->getReturnValue());
                    if ($width === 390) {
                        $this->assertTrue($page->evaluate('(()=>{const row=document.querySelector(".package-calculator tbody tr"), title=row.querySelector("th");return title.getBoundingClientRect().width>row.getBoundingClientRect().width*.8})()')->getReturnValue());
                        $this->assertSame('fixed', $page->evaluate('getComputedStyle(document.querySelector("[data-commerce-dock]")).position')->getReturnValue());
                        $this->assertGreaterThanOrEqual(
                            $page->evaluate('document.querySelector("[data-commerce-dock]").getBoundingClientRect().height')->getReturnValue(),
                            $page->evaluate('parseFloat(getComputedStyle(document.body).paddingBottom)')->getReturnValue(),
                        );
                    }
                    $page->screenshot()->saveToFile($directory.'/calculator-'.$direction.'-'.$width.'.png');
                    $page->evaluate('(()=>{const i=document.querySelector("[data-package-quantity]");i.value="-1";i.dispatchEvent(new Event("input",{bubbles:true}));})()')->getReturnValue();
                    $this->assertFalse($page->evaluate('Boolean(document.querySelector("[data-package-total]"))')->getReturnValue());
                    $this->assertTrue($page->evaluate('document.querySelector("[data-package-add]").disabled')->getReturnValue());
                    $this->assertStringNotContainsString('۲۷۴.۴', $page->evaluate('document.querySelector("[data-package-display-total]").innerText')->getReturnValue());
                    $page->close();
                }
            }
        } finally {
            $browser->close();
        }
    }
}
