<?php
require __DIR__.'/../../../vendor/autoload.php';
$app=require __DIR__.'/../../../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use HeadlessChromium\{BrowserFactory,Clip};
use HeadlessChromium\Communication\Message;
$phase=$argv[1]??'after';
if(!in_array($phase,['before','after'],true)||!app()->environment('local'))throw new RuntimeException('Local review only.');
$draft=App\Models\Template::findOrFail(11);if($draft->status!=='draft')throw new RuntimeException('Inactive draft required.');
$document=$draft->toArray();$admin=App\Models\User::findOrFail(1);
if(!$admin->isAdmin()||!$admin->isActive())throw new RuntimeException('Local administrator required.');
$session=app('session')->driver();$session->start();auth()->login($admin);$session->save();
$name=config('session.cookie');$enc=app('encrypter');$cookie=$enc->encrypt(Illuminate\Cookie\CookieValuePrefix::create($name,$enc->getKey()).$session->getId(),false);
$browser=(new BrowserFactory('C:/Program Files/Google/Chrome/Application/chrome.exe'))->createBrowser(['headless'=>true]);
$evidence=['phase'=>$phase,'draft_fingerprint'=>app(App\CMS\Application\Pages\PagePersistence::class)->templateFingerprint($draft)];
try{
 $page=$browser->createPage();$page->getSession()->sendMessageSync(new Message('Network.setCookie',['name'=>$name,'value'=>rawurlencode($cookie),'url'=>'http://localhost:8000','httpOnly'=>true,'sameSite'=>'Lax']));
 $page->navigate('http://localhost:8000/admin/preview/templates/11')->waitForNavigation();
 $page->evaluate('document.querySelectorAll("img").forEach(i=>i.loading="eager");Promise.all([...document.images].map(i=>i.decode().catch(()=>null)))')->getReturnValue();
 foreach([1440,390,320,768,1023] as $width){
  $page->setViewport($width,1000)->await();
  foreach(['rtl','ltr'] as $dir){
   $page->evaluate('document.documentElement.dir='.json_encode($dir))->getReturnValue();
   $page->evaluate('document.fonts.ready.then(()=>new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(()=>setTimeout(r,200)))))')->getReturnValue();
   $metrics=$page->evaluate(<<<'JS'
(()=>{
 const root=document.querySelector('[data-feature-design-preset="connected_grid"]'),grid=root.querySelector('.block-grid'),heading=root.querySelector('.block-heading'),cta=root.nextElementSibling,style=getComputedStyle(root,'::after');
 const box=e=>{const r=e.getBoundingClientRect();return {x:r.x,y:r.y+scrollY,width:r.width,height:r.height,bottom:r.bottom+scrollY}};
 const tabs=s=>{const l=s.querySelector('[role=tablist]'),controls=[...l.querySelectorAll('[role=tab]')],p=s.querySelector('[role=tabpanel]:not([hidden])'),media=p.querySelector('figure'),details=p.querySelector('.interactive-steps__details')??p.querySelector('.content-tabs__copy');return {box:box(s),list:box(l),controls:controls.map(e=>({box:box(e),font:getComputedStyle(e).fontSize,padding:getComputedStyle(e).padding})),panel:box(p),media:media?box(media):null,details:box(details),distance:box(p).y-box(l).bottom,orientation:l.getAttribute('aria-orientation'),active:controls.findIndex(e=>e.getAttribute('aria-selected')==='true'),tabStops:controls.filter(e=>e.tabIndex===0).length};};
 return {overflow:document.documentElement.scrollWidth>innerWidth+1,pricing:{box:box(root),grid:box(grid),heading:box(heading),headingSize:getComputedStyle(heading.querySelector('.block-title')).fontSize,patternColor:getComputedStyle(root).getPropertyValue('--section-pattern-color'),patternOpacity:style.opacity,patternPointer:style.pointerEvents,headingOverlay:getComputedStyle(heading,'::before').backgroundImage,cardBackground:getComputedStyle(grid.firstElementChild).backgroundColor,columns:getComputedStyle(grid).gridTemplateColumns,cardGap:getComputedStyle(grid).gap,borderStart:getComputedStyle(grid.firstElementChild).borderInlineStartWidth,borderEnd:getComputedStyle(grid.firstElementChild).borderInlineEndWidth,shadow:getComputedStyle(grid.firstElementChild).boxShadow,radius:getComputedStyle(grid.firstElementChild).borderRadius,cta:box(cta),ctaGap:box(cta).y-box(grid).bottom,ctaBorderTop:getComputedStyle(cta).borderTopWidth,ctaBorderBottom:getComputedStyle(cta).borderBottomWidth,ctaTextFits:[...cta.querySelectorAll('.button')].every(b=>b.scrollWidth<=b.clientWidth+1)},steps:tabs(document.querySelector('[data-interactive-steps]')),split:tabs(document.querySelector('[data-design-preset="interactive_split_tabs"]'))};
})()
JS)->getReturnValue();
   $evidence['sizes'][$width][$dir]=$metrics;
   if($dir==='rtl'&&in_array($width,[1440,390])){
    $r=$metrics['pricing'];$end=max($r['box']['bottom'],$r['cta']['bottom']);
    $page->screenshot(['captureBeyondViewport'=>true,'clip'=>new Clip(0,floor($r['box']['y']),$width,ceil($end-$r['box']['y']+16))])->saveToFile(__DIR__.'/'.$phase.'-pricing-'.$width.'.png');
    if($width===390)foreach(['steps','split'] as $key){$r=$metrics[$key]['box'];$page->screenshot(['captureBeyondViewport'=>true,'clip'=>new Clip(0,floor($r['y']),$width,ceil($r['height']))])->saveToFile(__DIR__.'/'.$phase.'-'.$key.'-390.png');}
   }
   if($phase==='after'){
    foreach(['[data-interactive-steps]'=>'steps','[data-design-preset=interactive_split_tabs]'=>'split'] as $selector=>$key){
     $evidence['interaction'][$width][$dir][$key]=$page->evaluate('(()=>{const s=document.querySelector('.json_encode($selector).'),ts=[...s.querySelectorAll("[role=tab]")],other=document.querySelector('.json_encode($key==='steps'?'[data-design-preset=interactive_split_tabs]':'[data-interactive-steps]').'),previous=other.querySelector("[aria-selected=true]").id;return ts.map((t,i)=>{t.click();return {selected:ts.indexOf(s.querySelector("[aria-selected=true]")),visible:!document.getElementById(t.getAttribute("aria-controls")).hidden,otherUnchanged:other.querySelector("[aria-selected=true]").id===previous}})})()')->getReturnValue();
     $page->evaluate('document.querySelector('.json_encode($selector).').querySelector("[role=tab]").focus()')->getReturnValue();
     $page->keyboard()->typeRawKey('Home')->typeRawKey($width>=1024?'ArrowDown':($dir==='rtl'?'ArrowLeft':'ArrowRight'));
     $evidence['keyboard'][$width][$dir][$key]=$page->evaluate('(()=>{const s=document.querySelector('.json_encode($selector).'),t=s.querySelector("[aria-selected=true]");return {selected:[...s.querySelectorAll("[role=tab]")].indexOf(t),focus:t===document.activeElement,outline:getComputedStyle(t).outlineWidth}})()')->getReturnValue();
     $page->evaluate('document.querySelector('.json_encode($selector).').querySelector("[role=tab]").click();scrollTo(0,0)')->getReturnValue();
    }
   }
  }
 }
 $page->close();
}finally{$browser->close();$session->flush();$session->save();}
$evidence['draft_unchanged']=$draft->fresh()->toArray()===$document;
file_put_contents(__DIR__.'/'.$phase.'-evidence.json',json_encode($evidence,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
echo json_encode(['phase'=>$phase,'draft_unchanged'=>$evidence['draft_unchanged'],'captures'=>4,'viewports'=>count($evidence['sizes']),'directions'=>['rtl','ltr']],JSON_UNESCAPED_SLASHES)."\n";
