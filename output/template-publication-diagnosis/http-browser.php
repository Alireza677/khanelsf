<?php
require __DIR__.'/../../vendor/autoload.php';
use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Communication\Message;

$private = __DIR__.'/../../storage/framework/testing/template-publication-http';
$cookie = json_decode(file_get_contents($private.'/session.json'), true);
if (! is_array($cookie)) { throw new RuntimeException('Run isolated setup first.'); }
$browser = (new BrowserFactory('C:/Program Files/Google/Chrome/Application/chrome.exe'))->createBrowser(['headless' => true, 'windowSize' => [1440, 1000]]);
$network = [];
$phase = preg_replace('/[^a-z0-9-]/', '', $argv[1] ?? 'normal');
$targetId = (int) ($argv[2] ?? 14);
if (! in_array($targetId, [13, 14], true)) { throw new RuntimeException('Only isolated diagnostic templates are supported.'); }
try {
    $page = $browser->createPage();
    $page->getSession()->sendMessageSync(new Message('Network.enable', ['maxPostDataSize' => 1000000]));
    $page->getSession()->sendMessageSync(new Message('Network.setCookie', ['name' => $cookie['name'], 'value' => $cookie['value'], 'url' => 'http://127.0.0.1:8097', 'httpOnly' => true, 'sameSite' => 'Lax']));
    $page->getSession()->on('method:Network.requestWillBeSent', function ($params) use (&$network): void {
        if (str_contains($params['request']['url'] ?? '', '/livewire/update')) {
            $network[$params['requestId']]['request_bytes'] = strlen($params['request']['postData'] ?? '');
        }
    });
    $page->getSession()->on('method:Network.responseReceived', function ($params) use (&$network): void {
        if (str_contains($params['response']['url'] ?? '', '/livewire/update')) {
            $network[$params['requestId']]['status'] = $params['response']['status'];
            $network[$params['requestId']]['mime'] = $params['response']['mimeType'];
        }
    });
    $page->navigate('http://127.0.0.1:8097/admin/templates/'.$targetId.'/edit')->waitForNavigation(timeout: 120000);
    $ready = $page->evaluate(<<<'JS'
new Promise(resolve=>{let n=0;const t=setInterval(()=>{const e=[...document.querySelectorAll('*')].find(e=>e.hasAttribute('wire:snapshot')&&JSON.parse(e.getAttribute('wire:snapshot')).memo.name.includes('edit-template'));if(e&&window.Livewire){clearInterval(t);window.diagnosisEditorId=e.getAttribute('wire:id');resolve(true)}else if(++n>100){clearInterval(t);resolve(false)}},100)})
JS)->waitForResponse(15000)->getReturnValue();
    if (! $ready) {
        echo json_encode($page->evaluate('({url:location.href,livewire:!!window.Livewire,title:document.title,text:document.body.innerText.slice(0,800),scripts:[...document.scripts].map(s=>s.src).filter(Boolean)})')->getReturnValue());
        throw new RuntimeException('Authenticated isolated editor did not initialize.');
    }
    $page->evaluate(<<<'JS'
(()=>{
 const w=Livewire.find(window.diagnosisEditorId);
 w.$set('data.status','published',false);w.$set('data.is_default',true,false);w.$set('data.priority',20,false);
 window.diagnosisSaveStart=performance.now();w.$call('save').then(()=>window.diagnosisSaveDone=true).catch(()=>window.diagnosisSaveDone='failed');
 return true;
})()
JS)->getReturnValue();
    $result = $page->evaluate(<<<'JS'
new Promise(resolve=>{let n=0;const t=setInterval(()=>{if(window.diagnosisSaveDone||document.querySelector('#livewire-error')||++n>450){clearInterval(t);const w=Livewire.find(window.diagnosisEditorId);resolve({seconds:(performance.now()-window.diagnosisSaveStart)/1000,status:w.$get('data.status'),is_default:w.$get('data.is_default'),error_modal:!!document.querySelector('#livewire-error'),blocks:document.querySelectorAll('[data-block-key]').length})}},100)})
JS)->waitForResponse(60000)->getReturnValue();
    $page->screenshot()->saveToFile(__DIR__.'/local-network-'.$phase.'.png');
    foreach ($network as $requestId => &$item) {
        if (! isset($item['status'])) { continue; }
        $response = $page->getSession()->sendMessageSync(new Message('Network.getResponseBody', ['requestId' => $requestId]));
        $body = $response->getResultData('body');
        $item['response_bytes'] = strlen($body);
        $item['valid_json'] = is_array(json_decode($body, true));
    }
    unset($item);
    $network = array_filter($network, fn ($item) => isset($item['status']));
    file_put_contents(__DIR__.'/local-network-'.$phase.'-evidence.json', json_encode(['editor' => $result, 'requests' => array_values($network)], JSON_PRETTY_PRINT));
    echo json_encode(['editor' => $result, 'requests' => array_values($network)], JSON_PRETTY_PRINT);
} finally {
    $browser->close();
}
