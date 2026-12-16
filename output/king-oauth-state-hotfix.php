<?php
// Run with /usr/bin/php8.4 in the existing root SSH session.
// Changes only the panel's connection status; token validation and revocation are unchanged.
$path = '/var/www/khanelsf/app/AI/OAuth/OAuthConnectionService.php';
$baseline = 'd34acddb00e41136f4ea53de298b12df2ca55c0c879b30559816858496d382ca';
$old = <<<'OLD'
        return $live ? 'connected' : 'reauthorize';
OLD;
$old = "\n".$old;
$new = <<<'NEW'
        // An idle client renews on its next request; access expiry alone does not end its grant.
        $refreshable = KingOAuthArtifact::where('connection_id', $connection->id)->where('kind', 'refresh')
            ->where('client_id', $connection->client_id)->where('resource', $connection->resource)->whereNull('used_at')
            ->where(function ($query) use ($connection): void {
                $query->where('expires_at', '>', now());
                if ($connection->expires_at === null) {
                    $query->orWhereNull('expires_at');
                }
            })->exists();

        return $live || $refreshable ? 'connected' : 'reauthorize';
NEW;
$temporary = null;
$failed = false;
try {
    if (!function_exists('posix_geteuid') || posix_geteuid() !== 0 || realpath($path) !== $path) {
        throw new RuntimeException('Unexpected user or application path.');
    }
    if (!hash_equals($baseline, hash_file('sha256', $path))) {
        throw new RuntimeException('Source baseline differs; no change made.');
    }
    $source = file_get_contents($path);
    $updated = str_replace($old, $new, $source, $count);
    if ($count !== 1) { throw new RuntimeException('Unexpected status code; no change made.'); }
    $temporary = tempnam(dirname($path), '.king-oauth-');
    if ($temporary === false || file_put_contents($temporary, $updated, LOCK_EX) !== strlen($updated)) {
        throw new RuntimeException('Cannot stage hotfix.');
    }
    passthru(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($temporary), $status);
    if ($status !== 0) { throw new RuntimeException('Syntax check failed.'); }
    $backup = '/var/backups/khanelsf-oauth-status-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
    if (!mkdir($backup, 0700) || !copy($path, $backup.'/OAuthConnectionService.php') || !chmod($backup.'/OAuthConnectionService.php', 0600)) {
        throw new RuntimeException('Cannot create backup.');
    }
    $stat = stat($path);
    if (!chown($temporary, $stat['uid']) || !chgrp($temporary, $stat['gid']) || !chmod($temporary, $stat['mode'] & 0777)) {
        throw new RuntimeException('Cannot preserve file permissions.');
    }
    if (!hash_equals($baseline, hash_file('sha256', $path)) || !rename($temporary, $path)) {
        throw new RuntimeException('Source changed or replacement failed.');
    }
    $temporary = null;
    echo 'STATUS_HOTFIX_APPLIED_SHA256='.hash_file('sha256', $path).PHP_EOL;
    echo 'BACKUP='.$backup.PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'STOP: '.$e->getMessage().PHP_EOL);
    $failed = true;
} finally {
    if (is_string($temporary) && is_file($temporary)) { unlink($temporary); }
}
exit($failed ? 1 : 0);
