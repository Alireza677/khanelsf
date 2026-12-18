<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\CMS\Application\Pages\PagePersistence;
use App\Models\Template;
if(!app()->environment('local')) throw new RuntimeException('Local environment required.');
$path=__DIR__.'/draft-receipt.json';$receipt=json_decode(file_get_contents($path),true);
if(isset($receipt['source_recovery_revision_id'])){echo "Recovery already recorded.\n";exit;}
$draft=Template::findOrFail($receipt['draft_id']);
if($draft->status!=='draft'||$draft->is_default) throw new RuntimeException('Separate inactive draft required.');
$candidate=$draft->blocks;
$original=json_decode(file_get_contents(__DIR__.'/source-template.json'),true)['data']['template']['blocks'];
$original[0]['data']['content']['media']['source_id']=$receipt['media_map'][45]['local_id'];
$original[0]['data']['content']['media']['url']=$receipt['media_map'][45]['local_url'];
$original[0]['data']['content']['secondary_cta']['action']['reference_id']=$receipt['consultation_form_local_id'];
Illuminate\Support\Facades\DB::transaction(function()use($draft,$original,$candidate,&$receipt){
 app(PagePersistence::class)->updateTemplate($draft,['blocks'=>$original],1);
 $source=$draft->revisions()->latest('revision_number')->first();
 $receipt['source_recovery_revision_id']=$source->id;$receipt['source_recovery_revision_number']=$source->revision_number;
 app(PagePersistence::class)->updateTemplate($draft->fresh(),['blocks'=>$candidate],1);
 $new=$draft->revisions()->latest('revision_number')->first();
 $receipt['redesign_revision_id']=$new->id;$receipt['redesign_revision_number']=$new->revision_number;
});
file_put_contents($path,json_encode($receipt,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
echo 'Source recovery revision '.$receipt['source_recovery_revision_number'].'; redesign revision '.$receipt['redesign_revision_number']."\n";
