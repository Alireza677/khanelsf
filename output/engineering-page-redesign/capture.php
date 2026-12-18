<?php
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use HeadlessChromium\{BrowserFactory, Clip};
use HeadlessChromium\Communication\Message;
if (! app()->environment('local')) throw new RuntimeException('Local environment required.');
$receipt=json_decode(file_get_contents(__DIR__.'/draft-receipt.json'),true);
$admin=App\Models\User::findOrFail(1);
if (!$admin->isAdmin() || !$admin->isActive()) throw new RuntimeException('Active local administrator required.');
$session=app('session')->driver();$session->start();auth()->login($admin);$session->save();
$name=config('session.cookie');$encrypter=app('encrypter');
$cookie=$encrypter->encrypt(Illuminate\Cookie\CookieValuePrefix::create($name,$encrypter->getKey()).$session->getId(),false);
$browser=(new BrowserFactory('C:/Program Files/Google/Chrome/Application/chrome.exe'))->createBrowser(['headless'=>true,'windowSize'=>[1440,1000]]);
$evidence=[];
try {
 $page=$browser->createPage();
 $page->getSession()->sendMessageSync(new Message('Network.setCookie',['name'=>$name,'value'=>rawurlencode($cookie),'url'=>'http://localhost:8000','httpOnly'=>true,'sameSite'=>'Lax']));
 $page->navigate($receipt['preview_url'])->waitForNavigation();
 $settle=function()use($page){$page->evaluate('document.fonts.ready.then(()=>new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(()=>setTimeout(r,200)))))')->getReturnValue();};
 $settle();
 $state=$page->evaluate('({url:location.href,title:document.title,hero:!!document.querySelector("[data-design-preset=editorial_split_hero]"),robots:document.querySelector("meta[name=robots]")?.content})')->getReturnValue();
 if(!$state['hero']) {file_put_contents(__DIR__.'/preview-error.html',$page->getHtml());throw new RuntimeException(json_encode($state));}
 $evidence['preview']=$state;
 foreach([1440,390] as $width){
  $page->setViewport($width,1000)->await();$settle();
  // Load actual lazy images before full-page capture, then return to the start.
  $page->evaluate('document.querySelectorAll("img[loading=lazy]").forEach(i=>i.loading="eager")')->getReturnValue();
  $page->evaluate('Promise.all([...document.images].map(i=>i.decode().catch(()=>null)))')->getReturnValue();$settle();
  $evidence['sizes'][$width]=$page->evaluate('({width:innerWidth,height:document.documentElement.scrollHeight,overflow:document.documentElement.scrollWidth>innerWidth+1,images:[...document.querySelectorAll("main img")].map(i=>({src:i.src,loaded:i.complete&&i.naturalWidth>0})),headings:[...document.querySelectorAll("main h1,main h2")].map(h=>h.textContent.trim()),links:[...document.querySelectorAll("main a")].map(a=>({text:a.textContent.trim(),href:a.getAttribute("href")}))})')->getReturnValue();
  $page->evaluate('scrollTo(0,0)')->getReturnValue();$settle();
  $page->screenshot(['captureBeyondViewport'=>true,'clip'=>new Clip(0,0,$width,$evidence['sizes'][$width]['height'])])->saveToFile(__DIR__.'/full-page-'.$width.'.png');
  foreach(['[data-interactive-steps]'=> 'steps','[data-design-preset=interactive_split_tabs]'=>'audience'] as $selector=>$key){
   $selected=[];
   for($i=0;$i<4;$i++){
    $selected[]=$page->evaluate('(()=>{const s=document.querySelector('.json_encode($selector).');if(!s)return null;const t=s.querySelectorAll("[role=tab]");t['.$i.'].click();const a=s.querySelector("[aria-selected=true]");return {selected:[...t].indexOf(a),panel:!!document.getElementById(a.getAttribute("aria-controls")),visible:!document.getElementById(a.getAttribute("aria-controls")).hidden}})()')->getReturnValue();
   }
   $evidence['interaction'][$width][$key]=$selected;
   $page->evaluate('document.querySelector('.json_encode($selector).' )?.querySelector("[role=tab]")?.focus()')->getReturnValue();
   $page->keyboard()->typeRawKey('Home')->typeRawKey($width>=1024?'ArrowDown':'ArrowLeft');
   $evidence['keyboard'][$width][$key]=$page->evaluate('(()=>{const s=document.querySelector('.json_encode($selector).');return s?[...s.querySelectorAll("[role=tab]")].indexOf(s.querySelector("[aria-selected=true]")):null})()')->getReturnValue();
   $page->evaluate('document.querySelector('.json_encode($selector).' )?.querySelector("[role=tab]")?.click()')->getReturnValue();
  }
 }
 $page->setViewport(1440,1000)->await();
 $form=$page->evaluate('(()=>{const f=document.querySelector("[data-design-preset=editorial_split_hero] form[data-form-action-modal-url]");return f?{action:f.action,modal:f.dataset.formActionModalUrl,label:f.querySelector("button").textContent.trim()}:null})()')->getReturnValue();
 $evidence['consultation_form']=$form;
 if($form){
  $page->evaluate('document.querySelector("[data-design-preset=editorial_split_hero] form[data-form-action-modal-url] button").click()')->getReturnValue();
  $page->evaluate('new Promise(resolve=>{let n=0;const tick=()=>{const fields=document.querySelectorAll(".form-action-modal input[name=name],.form-action-modal textarea");if(fields.length||++n>60)resolve(true);else setTimeout(tick,200)};tick()})')->getReturnValue();
  $evidence['consultation_modal']=$page->evaluate('({open:!!document.querySelector(".form-action-modal"),fields:[...document.querySelectorAll(".form-action-modal input:not([type=hidden]),.form-action-modal textarea")].map(i=>i.name)})')->getReturnValue();
  $page->screenshot()->saveToFile(__DIR__.'/consultation-modal.png');
  $page->keyboard()->typeRawKey('Escape');
  $evidence['consultation_modal']['escape_closed']=$page->evaluate('!document.querySelector(".form-action-modal")')->getReturnValue();
 }
 $primary=$page->evaluate('document.querySelector("[data-design-preset=editorial_split_hero] a")?.href')->getReturnValue();
 $target=$browser->createPage();$target->navigate($primary)->waitForNavigation();
 $evidence['hero_primary_destination']=$target->evaluate('({url:location.href,title:document.title,text:document.querySelector("main")?.innerText.slice(0,200)})')->getReturnValue();$target->close();
 $editor=$browser->createPage();$editor->setViewport(1440,1000)->await();$editor->navigate($receipt['edit_url'])->waitForNavigation();
 $editor->evaluate('document.fonts.ready.then(()=>new Promise(r=>setTimeout(r,500)))')->getReturnValue();
 $evidence['editor']=$editor->evaluate('({url:location.href,title:document.title,builder:!!document.querySelector(".block-builder-editor")})')->getReturnValue();
 $editor->screenshot()->saveToFile(__DIR__.'/template-editor-live.png');$editor->close();
 $page->close();
}finally{$browser->close();$session->flush();$session->save();}
file_put_contents(__DIR__.'/browser-evidence.json',json_encode($evidence,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
echo json_encode(['preview'=>$evidence['preview'],'sizes'=>array_map(fn($s)=>['height'=>$s['height'],'overflow'=>$s['overflow']],$evidence['sizes']),'interaction'=>$evidence['interaction'],'keyboard'=>$evidence['keyboard'],'form'=>$evidence['consultation_modal']??null],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)."\n";
