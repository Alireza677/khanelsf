<?php
if (PHP_SAPI !== 'cli') exit(1);
$app = require __DIR__.'/browser-bootstrap.php';
$existing = App\Models\Template::where('slug','phase2-delayed')->first();
if (!$existing) {
    $blocks = App\Models\Template::findOrFail(1)->blocks;
    $blocks = [['type'=>'custom_html','data'=>['code'=>'<p>Plain initial inspector</p>']], $blocks[0]];
    $existing = App\Models\Template::create(['title'=>'Delayed Inspector fixture','slug'=>'phase2-delayed','type'=>'page','status'=>'draft','blocks'=>$blocks,'conditions'=>['type'=>'all']]);
}
echo $existing->id.PHP_EOL;
