<?php

namespace App\Services;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;

/** Product checker only. The widget consumes group metadata without owning domain rules. */
final class ProductActionCenter
{
    public const GROUPS = [
        'invalid_price' => ['title' => 'محصولات منتشرشده فاقد قیمت معتبر', 'severity' => 'critical'],
        'unavailable_package' => ['title' => 'پکیج‌های غیرقابل خرید', 'severity' => 'critical'],
        'component_price' => ['title' => 'پکیج‌های دارای اجزای فاقد قیمت معتبر', 'severity' => 'critical'],
        'component_availability' => ['title' => 'پکیج‌های دارای اجزای منتشرنشده یا غیرقابل خرید', 'severity' => 'critical'],
        'stale_price' => ['title' => 'قیمت‌های نیازمند به‌روزرسانی', 'severity' => 'warning'],
        'unpublished_product' => ['title' => 'محصولات منتشرنشده', 'severity' => 'review'],
        'inactive_package' => ['title' => 'پکیج‌های غیرفعال', 'severity' => 'review'],
    ];

    public const COLUMNS = [
        'id', 'title', 'sku', 'product_type', 'product_category_id', 'status', 'published_at',
        'has_stock', 'stock_status', 'price', 'sale_price', 'price_changed_at', 'price_verified_at',
        'price_validity_mode', 'price_validity_days', 'sales_unit', 'quantity_step',
    ];

    public function __construct(
        private readonly ProductPricingService $pricing,
        private readonly ProductPriceFreshness $freshness,
        private readonly PackagePricingService $packages,
        private readonly ProductAvailabilityService $availability,
    ) {}

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() && auth()->user()?->isActive()
            && app(ModuleService::class)->shopEnabled() && ProductResource::canViewAny();
    }

    /** Bounded graph batches; no content/media loads and no cross-request stale cache. */
    public function snapshot(Builder $query, string $search = ''): array
    {
        abort_unless(self::canView(), 403);
        $groups = array_fill_keys(array_keys(self::GROUPS), []);
        $query = clone $query;
        $search = mb_substr(trim($search), 0, 100);
        if ($search !== '') {
            $query->where(fn (Builder $q) => $q->where('products.title', 'like', '%'.$search.'%')->orWhere('products.sku', 'like', '%'.$search.'%'));
        }
        $query->select(array_map(fn ($column) => 'products.'.$column, self::COLUMNS))
            ->with('category:id,price_validity_days')->reorder()
            ->chunkById(100, function ($products) use (&$groups): void {
                $products = $products->filter(fn (Product $product) => ProductResource::canView($product));
                foreach ($products->reject->isPackage() as $product) {
                    $issues = $this->availability->publicationAndStockIssues($product);
                    $published = ! isset($issues['unpublished']) && ! isset($issues['scheduled']);
                    if (! $published) {
                        $groups['unpublished_product'][] = $product->id;
                    } elseif (! $this->pricing->hasValidPrice($product)
                        || ($this->freshness->enabled() && $this->freshness->status($product) === 'unverified')) {
                        $groups['invalid_price'][] = $product->id;
                    } elseif ($this->freshness->needsPriceReview($product)) {
                        $groups['stale_price'][] = $product->id;
                    }
                }
                foreach ($this->packages->inspectMany($products->filter->isPackage()) as $id => $inspection) {
                    if ($inspection['issues'] !== [] || ! $inspection['quote']['priceable']) {
                        $groups['unavailable_package'][] = $id;
                    }
                    if ($inspection['issues'] !== []) {
                        $groups['inactive_package'][] = $id;
                    }
                    foreach ($inspection['components'] as $component) {
                        if (isset($component['issues']['price'])) {
                            $groups['component_price'][$id] = $id;
                        }
                        if (array_diff_key($component['issues'], ['price' => true]) !== []) {
                            $groups['component_availability'][$id] = $id;
                        }
                    }
                }
            }, 'products.id', 'id');

        $counts = [];
        foreach (['all', 'critical', 'warning', 'review'] as $severity) {
            $ids = [];
            foreach ($groups as $key => $members) {
                if ($severity === 'all' || self::GROUPS[$key]['severity'] === $severity) {
                    $ids = array_merge($ids, $members);
                }
            }
            $counts[$severity] = count(array_unique($ids));
        }

        return ['groups' => array_map('array_values', $groups), 'counts' => $counts];
    }

    public function filter(Builder $query, string $group): Builder
    {
        if (! isset(self::GROUPS[$group])) {
            return $query->whereRaw('1 = 0');
        }
        $snapshot = $this->snapshot(clone $query);

        return $query->whereIntegerInRaw('products.id', $snapshot['groups'][$group]);
    }
}
