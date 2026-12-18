<?php
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$connection = config('database.default');
echo json_encode(['environment' => app()->environment(), 'url' => config('app.url'), 'connection' => $connection, 'host' => config("database.connections.$connection.host"), 'database' => config("database.connections.$connection.database")], JSON_UNESCAPED_SLASHES)."\n";
foreach (['pages' => App\Models\Page::class, 'templates' => App\Models\Template::class] as $kind => $model) {
    echo json_encode([$kind => $model::all()->map(fn ($r) => ['id'=>$r->id, 'title'=>$r->title, 'slug'=>$r->slug, 'type'=>$r->type, 'status'=>$r->status, 'updated_at'=>$r->updated_at, 'blocks'=>count($r->blocks??[])])], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
}
$dump = ['templates' => App\Models\Template::all()->toArray(), 'media' => App\Models\Media::where('collection_name','media_library')->get()->toArray(), 'forms' => App\Models\Form::all()->toArray(), 'services' => App\Models\Service::all()->toArray(), 'theme' => app(App\Services\SettingsService::class)->themeVariables(), 'admins' => App\Models\User::all()->filter(fn($u)=>$u->isAdmin() && $u->isActive())->map->only(['id','name'])->values()->all()];
file_put_contents(__DIR__.'/local-inventory.json', json_encode($dump, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
echo "Local inventory saved.\n";
