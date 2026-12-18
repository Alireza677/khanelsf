<?php
// One-off content authoring in the existing local CMS, never a migration or production seeder.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Template, Media, User, Form};
use App\CMS\Blocks\BlockEditorSaveManager;
use App\CMS\Application\Pages\PagePersistence;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
if (! app()->environment('local') || config('database.connections.mysql.host') !== '127.0.0.1') throw new RuntimeException('Local environment required.');
$json = fn($file) => json_decode(file_get_contents(__DIR__.'/'.$file), true, flags: JSON_THROW_ON_ERROR);
$save = fn($file,$value) => file_put_contents(__DIR__.'/'.$file, json_encode($value,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
$source = $json('source-template.json')['data'];
$original = $source['template'];
$admin = User::findOrFail(1);
if (! $admin->isAdmin() || ! $admin->isActive()) throw new RuntimeException('Existing active local administrator required.');
auth()->login($admin);
if (file_exists(__DIR__.'/draft-receipt.json')) throw new RuntimeException('Draft already prepared; inspect the receipt rather than creating another.');
$local = Template::findOrFail(6);
$before = $local->toArray();
$globalBefore = DB::table('settings')->get()->toArray();
$save('local-template-before.json', $before);
$mediaSource = collect($json('source-media.json')['data']['items'])->keyBy('id');
$mediaMap = [];
foreach ([42,45,65] as $remoteId) {
    $item = $mediaSource[$remoteId];
    $extension = $remoteId===65 ? 'webp' : 'jpg';
    $path = __DIR__.'/media/'.$remoteId.'.'.$extension;
    $media = Media::where('asset_key',$item['asset_key'])->first();
    if (! $media) {
        $media = Media::create(['model_type'=>User::class,'model_id'=>$admin->id,'collection_name'=>'media_library',
            'name'=>$item['title'],'file_name'=>basename(parse_url($item['url'], PHP_URL_PATH)), 'asset_key'=>$item['asset_key'],
            'mime_type'=>$item['mime_type'],'disk'=>'public','size'=>filesize($path), 'manipulations'=>[],
            'custom_properties'=>['alt_text'=>$item['alt']], 'generated_conversions'=>[], 'responsive_images'=>[]]);
        Storage::disk('public')->put($media->getPathRelativeToRoot(), file_get_contents($path));
    }
    if (! $media->isReusableImage()) throw new RuntimeException('Image unavailable: '.$remoteId);
    $mediaMap[$remoteId] = ['local_id'=>$media->id,'local_url'=>$media->getUrl(),'remote_url'=>$item['url'],'asset_key'=>$item['asset_key']];
}
// Copy only the observed public fields of the existing consultation form to this old local database.
// Do not invent private settings, notifications, validation or calculator configuration.
$consultation = Form::where('slug','frm-drkhoast-mshaorh')->first();
$copiedForm = false;
if (! $consultation) {
    $dom = new DOMDocument();libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">'.file_get_contents(__DIR__.'/consultation.html'), LIBXML_NONET);
    $xp = new DOMXPath($dom);$fields=[];
    foreach ($xp->query('//form[@data-form-page]//*[@data-page-field]') as $node) {
        $input = $xp->query('.//input | .//textarea | .//select',$node)->item(0);
        $label = $xp->query('.//label',$node)->item(0);
        if (! $input || ! $label) continue;
        preg_match('/field-([0-9a-z]{26})$/i',$input->getAttribute('id'),$match);
        $fields[] = ['field_id'=>strtoupper($match[1]),'key'=>$input->getAttribute('name'),'label'=>trim($label->textContent),
            'type'=>$input->tagName==='textarea'?'textarea':$input->getAttribute('type'),'required'=>$input->hasAttribute('required'),'layout'=>['span'=>12]];
    }
    if (array_column($fields,'key')!==['name','phone','message']) throw new RuntimeException('Unexpected public form content.');
    $consultation = Form::create(['name'=>$source['template']['blocks'][0]['data']['content']['secondary_cta']['label'],
        'slug'=>'frm-drkhoast-mshaorh','status'=>'published','display_mode'=>'modal','schema_version'=>2,'type'=>'standard','lead_generation_enabled'=>false,
        'schema'=>['fields'=>$fields],'settings'=>[]]);
    $copiedForm=true;
}
$blocks = $original['blocks'];
$layout = fn($surface,$pattern) => ['spacing'=>'spacious','surface'=>$surface,'pattern'=>$pattern,'width'=>'standard'];
$hero=$blocks[0];$hero['data']['settings']['design_preset']='editorial_split_hero';
$hero['data']['settings']['section_layout']=$layout('white','fading_blueprint');
$hero['data']['content']['media']['source_id']=$mediaMap[65]['local_id'];
$hero['data']['content']['media']['url']=$mediaMap[65]['local_url'];
$hero['data']['content']['media']['alt']='اجرای اسکلت سبک فولادی LSF در پروژه شهید مهدوی';
$hero['data']['content']['secondary_cta']['action']['reference_id']=$consultation->id;
$challenge=$blocks[1];$challenge['data']['settings']['design_preset']='editorial_grid';
$challenge['data']['settings']['section_layout']=$layout('white','none');
$flow=$blocks[7]['data'];$items=[];
foreach ($flow['content']['items'] as $i=>$item) {
    $items[]=['id'=>(string)Str::ulid(),'title'=>$item['title'],'description'=>$item['description'],'icon'=>$item['icon'],
        'media_id'=>[null,$mediaMap[42]['local_id'],null,$mediaMap[45]['local_id']][$i],
        'panel_title'=>null,'panel_description'=>null,'button'=>['label'=>$item['button_label'],'action'=>$item['action']]];
}
$workflow=['type'=>'interactive_steps','data'=>['schema_version'=>1,'template'=>'default','block_id'=>$flow['block_id'],
    'content'=>['eyebrow'=>$flow['settings']['eyebrow'],'title'=>$flow['content']['section_title'],'description'=>$flow['content']['section_description'],'items'=>$items],
    'settings'=>['heading_tag'=>$flow['settings']['heading_tag'],'section_layout'=>$layout('dark','fading_blueprint')]]];
$pricing=$blocks[2];$pricing['data']['settings']['design_preset']='connected_grid';$pricing['data']['settings']['connected_grid_columns']=3;
$pricing['data']['settings']['section_layout']=$layout('muted','blueprint');
$cta=$blocks[3];$cta['data']['settings']['background']='muted';
$aud=$blocks[4]['data'];$items=[];
foreach ($aud['content']['items'] as $item) $items[]=['id'=>(string)Str::ulid(),'title'=>$item['title'],'description'=>$item['description'],'icon'=>$item['icon'],
    'media_id'=>null,'button'=>['label'=>$item['button_label'],'action'=>$item['action']]];
$audience=['type'=>'content_tabs','data'=>['schema_version'=>1,'template'=>'default','block_id'=>$aud['block_id'],
    'content'=>['title'=>$aud['content']['section_title'],'description'=>$aud['content']['section_description'],'items'=>$items],
    'settings'=>['design_preset'=>'interactive_split_tabs','heading_tag'=>'h2','section_layout'=>$layout('white','none')]]];
$suit=$blocks[5]['data'];
$dom=new DOMDocument();libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.$suit['content']['description'],LIBXML_NONET);
$xp=new DOMXPath($dom);$lists=$xp->query('//ol');$cards=[];
foreach ($lists as $i=>$list) {
    $features=[];foreach ($xp->query('./li',$list) as $li) $features[]=['text'=>$li->textContent,'marker'=>$i===0?'positive':'negative'];
    $p=$list->previousSibling;while ($p && $p->nodeName!=='p') $p=$p->previousSibling;
    $cards[]=['title'=>trim($p->textContent),'features'=>$features,'price_display_mode'=>'hidden'];
}
if (count($cards)!==2 || array_map(fn($c)=>count($c['features']),$cards)!==[3,3]) throw new RuntimeException('Suitability parsing failed.');
$intro=$xp->query('//ul')->item(0);
$comparison=['type'=>'pricing_cards','data'=>['schema_version'=>2,'template'=>'default','block_id'=>$suit['block_id'],
    'content'=>['title'=>$suit['content']['title'],'description'=>$dom->saveHTML($intro),'cards'=>$cards],
    'settings'=>['design_preset'=>'comparison_layout','heading_tag'=>'h2','section_layout'=>$layout('muted','none')]]];
$candidate=[$hero,$challenge,$workflow,$pricing,$cta,$audience,$comparison,$blocks[6]];
$prepared=app(BlockEditorSaveManager::class)->prepare($candidate,true);
$save('candidate-blocks.json',$prepared);
$draftData=[...$original,'title'=>$original['title'].' — Concept 02 Draft','slug'=>'services-engineering-concept02-draft',
    'status'=>'draft','is_default'=>false,'priority'=>0,'blocks'=>$prepared];
// The same persistence/revision boundary used by the Template Editor.
$draft=DB::transaction(function()use($draftData,$admin){
    $draft=Template::create($draftData);
    $snapshot=app(PagePersistence::class)->templateDocument($draft);
    app(App\Services\Revisions\RevisionService::class)->recordTemplateSave($draft,$snapshot,$snapshot,$admin->id);
    return $draft;
});
if (Template::find(6)->toArray()!==$before || DB::table('settings')->get()->toArray()!=$globalBefore) throw new RuntimeException('Unexpected source/settings change.');
$save('draft-receipt.json',['draft_id'=>$draft->id,'status'=>$draft->status,'is_default'=>$draft->is_default,'source_remote_template_id'=>6,
    'source_remote_fingerprint'=>$source['fingerprint'],'local_source_unchanged'=>true,'global_settings_unchanged'=>true,
    'preview_url'=>route('admin.preview.templates.show',$draft),'edit_url'=>url('/admin/templates/'.$draft->id.'/edit'),
    'media_map'=>$mediaMap,'consultation_form_local_id'=>$consultation->id,'consultation_public_fields_copied'=>$copiedForm,
    'blocks'=>array_map(fn($b)=>['type'=>$b['type'],'id'=>$b['data']['block_id']],$draft->blocks)]);
echo 'Prepared local draft '.$draft->id."\n";
