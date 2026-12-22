<?php

/** Render the actual King page/layout with synthetic models. Zero database access. */
use App\CMS\Editorial\EditorialLayouts;
use App\CMS\Editorial\EditorialPreviewFixture;
use App\Models\Page;
use App\Services\SettingsService;
use App\Support\SeoData;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../../vendor/autoload.php';
putenv('APP_ENV=testing');
putenv('DB_CONNECTION=sqlite');
putenv('DB_DATABASE=:memory:');
$app=require __DIR__.'/../../../bootstrap/app.php';
$app->beforeBootstrapping(Illuminate\Foundation\Bootstrap\BootProviders::class, function ($app): void {
    config(['database.default'=>'sqlite','database.connections.sqlite.database'=>':memory:','session.driver'=>'array','cache.default'=>'array']);
    DB::connection()->setPdo(fn () => throw new RuntimeException('Fixture must not access any database.'));
    DB::connection()->setReadPdo(fn () => throw new RuntimeException('Fixture must not access any database.'));
});
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
DB::connection()->setPdo(fn () => throw new RuntimeException('Fixture must not access any database.'));
DB::connection()->setReadPdo(fn () => throw new RuntimeException('Fixture must not access any database.'));
$origin=$argv[2] ?? 'http://127.0.0.1:8786';
config(['app.url'=>$origin,'app.locale'=>'fa']);
Illuminate\Support\Facades\URL::forceRootUrl($origin);
$app->instance(SettingsService::class,new class extends SettingsService {
    public function get(string $key,mixed $fallback=null): mixed {
        return ['site_name'=>'شیفتن','site_title'=>'شیفتن','site_description'=>'رسانه تخصصی صنعت، ساختمان و انرژی','shop_enabled'=>'0'][$key] ?? $fallback;
    }
    public function many(array $keys): \Illuminate\Support\Collection { return collect($keys)->mapWithKeys(fn ($key)=>[$key=>$this->get($key)]); }
    public function set(string $key,mixed $value,?string $group=null,string $type='text'): \App\Models\Setting { throw new RuntimeException('Fixture cannot persist settings.'); }
});
$count=isset($argv[1])?(int)$argv[1]:24;
$page=new Page(['title'=>'شیفتن | رسانه تخصصی','slug'=>'fixture','template'=>EditorialLayouts::PAGE]);
$page->id=1;
$fixture=new EditorialPreviewFixture;
if (($argv[1] ?? '') === 'api') {
    $request=\Illuminate\Http\Request::create('/','GET',json_decode($argv[3] ?? '{}',true,flags:JSON_THROW_ON_ERROR));
    $request->setUserResolver(fn () => new \App\Models\User(['is_admin'=>true]));
    echo (new \App\Http\Controllers\EditorialArticlesController)->fixture($request,$page,$fixture)->getContent();
    exit;
}
$html=view('page',[
    'page'=>$page,'editorialBlocks'=>$fixture->blocks($page,$count),'editorialFixture'=>true,
    'seo'=>new SeoData(title:'پیش‌نمایش آزمایشی شیفتن',description:'نمونه صرفاً برای بررسی طراحی',canonicalUrl:null,robots:'noindex, nofollow',ogTitle:'شیفتن'),
])->render();
$directory=__DIR__.'/../../../output/editorial-industrial';
if(!is_dir($directory))mkdir($directory,0755,true);
file_put_contents($directory.'/fixture-'.$count.'.html',$html);
file_put_contents($directory.'/cards.json',json_encode($fixture->cards(),JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
echo 'Rendered '.$count.' synthetic articles; database access disabled.'.PHP_EOL;
