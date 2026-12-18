<?php
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$blocks = json_decode(file_get_contents(__DIR__.'/production-candidate-blocks.json'), true, flags: JSON_THROW_ON_ERROR);
$changes = [];
$walk = function (&$value, $path = '') use (&$walk, &$changes) {
    if (is_array($value)) {
        foreach ($value as $key => &$child) $walk($child, $path === '' ? (string)$key : "$path.$key");
        unset($child);
    } elseif (is_string($value) && preg_match('/<\/?[a-z][^>]*>/i', $value)) {
        $clean = Illuminate\Support\Str::sanitizeHtml($value);
        if ($clean !== $value) {
            $text = fn($html) => html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($text($clean) !== $text($value)) throw new RuntimeException("Text changed at $path");
            $changes[] = ['path'=>$path,'before'=>$value,'after'=>$clean,'decoded_text_unchanged'=>true];
            $value = $clean;
        }
    }
};
$walk($blocks);
file_put_contents(__DIR__.'/production-candidate-sanitized.json', json_encode($blocks, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
file_put_contents(__DIR__.'/markup-normalization.json', json_encode($changes, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
echo json_encode($changes, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
