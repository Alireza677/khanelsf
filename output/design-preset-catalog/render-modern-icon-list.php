<?php

declare(strict_types=1);

// Reuse the saved real Renderer output. Only this experimental study and the
// catalogue entry are written; never execute render-catalog.php from here.
require dirname(__DIR__, 2).'/vendor/autoload.php';

use HeadlessChromium\BrowserFactory;
use HeadlessChromium\Clip;

$out = __DIR__;
$root = dirname(__DIR__, 2);
$json = fn ($data) => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$protected = [];
foreach (['default', 'horizontal_cards', 'bento_grid', 'feature_cards', 'process_cards'] as $name) {
    foreach (['html/'.$name.'.html', 'json/'.$name.'.json', 'images/'.$name.'-1440.png', 'images/'.$name.'-390.png'] as $file) {
        $protected[$file] = hash_file('sha256', $out.'/'.$file);
    }
}
$baseline = file_get_contents($out.'/html/icon_list.html');
$css = file_get_contents($out.'/modern-icon-list.css');
$html = str_replace('block-feature-grid--icon-list', 'block-feature-grid--icon-list catalog-modern-icon-list', $baseline);
$html = str_replace('<body>', '<body class="catalog-modern-page">', $html);
$html = str_replace('<title>Feature Grid — کاتالوگ محلی</title>', '<title>Modern Icon List — نمونه آزمایشی</title>', $html);
$html = str_replace('icon_list / icon_list / RTL', 'Modern Icon List / catalogue study / RTL', $html);
$html = str_replace('</head>', '<style data-catalog-modern-icon-list>'.$css.'</style></head>', $html);
$videoJs = file_get_contents($root.'/resources/js/components/feature-grid-videos.js');
$html = str_replace('</body>', '<script type="module">'.$videoJs."\ninitFeatureGridVideos();</script></body>", $html);
file_put_contents($out.'/html/modern_icon_list.html', $html);
$ltr = str_replace(['<html dir="rtl"', 'catalogue study / RTL'], ['<html dir="ltr"', 'catalogue study / LTR'], $html);
file_put_contents($out.'/html/modern_icon_list-ltr.html', $ltr);
$input = json_decode(file_get_contents($out.'/json/icon_list.json'), true, flags: JSON_THROW_ON_ERROR);
file_put_contents($out.'/json/modern_icon_list.json', $json($input));
$evidence = [
    'label' => 'Modern Icon List', 'catalogue_only' => true, 'registered_variant' => false,
    'base_variant' => 'icon_list', 'base_renderer_output' => 'html/icon_list.html',
    'preview_css' => 'modern-icon-list.css', 'preview_css_sha256' => hash('sha256', $css),
    'block_json' => 'json/modern_icon_list.json', 'content_and_actions_unchanged' => true,
    'note' => 'The JSON alone retains the original icon_list appearance. The new appearance requires catalogue-only CSS; no application integration exists.',
    'html' => ['rtl' => 'html/modern_icon_list.html', 'ltr' => 'html/modern_icon_list-ltr.html'],
    'measurements' => [],
];
$browser = (new BrowserFactory(getenv('CHROME_PATH') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe'))->createBrowser([
    'headless' => true, 'windowSize' => [1440, 1000], 'userDataDir' => $out.'/.runtime/chrome-modern',
]);
try {
    foreach (['rtl' => $html, 'ltr' => $ltr] as $direction => $document) {
        foreach ([1440, 390] as $width) {
            $page = $browser->createPage();
            $page->setViewport($width, 1000)->await();
            $page->setHtml($document);
            $page->evaluate('document.fonts.ready.then(()=>{window.scrollTo(0,0);return new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(()=>setTimeout(resolve,150))))})')->getReturnValue();
            $observed = $page->evaluate(<<<'JS'
(() => {
 const section=document.querySelector('.catalog-modern-icon-list');
 const cards=[...section.querySelectorAll('article')];
 const boxes=cards.map(c=>c.getBoundingClientRect());
 const first=boxes[0];
 return {
   direction:getComputedStyle(section).direction,
   videoPlayerInitialized:document.documentElement.dataset.featureVideosReady==='true',
   width:innerWidth,height:Math.ceil(document.querySelector('main').getBoundingClientRect().bottom+16),
   columns:boxes.filter(b=>Math.abs(b.top-first.top)<2).length,
   overflow:document.documentElement.scrollWidth>innerWidth+1,
   cards:cards.map(card=>{
      const style=getComputedStyle(card),icon=card.querySelector('.block-card__icon'),i=icon.getBoundingClientRect();
      const content=card.querySelector('.block-card__content').getBoundingClientRect();
      const title=card.querySelector('h3'),desc=card.querySelector('.block-card__description');
      const gap=document.documentElement.dir==='rtl'?i.left-content.right:content.left-i.right;
      return {iconWidth:i.width,iconHeight:i.height,iconBackground:getComputedStyle(icon).backgroundColor,iconColor:getComputedStyle(icon).color,gap,titleAlignment:getComputedStyle(title).textAlign,descriptionAlignment:getComputedStyle(desc).textAlign,titleSize:getComputedStyle(title).fontSize,descriptionSize:getComputedStyle(desc).fontSize,shadow:style.boxShadow,background:style.backgroundColor,borders:[style.borderTopWidth,style.borderInlineStartWidth,style.borderInlineEndWidth,style.borderBottomWidth],font:getComputedStyle(title).fontFamily,href:card.querySelector('a').getAttribute('href'),actionArrow:getComputedStyle(card.querySelector('a'),'::after').content};
   })
 };
})()
JS)->getReturnValue();
            if ($observed['direction'] !== $direction || $observed['columns'] !== ($width > 767 ? 2 : 1) || $observed['overflow'] || !$observed['videoPlayerInitialized']) throw new RuntimeException('Layout mismatch '.$direction.' '.$width.' '.$json($observed));
            foreach ($observed['cards'] as $card) {
                if ($card['iconWidth'] !== 48 || $card['iconHeight'] !== 48 || abs($card['gap'] - 16) > 1 || $card['shadow'] !== 'none' || $card['titleAlignment'] !== 'start' || $card['descriptionAlignment'] !== 'start' || $card['borders'] !== ['0px','0px','0px','1px']) throw new RuntimeException('Style mismatch '.$json($card));
            }
            $filename = 'images/modern_icon_list-'.$width.($direction === 'ltr' ? '-ltr' : '').'.png';
            $page->screenshot(['captureBeyondViewport' => true, 'clip' => new Clip(0, 0, $width, $observed['height'])])->saveToFile($out.'/'.$filename);
            $evidence['measurements'][$direction][(string)$width] = ['screenshot' => $filename, 'observed' => $observed];
            echo $direction.' '.$width.'px: '.$observed['columns'].' columns; 48px icons; 16px gap; no overflow'.PHP_EOL;
            // A local layout probe: keep real image variables, video markup hooks,
            // and form actions. No request is submitted and no player is opened.
            $media = $page->evaluate(<<<'JS'
(() => {
 const cards=[...document.querySelectorAll('.catalog-modern-icon-list article')];
 const picture=document.createElement('img');
 picture.className='block-configured-image';picture.alt='Local media geometry probe';
 picture.src='data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="96" height="64"><rect width="96" height="64" fill="%23dbeafe"/></svg>';
 picture.style='--block-image-width:96px;--block-image-height:64px;--block-image-mobile-width:72px;--block-image-mobile-height:48px;--block-image-fit:contain';
 cards[0].querySelector('.block-card__media').replaceChildren(picture);
 const video=document.createElement('button');video.type='button';video.className='feature-video';video.dataset.featureVideoPlay='';video.setAttribute('aria-label','Local video geometry probe');
 const thumbnail=picture.cloneNode();thumbnail.removeAttribute('style');thumbnail.className='';video.append(thumbnail);
 cards[1].querySelector('.block-card__media').replaceChildren(video);
 const original=cards[2].querySelector('a');
 const form=document.createElement('form');form.method='post';form.action='#';
 const button=document.createElement('button');button.type='submit';button.className=original.className;button.textContent=original.textContent;
 form.append(button);original.replaceWith(form);
 return new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(()=>{
   const problems=cards.filter(c=>c.scrollWidth>c.clientWidth+1).length;
   resolve({overflowCards:problems,imageWidth:picture.getBoundingClientRect().width,videoWidth:video.getBoundingClientRect().width,formAction:form.getAttribute('action'),formButtonPresent:!!form.querySelector('button[type=submit]'),videoHookPresent:video.hasAttribute('data-feature-video-play')});
 })));
})()
JS)->getReturnValue();
            if ($media['overflowCards'] !== 0 || !$media['formButtonPresent'] || !$media['videoHookPresent']) throw new RuntimeException('Media/action probe failed');
            $evidence['measurements'][$direction][(string)$width]['media_action_geometry_probe'] = $media;
            // Theme changes stay in this temporary browser document only.
            $theme = $page->evaluate(<<<'JS'
(() => {
 const root=document.documentElement;root.style.setProperty('--theme-primary','#0f766e');root.style.setProperty('--site-font-family','Arial, sans-serif');
 const icon=document.querySelectorAll('.catalog-modern-icon-list .block-card__icon')[0];
 return {iconColor:getComputedStyle(icon).color,iconBackground:getComputedStyle(icon).backgroundColor,titleFont:getComputedStyle(document.querySelector('.catalog-modern-icon-list h3')).fontFamily};
})()
JS)->getReturnValue();
            if ($theme['iconColor'] !== 'rgb(15, 118, 110)' || !str_contains($theme['titleFont'], 'Arial')) throw new RuntimeException('Theme inheritance failed');
            $evidence['measurements'][$direction][(string)$width]['theme_probe'] = $theme;
            $page->close();
        }
    }
} finally { $browser->close(); }
foreach ($protected as $file => $hash) {
    if (hash_file('sha256', $out.'/'.$file) !== $hash) throw new RuntimeException('Protected sample changed: '.$file);
}
$evidence['protected_sample_sha256'] = $protected;
$evidence['protected_samples_unchanged'] = true;
file_put_contents($out.'/modern-icon-list.evidence.json', $json($evidence));
$index = file_get_contents($out.'/index.html');
$entry = '<section class="catalog-summary" data-catalog-modern-entry><h2>Modern Icon List — نمونه آزمایشی</h2><p>جایگزین پیشنهادی Simple Icon List؛ با CSS محدود به همین کاتالوگ، بدون اتصال به سورس یا تنظیمات پنل.</p><p><a href="html/modern_icon_list.html">نمایش RTL</a> · <a href="html/modern_icon_list-ltr.html">نمایش LTR</a> · <a href="images/modern_icon_list-1440.png">دسکتاپ</a> · <a href="images/modern_icon_list-390.png">موبایل</a> · <a href="MODERN-ICON-LIST.fa.md">جزئیات طراحی</a></p><img src="images/modern_icon_list-1440.png" alt="Modern Icon List" style="width:100%;height:auto"></section>';
$index = preg_replace('/<section class="catalog-summary"(?: data-catalog-modern-entry)?><h2>(?:لیست ساده آیکن|Modern Icon List — نمونه آزمایشی)<\/h2>.*?<\/section>/s', $entry, $index, 1, $count);
if ($count !== 1) throw new RuntimeException('Catalogue icon-list entry not found');
$index = str_replace('<a href="html/icon_list.html">icon_list</a>', '<a href="html/modern_icon_list.html">Modern Icon List</a>', $index);
$index = str_replace('خروجی Renderer و CSS واقعی پروژه؛ چهار Variant موجود و دو ترکیب قابل ساخت با تنظیمات فعلی. هیچ طرح جدیدی در CMS ثبت نشده است.', 'چهار Variant موجود و دو ترکیب طراحی؛ Modern Icon List با CSS آزمایشی فقط در این کاتالوگ نمایش داده می‌شود. هیچ طرح جدیدی در CMS ثبت نشده است.', $index);
file_put_contents($out.'/index.html', $index);
echo 'Only Modern Icon List study and its catalogue entry were written.'.PHP_EOL;
