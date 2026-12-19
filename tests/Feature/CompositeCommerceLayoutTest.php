<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Template;
use App\Models\User;
use App\Services\CompositeCommerceLayout;
use App\Services\PackageCompositionService;
use App\Services\PackagePricingService;
use App\Services\SettingsService;
use App\Services\TemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompositeCommerceLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function template(array $attributes = []): Template
    {
        return Template::create($attributes + ['title' => 'Composite Commerce', 'slug' => 'composite-commerce', 'type' => 'shop_index', 'status' => 'published', 'is_default' => true, 'conditions' => ['type' => 'all'], 'blocks' => [['type' => 'template_shop_complete', 'data' => ['shop_layout' => 'composite_commerce']]]]);
    }

    private function leaf(array $attributes = []): Product
    {
        return Product::factory()->published()->create($attributes + ['title' => 'Simple Test Product', 'price' => '100', 'sale_price' => null, 'sales_unit' => 'عدد', 'quantity_step' => '1']);
    }

    private function package(Product $leaf, array $attributes = []): Product
    {
        $product = $this->leaf($attributes + ['product_type' => 'package', 'title' => 'Package Test Product', 'sales_unit' => 'مترمربع']);
        app(PackageCompositionService::class)->sync($product, [['component_product_id' => $leaf->id, 'consumption' => '1.5']]);

        return $product;
    }

    public function test_modes_categories_price_stock_and_pagination_use_existing_query_engine(): void
    {
        $this->template();
        $simpleCategory = ProductCategory::factory()->create(['name' => 'Simple Category']);
        $packageCategory = ProductCategory::factory()->create(['name' => 'Package Category']);
        $leaf = $this->leaf(['product_category_id' => $simpleCategory->id]);
        $package = $this->package($leaf, ['product_category_id' => $packageCategory->id]);
        $this->get('/shop?product_type=simple')->assertOk()->assertSee($leaf->title)->assertDontSee($package->title)->assertDontSee($packageCategory->name)->assertSee('noindex, follow');
        $this->get('/shop?product_type=package')->assertOk()->assertSee($package->title)->assertDontSee($leaf->title)->assertDontSee($simpleCategory->name);
        $this->get('/shop?max_price=150.00&min_price=50.00&product_type=simple&stock=in_stock')->assertOk()->assertSee($leaf->title);
        $this->get('/shop?min_price=200.00&product_type=simple')->assertOk()->assertDontSee($leaf->title)->assertSee('محصولی با شرایط');
        $this->get('/shop?product_type=bogus')->assertNotFound();
        app(SettingsService::class)->set('shop_per_page', 1);
        $this->leaf(['title' => 'Second simple']);
        $response = $this->get('/shop?product_type=simple');
        $response->assertOk()->assertSee('page=2', false)->assertSee('product_type=simple');
        $this->get('/shop?page=2&product_type=simple')->assertOk();
        $this->get('/shop?page=9&product_type=simple')->assertNotFound();
    }

    public function test_estimates_use_units_and_authoritative_pricing_and_never_show_incomplete_totals(): void
    {
        $this->template();
        $leaf = $this->leaf(['quantity_step' => '1', 'price' => '100']);
        $package = $this->package($leaf);
        $this->package($leaf, ['title' => 'Incompatible unit', 'sales_unit' => 'متر']);
        $query = http_build_query(['area' => '2', 'area_unit' => 'مترمربع', 'product_type' => 'package']);
        $this->get('/shop?'.$query)->assertOk()->assertSee('300 تومان')->assertSee('با واحد انتخاب‌شده سازگار نیست')->assertSee('package_quantity=2.000000');
        $leaf->update(['sale_price' => '50']);
        $this->get('/shop?'.$query)->assertOk()->assertSee('150 تومان')->assertDontSee('300 تومان');
        $leaf->update(['has_stock' => false]);
        $this->get('/shop?'.$query)->assertOk()->assertSee('برآورد در دسترس نیست')->assertDontSee('150 تومان');
        $this->get('/shop?'.http_build_query(['area' => '-1', 'area_unit' => 'مترمربع']))->assertOk()->assertSee('aria-invalid="true"', false)->assertDontSee('300 تومان');
        $this->assertSame('package', $package->fresh()->product_type);
    }

    public function test_batch_quotes_share_graph_queries_and_match_single_quotes_without_persistent_cache(): void
    {
        $leaf = $this->leaf();
        $nested = $this->package($leaf);
        $roots = collect();
        for ($i = 0; $i < 8; $i++) {
            $roots->push($this->package($nested));
        }
        $service = app(PackagePricingService::class);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $quotes = $service->quoteMany($roots, '2.5');
        $queries = collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], 'product_package_items') || str_contains($query['query'], 'from "products"'))->count();
        DB::disableQueryLog();
        $this->assertLessThanOrEqual(4, $queries);
        foreach ($roots as $root) {
            $this->assertSame($service->quote($root, '2.5'), $quotes[$root->id]);
        }
        $leaf->update(['price' => '200']);
        $this->assertNotSame($quotes[$roots->first()->id]['total'], $service->quoteMany($roots, '2.5')[$roots->first()->id]['total']);
        $empty = $this->leaf(['product_type' => 'package', 'sales_unit' => 'مترمربع']);
        $quote = $service->quoteMany([$empty], '10')[$empty->id];
        $this->assertFalse($quote['priceable']);
        $this->assertNull($quote['total']);
    }

    public function test_draft_preview_retains_private_urls_and_classic_template_selection(): void
    {
        $classic = $this->template(['slug' => 'classic', 'blocks' => [['type' => 'template_shop_complete', 'data' => []]]]);
        $draft = $this->template(['status' => 'draft', 'is_default' => false]);
        $this->leaf();
        $this->assertSame($classic->id, app(TemplateService::class)->findTemplateFor('shop_index')->id);
        $this->get('/shop')->assertOk()->assertSee('shop-template__hero')->assertDontSee('data-composite-commerce');
        $preview = route('admin.preview.templates.show', $draft);
        $this->get($preview)->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->get($preview.'?product_type=simple')->assertOk()->assertSee('data-composite-commerce')->assertSee($preview.'?product_type=package', false)->assertSee('noindex, nofollow')->assertDontSee('class="cc-add"', false);
        $this->assertSame($classic->id, app(TemplateService::class)->findTemplateFor('shop_index')->id);
        $this->assertFalse($draft->fresh()->is_default);
    }

    public function test_direct_cart_uses_existing_route_real_count_and_only_supported_steps(): void
    {
        $this->template();
        $product = $this->leaf(['quantity_step' => '3']);
        $layout = app(CompositeCommerceLayout::class);
        $this->assertSame(3, $layout->directQuantity($product));
        $this->get('/shop')->assertOk()->assertSee(route('cart.add', $product), false)->assertSee('name="quantity" value="3"', false);
        $this->post(route('cart.add', $product), ['quantity' => 3])->assertRedirect(route('cart.index'));
        $this->get('/shop')->assertOk()->assertSee('3 قلم در سبد');
        foreach (['0.5', '100', '1.5'] as $step) {
            $product->quantity_step = $step;
            $this->assertNull($layout->directQuantity($product));
        }
        $product->quantity_step = '1';
        $product->has_stock = false;
        $this->assertNull($layout->directQuantity($product));
        $product->save();
        $this->post(route('cart.add', $product), ['quantity' => 1])->assertNotFound();
    }
}
