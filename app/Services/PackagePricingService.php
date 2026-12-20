<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductPackageItem;
use InvalidArgumentException;

final class PackagePricingService
{
    public function __construct(private readonly ProductPricingService $pricing) {}

    /** An optional root composition is used only for the unsaved admin preview. */
    public function quote(Product $package, mixed $quantity, ?array $composition = null, bool $lock = false): array
    {
        return $this->calculate($package, $quantity, $composition, $lock);
    }

    /** Request-local graph, loaded by depth, shared across archive estimates. Never used for checkout. */
    public function quoteMany(iterable $packages, mixed $quantity): array
    {
        $roots = collect($packages)->keyBy('id');
        $graph = $this->loadGraph($roots);
        if ($graph['overflow'] && $roots->count() > 1) {
            $result = [];
            foreach ($roots->chunk((int) ceil($roots->count() / 2)) as $batch) {
                $result += $this->quoteMany($batch, $quantity);
            }

            return $result;
        }

        return $roots->mapWithKeys(fn ($package) => [$package->id => $this->calculate($package, $quantity, null, false, $graph)])->all();
    }

    /** Read-only diagnostics use the same graph and quote engine as actual purchases. */
    public function inspectMany(iterable $packages): array
    {
        $roots = collect($packages)->keyBy('id');
        $graph = $this->loadGraph($roots, lean: true);
        if ($graph['overflow'] && $roots->count() > 1) {
            $result = [];
            foreach ($roots->chunk((int) ceil($roots->count() / 2)) as $batch) {
                $result += $this->inspectMany($batch);
            }

            return $result;
        }
        $availability = app(ProductAvailabilityService::class);
        $freshness = app(ProductPriceFreshness::class);
        $result = [];
        foreach ($roots as $package) {
            $components = [];
            $pending = [$package->id];
            $visited = [$package->id => true];
            while ($pending !== []) {
                $id = array_pop($pending);
                foreach ($graph['rows'][$id] ?? [] as $row) {
                    $componentId = $row['component_product_id'];
                    if (isset($visited[$componentId])) {
                        continue;
                    }
                    $visited[$componentId] = true;
                    $component = $graph['products'][$componentId] ?? null;
                    if (! $component) {
                        continue; // Missing edges and graph limits are reported by calculate().
                    }
                    $issues = $availability->publicationAndStockIssues($component);
                    try {
                        $this->assertQuantityUnit($component);
                    } catch (InvalidArgumentException $exception) {
                        $issues['composition'] = $exception->getMessage();
                    }
                    if ($component->isPackage()) {
                        $pending[] = $componentId;
                        $quote = $this->calculate($component, '1', null, false, $graph);
                        if (! $quote['priceable']) {
                            $issues['composition'] = implode(' ', $quote['errors']);
                        }
                    } elseif (! $this->pricing->hasValidPrice($component)) {
                        $issues['price'] = 'قیمت مثبت و معتبر ثبت نشده است.';
                    } elseif (! $freshness->allowsPurchase($component)) {
                        $issues['price'] = 'قیمت '.ProductPriceFreshness::LABELS[$freshness->status($component)].' است و طبق تنظیمات فعلی امکان خرید ندارد.';
                    }
                    if ($issues !== []) {
                        $components[$componentId] = ['product' => $component, 'issues' => $issues];
                    }
                }
            }
            $result[$package->id] = [
                'quote' => $this->calculate($package, '1', null, false, $graph),
                'issues' => $availability->publicationAndStockIssues($package),
                'components' => $components,
            ];
        }

        return $result;
    }

    private function loadGraph(iterable $packages, bool $lean = false): array
    {
        $roots = collect($packages)->keyBy('id');
        $products = $roots->all();
        $rows = [];
        $overflow = false;
        $pending = $roots->keys()->all();
        for ($depth = 0; $pending !== [] && $depth < 32; $depth++) {
            $level = ProductPackageItem::query()->whereIn('package_product_id', $pending)->orderBy('sort_order')->orderBy('id')->get();
            foreach ($pending as $id) {
                $rows[$id] = [];
            }
            foreach ($level as $row) {
                $rows[$row->package_product_id][] = $row->getAttributes();
            }
            $ids = $level->pluck('component_product_id')->unique()->diff(array_keys($products));
            // Bound the shared preload; individual quotes still enforce their existing limits.
            if (count($products) + $ids->count() > 2000) {
                $overflow = true;
                break;
            }
            $loaded = $ids->isEmpty() ? collect() : Product::query()
                ->when($lean, fn ($query) => $query->select([
                    'id', 'title', 'sku', 'product_type', 'product_category_id', 'status', 'published_at',
                    'has_stock', 'stock_status', 'price', 'sale_price', 'price_changed_at', 'price_verified_at',
                    'price_validity_mode', 'price_validity_days', 'sales_unit', 'quantity_step',
                ]))->with('category:id,price_validity_days')->whereIn('id', $ids)->get();
            foreach ($loaded as $product) {
                $products[$product->id] = $product;
            }
            $pending = collect($products)->filter(fn ($product) => $product->isPackage() && ! array_key_exists($product->id, $rows))->keys()->all();
        }

        return compact('products', 'rows', 'overflow');
    }

