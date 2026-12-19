<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductPackageItem;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class PackageCompositionService
{
    /** Graph writers take the same ordered set of product locks before validation. */
    public function lockGraph(): void
    {
        Product::query()->orderBy('id')->lockForUpdate()->get(['id']);
    }

    public function assertEdge(ProductPackageItem $item): void
    {
        Validator::make($item->getAttributes(), [
            'package_product_id' => ['required', 'integer', 'exists:products,id'],
            'component_product_id' => ['required', 'integer', 'exists:products,id'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ])->validate();
        try {
            $item->consumption = PackageDecimal::positive($item->getAttributes()['consumption'] ?? null);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['package_items' => $exception->getMessage()]);
        }
        if (! Product::find($item->package_product_id)?->isPackage()) {
            throw ValidationException::withMessages(['package_items' => 'محصول والد باید از نوع پکیج باشد.']);
        }
        $edges = ProductPackageItem::query()->when($item->exists, fn ($q) => $q->whereKeyNot($item->id))
            ->get(['package_product_id', 'component_product_id'])->groupBy('package_product_id');
        $stack = [(int) $item->component_product_id];
        $seen = [];
        while ($stack !== []) {
            $id = array_pop($stack);
            if ($id === (int) $item->package_product_id) {
                throw ValidationException::withMessages(['package_items' => 'وابستگی حلقوی بین پکیج‌ها مجاز نیست.']);
            }
            if (isset($seen[$id])) {
                continue;
            }
            $seen[$id] = true;
            foreach ($edges->get($id, []) as $edge) {
                $stack[] = (int) $edge->component_product_id;
            }
        }
    }

    public function sync(Product $product, array $rows): void
    {
        $product->getConnection()->transaction(function () use ($product, $rows): void {
            $this->lockGraph();
            Validator::make(['package_items' => $rows], [
                'package_items' => ['array', 'max:100'],
                'package_items.*.component_product_id' => ['required', 'integer', 'distinct', 'exists:products,id'],
                'package_items.*.consumption' => ['required'],
            ])->validate();
            if (! $product->isPackage()) {
                return;
            }
            $product->packageItems()->delete();
            foreach (array_values($rows) as $position => $row) {
                $product->packageItems()->create([
                    'component_product_id' => $row['component_product_id'],
                    'consumption' => $row['consumption'], 'sort_order' => $position,
                ]);
            }
            $product->unsetRelation('packageItems');
        }, 3);
    }
}
