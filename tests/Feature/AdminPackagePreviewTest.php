<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Models\Product;
use App\Models\User;
use App\Services\PackageCompositionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPackagePreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_preview_uses_filament_table_and_unsaved_form_values_without_saving_composition(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $leaf = Product::factory()->published()->create(['title' => 'جزء آزمون', 'sales_unit' => 'عدد', 'quantity_step' => '1', 'price' => '100', 'sale_price' => null]);
        $package = Product::factory()->create(['product_type' => 'package', 'sales_unit' => 'مترمربع', 'quantity_step' => '1']);
        app(PackageCompositionService::class)->sync($package, [['component_product_id' => $leaf->id, 'consumption' => '1.05']]);
        $editor = Livewire::test(EditProduct::class, ['record' => $package->id])->assertOk()
            ->assertSeeHtml('data-admin-package-total="200.00"');
        $editor->fillForm(['package_preview_quantity' => '2.5', 'package_items' => [['component_product_id' => $leaf->id, 'consumption' => '2']]])
            ->assertSeeHtml('data-admin-package-total="500.00"');
        $dom = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$editor->html(), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $xpath = new \DOMXPath($dom);
        $preview = $xpath->query('//*[@data-admin-package-preview]')->item(0);
        $this->assertNotNull($preview);
        $headers = iterator_to_array($xpath->query('.//thead//th', $preview));
        $this->assertSame(['نام محصول', 'واحد فروش', 'مقدار مصرفی', 'مقدار قابل خرید', 'قیمت واحد (تومان)', 'مبلغ کل (تومان)'], array_map(fn ($node) => trim($node->textContent), $headers));
        $this->assertSame(1, $xpath->query('.//tbody/tr', $preview)->length);
        $this->assertSame(0, $xpath->query('.//svg|.//img|.//details', $preview)->length);
        $this->assertStringContainsString('fi-ta-table', $dom->saveHTML($preview));
        $this->assertStringNotContainsString('package-quote', $dom->saveHTML($preview));
        $this->assertStringContainsString('مبلغ نهایی پکیج', $preview->textContent);
        $this->assertSame(0, $xpath->query('.//*[@data-admin-package-total]/ancestor::*[@role="region"]', $preview)->length);
        $this->assertSame('1.050000', $package->packageItems()->sole()->consumption);
        $editor->fillForm(['package_preview_quantity' => '-1'])
            ->assertSeeHtml('data-priceable="false"')
            ->assertSee('امکان قیمت‌گذاری فراهم نیست')
            ->assertDontSeeHtml('data-admin-package-total=');
    }

    public function test_create_preview_renders_empty_composition_error_without_a_table_or_product_write(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(CreateProduct::class)->fillForm(['product_type' => 'package', 'title' => 'پکیج ذخیره‌نشده', 'sales_unit' => 'مترمربع', 'quantity_step' => '1', 'package_preview_quantity' => '1', 'package_items' => []])
            ->assertSeeHtml('data-admin-package-preview')
            ->assertSeeHtml('data-priceable="false"')
            ->assertSee('امکان قیمت‌گذاری فراهم نیست')
            ->assertSee('خالی است')
            ->assertDontSeeHtml('data-admin-package-total=');
        $this->assertSame(0, Product::count());
    }
}
