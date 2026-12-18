<?php
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$connection = config('database.default');
if (config("database.connections.$connection.host") !== '127.0.0.1' || config("database.connections.$connection.database") !== 'noor') {
    throw new RuntimeException('Expected local development database.');
}
$template = App\Models\Template::findOrFail(11);
if ($template->status !== 'draft' || $template->type !== 'service_index') {
    throw new RuntimeException('Expected local service archive draft.');
}
$persistence = app(App\CMS\Application\Pages\PagePersistence::class);
$references = [];
$walk = function ($value, $path = '') use (&$walk, &$references) {
    if (!is_array($value)) return;
    foreach ($value as $key => $child) {
        $next = $path === '' ? (string)$key : "$path.$key";
        if (in_array($key, ['media_id', 'source_id', 'reference_id', 'form_id'], true) && $child !== null) {
            $references[] = ['path' => $next, 'value' => $child, 'context' => $value];
        }
        if (is_array($child)) $walk($child, $next);
    }
};
$walk($template->blocks);
$mediaIds = collect($references)->filter(fn($r) => str_ends_with($r['path'], '.media_id') || str_ends_with($r['path'], '.source_id'))->pluck('value')->filter()->unique();
$media = App\Models\Media::whereIn('id', $mediaIds)->get()->map(fn($m) => ['id'=>$m->id,'asset_key'=>$m->asset_key,'title'=>$m->displayTitle(),'mime_type'=>$m->mime_type,'url'=>$m->getUrl(),'alt'=>$m->altText()])->all();
$out = ['exported_at'=>now()->toIso8601String(),'source'=>'local database noor, persisted Template 11','template_id'=>$template->id,'updated_at'=>$template->updated_at?->toIso8601String(),'fingerprint'=>$persistence->templateFingerprint($template),'template'=>$persistence->templateDocument($template),'references'=>$references,'media'=>$media,'forms'=>App\Models\Form::whereIn('id', collect($references)->filter(fn($r)=>($r['context']['type']??null)==='form')->pluck('value'))->get(['id','name','slug','status'])->toArray(),'pages'=>App\Models\Page::whereIn('id',collect($references)->filter(fn($r)=>($r['context']['type']??null)==='page')->pluck('value'))->get(['id','title','slug','status'])->toArray()];
file_put_contents(__DIR__.'/local-template-11.json', json_encode($out, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
echo json_encode(['template_id'=>$out['template_id'],'fingerprint'=>$out['fingerprint'],'updated_at'=>$out['updated_at'],'blocks'=>array_map(fn($b)=>['type'=>$b['type'],'id'=>$b['data']['block_id']??null],$template->blocks),'media'=>$media,'forms'=>$out['forms'],'pages'=>$out['pages']],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL;
