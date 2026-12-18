<?php

use App\CMS\Application\Pages\PagePersistence;
use App\Models\Template;
use App\Models\User;
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;
use HeadlessChromium\Communication\Message;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Cookie\CookieValuePrefix;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('local') || ! str_starts_with(config('app.url'), 'http://localhost:8000')) {
    throw new RuntimeException('Local review only.');
}
$receipt = json_decode(file_get_contents(__DIR__.'/local-draft-receipt.json'), true);
$draft = Template::findOrFail($receipt['local_draft_id']);
if ($draft->status !== 'draft' || $draft->is_default) {
    throw new RuntimeException('Inactive draft required.');
}
$before = app(PagePersistence::class)->templateFingerprint($draft);
$admin = User::findOrFail(1);
if (! $admin->isAdmin() || ! $admin->isActive()) {
    throw new RuntimeException('Local administrator required.');
}
$session = app('session')->driver();
$session->start();
auth()->login($admin);
$session->save();
$name = config('session.cookie');
$enc = app('encrypter');
$cookie = $enc->encrypt(CookieValuePrefix::create($name, $enc->getKey()).$session->getId(), false);
$browser = (new BrowserFactory('C:/Program Files/Google/Chrome/Application/chrome.exe'))->createBrowser(['headless' => true]);
$evidence = [];
try {
    $page = $browser->createPage();
    $page->getSession()->sendMessageSync(new Message('Network.setCookie', ['name' => $name, 'value' => rawurlencode($cookie), 'url' => 'http://localhost:8000', 'httpOnly' => true, 'sameSite' => 'Lax']));
    $page->navigate($receipt['preview_url'])->waitForNavigation();
    $page->evaluate('document.querySelectorAll("img").forEach(i=>i.loading="eager");Promise.all([...document.images].map(i=>i.decode().catch(()=>null)))')->getReturnValue();
    foreach ([1440, 390] as $width) {
        $page->setViewport($width, 1000)->await();
        $page->evaluate('document.fonts.ready.then(()=>new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(r))))')->getReturnValue();
        $r = $page->evaluate('(()=>{const s=document.querySelector(".template-content-grid--root-services"),r=s.getBoundingClientRect();return {y:r.y+scrollY,h:r.height,cards:s.querySelectorAll("article").length,overflow:document.documentElement.scrollWidth>innerWidth+1}})()')->getReturnValue();
        if ($r['overflow']) {
            throw new RuntimeException('Overflow in local preview.');
        }
        $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, $r['y'], $width, ceil($r['h']))])->saveToFile(__DIR__.'/local-preview-'.$width.'.png');
        $evidence['preview'][$width] = $r;
    }
    $page->setViewport(1440, 2800)->await();
    $page->navigate($receipt['edit_url'])->waitForNavigation();
    $ready = $page->evaluate('new Promise(resolve=>{let n=0;const t=setInterval(()=>{if(window.Alpine&&document.querySelectorAll("[data-block-key]").length){clearInterval(t);resolve(true)}else if(++n>100){clearInterval(t);resolve(false)}},100)})')->getReturnValue();
    if (! $ready) {
        throw new RuntimeException('Editor did not initialize.');
    }
    $page->evaluate('[...document.querySelectorAll("[data-block-key]")].at(-1).click()')->getReturnValue();
    $selected = $page->evaluate('new Promise(resolve=>{let n=0;const t=setInterval(()=>{const f=[...document.querySelectorAll("select")].find(s=>s.id.endsWith(".service_layout"));if(f){clearInterval(t);resolve(f.value)}else if(++n>100){clearInterval(t);resolve(null)}},100)})')->getReturnValue();
    if ($selected !== 'root_grid') {
        throw new RuntimeException('Saved root grid was not selected in live Inspector.');
    }
    $page->evaluate('document.querySelector(".block-builder-inspector__tabs button:nth-child(2)").click();scrollTo(0,0)')->getReturnValue();
    $page->evaluate('document.fonts.ready.then(()=>new Promise(r=>setTimeout(r,250)))')->getReturnValue();
    $evidence['inspector'] = $page->evaluate('(()=>{const e=document.querySelector(".block-builder-inspector__selection"),r=e.getBoundingClientRect();return {x:r.x,y:r.y+scrollY,w:r.width,h:r.height,text:e.innerText,selected:[...document.querySelectorAll("select")].find(s=>s.id.endsWith(".service_layout")).value}})()')->getReturnValue();
    $r = $evidence['inspector'];
    $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(max(0, $r['x']), $r['y'], ceil($r['w']), ceil($r['h']))])->saveToFile(__DIR__.'/template-editor-inspector.png');
} finally {
    $browser->close();
    $session->flush();
    $session->save();
}
$evidence['draft_unchanged'] = $before === app(PagePersistence::class)->templateFingerprint($draft->fresh());
file_put_contents(__DIR__.'/live-browser-evidence.json', json_encode($evidence, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo json_encode(['preview' => $evidence['preview'], 'inspector_selected' => $evidence['inspector']['selected'], 'draft_unchanged' => $evidence['draft_unchanged']], JSON_UNESCAPED_UNICODE).PHP_EOL;