    private function calculate(Product $package, mixed $quantity, ?array $composition, bool $lock, ?array $graph = null): array
    {
        $result = ['priceable' => false, 'quantity' => null, 'unit' => $package->sales_unit,
            'currency' => $this->pricing->currency(), 'items' => [], 'composition' => [], 'total' => null, 'errors' => []];
        $leaves = [];
        $visits = 0;
        try {
            if (! $package->isPackage()) {
                throw new InvalidArgumentException('محصول انتخاب‌شده پکیج نیست.');
            }
            $result['quantity'] = $quantity = PackageDecimal::positive($quantity);
            $walk = function (Product $product, string $amount, array $path, bool $root = false) use (&$walk, &$leaves, &$visits, &$result, $composition, $lock, $graph): void {
                if (++$visits > 2000 || count($path) >= 32 || strlen($amount) > 256) {
                    throw new InvalidArgumentException('ترکیب پکیج از ظرفیت مجاز محاسبه بیشتر است.');
                }
                $id = (int) $product->id;
                if (isset($path[$id])) {
                    throw new InvalidArgumentException('وابستگی حلقوی در ترکیب پکیج وجود دارد.');
                }
                $this->assertQuantityUnit($product);
                if (! $root && app(ProductAvailabilityService::class)->publicationAndStockIssues($product) !== []) {
                    throw new InvalidArgumentException('جزء «'.$product->title.'» منتشرشده و قابل خرید نیست.');
                }
                if (! $product->isPackage()) {
                    $leaves[$id] = ['product' => $product, 'quantity' => PackageDecimal::add($leaves[$id]['quantity'] ?? '0', $amount)];

                    return;
                }
                $path[$id] = true;
                $rows = $root && $composition !== null ? $composition : ($graph !== null ? ($graph['rows'][$id] ?? []) : $product->packageItems()->when($lock, fn ($query) => $query->lockForUpdate())->get()->map->getAttributes()->all());
                if ($rows === []) {
                    throw new InvalidArgumentException('ترکیب «'.$product->title.'» خالی است.');
                }
                if (count($rows) > 100) {
                    throw new InvalidArgumentException('هر پکیج حداکثر صد جزء دارد.');
                }
                $selected = [];
                foreach ($rows as $row) {
                    if (! is_array($row) || ! filter_var($row['component_product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
                        throw new InvalidArgumentException('یک جزء پکیج مشخص نشده است.');
                    }
                    if (isset($selected[$row['component_product_id']])) {
                        throw new InvalidArgumentException('یک محصول در ترکیب همین پکیج دوباره انتخاب شده است.');
                    }
                    $selected[$row['component_product_id']] = true;
                    $factor = PackageDecimal::positive($row['consumption'] ?? null);
                    $component = $graph !== null ? ($graph['products'][$row['component_product_id']] ?? null) : Product::query()->with('category')->when($lock, fn ($query) => $query->lockForUpdate())->find($row['component_product_id'] ?? 0);
                    if (! $component) {
                        throw new InvalidArgumentException('یک جزء پکیج مشخص نشده یا دیگر وجود ندارد.');
                    }
                    $result['composition'][$id.':'.$component->id] = [
                        'package_product_id' => $id, 'package_title' => $product->title,
                        'component_product_id' => $component->id, 'component_title' => $component->title,
                        'unit' => $component->sales_unit, 'consumption' => $factor,
                    ];
                    $walk($component, PackageDecimal::multiply($amount, $factor), $path);
                }
            };
            // Read a fresh graph for every request; no derived price is persisted.
            $walk($package, $quantity, [], true);
            $total = '0.00';
            ksort($leaves);
            foreach ($leaves as $leaf) {
                $product = $leaf['product'];
                $price = $this->pricing->exactPrice($product);
                if (bccomp($price, '0', 2) <= 0 || ! app(ProductPriceFreshness::class)->allowsPurchase($product)) {
                    throw new InvalidArgumentException('قیمت «'.$product->title.'» معتبر و قابل خرید نیست.');
                }
                $buy = PackageDecimal::ceilToStep($leaf['quantity'], PackageDecimal::positive($product->getAttributes()['quantity_step']));
                // Round each aggregated leaf half-up, then sum those visible line totals.
                $line = $this->pricing->amount(bcadd(PackageDecimal::multiply($buy, $price), '0.005', 2));
                $total = $this->pricing->addAmounts($total, $line);
                $result['items'][] = ['product_id' => $product->id, 'title' => $product->title, 'sku' => $product->sku,
                    'unit' => $product->sales_unit, 'consumed_quantity' => $leaf['quantity'], 'purchasable_quantity' => $buy,
                    'quantity_step' => $product->quantity_step, 'unit_price' => $price, 'total' => $line];
            }
            $result['total'] = $total;
            $result['composition'] = array_values($result['composition']);
            $result['priceable'] = true;
        } catch (InvalidArgumentException $exception) {
            $result['items'] = [];
            $result['composition'] = [];
            $result['errors'][] = $exception->getMessage();
        }

        return $result;
    }

    private function assertQuantityUnit(Product $product): void
    {
        if (blank($product->sales_unit)) {
            throw new InvalidArgumentException('واحد فروش «'.$product->title.'» مشخص نیست.');
        }
        PackageDecimal::positive($product->getAttributes()['quantity_step'] ?? null);
    }
}
