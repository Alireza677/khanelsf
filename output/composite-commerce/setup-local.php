<?php

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductPackageItem;
use App\Models\Template;
use App\Models\User;
use App\Services\PackagePricingService;
use App\Services\TemplateService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Local-only draft and real-catalog preview capture. No catalog or published-template writes.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('local') || config('database.connections.'.config('database.default').'.host') !== '127.0.0.1') {
    throw new RuntimeException('Only the loopback local database is allowed.');
}
$snapshot = fn () => hash('sha256', json_encode([
    Product::orderBy('id')->get()->toArray(),
    ProductCategory::orderBy('id')->get()->toArray(),
    ProductPackageItem::orderBy('id')->get()->toArray(),
    Template::where('status', 'published')->orderBy('id')->get()->toArray(),
]));
$before = $snapshot();
$activeBefore = app(TemplateService::class)->findTemplateFor('shop_index')?->id;
$draft = Template::firstOrCreate(['slug' => 'composite-commerce-v1'], [
    'title' => 'Composite Commerce V1', 'type' => 'shop_index', 'status' => 'draft',
    'is_default' => false, 'priority' => 0, 'conditions' => ['type' => 'all'],
    'blocks' => [['type' => 'template_shop_complete', 'data' => ['shop_layout' => 'composite_commerce']]],
]);
if ($draft->status !== 'draft' || $draft->is_default) {
    throw new RuntimeException('Existing template is no longer an inactive draft.');
}
$categoryDraft = Template::firstOrCreate(['slug' => 'composite-commerce-category-v1'], [
    'title' => 'Composite Commerce V1 — Categories', 'type' => 'product_category', 'status' => 'draft',
    'is_default' => false, 'priority' => 0, 'conditions' => ['type' => 'all'],
    'blocks' => [['type' => 'template_shop_complete', 'data' => ['shop_layout' => 'composite_commerce']]],
]);
$admin = User::where('is_admin', true)->where('status', 'active')->firstOrFail();
Auth::setUser($admin);
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$base = rtrim(config('app.url'), '/');
$preview = route('admin.preview.templates.show', $draft);
$captures = ['legacy' => $base.'/shop'];
foreach (['all' => '', 'simple' => 'simple', 'package' => 'package'] as $label => $mode) {
    $captures[$label] = $preview.($mode ? '?product_type='.$mode : '');
}
$package = Product::published()->where('product_type', 'package')->whereNotNull('sales_unit')->first();
if ($package) {
    $captures['package-estimate'] = $preview.'?'.http_build_query(['product_type' => 'package', 'area' => '50', 'area_unit' => $package->sales_unit]);
}
$results = [];
foreach ($captures as $label => $url) {
    $request = Request::create($url);
    $response = $kernel->handle($request);
    $results[$label] = ['url' => $url, 'status' => $response->getStatusCode()];
    if ($response->getStatusCode() !== 200) {
        throw new RuntimeException($label.' response '.$response->getStatusCode());
    }
    file_put_contents(__DIR__.'/'.$label.'.html', $response->getContent());
    $kernel->terminate($request, $response);
}
$result = [
    'draft_id' => $draft->id, 'edit_url' => $base.'/admin/templates/'.$draft->id.'/edit', 'preview_url' => $preview,
    'category_draft_id' => $categoryDraft->id, 'category_edit_url' => $base.'/admin/templates/'.$categoryDraft->id.'/edit',
    'active_before' => $activeBefore, 'active_after' => app(TemplateService::class)->findTemplateFor('shop_index')?->id,
    'catalog_and_published_templates_unchanged' => $before === $snapshot(),
    'published_simple' => Product::published()->where('product_type', 'simple')->count(),
    'published_packages' => Product::published()->where('product_type', 'package')->count(),
    'draft_packages' => Product::where('status', 'draft')->where('product_type', 'package')->count(),
    'missing_simple_units' => Product::published()->where('product_type', 'simple')->where(fn ($q) => $q->whereNull('sales_unit')->orWhere('sales_unit', ''))->count(),
    'package_quote_priceable' => $package ? app(PackagePricingService::class)->quote($package, '50')['priceable'] : null,
    'captures' => $results,
];
file_put_contents(__DIR__.'/local-state.json', json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL;
