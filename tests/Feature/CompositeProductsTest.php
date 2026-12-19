<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductPackageItem;
use App\Models\Template;
use App\Models\User;
use App\Services\CartService;
use App\Services\PackageCompositionService;
use App\Services\PackagePricingService;
use App\Services\ProductPricingService;
use App\Services\SettingsService;
use Database\Seeders\LsfInteriorWallPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class CompositeProductsTest extends TestCase
{
    use RefreshDatabase;

    private function leaf(array $attributes = []): Product
    {
        return Product::factory()->published()->create($attributes + ['sales_unit' => 'عدد', 'quantity_step' => '1', 'price' => '100.00', 'sale_price' => null]);
    }

    private function package(array $rows = [], array $attributes = []): Product
    {
        $package = $this->leaf($attributes + ['product_type' => 'package', 'sales_unit' => 'مترمربع']);
        app(PackageCompositionService::class)->sync($package, $rows);

        return $package;
    }

    private function row(Product $product, string $factor): array
    {
        return ['component_product_id' => $product->id, 'consumption' => $factor];
    }

    private function quote(Product $product, mixed $quantity = '1'): array
    {
        return app(PackagePricingService::class)->quote($product, $quantity);
    }

    public function test_area_and_live_leaf_sale_prices_drive_the_quote_without_package_markup(): void
    {
        $panel = $this->leaf(['sales_unit' => 'مترمربع', 'quantity_step' => '0.01', 'price' => '100', 'sale_price' => '80']);
        $screw = $this->leaf(['price' => '2']);
        $package = $this->package([$this->row($panel, '1.05'), $this->row($screw, '12.6')], ['price' => '9000', 'sale_price' => '8000']);
        $one = $this->quote($package);
        $this->assertTrue($one['priceable'], implode(' ', $one['errors']));
        $this->assertSame('110.00', $one['total']); // 1.05 × 80 + 13 × 2
        $larger = $this->quote($package, '2.5');
        $this->assertSame('274.40', $larger['total']); // 2.63 × 80 + 32 × 2
        $panel->update(['sale_price' => '60']);
        $this->assertSame('221.80', $this->quote($package, '۲٫۵')['total']);
        $this->assertTrue($package->isPurchasable());
    }

    public function test_shared_leaves_are_aggregated_across_nested_paths_before_step_rounding(): void
    {
        $leaf = $this->leaf(['price' => '10']);
        $a = $this->package([$this->row($leaf, '0.2')]);
        $b = $this->package([$this->row($a, '2')]);
        $root = $this->package([$this->row($a, '1'), $this->row($b, '1')]);
        $quote = $this->quote($root);
        $this->assertSame('10.00', $quote['total']);
        $this->assertCount(1, $quote['items']);
        $this->assertSame(0, bccomp('0.6', $quote['items'][0]['consumed_quantity'], 24));
        $this->assertSame(0, bccomp('1', $quote['items'][0]['purchasable_quantity'], 6));
    }

    public function test_cycles_are_rejected_on_write_and_corrupt_legacy_cycles_have_no_quote(): void
    {
        $a = $this->package();
        $b = $this->package([$this->row($a, '1')]);
        foreach ([$a, $b] as $component) {
            try {
                app(PackageCompositionService::class)->sync($a, [$this->row($component, '1')]);
                $this->fail('A cycle was saved.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('package_items', $exception->errors());
            }
        }
        $this->assertSame(0, $a->packageItems()->count());
        DB::table('product_package_items')->insert(['package_product_id' => $a->id, 'component_product_id' => $b->id, 'consumption' => '1', 'sort_order' => 0]);
        $quote = $this->quote($a);
        $this->assertNull($quote['total']);
        $this->assertStringContainsString('حلقوی', $quote['errors'][0]);
    }

    public function test_incomplete_or_unpurchasable_components_never_return_a_partial_final_price(): void
    {
        $valid = $this->leaf();
        $invalid = $this->leaf();
        $package = $this->package([$this->row($valid, '1'), $this->row($invalid, '1')]);
        foreach ([['sales_unit' => null], ['price' => '0'], ['sale_price' => '0'], ['status' => 'draft'],
            ['stock_status' => 'out_of_stock'], ['has_stock' => false], ['published_at' => now()->addDay()]] as $bad) {
            $original = $invalid->getAttributes();
            $invalid->update($bad);
            $quote = $this->quote($package);
            $this->assertFalse($quote['priceable'], json_encode($bad));
            $this->assertNull($quote['total']);
            $this->assertSame([], $quote['items']);
            $invalid->setRawAttributes($original)->save();
        }
        foreach (['0', '-1', '1e3', '1.1234567', '', [], '9999999999999'] as $badQuantity) {
            $this->assertNull($this->quote($package, $badQuantity)['total']);
        }
        foreach ([['consumption' => '0'], ['consumption' => '-1']] as $corruption) {
            DB::table('product_package_items')->where('package_product_id', $package->id)->update($corruption);
            $this->assertNull($this->quote($package)['total']);
        }
        $this->assertNull($this->quote($this->package())['total']);
    }

    public function test_freshness_invalid_money_and_missing_steps_block_pricing(): void
    {
        $leaf = $this->leaf();
        $package = $this->package([$this->row($leaf, '1')]);
        app(SettingsService::class)->set('shop_price_freshness_enabled', true);
        $this->assertNull($this->quote($package)['total']);
        $leaf->forceFill(['price_verified_at' => now(), 'price_validity_mode' => 'unlimited'])->save();
        $this->assertSame('100.00', $this->quote($package)['total']);
        app(SettingsService::class)->set('shop_price_freshness_enabled', false);
        DB::table('products')->where('id', $leaf->id)->update(['price' => '-2']);
        $this->assertNull($this->quote($package)['total']);
        DB::table('products')->where('id', $leaf->id)->update(['price' => '100', 'quantity_step' => '0']);
        $this->assertNull($this->quote($package)['total']);
    }

    public function test_exact_fractional_arithmetic_rounding_and_amount_capacity(): void
    {
        $leaf = $this->leaf(['price' => '0.01', 'quantity_step' => '0.000001']);
        $package = $this->package([$this->row($leaf, '0.5')]);
        $this->assertSame('0.01', $this->quote($package)['total']); // half-up
        $this->assertSame('0.02', $this->quote($package, '3')['total']);
        $leaf->update(['price' => '9999999999.99', 'quantity_step' => '1']);
        $this->assertNull($this->quote($package, '3')['total']);
    }

    public function test_package_uses_computed_cart_price_and_has_no_static_offer(): void
    {
        $leaf = $this->leaf();
        $package = $this->package([$this->row($leaf, '1')], ['price' => '987654321']);
        $this->post(route('cart.add', $package), ['quantity' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('100.00', app(CartService::class)->items()->sole()['total']);
        $this->withSession([CartService::SESSION_KEY => [['product_id' => $package->id, 'quantity' => 1, 'unit_price' => '1']]])
            ->actingAs(User::factory()->client()->create(), 'client')
            ->post(route('checkout.store'), ['customer_name' => 'Package buyer', 'customer_phone' => '09121234567'])
            ->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
        $this->get(route('shop.show', $package->slug))->assertOk()->assertSee('data-package-calculator', false)
            ->assertDontSee('987,654,321')->assertDontSee('"offers"', false);
        $this->expectException(\InvalidArgumentException::class);
        app(ProductPricingService::class)->exactPrice($package);
    }

    public function test_public_calculator_uses_templates_current_server_prices_and_hides_drafts(): void
    {
        $leaf = $this->leaf(['price' => '10']);
        $package = $this->package([$this->row($leaf, '2')]);
        Template::create(['title' => 'Package template', 'slug' => 'package-template', 'type' => 'product_single', 'status' => 'published', 'is_default' => true,
            'blocks' => [['type' => 'product_summary', 'data' => []]]]);
        $response = $this->get(route('shop.show', ['slug' => $package->slug, 'package_quantity' => '2.5']))->assertOk();
        $this->assertSame('50.00', $response->viewData('packageQuote')['total'] ?? json_encode($response->viewData('packageQuote')));
        $html = $response->assertSee('data-package-total="50.00"', false)->assertSee('action="'.route('cart.add', $package).'"', false)->getContent();
        $this->assertSame(1, substr_count($html, 'data-package-calculator'));
        $endpoint = route('shop.package-quote', $package->slug);
        $this->get($endpoint.'?package_quantity=3')->assertOk()->assertSee('data-package-total="60.00"', false)->assertHeader('Cache-Control', 'no-store, private');
        $leaf->update(['price' => '20']);
        $this->get($endpoint.'?package_quantity=3')->assertSee('data-package-total="120.00"', false);
        $this->get($endpoint.'?package_quantity=-1')->assertSee('data-package-priceable="false"', false)->assertDontSee('data-package-total', false);
        $package->update(['status' => 'draft']);
        $this->get($endpoint.'?package_quantity=1')->assertNotFound();
    }

    public function test_package_presentation_keeps_custom_template_content_without_duplicate_product_blocks(): void
    {
        $leaf = $this->leaf();
        $package = $this->package([$this->row($leaf, '1')], ['content' => '<p>Actual package description</p>']);
        $package->specifications()->create(['label' => 'Verified specification', 'value' => 'Actual stored value']);
        $template = Template::create(['title' => 'Package UI', 'slug' => 'package-ui', 'type' => 'product_single', 'status' => 'published', 'is_default' => true]);
        foreach (['product_summary', 'product_header', null] as $identity) {
            $blocks = $identity ? [['type' => $identity, 'data' => []]] : [];
            $template->update(['blocks' => [...$blocks,
                ['type' => 'product_gallery', 'data' => []],
                ['type' => 'product_specifications', 'data' => []],
                ['type' => 'template_add_to_cart', 'data' => []],
                ['type' => 'product_overview', 'data' => ['content' => ['title' => 'Custom template heading']]],
            ]]);
            $html = $this->get(route('shop.show', $package->slug))->assertOk()
                ->assertSee('Custom template heading')->assertSee('Actual package description')
                ->assertSee('Verified specification')->assertSee('Actual stored value')
                ->assertDontSee('DIN 18180')->getContent();
            $this->assertSame(1, substr_count($html, 'data-package-calculator'));
            $this->assertSame(1, substr_count($html, 'id="package-product-title"'));
            $this->assertSame(1, substr_count($html, ' data-package-purchase '));
        }
    }

    public function test_packages_are_visible_normally_but_excluded_from_fixed_price_filters(): void
    {
        $simple = $this->leaf(['title' => 'AtomicVisible']);
        $package = $this->package([$this->row($simple, '1')], ['title' => 'PackageVisible', 'price' => '50']);
        $this->get(route('shop.index'))->assertOk()->assertSee('PackageVisible')->assertSee('AtomicVisible');
        foreach (['?min_price=1', '?max_price=1000', '?on_sale=1', '?sort=price_asc', '?sort=price_desc'] as $query) {
            $response = $this->get(route('shop.index').$query);
            if ($response->isRedirect()) {
                $response = $this->get($response->headers->get('Location'));
            }
            $response->assertOk()->assertDontSee('PackageVisible');
        }
    }

    public function test_filament_saves_and_reopens_package_composition_and_rejects_cycles_atomically(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $leaf = $this->leaf();
        Livewire::test(CreateProduct::class)->fillForm([
            'title' => 'Admin package', 'slug' => 'admin-package', 'product_type' => 'package',
            'sales_unit' => 'مترمربع', 'quantity_step' => '0.01', 'package_items' => [$this->row($leaf, '1.05')],
        ])->call('create')->assertHasNoFormErrors();
        $package = Product::where('slug', 'admin-package')->sole();
        $this->assertTrue($package->isPackage());
        $this->assertSame($leaf->id, $package->packageItems()->sole()->component_product_id);
        Livewire::test(EditProduct::class, ['record' => $package->id])->call('save')->assertHasNoFormErrors();
        $child = $this->package([$this->row($package, '1')]);
        Livewire::test(EditProduct::class, ['record' => $package->id])->fillForm(['package_items' => [$this->row($child, '1')]])
            ->call('save')->assertHasFormErrors(['package_items']);
        $this->assertSame($leaf->id, $package->packageItems()->sole()->component_product_id);
    }

    public function test_development_sample_stays_draft_without_invented_components_and_is_idempotent(): void
    {
        $this->seed(LsfInteriorWallPackageSeeder::class);
        $package = Product::sole();
        $this->assertSame('draft', $package->status);
        $this->assertSame('package', $package->product_type);
        $this->assertSame(0, ProductPackageItem::count());
        $this->assertNull($this->quote($package)['total']);
        $this->seed(LsfInteriorWallPackageSeeder::class);
        $this->assertSame(1, Product::count());
    }

    public function test_invalid_recipe_writes_roll_back_and_persian_decimal_metadata_is_normalized(): void
    {
        $leaf = $this->leaf(['quantity_step' => '۰٫۰۱']);
        $package = $this->package([$this->row($leaf, '۱٫۰۵')]);
        $this->assertSame('0.010000', $leaf->fresh()->quantity_step);
        $this->assertSame('1.050000', $package->packageItems()->sole()->consumption);
        foreach (['0', '-1', '0.1234567'] as $factor) {
            try {
                app(PackageCompositionService::class)->sync($package, [$this->row($leaf, $factor)]);
                $this->fail('Invalid coefficient was saved.');
            } catch (ValidationException) {
                $this->assertSame('1.050000', $package->packageItems()->sole()->consumption);
            }
        }
        foreach ([['component_product_id' => []], ['component_product_id' => 999999, 'consumption' => '1']] as $row) {
            $quote = app(PackagePricingService::class)->quote($package, '1', [$row]);
            $this->assertFalse($quote['priceable']);
            $this->assertNull($quote['total']);
        }
    }
}
