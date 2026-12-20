<?php

$database = __DIR__.'/standalone_v1_testing.sqlite';
if (! file_exists($database)) touch($database);
$app = require __DIR__.'/bootstrap-qa.php';
Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
$form = App\Models\Form::updateOrCreate(['slug' => 'qa-collaboration'], [
    'name' => 'QA collaboration fixture', 'status' => 'published', 'type' => 'normal',
    'lead_generation_enabled' => true, 'schema_version' => 2,
    'schema' => ['fields' => array_map(static fn ($name, $type, $required): array => [
        'key' => $name, 'type' => $type, 'label' => $name, 'required' => $required,
    ], ['name', 'contact', 'phone', 'email', 'message'], ['text', 'text', 'tel', 'email', 'textarea'], [true, true, false, false, true])],
    'settings' => ['success_message' => 'درخواست همکاری شما ثبت شد.'],
]);
$code = file_get_contents(resource_path('custom-html/alireza-ameri-portfolio.html'));
foreach (['qa-standalone' => 'standalone', 'qa-default' => 'default'] as $slug => $template) {
    App\Models\Page::updateOrCreate(['slug' => $slug], [
        'title' => 'QA portfolio fixture', 'template' => $template, 'status' => 'published',
        'blocks' => [['type' => 'custom_html', 'data' => [
            'block_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV', 'form_id' => $form->id, 'code' => $code,
        ]]],
    ]);
}
App\Models\Page::updateOrCreate(['slug' => 'qa-original'], [
    'title' => 'QA original Gemini fixture', 'template' => 'standalone', 'status' => 'published',
    'blocks' => [['type' => 'custom_html', 'data' => ['code' => file_get_contents('C:/Users/Marco/Downloads/Alireza Ameri Portfolio - King CMS Block.html')]]],
]);
echo "Seeded dedicated QA sandbox only.\n";
