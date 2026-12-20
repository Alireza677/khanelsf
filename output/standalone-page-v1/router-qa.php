<?php

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__.'/../../public'.$path)) return false;
$app = require __DIR__.'/bootstrap-qa.php';
if ($path === '/qa-original-pure') {
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo view('partials.site-font-styles')->render();
    echo '<style>body{margin:0;font-family:var(--site-font-family);}</style></head><body>';
    echo file_get_contents('C:/Users/Marco/Downloads/Alireza Ameri Portfolio - King CMS Block.html');
    echo '</body></html>';
    return;
}
if ($path === '/qa-preview') {
    $page = App\Models\Page::where('slug', 'qa-standalone')->firstOrFail();
    $response = response()->view('page', [
        'page' => $page, 'isPreview' => true, 'seo' => app(App\Services\SeoService::class)->forPage($page),
    ]);
    $response->send();
    return;
}
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$request = Illuminate\Http\Request::capture();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
