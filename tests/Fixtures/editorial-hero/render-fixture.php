<?php

use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Communication\Message;

require __DIR__.'/../../../vendor/autoload.php';
$browser = (new BrowserFactory('C:/Program Files/Google/Chrome/Application/chrome.exe'))->createBrowser(['headless' => true]);
try {
    $page = $browser->createPage();
    $page->setViewport(840, 680)->await();
    $page->getSession()->sendMessageSync(new Message('Emulation.setDefaultBackgroundColorOverride', ['color' => ['r' => 0, 'g' => 0, 'b' => 0, 'a' => 0]]));
    $svg = file_get_contents(__DIR__.'/structural-plate.svg');
    $page->setHtml('<!doctype html><html><head><style>body{margin:0;background:transparent}svg{display:block}</style></head><body>'.$svg.'</body></html>');
    $page->screenshot()->saveToFile(__DIR__.'/structural-plate.png');
} finally {
    $browser->close();
}
