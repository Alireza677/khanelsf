<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Services\PackageCompositionService;
use Illuminate\Database\Seeder;
use LogicException;

/** Explicit development fixture. Never invoked by DatabaseSeeder or deployment. */
class LsfInteriorWallPackageSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new LogicException('این نمونه فقط در محیط توسعه یا آزمون قابل ایجاد است.');
        }
        $package = Product::firstOrCreate(['slug' => 'interior-wall-single-layer-materials'], [
            'title' => 'مصالح پوشش تک‌لایه دیوار داخلی', 'product_type' => 'package',
            'sales_unit' => 'مترمربع سطح پوشش', 'quantity_step' => '0.01', 'status' => 'draft',
            'has_stock' => false, 'stock_status' => 'out_of_stock', 'robots_index' => false,
            'excerpt' => 'مصالح موردنیاز برای یک لایه پوشش دیوار داخلی؛ در انتظار تطبیق محصولات واقعی و تأیید واحد قیمت.',
            'content' => '<p>مرجع ترکیب: LSF-package-pricing-v3.xlsx، پکیج R387.</p><ul><li>R401: پنل گچی معمولی RG12.5؛ مصرف ۱٫۰۵ مترمربع.</li><li>R404: پیچ پنل TN3.5×25؛ مصرف ۱۲٫۶ عدد.</li></ul><p>تا تأیید محصول متناظر و واحد قیمت، ترکیب و قیمت نهایی تکمیل نشده‌اند.</p>',
        ]);
        // Only stable, exact SKU matches with confirmed pricing units are eligible.
        // No fuzzy title match, price import, unit inference or publication is performed.
        if (! $package->wasRecentlyCreated) {
            $this->command?->info('نمونه قبلاً وجود دارد؛ اطلاعات و ترکیب آن تغییر نکرد.');

            return;
        }
        $rows = [];
        foreach ([['R401', 'LSF-AN-R0401', ['مترمربع', 'متر مربع', 'square_meter'], '1.05'],
            ['R404', 'LSF-AN-R0404', ['عدد', 'count'], '12.6']] as [$code, $sku, $units, $factor]) {
            $matches = Product::where('product_type', 'simple')->whereIn('sku', [$code, $sku])->get();
            if ($matches->count() !== 1 || ! in_array($matches->first()?->sales_unit, $units, true)) {
                $this->command?->warn($code.': تطبیق یکتا و واحد قیمت تأییدشده موجود نیست؛ نیازمند بررسی مدیر.');

                continue;
            }
            $rows[] = ['component_product_id' => $matches->first()->id, 'consumption' => $factor];
        }
        // Never save a deceptively complete-looking, partially mapped recipe.
        if (count($rows) === 2) {
            app(PackageCompositionService::class)->sync($package, $rows);
        }
        $this->command?->info('پکیج نمونه به‌صورت پیش‌نویس ثبت شد؛ هیچ قیمت محصولی تغییر نکرد.');
    }
}
