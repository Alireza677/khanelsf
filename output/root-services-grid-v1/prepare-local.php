<?php

use App\CMS\Application\Pages\PagePersistence;
use App\Models\Template;
use App\Services\ServiceQueryService;
use App\Services\TemplateDuplicator;
use App\Services\TemplateService;
use Illuminate\Contracts\Console\Kernel;
use Tests\Fixtures\RootServicesGridExample;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$connection = config('database.default');
if (! app()->environment('local') || config("database.connections.$connection.host") !== '127.0.0.1' || config("database.connections.$connection.database") !== 'noor') {
    throw new RuntimeException('Local development only.');
}
$source = Template::findOrFail(11);
if ($source->type !== 'service_index') {
    throw new RuntimeException('Expected local service archive.');
}
$persistence = app(PagePersistence::class);
$before = $persistence->templateFingerprint($source);
$active = app(TemplateService::class)->findTemplateFor('service_index')?->id;
$draft = Template::where('slug', 'services-root-grid-local-review')->first();
if (! $draft) {
    $draft = app(TemplateDuplicator::class)->duplicate($source);
}
if ($draft->status !== 'draft' || $draft->is_default) {
    throw new RuntimeException('Inactive draft required.');
}
$blocks = $draft->blocks;
$index = array_key_last($blocks);
if ($blocks[$index]['type'] !== 'template_content_grid') {
    throw new RuntimeException('Expected final archive grid.');
}
$blocks[$index]['data'] = array_replace($blocks[$index]['data'], RootServicesGridExample::data());
$draft = $persistence->updateTemplate($draft, ['title' => 'خدمات خانه LSF — بازبینی شبکه خدمات اصلی', 'slug' => 'services-root-grid-local-review', 'blocks' => $blocks], 1);
$receipt = ['local_draft_id' => $draft->id, 'status' => $draft->status, 'is_default' => $draft->is_default, 'preview_url' => url('/admin/preview/templates/'.$draft->id), 'edit_url' => url('/admin/templates/'.$draft->id.'/edit'),
    'source_template_id' => 11, 'source_unchanged' => $before === $persistence->templateFingerprint($source->fresh()), 'active_template_unchanged' => $active === app(TemplateService::class)->findTemplateFor('service_index')?->id,
    'local_roots' => app(ServiceQueryService::class)->paginatePublicArchiveRoots()->getCollection()->map->only(['id', 'name', 'slug'])->all(),
    'data' => $blocks[$index]['data']];
file_put_contents(__DIR__.'/local-draft-receipt.json', json_encode($receipt, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo json_encode($receipt, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES).PHP_EOL;
