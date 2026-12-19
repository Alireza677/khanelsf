<?php

namespace App\Services;

use App\Models\Product;
use App\Shop\ShopFilters;
use InvalidArgumentException;

final class CompositeCommerceLayout
{
    public function build(array $context): array
    {
        $state = new ShopFilters($context['filters']);
        $preview = $context['isPreview'] ?? false;
        $url = function (array $changes = []) use ($state, $preview): string {
            $next = $state->with($changes);
            if (! $preview) {
                return $next->url();
            }
            $query = $next->query();
            $query['category'] = $next->data['category'];
            if (request()->has('context_id')) {
                $query['context_id'] = request()->query('context_id');
            }

            return request()->url().($query ? '?'.http_build_query($query) : '');
        };
        $items = $context['items'];
        $packages = $items->getCollection()->filter->isPackage();
        $packages->loadCount('packageItems');
        $tree = app(ShopCategoryTree::class);
        $mode = $state->data['product_type'];
        $catalog = app(ProductQueryService::class)->publishedProducts()->setEagerLoads([])
            ->whereIn('product_category_id', $tree->ids())
            ->when($mode !== '', fn ($q) => $q->where('product_type', $mode));
        $categoryIds = $catalog->distinct()->pluck('product_category_id')->all();
        $categories = $tree->visible()->filter(fn ($category) => array_intersect($tree->subtree($category), $categoryIds) !== []);
        $units = Product::query()->published()->where('product_type', 'package')
            ->where(fn ($q) => $q->whereNull('product_category_id')->orWhereIn('product_category_id', $tree->ids()))
            ->whereNotNull('sales_unit')->where('sales_unit', '!=', '')->distinct()->orderBy('sales_unit')->pluck('sales_unit');
        $unit = $state->data['area_unit'] ?: ($units->count() === 1 ? $units->first() : '');
        $area = $state->data['area'];
        $areaError = null;
        $quotes = [];
        if ($area !== '' && $mode !== 'simple') {
            try {
                $quantity = PackageDecimal::positive($area);
                if (! $units->contains($unit)) {
                    throw new InvalidArgumentException('واحد مبنای معتبر انتخاب کنید.');
                }
                $quotes = app(PackagePricingService::class)->quoteMany($packages->where('sales_unit', $unit), $quantity);
            } catch (InvalidArgumentException $exception) {
                $areaError = $exception->getMessage();
            }
        }
        $hidden = function (array $except) use ($state, $preview): array {
            $inputs = $state->hiddenInputs($except);
            if ($preview) {
                $inputs[] = ['name' => 'category', 'value' => $state->data['category']];
            }
            if ($preview && request()->has('context_id')) {
                $inputs[] = ['name' => 'context_id', 'value' => request()->query('context_id')];
            }

            return $inputs;
        };
        if ($preview) {
            $items->withPath(request()->url())->appends(array_merge($state->query(), ['category' => $state->data['category']], array_filter(['context_id' => request()->query('context_id')])));
        }

        return compact('state', 'url', 'items', 'categories', 'units', 'unit', 'area', 'areaError', 'quotes', 'hidden', 'mode') + [
            'action' => $preview ? request()->url() : $state->baseUrl(),
            'cartCount' => app(CartService::class)->count(),
        ];
    }

    /** Existing simple cart supports integer quantities only. Other steps use the product page. */
    public function directQuantity(Product $product): ?int
    {
        try {
            if (blank($product->sales_unit) || bccomp(app(ProductPricingService::class)->exactPrice($product), '0', 2) <= 0) {
                return null;
            }
            $step = PackageDecimal::positive($product->getAttributes()['quantity_step'] ?? null);
            if (bccomp($step, '1', 6) < 0 || bccomp($step, bcadd($step, '0', 0), 6) !== 0 || bccomp($step, (string) CartService::MAX_QUANTITY, 6) > 0) {
                return null;
            }

            return $product->isPurchasable() ? (int) $step : null;
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
