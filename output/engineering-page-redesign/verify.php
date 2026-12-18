<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Template,Form};
use App\CMS\Capabilities\{EditorSchemaHost,EditorBlockSchemaReader};
use Filament\Forms\Form as EditorForm;
if(!app()->environment('local')) throw new RuntimeException('Local environment required.');
$receipt=json_decode(file_get_contents(__DIR__.'/draft-receipt.json'),true);
$source=json_decode(file_get_contents(__DIR__.'/source-template.json'),true)['data']['template']['blocks'];
$draft=Template::findOrFail($receipt['draft_id']);$blocks=$draft->blocks;$results=[];
foreach($blocks as $block){
 $host=new EditorSchemaHost;
 $components=app(EditorBlockSchemaReader::class)->components($block['type'],'template','service_index');
 $form=EditorForm::make($host)->statePath('data')->schema($components);
 $form->fill($block['data']);
 try{$form->getState();$results['validation'][$block['type'].':'.$block['data']['block_id']]='passed';}
 catch(Illuminate\Validation\ValidationException $e){$results['validation'][$block['type'].':'.$block['data']['block_id']]=$e->errors();}
}
$results['challenge_content_exact']=$source[1]['data']['content']===$blocks[1]['data']['content'];
$results['pricing_content_exact']=$source[2]['data']['content']===$blocks[3]['data']['content'];
$results['calculator_content_exact']=$source[3]['data']['content']===$blocks[4]['data']['content'];
$results['extra_services_block_exact']=$source[6]===$blocks[7];
foreach([[7,2],[4,5]] as [$old,$new])foreach($source[$old]['data']['content']['items'] as $i=>$item){
 $mapped=$blocks[$new]['data']['content']['items'][$i];
 $results['item_preservation'][$old][$i]=$item['title']===$mapped['title']&&$item['description']===$mapped['description']&&$item['action']===$mapped['button']['action']&&$item['button_label']===$mapped['button']['label'];
}
$heroBefore=$source[0]['data']['content'];$heroAfter=$blocks[0]['data']['content'];
unset($heroBefore['media'],$heroAfter['media']);
$heroAfter['secondary_cta']['action']['reference_id']=$heroBefore['secondary_cta']['action']['reference_id'];
$results['hero_text_actions_preserved']=$heroBefore===$heroAfter;
$results['comparison_markers']=array_map(fn($c)=>array_column($c['features'],'marker'),$blocks[6]['data']['content']['cards']);
$dom=new DOMDocument();libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.$source[5]['data']['content']['description'],LIBXML_NONET);
$xp=new DOMXPath($dom);$expected=[];foreach($xp->query('//ol/li') as $li)$expected[]=trim($li->textContent);
$actual=[];foreach($blocks[6]['data']['content']['cards'] as $card)foreach($card['features'] as $feature)$actual[]=trim($feature['text']);
$results['comparison_six_items_preserved']=$expected===$actual;
$results['comparison_original_title_preserved']=$source[5]['data']['content']['title']===$blocks[6]['data']['content']['title'];
$intro=$xp->query('//ul')->item(0);
$copy=new DOMDocument();$copy->loadHTML('<?xml encoding="UTF-8">'.$blocks[6]['data']['content']['description'],LIBXML_NONET);
$results['comparison_intro_preserved']=trim($intro->textContent)===trim((new DOMXPath($copy))->query('//ul')->item(0)->textContent);
$results['status']=$draft->status;$results['default']=$draft->is_default;
$results['active_services_template']=app(App\Services\TemplateService::class)->findTemplateFor('service_index')->id;
$localBefore=json_decode(file_get_contents(__DIR__.'/local-template-before.json'),true);
$results['local_source_unchanged']=Template::find(6)->toArray()===$localBefore;
$results['theme_unchanged']=app(App\Services\SettingsService::class)->themeVariables()===json_decode(file_get_contents(__DIR__.'/local-inventory.json'),true)['theme'];
$inventory=json_decode(file_get_contents(__DIR__.'/local-inventory.json'),true);
foreach([1,10] as $id){$before=collect($inventory['templates'])->firstWhere('id',$id);$results['global_template_unchanged'][$id]=Template::find($id)->toArray()===$before;}
// Name the newly imported local public-field copy exactly as the public form page does.
if($receipt['consultation_public_fields_copied']){
 $dom=new DOMDocument();libxml_use_internal_errors(true);$dom->loadHTML('<?xml encoding="UTF-8">'.file_get_contents(__DIR__.'/consultation.html'),LIBXML_NONET);
 $title=(new DOMXPath($dom))->query('//main//h1')->item(0)->textContent;
 $form=Form::findOrFail($receipt['consultation_form_local_id']);$form->update(['name'=>trim($title)]);
}
file_put_contents(__DIR__.'/content-verification.json',json_encode($results,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
echo json_encode($results,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n";
