<?php

// Private credential delivery to the dump client; never print connection values or exceptions.
declare(strict_types=1);

try {
    $operation = $argv[1] ?? '';
    $root = realpath($argv[2] ?? '');
    if (! $root || ! is_file($root.'/artisan')) { throw new RuntimeException; }
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';
    if ($operation === 'prepare') {
        // Load existing config/cache without booting providers or opening database connections.
        (new Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables)->bootstrap($app);
        (new Illuminate\Foundation\Bootstrap\LoadConfiguration)->bootstrap($app);
        $config = $app['config'];
        if ($config->get('app.env') !== 'production' || $config->get('app.debug')
            || ! $config->get('king-mcp.enabled') || ! $config->get('king-mcp.remote.enabled')
            || ! is_string($config->get('king-mcp.installation_id')) || strlen($config->get('king-mcp.installation_id')) < 16
            || ! str_starts_with((string) $config->get('app.url'), 'https://')
            || rtrim((string) $config->get('app.url'), '/') !== $config->get('king-mcp.remote.origin')) {
            throw new RuntimeException;
        }
        $connection = $config->get('database.connections.'.$config->get('database.default'));
        $connection = (new Illuminate\Database\ConfigurationUrlParser)->parseConfiguration($connection);
        if (! in_array($connection['driver'] ?? '', ['mysql', 'mariadb'], true)) { throw new RuntimeException; }
        $backup = realpath($argv[3] ?? '');
        if (! $backup || str_starts_with($backup.'/', $root.'/')) { throw new RuntimeException; }
        $values = ['user' => $connection['username'] ?? '', 'password' => $connection['password'] ?? '', 'default-character-set' => 'utf8mb4'];
        if (! empty($connection['unix_socket'])) { $values['socket'] = $connection['unix_socket']; }
        else { $values['host'] = $connection['host'] ?? '127.0.0.1'; $values['port'] = $connection['port'] ?? 3306; }
        foreach (['MYSQL_ATTR_SSL_CA' => 'ssl-ca', 'MYSQL_ATTR_SSL_CERT' => 'ssl-cert', 'MYSQL_ATTR_SSL_KEY' => 'ssl-key', 'MYSQL_ATTR_SSL_CIPHER' => 'ssl-cipher'] as $constant => $option) {
            $key = 'PDO::'.$constant;
            if (defined($key) && isset($connection['options'][constant($key)])) { $values[$option] = $connection['options'][constant($key)]; }
        }
        $bytes = "[client]\n";
        foreach ($values as $key => $value) {
            if (! is_scalar($value) || str_contains((string) $value, "\0")) { throw new RuntimeException; }
            $bytes .= $key.'="'.str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '\\n', '\\r'], (string) $value)."\"\n";
        }
        umask(0077);
        if (file_put_contents($backup.'/mysql-client.cnf', $bytes) === false
            || file_put_contents($backup.'/database-name.txt', $connection['database']."\n") === false) { throw new RuntimeException; }
        // Non-secret deployment settings come from this installation, never a site-specific domain.
        if (file_put_contents($backup.'/oauth-environment.json', json_encode([
            'canonical_origin' => rtrim((string) $config->get('app.url'), '/'),
            'allowed_origins' => $config->get('king-mcp.remote.allowed_origins', []),
        ], JSON_THROW_ON_ERROR)) === false) { throw new RuntimeException; }
        chmod($backup.'/mysql-client.cnf', 0600);
        chmod($backup.'/database-name.txt', 0600);
        chmod($backup.'/oauth-environment.json', 0600);
        echo "Private dump configuration prepared from existing Production settings.\n";
    } elseif ($operation === 'revoke-oauth') {
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        if (Illuminate\Support\Facades\Schema::hasColumn('king_mcp_tokens', 'oauth_connection_id')) {
            Illuminate\Support\Facades\DB::transaction(function (): void {
                $installation = config('king-mcp.installation_id');
                Illuminate\Support\Facades\DB::table('king_mcp_tokens')->where('installation_id', $installation)
                    ->whereNotNull('oauth_connection_id')->whereNull('revoked_at')->update(['revoked_at' => now()]);
                Illuminate\Support\Facades\DB::table('king_ai_connections')->where('installation_id', $installation)
                    ->whereNull('revoked_at')->update(['revoked_at' => now()]);
            });
        }
        echo "OAuth credentials revoked; legacy Bearer credentials retained.\n";
    } else { throw new RuntimeException; }
} catch (Throwable) {
    fwrite(STDERR, "Database deployment operation stopped. Check existing Production configuration/permissions privately; no connection details were printed.\n");
    exit(1);
}
