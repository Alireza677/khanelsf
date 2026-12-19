<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use App\Models\User;
use App\Services\PackageCompositionService;
use App\Services\ProductMediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PackageComponentThumbnailsTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_and_owned_featured_images_are_batched_without_per_product_queries(): void
    {
        Storage::fake('public');
        $sharedProduct = Product::factory()->published()->create();
        $ownedProduct = Product::factory()->published()->create();
        $missingProduct = Product::factory()->published()->create();
        $shared = User::factory()->create()->addMedia(UploadedFile::fake()->image('shared.jpg'))
            ->toMediaCollection('media_library', 'public');
        ProductResource::syncMediaLibraryCollection($sharedProduct, 'featured_image', [$shared->id]);
        $ownedProduct->addMedia(UploadedFile::fake()->image('owned.jpg'))->toMediaCollection('featured_image', 'public');
        $ids = [$sharedProduct->id, $ownedProduct->id, $missingProduct->id];
        $expectedShared = $sharedProduct->fresh()->featuredImageUrl('thumb');
        $expectedOwned = $ownedProduct->fresh()->featuredImageUrl('thumb');
        DB::enableQueryLog();
        DB::flushQueryLog();
        $thumbnails = app(ProductMediaService::class)->featuredThumbnails($ids);
        $smallCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        $more = Product::factory()->count(12)->published()->create()->modelKeys();
        DB::enableQueryLog();
        DB::flushQueryLog();
        app(ProductMediaService::class)->featuredThumbnails([...$ids, ...$more, ...$ids]);
        $largeCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame($expectedShared, $thumbnails[$sharedProduct->id]);
        $this->assertSame($expectedOwned, $thumbnails[$ownedProduct->id]);
        $this->assertNull($thumbnails[$missingProduct->id]);
        $this->assertSame($smallCount, $largeCount);
        $this->assertLessThanOrEqual(4, $largeCount);
        $this->assertSame([], app(ProductMediaService::class)->featuredThumbnails([]));
    }

    public function test_initial_quote_ajax_quote_and_cart_use_featured_images_with_icon_fallback(): void
    {
        Storage::fake('public');
        $imaged = Product::factory()->published()->create(['sales_unit' => 'عدد', 'price' => '100', 'sale_price' => null]);
        $missing = Product::factory()->published()->create(['sales_unit' => 'عدد', 'price' => '100', 'sale_price' => null]);
        $media = User::factory()->create()->addMedia(UploadedFile::fake()->image('component.jpg'))
            ->toMediaCollection('media_library', 'public');
        ProductResource::syncMediaLibraryCollection($imaged, 'featured_image', [$media->id]);
        $url = $imaged->fresh()->featuredImageUrl('thumb');
        $package = Product::factory()->published()->create(['product_type' => 'package', 'sales_unit' => 'مترمربع']);
        app(PackageCompositionService::class)->sync($package, [
            ['component_product_id' => $imaged->id, 'consumption' => '1'],
            ['component_product_id' => $missing->id, 'consumption' => '1'],
        ]);

        $this->get(route('shop.show', $package->slug))->assertOk()->assertSee('src="'.$url.'"', false);
        $quote = $this->get(route('shop.package-quote', ['slug' => $package->slug, 'package_quantity' => '2']))
            ->assertOk()->assertSee('src="'.$url.'"', false)->assertSee('width="48" height="48"', false)
            ->assertSee('data-package-total="400.00"', false)->getContent();
        $this->assertSame(2, substr_count($quote, 'package-component-thumbnail'));
        $this->assertSame(1, substr_count($quote, '<img '));
        $this->post(route('cart.add', $package), ['quantity' => '2'])->assertSessionHasNoErrors();
        $html = $this->get(route('cart.index'))->assertOk()->assertSee('src="'.$url.'"', false)->getContent();
        $this->assertSame(2, substr_count($html, 'package-component-thumbnail'));
    }
}
