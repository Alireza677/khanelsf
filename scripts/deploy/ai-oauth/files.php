<?php

// Package operations only. Never boot Laravel or print file contents / environment values.
declare(strict_types=1);

function stop(string $message): never
{
    fwrite(STDERR, $message."\n");
    exit(1);
}

function localPath(string $root, string $relative): string
{
    if (! preg_match('~\A(?:app/|config/|database/migrations/|resources/views/)[A-Za-z0-9_./-]+\z~D', $relative)
        || str_contains($relative, '..')) {
        stop('Invalid payload path.');
    }
    $target = $root.'/'.$relative;
    $ancestor = dirname($target);
    while (! file_exists($ancestor)) {
        $ancestor = dirname($ancestor);
    }
    $resolved = realpath($ancestor);
    if ($resolved !== $root && ! str_starts_with((string) $resolved, $root.'/') || is_link($target)) {
        stop('Payload would follow a symlink outside its root.');
    }

    return $target;
}

function sourceDirectory(string $directory, ?string $owner): void
{
    if (is_dir($directory)) {
        return;
    }
    sourceDirectory(dirname($directory), $owner);
    if (! mkdir($directory, 0755) || ! chmod($directory, 0755)) {
        stop('Unable to create readable source directory.');
    }
    // mkdir's mode is reduced by the deploy script's umask 077; chmod must be explicit.
    // Only directories created for payload source are changed; private backups stay private.
    if ($owner !== null) {
        $account = posix_getpwnam($owner);
        if ($account === false || ! chown($directory, $owner) || ! chgrp($directory, $account['gid'])) {
            stop('Unable to assign source directory ownership.');
        }
    }
}

function replaceFile(string $path, string $bytes, ?string $owner = null): void
{
    sourceDirectory(dirname($path), $owner);
    $previous = is_file($path) ? stat($path) : null;
    $temporary = tempnam(dirname($path), '.king-oauth-');
    if ($temporary === false || file_put_contents($temporary, $bytes) !== strlen($bytes)) {
        stop('Unable to write source file.');
    }
    chmod($temporary, $previous ? $previous['mode'] & 0777 : 0644);
    if ($previous) {
        chown($temporary, $previous['uid']);
        chgrp($temporary, $previous['gid']);
    } elseif ($owner !== null) {
        chown($temporary, $owner);
        $account = posix_getpwnam($owner);
        if ($account === false) { stop('Unknown application account.'); }
        chgrp($temporary, $account['gid']);
    }
    if (! rename($temporary, $path)) { stop('Unable to install source file.'); }
}

function environmentValue(string $contents, string $key, string $value): string
{
    $seen = false;
    $line = $key.'='.$value;
    $updated = preg_replace_callback('/^[\t ]*(?:export[\t ]+)?'.preg_quote($key, '/').'[\t ]*=[^\r\n]*/m',
        function () use (&$seen, $line): string {
            if ($seen) { return ''; }
            $seen = true;
            return $line;
        }, $contents);

    return $seen ? $updated : rtrim($updated, "\r\n")."\n".$line."\n";
}

