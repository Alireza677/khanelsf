<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use LogicException;

/** Explicit, local-only test pricing. Never called by DatabaseSeeder. */
class LocalPackagePurchaseTestSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || config('database.default') !== 'mysql'
            || ! in_array(config('database.connections.mysql.host'), ['127.0.0.1', 'localhost'], true)
            || DB::connection()->getDatabaseName() !== 'noor') {
            throw new LogicException('Only the local noor database is allowed.');
        }
        DB::transaction(function (): void {
            $products = Product::whereIn('id', [15, 16, 17])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($products->count() !== 3 || $products[15]->slug !== 'interior-wall-single-layer-materials'
                || ! $products[15]->isPackage() || $products[16]->sku !== 'LSF-AN-R0401' || $products[17]->sku !== 'LSF-AN-R0404') {
                throw new LogicException('Expected local sample products were not found.');
            }
            $rows = $products[15]->packageItems()->get()->keyBy('component_product_id');
            if ($rows->count() !== 2 || ($rows[16]->consumption ?? null) !== '1.050000'
                || ($rows[17]->consumption ?? null) !== '12.600000') {
                throw new LogicException('The expected composition must already exist and will not be overwritten.');
            }
            foreach ([16 => ['مترمربع', '2.88', '200000'], 17 => ['عدد', '1', '1000']] as $id => [$unit, $step, $price]) {
                $products[$id]->update(['sales_unit' => $unit, 'quantity_step' => $step, 'price' => $price, 'sale_price' => null, 'price_validity_mode' => 'unlimited']);
                // Price changes deliberately invalidate verification; confirm this local test price afterward.
                $products[$id]->forceFill(['price_verified_at' => now()])->save();
            }
            foreach ($products as $product) {
                $product->update(['status' => 'published', 'published_at' => now(), 'has_stock' => true, 'stock_status' => 'in_stock',
                    'robots_index' => false, 'robots_follow' => false,
                    'excerpt' => 'داده آزمایشی Local — قیمت‌ها صرفاً برای آزمایش خرید هستند و قیمت فروش واقعی نیستند.']);
            }
            $products[15]->update(['content' => '<p>این پکیج فقط برای آزمایش خرید در محیط Local آماده شده است. قیمت پنل: ۲۰۰٬۰۰۰ تومان برای هر مترمربع، با گام خرید ۲٫۸۸ مترمربع؛ قیمت پیچ: ۱٬۰۰۰ تومان برای هر عدد. ضرایب مصرف: ۱٫۰۵ و ۱۲٫۶.</p>']);
        });
    }
}
