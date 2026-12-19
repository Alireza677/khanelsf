<?php

namespace App\Services;

use App\Models\Product;
use InvalidArgumentException;

final class PackagePricingService
{
    public function __construct(private readonly ProductPricingService $pricing) {}

    /** An optional root composition is used only for the unsaved admin preview. */
    public function quote(Product $package, mixed $quantity, ?array $composition = null, bool $lock = false): array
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
            $walk = function (Product $product, string $amount, array $path, bool $root = false) use (&$walk, &$leaves, &$visits, &$result, $composition, $lock): void {
                if (++$visits > 2000 || count($path) >= 32 || strlen($amount) > 256) {
                    throw new InvalidArgumentException('ترکیب پکیج از ظرفیت مجاز محاسبه بیشتر است.');
                }
                $id = (int) $product->id;
                if (isset($path[$id])) {
                    throw new InvalidArgumentException('وابستگی حلقوی در ترکیب پکیج وجود دارد.');
                }
                if (blank($product->sales_unit)) {
                    throw new InvalidArgumentException('واحد فروش «'.$product->title.'» مشخص نیست.');
                }
                PackageDecimal::positive($product->getAttributes()['quantity_step'] ?? null);
                if (! $root && ($product->status !== 'published' || ($product->published_at && $product->published_at->isFuture())
                    || ! $product->has_stock || $product->stock_status !== 'in_stock')) {
                    throw new InvalidArgumentException('جزء «'.$product->title.'» منتشرشده و قابل خرید نیست.');
                }
                if (! $product->isPackage()) {
                    $leaves[$id] = ['product' => $product, 'quantity' => PackageDecimal::add($leaves[$id]['quantity'] ?? '0', $amount)];

                    return;
                }
                $path[$id] = true;
                $rows = $root && $composition !== null ? $composition : $product->packageItems()->when($lock, fn ($query) => $query->lockForUpdate())->get()->map->getAttributes()->all();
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
                    $component = Product::query()->with('category')->when($lock, fn ($query) => $query->lockForUpdate())->find($row['component_product_id'] ?? 0);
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
}
