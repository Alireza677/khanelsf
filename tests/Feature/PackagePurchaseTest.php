<?php

namespace Tests\Feature;

use App\Filament\Resources\OrderResource\Pages\ViewOrder;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\PackageCompositionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class PackagePurchaseTest extends TestCase
{
    use RefreshDatabase;

    private Product $panel;

    private Product $screw;

    private Product $package;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::preventStrayRequests();
        $this->actingAs(User::factory()->client()->create(), 'client');
        $this->panel = Product::factory()->published()->create(['title' => 'RG12.5 test', 'sales_unit' => 'مترمربع', 'quantity_step' => '2.88', 'price' => '200000', 'sale_price' => null]);
        $this->screw = Product::factory()->published()->create(['title' => 'TN3.5 test', 'sales_unit' => 'عدد', 'quantity_step' => '1', 'price' => '1000', 'sale_price' => null]);
        $this->package = Product::factory()->published()->create(['product_type' => 'package', 'sales_unit' => 'مترمربع سطح پوشش']);
        $this->compose('1.05');
    }

    private function compose(string $factor): void
    {
        app(PackageCompositionService::class)->sync($this->package, [
            ['component_product_id' => $this->panel->id, 'consumption' => $factor],
            ['component_product_id' => $this->screw->id, 'consumption' => '12.6'],
        ]);
    }

    private function submit(array $fields = [])
    {
        return $this->post(route('checkout.store'), $fields + ['customer_name' => 'Package Local Test', 'customer_phone' => '09120000000']);
    }

    public function test_full_purchase_preserves_fractional_area_rounded_materials_and_immutable_snapshot(): void
    {
        $this->get(route('shop.show', ['slug' => $this->package->slug, 'package_quantity' => '10']))
            ->assertOk()->assertSee('data-package-total="2430000.00"', false)->assertSee('data-package-add', false);
        $this->post(route('cart.add', $this->package), ['quantity' => '10', 'total' => '1', 'items' => []])->assertSessionHasNoErrors();
        $this->get(route('cart.index'))->assertOk()->assertSee('RG12.5 test')->assertSee('۱۱.۵۲')->assertSee('۱۲۶')->assertSee('۲,۴۳۰,۰۰۰');
        $this->patch(route('cart.update'), ['quantities' => [$this->package->id => '2.5']])->assertSessionHasNoErrors();
        $this->assertSame('608000.00', app(CartService::class)->subtotal());
        $this->post(route('cart.add', $this->package), ['quantity' => '7.5'])->assertSessionHasNoErrors();
        $this->assertSame(1, app(CartService::class)->count());
        $simple = Product::factory()->published()->create(['price' => '100', 'sale_price' => null]);
        $this->post(route('cart.add', $simple), ['quantity' => 2])->assertSessionHasNoErrors();
        $review = $this->get(route('checkout.create'))->assertOk()->assertSee('11.52');
        $this->submit(['_cart_review' => $review->viewData('cartReview'), '_checkout_intent' => $review->viewData('checkoutIntent')])->assertSessionHasNoErrors()->assertRedirect();
        $this->submit(['_cart_review' => $review->viewData('cartReview'), '_checkout_intent' => $review->viewData('checkoutIntent')])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
        $order = Order::with('items')->sole();
        $this->assertSame('2430200.00', $order->total);
        $line = $order->items->firstWhere('product_id', $this->package->id);
        $snapshot = $line->package_snapshot;
        $this->assertSame(1, $line->quantity);
        $this->assertSame('10.000000', $snapshot['quantity']);
        $this->assertCount(2, $snapshot['composition']);
        $this->assertSame('1.050000', $snapshot['composition'][0]['consumption']);
        $this->assertSame(0, bccomp('11.52', $snapshot['items'][0]['purchasable_quantity'], 6));
        $this->assertSame('200000.00', $snapshot['items'][0]['unit_price']);
        $this->assertNull($order->items->firstWhere('product_id', $simple->id)->package_snapshot);
        $this->panel->update(['price' => '300000', 'title' => 'Later panel']);
        $this->compose('9');
        $this->assertSame($snapshot, $line->fresh()->package_snapshot);
        $this->get(route('account.orders.show', $order))->assertOk()->assertSee('RG12.5 test')->assertSee('11.52')->assertDontSee('Later panel');
        $this->actingAs(User::factory()->admin()->create(), 'web');
        Livewire::test(ViewOrder::class, ['record' => $order->id])->assertSee('11.52')->assertSee('RG12.5 test');
        $this->get(route('admin.orders.print', $order))->assertOk()->assertSee('11.52')->assertSee('RG12.5 test');
    }

    public function test_checkout_requires_new_review_after_leaf_price_or_same_total_composition_changes(): void
    {
        $this->post(route('cart.add', $this->package), ['quantity' => '10']);
        $old = $this->get(route('checkout.create'))->viewData('cartReview');
        $this->panel->update(['price' => '210000']);
        $this->submit(['_cart_review' => $old])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $review = $this->get(route('checkout.create'))->assertOk();
        $this->assertSame('2545200.00', $review->viewData('subtotal'));
        // Still rounds to the same 11.52 m², but the reviewed composition changed.
        $this->compose('1.06');
        $this->submit(['_cart_review' => $review->viewData('cartReview')])->assertSessionHasErrors('cart');
        $new = $this->get(route('checkout.create'))->viewData('cartReview');
        $this->submit(['_cart_review' => $new])->assertSessionHasNoErrors();
        $this->assertSame('2545200.00', Order::sole()->total);
    }

    public function test_unavailable_or_invalid_graph_rejects_checkout_atomically_and_can_be_removed(): void
    {
        $this->post(route('cart.add', $this->package), ['quantity' => '10']);
        foreach ([['status' => 'draft'], ['sales_unit' => null], ['has_stock' => false], ['price' => '0']] as $change) {
            $before = $this->panel->getAttributes();
            $this->panel->update($change);
            $this->submit()->assertSessionHasErrors('cart');
            $this->assertDatabaseCount('orders', 0);
            $this->assertDatabaseCount('order_items', 0);
            $this->get(route('cart.index'))->assertOk();
            $this->panel->setRawAttributes($before)->save();
        }
        DB::table('product_package_items')->where('package_product_id', $this->package->id)->update(['consumption' => '0']);
        $this->submit()->assertSessionHasErrors('cart');
        $this->delete(route('cart.remove'), ['product_id' => $this->package->id])->assertRedirect();
        $this->assertTrue(app(CartService::class)->isEmpty());
    }

    public function test_invalid_quantities_do_not_mutate_cart_and_session_snapshot_is_not_authoritative(): void
    {
        $this->post(route('cart.add', $this->package), ['quantity' => '1']);
        foreach (['0', '-1', '1.0000001', '1e3', []] as $quantity) {
            $this->patch(route('cart.update'), ['quantities' => [$this->package->id => $quantity]])->assertSessionHasErrors();
            $this->assertSame('1.000000', app(CartService::class)->items()->sole()['quantity']);
        }
        $stored = session(CartService::SESSION_KEY);
        $stored[0]['package_snapshot']['items'][0]['unit_price'] = '1.00';
        $stored[0]['package_snapshot']['total'] = '1.00';
        $this->withSession([CartService::SESSION_KEY => $stored]);
        $this->submit()->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $new = $this->get(route('checkout.create'))->assertOk();
        $this->submit(['_cart_review' => $new->viewData('cartReview')])->assertSessionHasNoErrors();
        $this->assertSame('589000.00', Order::sole()->total);
    }
}
