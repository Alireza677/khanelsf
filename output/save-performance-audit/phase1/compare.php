<?php

// Offline only. Preserve the original audit results and compare labeled runs.
function runs(string $directory): array
{
    $results = [];
    foreach (glob($directory.'/result-*.json') as $file) {
        $row = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        $row['file'] = $file;
        $results[$row['editor'].'-'.$row['blocks'].'-'.$row['mode'].'-'.($row['instrumented'] ? 'profile' : 'plain')] = $row;
    }

    return $results;
}
function metric(array $row, string $method, string $field = 'inclusive_ms'): float|int
{
    return $row['metrics'][$method][$field] ?? 0;
}
$before = runs(__DIR__.'/before');
$after = runs(__DIR__.'/after');
$audit = runs(dirname(__DIR__));
$comparison = [];
$lines = ['| Blocks | Change | Before ms | After ms | Reduction | Definitions before/after | Dehydration before/after ms |', '|---:|---|---:|---:|---:|---|---|'];
foreach ($after as $key => $row) {
    $old = $before[$key] ?? null;
    $original = $audit[$key] ?? null;
    $dehydrate = 'Filament\\Forms\\Concerns\\HasState::dehydrateState';
    $definitions = 'App\\Filament\\Resources\\TemplateResource::blockDefinitions';
    $record = [
        'case' => $key, 'before_ms' => $old['total_http_ms'] ?? null, 'after_ms' => $row['total_http_ms'],
        'reduction_percent' => $old ? 100 * (1 - $row['total_http_ms'] / $old['total_http_ms']) : null,
        'original_audit_ms' => $original['total_http_ms'] ?? null,
        'original_audit_reduction_percent' => $original ? 100 * (1 - $row['total_http_ms'] / $original['total_http_ms']) : null,
        'before_definitions' => $old ? metric($old, $definitions, 'count') : null,
        'after_definitions' => $row['instrumented'] ? metric($row, $definitions, 'count') : null,
        'before_dehydration_ms' => $old ? metric($old, $dehydrate, 'outermost_ms') : null,
        'after_dehydration_ms' => $row['instrumented'] ? metric($row, $dehydrate, 'outermost_ms') : null,
        'after_render_ms' => metric($row, 'Livewire\\Mechanisms\\HandleComponents\\HandleComponents::render'),
        'before_query_count' => $old['query_count'] ?? null, 'after_query_count' => $row['query_count'],
        'before_query_ms' => $old['query_ms'] ?? null, 'after_query_ms' => $row['query_ms'],
        'request_bytes' => $row['request_json_bytes'], 'response_bytes' => $row['response_json_bytes'],
        'request_size_unchanged' => $old ? $row['request_json_bytes'] === $old['request_json_bytes'] : null,
        'response_size_unchanged' => $old ? $row['response_json_bytes'] === $old['response_json_bytes'] : null,
        'saved_content_matches' => isset($old['persisted_content_sha256'],$row['persisted_content_sha256']) ? $old['persisted_content_sha256'] === $row['persisted_content_sha256'] : null,
        'new_revisions' => $row['new_revisions'], 'peak_memory_bytes' => $row['peak_memory_bytes'],
        'fixture_sha256' => $row['fixture_sha256'], 'after_file' => basename($row['file']),
    ];
    $comparison[] = $record;
    $lines[] = sprintf('| %d | %s%s | %s | %.2f | %s | %s / %s | %s / %s |',
        $row['blocks'], $row['mode'], $row['instrumented'] ? '' : ' (plain)',
        $record['before_ms'] === null ? '—' : number_format($record['before_ms'], 2), $record['after_ms'],
        $record['reduction_percent'] === null ? '—' : number_format($record['reduction_percent'], 2).'%',
        $record['before_definitions'] ?? '—', $record['after_definitions'] ?? '—',
        $record['before_dehydration_ms'] === null ? '—' : number_format($record['before_dehydration_ms'], 2),
        $record['after_dehydration_ms'] === null ? '—' : number_format($record['after_dehydration_ms'], 2));
}
file_put_contents(__DIR__.'/comparison.json', json_encode($comparison, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
file_put_contents(__DIR__.'/comparison.md', implode(PHP_EOL, $lines).PHP_EOL);
echo implode(PHP_EOL, $lines).PHP_EOL;
$versions = json_decode(file_get_contents(dirname(__DIR__).'/versions.json'), true);
$unchanged = [];
$root = dirname(__DIR__, 3);
foreach ($versions['source_sha256'] as $path => $sha) {
    if (str_starts_with($path, 'vendor/') || str_starts_with($path, 'app/CMS/') || str_starts_with($path, 'app/Models/') || str_starts_with($path, 'resources/')) {
        $unchanged[$path] = hash_file('sha256', $root.'/'.$path) === $sha;
    }
}
file_put_contents(__DIR__.'/boundary-verification.json',json_encode($unchanged,JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
