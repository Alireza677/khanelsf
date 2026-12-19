<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\ModuleService;
use App\Services\PackagePricingService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PackageQuoteController extends Controller
{
    public function __invoke(string $slug, Request $request, ModuleService $modules, PackagePricingService $pricing): Response
    {
        abort_unless($modules->shopEnabled(), 404);
        $product = Product::query()->published()->where('product_type', 'package')->where('slug', $slug)->firstOrFail();
        $quote = $pricing->quote($product, $request->query('package_quantity'));

        return response()->view('shop.partials.package-quote', compact('quote'))->header('Cache-Control', 'no-store, private');
    }
}
