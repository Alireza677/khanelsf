<?php

// Run from the extracted release outside public. Read-only, no app boot or DB access.
$root = realpath($argv[1] ?? '');
if ($root !== '/var/www/shiften') {
    fwrite(STDERR, "Only /var/www/shiften is allowed.\n");
    exit(1);
}
$release = dirname(__DIR__);
$manifest = json_decode(file_get_contents($release.'/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
$errors = [];
foreach ($manifest['files'] as $name => $hashes) {
    if (str_contains($name, '..') || str_starts_with($name, '/') || str_contains($name, '\\')) {
        throw new RuntimeException('Unsafe manifest path.');
    }
    $payload = $release.'/payload/'.$name;
    if (! is_file($payload) || ! hash_equals($hashes['sha256'], hash_file('sha256', $payload))) {
        $errors[] = 'Payload mismatch: '.$name;

        continue;
    }
    $target = $root.'/'.$name;
    $ancestor = dirname($target);
    while (! file_exists($ancestor)) {
        $ancestor = dirname($ancestor);
    }
    if (realpath($ancestor) !== $root && ! str_starts_with(realpath($ancestor), $root.'/')) {
        $errors[] = 'Unsafe parent: '.$name;

        continue;
    }
    if (is_link($target) || (file_exists($target) && ! str_starts_with(realpath($target), $root.'/'))) {
        $errors[] = 'Unsafe destination: '.$name;

        continue;
    }
    $actual = is_file($target) ? hash_file('sha256', $target) : null;
    // Already-applied files are allowed. Unknown server edits are never overwritten silently.
    if ($actual !== $hashes['base_sha256'] && $actual !== $hashes['sha256']) {
        $errors[] = 'Server differs from reviewed source: '.$name;
    }
}
if ($errors) {
    fwrite(STDERR, implode("\n", $errors)."\nStop and reconcile these files before deployment.\n");
    exit(1);
}
echo 'Source and release checksums verified. Baseline: '.$manifest['base_commit'].PHP_EOL;
