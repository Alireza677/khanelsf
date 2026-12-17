<?php

use Composer\InstalledVersions;

// Offline report generation only. Does not bootstrap Laravel or connect to a database.
$summary = [];
foreach (glob(__DIR__.'/result-*.json') as $file) {
    $r = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    $metrics = $r['metrics'];
    $get = fn ($name, $field = 'inclusive_ms') => $metrics[$name][$field] ?? 0;
    $settings = array_values(array_filter($r['queries'], fn ($q) => str_contains($q['sql'], 'from "settings"')));
    $duplicate = [];
    foreach ($r['queries'] as $q) {
        $key = $q['sql'].' | '.$q['binding_hash'];
        $duplicate[$key] = ($duplicate[$key] ?? 0) + 1;
    }
    arsort($duplicate);
    $normalizers = [];
    foreach ($metrics as $name => $metric) {
        if (str_contains($name, 'DataNormalizer::normalize')) {
            $normalizers[$name] = $metric;
        }
    }
    $item = array_diff_key($r, array_flip(['metrics', 'queries', 'error_bag', 'events']));
    $item['result_file'] = basename($file);
    $item['settings_query_count'] = count($settings);
    $item['non_settings_query_count'] = $r['query_count'] - count($settings);
    $item['non_settings_query_ms'] = $r['query_ms'] - array_sum(array_column($settings, 'ms'));
    $item['schema_build_count'] = $r['instrumented'] ? $get('App\\Filament\\Resources\\TemplateResource::blockDefinitions', 'count') : null;
    $item['schema_build_ms'] = $get('App\\Filament\\Resources\\TemplateResource::blockDefinitions');
    $item['block_registry_find_count'] = $get('App\\CMS\\Blocks\\BlockRegistry::find', 'count');
    $item['normalizers'] = $normalizers;
    $item['normalizer_calls'] = array_sum(array_column($normalizers, 'count'));
    $item['normalizer_ms'] = array_sum(array_column($normalizers, 'inclusive_ms'));
    $prefix = 'Livewire\\Mechanisms\\HandleComponents\\HandleComponents::';
    $item['stages'] = [
        'fromSnapshot_ms' => $get($prefix.'fromSnapshot'),
        'hydrateProperties_ms' => $get($prefix.'hydrateProperties'),
        'applyUpdates_ms' => $get($prefix.'updateProperties'),
        'save_method_ms' => $get('Filament\\Resources\\Pages\\EditRecord::save'),
        'form_getState_ms' => $get('Filament\\Forms\\Concerns\\HasState::getState'),
        'validation_ms' => $get('Filament\\Forms\\Concerns\\CanBeValidated::validate'),
        'form_dehydrateState_outermost_ms' => $get('Filament\\Forms\\Concerns\\HasState::dehydrateState', 'outermost_ms'),
        'before_dehydrate_hooks_outermost_ms' => $get('Filament\\Forms\\Concerns\\HasState::callBeforeStateDehydrated', 'outermost_ms'),
        'mutate_dehydrated_state_outermost_ms' => $get('Filament\\Forms\\Concerns\\HasState::mutateDehydratedState', 'outermost_ms'),
        'save_relationships_outermost_ms' => $get('Filament\\Forms\\Concerns\\BelongsToModel::saveRelationships', 'outermost_ms'),
        'reload_relationships_outermost_ms' => $get('Filament\\Forms\\Concerns\\BelongsToModel::loadStateFromRelationships', 'outermost_ms'),
        'save_manager_ms' => $get('App\\CMS\\Blocks\\BlockEditorSaveManager::prepare'),
        'publication_ms' => $get('App\\CMS\\Templates\\TemplatePublicationValidator::validate'),
        'persistence_ms' => $get('App\\CMS\\Application\\Pages\\PagePersistence::'.($r['editor'] === 'page' ? 'update' : 'updateTemplate')),
        'media_guard_ms' => $get('App\\Models\\Concerns\\GuardsBlockMediaReferences::save'),
        'revision_ms' => $get('App\\Services\\Revisions\\RevisionService::'.($r['editor'] === 'page' ? 'recordPageSave' : 'recordTemplateSave')),
        'render_ms' => $get($prefix.'render'),
        'snapshot_ms' => $get($prefix.'snapshot'),
        'session_history_ms' => $get('App\\Services\\EditorHistory\\SessionHistory::capture'),
    ];
    $item['duplicate_queries'] = array_slice(array_filter($duplicate, fn ($count) => $count > 1), 0, 12, true);
    $item['events'] = $r['events'] ?? [];
    $summary[] = $item;
}
file_put_contents(__DIR__.'/summary.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
$lines = ['| Editor | Blocks | Change | Profiling | Total ms | SQL count | SQL ms | Request bytes | Response bytes | Schema builds | New revisions |', '|---|---:|---|---|---:|---:|---:|---:|---:|---:|---:|'];
foreach ($summary as $r) {
    $lines[] = sprintf('| %s | %d | %s | %s | %.2f | %d | %.2f | %d | %d | %s | %d |', $r['editor'], $r['blocks'], $r['mode'], $r['instrumented'] ? 'yes' : 'no', $r['total_http_ms'], $r['query_count'], $r['query_ms'], $r['request_json_bytes'], $r['response_json_bytes'], $r['schema_build_count'] ?? 'unmeasured', $r['new_revisions']);
}
file_put_contents(__DIR__.'/measurements.md', implode(PHP_EOL, $lines).PHP_EOL);
echo implode(PHP_EOL, $lines).PHP_EOL;
$lock = json_decode(file_get_contents(dirname(__DIR__, 2).'/composer.lock'), true, flags: JSON_THROW_ON_ERROR);
$versions = [];
foreach ($lock['packages'] as $package) {
    if (in_array($package['name'], ['laravel/framework', 'filament/filament', 'livewire/livewire', 'spatie/laravel-medialibrary'])) {
        $versions[$package['name']] = $package['version'];
    }
}
require_once dirname(__DIR__, 2).'/vendor/autoload.php';
$lockedVersions = $versions;
foreach (array_keys($versions) as $name) {
    $versions[$name] = InstalledVersions::getPrettyVersion($name);
}
$hashes = [];
foreach (['app/Filament/Resources/TemplateResource.php', 'app/Filament/Resources/TemplateResource/Pages/EditTemplate.php', 'app/Filament/Resources/PageResource/Pages/EditPage.php', 'app/CMS/Blocks/BlockEditorSaveManager.php', 'app/CMS/Blocks/BlockEditorHydrator.php', 'app/CMS/Templates/TemplatePublicationValidator.php', 'app/CMS/Application/Pages/PagePersistence.php', 'app/Models/Concerns/GuardsBlockMediaReferences.php', 'vendor/filament/forms/src/Components/Builder.php', 'vendor/filament/forms/src/Concerns/HasState.php', 'vendor/filament/forms/src/Components/Concerns/HasState.php', 'resources/views/filament/forms/components/block-builder-editor.blade.php'] as $path) {
    $hashes[$path] = hash_file('sha256', dirname(__DIR__, 2).'/'.$path);
}
$sources = [];
foreach ($lock['packages'] as $package) {
    if (in_array($package['name'], ['filament/forms', 'livewire/livewire'])) {
        $sources[$package['name']] = $package['source'];
    }
}
file_put_contents(__DIR__.'/versions.json',json_encode(['php' => PHP_VERSION, 'installed_packages' => $versions, 'locked_packages' => $lockedVersions, 'locked_sources' => $sources, 'source_sha256' => $hashes],JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
