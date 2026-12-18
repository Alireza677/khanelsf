<?php
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$response = json_decode(file_get_contents(__DIR__.'/template-13.json'), true, flags: JSON_THROW_ON_ERROR);
$document = $response['data']['template'];
$errors = app(App\CMS\Templates\TemplatePublicationValidator::class)->validate($document);
$prepared = $document;
$prepared['blocks'] = app(App\CMS\Blocks\BlockEditorSaveManager::class)->prepare($document['blocks'], true);
$preparedErrors = app(App\CMS\Templates\TemplatePublicationValidator::class)->validate($prepared);
$diff = function ($before, $after, $path = '') use (&$diff) {
    if ($before === $after) return [];
    if (is_array($before) && is_array($after)) {
        $out = [];
        if (array_keys($before) !== array_keys($after)) $out[] = ['path'=>$path,'kind'=>'keys_or_order','before_keys'=>array_keys($before),'after_keys'=>array_keys($after)];
        foreach (array_unique([...array_keys($before),...array_keys($after)]) as $key) {
            if (!array_key_exists($key,$before) || !array_key_exists($key,$after)) $out[] = ['path'=>"$path.$key",'kind'=>'presence','before'=>$before[$key]??null,'after'=>$after[$key]??null];
            else $out = [...$out,...$diff($before[$key],$after[$key],"$path.$key")];
        }
        return $out;
    }
    return [['path'=>$path,'kind'=>'value','before'=>$before,'after'=>$after]];
};
$differences = [];
foreach ($document['blocks'] as $index => $block) {
    if ($block['type'] !== 'feature_grid') continue;
    $normalizer = app(App\CMS\Blocks\FeatureGrid\FeatureGridDataNormalizer::class);
    $normalized = $normalizer->normalize($block['data']);
    $differences[] = ['index'=>$index,'preset'=>$block['data']['settings']['design_preset']??null,'strict_equal'=>$normalized === $block['data'],'loose_equal'=>$normalized == $block['data'],'differences'=>$diff($block['data'],$normalized)];
}
$result = ['scope'=>'Read-only validation using local classes; no persistence. Actual editor prepares blocks before publication validation. Local media resolution is environment-specific.','raw_stored_document_errors'=>$errors,'after_standard_editor_prepare_errors'=>$preparedErrors,'feature_grid_comparison'=>$differences];
file_put_contents(__DIR__.'/local-publication-validation.json', json_encode($result, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
echo json_encode($result, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES).PHP_EOL;
