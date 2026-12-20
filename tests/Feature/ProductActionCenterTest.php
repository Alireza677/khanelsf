<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Filament\Widgets\ContentHealthOverview;
use App\Filament\Widgets\ProductActionCenter as Widget;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductPackageItem;
use App\Models\User;
use App\Services\PackagePricingService;
use App\Services\ProductActionCenter;
use App\Services\ProductPriceFreshness;
use App\Services\SettingsService;
use Filament\Facades\Filament;
use Filament\Widgets\AccountWidget;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ProductActionCenterTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->startOfSecond());
        $this->actor = User::factory()->admin()->create();
        $this->actingAs($this->actor);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function product(array $attributes = []): Product
    {
        return Product::factory()->published()->create(['sales_unit' => 'عدد', 'price' => '100.00', 'sku' => 'PAC-'.Str::uuid(), ...$attributes]);
    }

    private function package(array $components = [], array $attributes = []): Product
    {
        $package = $this->product(['product_type' => 'package', ...$attributes]);
        foreach ($components as $component) {
            ProductPackageItem::create(['package_product_id' => $package->id, 'component_product_id' => $component->id, 'consumption' => '1']);
        }

        return $package;
    }

    private function snapshot(string $search = ''): array
    {
        return app(ProductActionCenter::class)->snapshot(ProductResource::getEloquentQuery(), $search);
    }

    public function test_groups_find_real_nested_failures_and_totals_count_unique_records(): void
    {
        $missing = $this->product(['price' => 0]);
        $draft = $this->product(['status' => 'draft']);
        $scheduled = $this->product(['published_at' => now()->addDay()]);
        $noStock = $this->product(['has_stock' => false]);
        $nested = $this->package([$missing, $draft, $scheduled, $noStock]);
        $parent = $this->package([$nested]);
        $inactive = $this->package([$this->product()], ['status' => 'draft']);
        $snapshot = $this->snapshot();
        $this->assertSame([$missing->id], $snapshot['groups']['invalid_price']);
        $this->assertSame([$draft->id, $scheduled->id], $snapshot['groups']['unpublished_product']);
        $this->assertSame([$nested->id, $parent->id], $snapshot['groups']['component_price']);
        $this->assertSame([$nested->id, $parent->id], $snapshot['groups']['component_availability']);
        $this->assertSame([$inactive->id], $snapshot['groups']['inactive_package']);
        $this->assertSame(6, $snapshot['counts']['all']);

        $inspection = app(PackagePricingService::class)->inspectMany([$parent])[$parent->id];
        $this->assertCount(5, $inspection['components']);
        $this->assertArrayHasKey('price', $inspection['components'][$missing->id]['issues']);
        $this->assertArrayHasKey('scheduled', $inspection['components'][$scheduled->id]['issues']);
        $this->assertFalse($inspection['quote']['priceable']);
        Livewire::test(Widget::class)->assertSet('expanded', [])
            ->assertDontSee($parent->title)->call('toggleGroup', 'component_price')
            ->assertSee($parent->title)->assertSee($missing->title)->assertSee($draft->title);
    }

    public function test_price_age_uses_price_dates_and_setting_category_and_product_validity(): void
    {
        app(SettingsService::class)->set('shop_price_validity_days', 10);
        $old = $this->product();
        $category = ProductCategory::factory()->create(['price_validity_days' => 1]);
        $categoryOld = $this->product(['product_category_id' => $category->id]);
        $custom = $this->product(['price_validity_mode' => 'custom', 'price_validity_days' => 20]);
        $unlimited = $this->product(['price_validity_mode' => 'unlimited']);
        $unknown = $this->product();
        DB::table('products')->where('id', $unknown->id)->update(['price_changed_at' => null]);
        $this->travel(11)->days();
        $old->update(['title' => 'General edit must not renew price']);
        $this->assertSame([$old->id, $categoryOld->id, $unknown->id], $this->snapshot()['groups']['stale_price']);
        $this->assertTrue($old->fresh()->isPurchasable());
        $this->assertSame('published', $old->fresh()->status);
        app(ProductPriceFreshness::class)->verify($old->fresh(), $this->actor);
        $this->assertSame([$categoryOld->id, $unknown->id], $this->snapshot()['groups']['stale_price']);
        $this->assertNotContains($custom->id, $this->snapshot()['groups']['stale_price']);
        $this->assertNotContains($unlimited->id, $this->snapshot()['groups']['stale_price']);
    }

    public function test_existing_freshness_purchase_rules_are_reported_without_mutating_them(): void
    {
        app(SettingsService::class)->set('shop_price_freshness_enabled', true);
        $leaf = $this->product();
        $package = $this->package([$leaf]);
        $this->assertSame([$leaf->id], $this->snapshot()['groups']['invalid_price']);
        $this->assertSame([$package->id], $this->snapshot()['groups']['component_price']);
        app(ProductPriceFreshness::class)->verify($leaf, $this->actor);
        $this->assertSame([], $this->snapshot()['groups']['component_price']);
        $this->assertSame([], $this->snapshot()['groups']['invalid_price']);
        $this->assertTrue($package->isPurchasable());
        $this->travel(31)->days();
        $this->assertSame([], $this->snapshot()['groups']['invalid_price']);
        $this->assertSame([$leaf->id], $this->snapshot()['groups']['stale_price']);
        $this->assertSame('published', $leaf->fresh()->status);
    }

    public function test_quick_price_uses_audit_and_verification_and_keeps_package_until_every_issue_is_fixed(): void
    {
        $first = $this->product(['price' => 0]);
        $second = $this->product(['price' => 0]);
        $package = $this->package([$first, $second]);
        $widget = Livewire::test(Widget::class)->call('toggleGroup', 'component_price');
        $widget->callAction('quickPrice', ['price' => '120.25', 'sale_price' => null, 'verify' => true], ['product' => $first->id])
            ->assertHasNoActionErrors()->assertSee($package->title);
        $this->assertSame('120.25', $first->fresh()->price);
        $this->assertNotNull($first->fresh()->price_verified_at);
        $this->assertDatabaseHas('product_price_histories', ['product_id' => $first->id, 'event' => 'price_changed', 'source' => 'manual', 'user_id' => $this->actor->id]);
        $widget->callAction('quickPrice', ['price' => '90', 'sale_price' => null, 'verify' => true], ['product' => $second->id])
            ->assertHasNoActionErrors()->assertViewHas('counts', fn ($counts) => $counts['all'] === 0);
        $this->assertTrue($package->isPurchasable());
    }

    public function test_pending_quick_price_rejects_concurrent_changes_and_invalid_amounts(): void
    {
        $product = $this->product(['price' => 0]);
        $widget = Livewire::test(Widget::class)->mountAction('quickPrice', ['product' => $product->id]);
        $product->update(['price' => 50]);
        $widget->setActionData(['price' => '150', 'sale_price' => null, 'verify' => true])
            ->callMountedAction()->assertHasActionErrors(['price']);
        $this->assertSame('50.00', $product->fresh()->price);
        Livewire::test(Widget::class)->callAction('quickPrice', ['price' => '0', 'sale_price' => null], ['product' => $product->id])
            ->assertHasActionErrors(['price']);
        Livewire::test(Widget::class)->callAction('quickPrice', ['price' => '100', 'sale_price' => '150'], ['product' => $product->id])
            ->assertHasActionErrors(['sale_price']);
    }

    public function test_search_severity_toggle_empty_state_and_resource_filter_use_same_membership(): void
    {
        $missing = $this->product(['price' => 0, 'sku' => 'ACTION-ONLY']);
        $other = $this->product(['status' => 'draft']);
        $widget = Livewire::test(Widget::class)->call('toggleAll')->assertSee($missing->title)->assertSee($other->title)
            ->call('toggleAll')->assertSet('expanded', [])
            ->set('search', 'ACTION-ONLY')->call('toggleAll')->assertSee($missing->title)->assertDontSee($other->title)
            ->set('severity', 'review')->assertSee('نتیجه‌ای با این جستجو و فیلتر پیدا نشد')
            ->set('severity', 'all')->set('search', 'NO-MATCH')->assertSee('نتیجه‌ای با این جستجو و فیلتر پیدا نشد');
        Livewire::test(ListProducts::class)->filterTable('action_center', 'invalid_price')
            ->assertCanSeeTableRecords([$missing])->assertCanNotSeeTableRecords([$other]);
        $missing->update(['price' => 100]);
        $other->update(['status' => 'published']);
        $widget->set('search', '')->assertSee('هیچ اقدام موردنیازی برای محصولات وجود ندارد');
    }

    public function test_permissions_cover_visibility_details_quick_edit_and_revocation(): void
    {
        $product = $this->product(['price' => 0]);
        Gate::before(fn ($user, $ability) => $ability === 'update' ? false : null);
        Livewire::test(Widget::class)->call('toggleGroup', 'invalid_price')->assertSee($product->title)
            ->assertDontSee('ثبت / به‌روزرسانی قیمت')
            ->call('mountAction', 'quickPrice', ['product' => $product->id])->assertForbidden();
        $this->actingAs(User::factory()->client()->create());
        $this->assertFalse(Widget::canView());
        Livewire::test(Widget::class)->assertForbidden();
        $this->actingAs($this->actor);
        app(SettingsService::class)->set('shop_enabled', false);
        $this->assertFalse(Widget::canView());
        Livewire::test(Widget::class)->assertForbidden();
        $this->assertSame('0.00', $product->fresh()->price);
    }

    public function test_details_are_loaded_only_when_opened_and_paginated(): void
    {
        $category = ProductCategory::factory()->create();
        for ($i = 0; $i < 25; $i++) {
            $this->product(['price' => 0, 'product_category_id' => $category->id, 'sku' => 'PAGINATED-'.$i]);
        }
        $widget = Livewire::test(Widget::class)->assertViewHas('rows', [])
            ->call('toggleGroup', 'invalid_price')->assertViewHas('rows', fn ($rows) => count($rows['invalid_price']) === 20)
            ->call('loadMore', 'invalid_price')->assertViewHas('rows', fn ($rows) => count($rows['invalid_price']) === 25);
        $widget->call('toggleGroup', 'invalid_price')->assertViewHas('rows', []);
    }

    public function test_dashboard_discovers_widget_without_replacing_existing_widgets(): void
    {
        $widgets = Filament::getPanel('admin')->getWidgets();
        $this->assertContains(Widget::class, $widgets);
        $this->assertContains(ContentHealthOverview::class, $widgets);
        $this->assertContains(AccountWidget::class, $widgets);
        $this->assertSame('full', app(Widget::class)->getColumnSpan());
        $this->assertTrue(Widget::isLazy());
        $this->get('/admin')->assertOk();
    }

    public function test_package_scan_batches_queries_and_detects_empty_and_malformed_compositions(): void
    {
        $leaf = $this->product();
        $packages = collect();
        for ($i = 0; $i < 25; $i++) {
            $packages->push($this->package([$leaf]));
        }
        DB::enableQueryLog();
        $this->assertSame(0, $this->snapshot()['counts']['all']);
        $queries = collect(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertCount(1, $queries->filter(fn ($query) => str_contains($query['query'], 'from "product_package_items"')));
        $this->assertCount(2, $queries->filter(fn ($query) => str_contains($query['query'], 'from "products"')));
        $empty = $this->package();
        $missingUnit = $this->product(['sales_unit' => null]);
        $broken = $this->package([$missingUnit]);
        $this->assertSame([$empty->id, $broken->id], $this->snapshot()['groups']['unavailable_package']);
        $inspection = app(PackagePricingService::class)->inspectMany([$broken])[$broken->id];
        $this->assertStringContainsString('واحد فروش', $inspection['components'][$missingUnit->id]['issues']['composition']);
    }

    public function test_record_view_permission_and_revoked_edit_permission_are_rechecked(): void
    {
        $hidden = $this->product(['price' => 0]);
        $visible = $this->product(['price' => 0]);
        Gate::before(fn ($user, $ability, $arguments) => $ability === 'view' && ($arguments[0]->id ?? null) === $hidden->id ? false : null);
        $this->assertSame([$visible->id], $this->snapshot()['groups']['invalid_price']);
        Livewire::test(Widget::class)->call('toggleGroup', 'invalid_price')->assertDontSee($hidden->title)->assertSee($visible->title);
        $widget = Livewire::test(Widget::class)->mountAction('quickPrice', ['product' => $visible->id]);
        $widget->setActionData(['price' => '100', 'sale_price' => null, 'verify' => true]);
        Gate::before(fn ($user, $ability) => $ability === 'update' ? false : null);
        $widget->call('callMountedAction')->assertForbidden();
        $this->assertSame('0.00', $visible->fresh()->price);
    }

    public function test_shared_graph_limit_splits_batches_without_reporting_healthy_packages_as_broken(): void
    {
        $roots = collect();
        for ($i = 0; $i < 21; $i++) {
            $roots->push($this->package());
        }
        $id = (int) Product::max('id');
        $products = $edges = [];
        foreach ($roots as $root) {
            for ($i = 0; $i < 100; $i++) {
                $id++;
                $products[] = ['id' => $id, 'title' => 'Bulk '.$id, 'slug' => 'bulk-'.$id, 'price' => '1.00',
                    'status' => 'published', 'sales_unit' => 'عدد', 'price_validity_mode' => 'unlimited'];
                $edges[] = ['package_product_id' => $root->id, 'component_product_id' => $id, 'consumption' => '1'];
            }
        }
        foreach (array_chunk($products, 200) as $batch) {
            DB::table('products')->insert($batch);
        }
        foreach (array_chunk($edges, 200) as $batch) {
            DB::table('product_package_items')->insert($batch);
        }
        $pricing = app(PackagePricingService::class);
        $inspections = $pricing->inspectMany($roots);
        $this->assertCount(21, $inspections);
        foreach ($inspections as $inspection) {
            $this->assertTrue($inspection['quote']['priceable']);
            $this->assertSame([], $inspection['components']);
        }
        foreach ($pricing->quoteMany($roots, '1') as $quote) {
            $this->assertTrue($quote['priceable']);
            $this->assertSame('100.00', $quote['total']);
        }
        $this->assertSame(0, $this->snapshot()['counts']['all']);
    }

    public function test_invalid_legacy_negative_price_can_be_repaired_through_existing_price_tracking(): void
    {
        $product = $this->product();
        DB::table('products')->where('id', $product->id)->update(['price' => '-5.00']);
        $this->assertSame([$product->id], $this->snapshot()['groups']['invalid_price']);
        Livewire::test(Widget::class)->callAction('quickPrice', ['price' => '75', 'sale_price' => null, 'verify' => true], ['product' => $product->id])
            ->assertHasNoActionErrors()->assertViewHas('counts', fn ($counts) => $counts['all'] === 0);
        $this->assertSame('75.00', $product->fresh()->price);
        $this->assertDatabaseHas('product_price_histories', ['product_id' => $product->id, 'old_price' => '-5.00', 'new_price' => '75.00', 'source' => 'manual']);
    }
}
