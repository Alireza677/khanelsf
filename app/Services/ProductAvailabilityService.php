<?php

namespace App\Services;

use App\Models\Product;

final class ProductAvailabilityService
{
    public const IN_STOCK = 'in_stock';

    public const OUT_OF_STOCK = 'out_of_stock';

    public function isPurchasable(Product $product): bool
    {
        return $product->isPurchasable();
    }

    public function stockStatus(Product $product): string
    {
        return $product->has_stock && $product->stock_status === self::IN_STOCK
            ? self::IN_STOCK
            : self::OUT_OF_STOCK;
    }

    /** Shared publication/stock prerequisites; price and composition stay with their services. */
    public function publicationAndStockIssues(Product $product): array
    {
        $issues = [];
        if ($product->status !== 'published') {
            $issues['unpublished'] = match ($product->status) {
                'draft' => 'محصول پیش‌نویس است.',
                'archived' => 'محصول بایگانی شده است.',
                default => 'محصول منتشر نشده است.',
            };
        } elseif ($product->published_at?->isFuture()) {
            $issues['scheduled'] = 'زمان انتشار محصول هنوز نرسیده است.';
        }
        if (! $product->has_stock) {
            $issues['disabled'] = 'قابلیت خرید محصول غیرفعال است.';
        }
        if ($product->stock_status !== self::IN_STOCK) {
            $issues['out_of_stock'] = 'محصول ناموجود است.';
        }

        return $issues;
    }

    public function availability(Product $product): array
    {
        return [
            'purchasable' => $this->isPurchasable($product),
            'stockStatus' => $this->stockStatus($product),
            'hasStock' => (bool) $product->has_stock,
            'legacyStockStatus' => (string) $product->stock_status,
        ];
    }
}