try {
    [$script, $operation, $root, $bundle] = $argv + [null, null, null, null];
    $root = realpath((string) $root);
    $bundle = realpath((string) $bundle);
    if (! $root || $root === '/' || ! $bundle || ! is_file($root.'/artisan')) { stop('Invalid application/package root.'); }
    $manifest = json_decode(file_get_contents($bundle.'/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
    if (in_array($operation, ['enable', 'disable'], true)) {
        $envFile = realpath($root.'/.env');
        if ($envFile === false) { stop('Existing Production environment file is required.'); }
        $original = file_get_contents($envFile);
        $updated = environmentValue($original, 'KING_MCP_OAUTH_ENABLED', $operation === 'enable' ? 'true' : 'false');
        if ($operation === 'enable') {
            $settings = json_decode(file_get_contents($argv[4] ?? ''), true, flags: JSON_THROW_ON_ERROR);
            $origin = $settings['canonical_origin'] ?? null;
            if (! is_string($origin) || ! preg_match('~\Ahttps://(?:[a-zA-Z0-9.-]+|\[[0-9a-fA-F:]+\])(?::[0-9]{1,5})?\z~D', $origin)) {
                stop('Validated canonical deployment origin is required.');
            }
            require_once $root.'/vendor/autoload.php';
            $environment = Dotenv\Dotenv::parse($original);
            // Prefer the actual env value, even if an older config cache is still present.
            $origins = array_key_exists('KING_MCP_ALLOWED_ORIGINS', $environment)
                ? explode(',', $environment['KING_MCP_ALLOWED_ORIGINS']) : ($settings['allowed_origins'] ?? []);
            if (! is_array($origins)) { stop('Invalid existing allowed origins.'); }
            $origins = array_values(array_filter(array_map('trim', $origins), fn ($value) => $value !== ''));
            $origins[] = $origin;
            $origins = array_values(array_unique($origins));
            foreach ($origins as $allowed) {
                if (! preg_match('~\Ahttps?://(?:[a-zA-Z0-9.-]+|\[[0-9a-fA-F:]+\])(?::[0-9]{1,5})?\z~D', $allowed)) {
                    stop('Existing allowed origins require private operator review.');
                }
            }
            $updated = environmentValue($updated, 'KING_MCP_ALLOWED_ORIGINS', '"'.implode(',', $origins).'"');
        }
        // Preserve a shared .env symlink and the ownership/mode of its real destination.
        replaceFile($envFile, $updated);
        echo $operation === 'enable'
            ? "OAuth enabled and canonical origin included; existing allowed origins and other environment settings retained.\n"
            : "Only KING_MCP_OAUTH_ENABLED changed; all other environment settings retained.\n";
        exit;
    }
    if ($operation === 'verify') {
        foreach ($manifest['anchors'] as $entry) {
            $path = $root.'/'.$entry['path'];
            if (! is_file($path) || hash_file('sha256', $path) !== $entry['sha256']) {
                stop('Deployment baseline differs at '.$entry['path'].'; no files or schema changed.');
            }
        }
        foreach ($manifest['files'] as $entry) {
            $target = localPath($root, $entry['path']);
            $current = is_file($target) ? hash_file('sha256', $target) : null;
            if ($current !== $entry['before_sha256'] && $current !== $entry['sha256']) {
                stop('Unexpected existing source at '.$entry['path'].'; no files or schema changed.');
            }
            if (hash_file('sha256', $bundle.'/payload/'.$entry['path']) !== $entry['sha256']) {
                stop('Package checksum mismatch.');
            }
        }
        echo 'Package base matches the confirmed C2 release and expected changed files.' . "\n";
    } elseif ($operation === 'snapshot') {
        $backup = $argv[4] ?? '';
        $snapshot = ['target_commit' => $manifest['target_commit'], 'files' => []];
        foreach ($manifest['files'] as $entry) {
            $source = localPath($root, $entry['path']);
            $exists = is_file($source);
            $snapshot['files'][] = ['path' => $entry['path'], 'existed' => $exists];
            if ($exists) {
                $target = $backup.'/source/'.$entry['path'];
                if (! is_dir(dirname($target))) { mkdir(dirname($target), 0700, true); }
                if (! copy($source, $target)) { stop('Unable to back up original source.'); }
                chmod($target, 0600);
            }
        }
        if (! copy($root.'/.env', $backup.'/.env.before')) { stop('Unable to back up Production environment.'); }
        chmod($backup.'/.env.before', 0600);
        file_put_contents($backup.'/snapshot.json', json_encode($snapshot, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
        echo 'Original changed files and Production environment backed up privately.' . "\n";
    } elseif ($operation === 'install') {
        $owner = $argv[4] ?? null;
        foreach ($manifest['files'] as $entry) {
            replaceFile(localPath($root, $entry['path']), file_get_contents($bundle.'/payload/'.$entry['path']), $owner);
        }
        replaceFile($root.'/.king-ai-oauth-release.json', json_encode([
            'base_commit' => $manifest['base_commit'], 'source_commit' => $manifest['target_commit'],
        ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), $owner);
        echo 'Only the manifest payload was installed; environment, vendor, assets and content retained.' . "\n";
    } elseif ($operation === 'restore') {
        $backup = $argv[4] ?? '';
        $snapshot = json_decode(file_get_contents($backup.'/snapshot.json'), true, flags: JSON_THROW_ON_ERROR);
        if ($snapshot['target_commit'] !== $manifest['target_commit']) { stop('Backup belongs to another package.'); }
        // Check all files before restoring any; never discard an operator's subsequent source edits.
        $entries = array_column($manifest['files'], null, 'path');
        foreach ($snapshot['files'] as $entry) {
            $target = localPath($root, $entry['path']);
            if (is_file($target) && hash_file('sha256', $target) !== $entries[$entry['path']]['sha256']
                && hash_file('sha256', $target) !== $entries[$entry['path']]['before_sha256']) {
                stop('Source changed after update: '.$entry['path'].'; maintenance retained.');
            }
        }
        foreach ($snapshot['files'] as $entry) {
            $target = localPath($root, $entry['path']);
            if ($entry['existed']) {
                replaceFile($target, file_get_contents($backup.'/source/'.$entry['path']));
            } elseif (is_file($target)) {
                $quarantine = $backup.'/rollback-removed/'.$entry['path'];
                if (! is_dir(dirname($quarantine))) { mkdir(dirname($quarantine), 0700, true); }
                if (! rename($target, $quarantine)) { stop('Unable to quarantine added source file.'); }
            }
        }
        replaceFile($root.'/.king-ai-oauth-release.json', json_encode(['source_commit' => $manifest['base_commit'], 'oauth' => 'rolled_back'], JSON_THROW_ON_ERROR));
    } else { stop('Unknown operation.'); }
} catch (Throwable) {
    // Neither filesystem contents nor environment/SQL exception messages may reach deployment logs.
    stop('Package operation failed. No secret details were printed. Keep the private backup and maintenance mode.');
}
