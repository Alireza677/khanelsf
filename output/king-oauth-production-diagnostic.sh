#!/usr/bin/env bash
set +x
set -euo pipefail
cd /var/www/khanelsf
printf '=== OAUTH PRODUCTION DIAGNOSTIC ===\n'
hostname
date -u '+UTC=%Y-%m-%dT%H:%M:%SZ'
/usr/bin/php8.4 -d display_errors=0 -d log_errors=0 <<'PHP'
<?php
$stage = 'config';
try {
    require getcwd().'/vendor/autoload.php';
    $app = require getcwd().'/bootstrap/app.php';
    (new Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables)->bootstrap($app);
    (new Illuminate\Foundation\Bootstrap\LoadConfiguration)->bootstrap($app);
    $cfg = $app['config'];
    $emit = static function ($label, $data) { echo $label.'='.json_encode($data, JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL; };
    $emit('runtime', ['php'=>PHP_VERSION,'config_cached'=>$app->configurationIsCached(),'app_url'=>$cfg->get('app.url'),'oauth_enabled'=>$cfg->get('king-mcp.oauth.enabled'),'remote_enabled'=>$cfg->get('king-mcp.remote.enabled'),'access_minutes'=>$cfg->get('king-mcp.oauth.access_minutes'),'connection_days'=>$cfg->get('king-mcp.oauth.connection_days'),'emergency_disabled'=>is_file('storage/framework/king-mcp-remote.disabled')]);
    foreach (['laravel/framework','laravel/mcp'] as $name) { $emit('package', [$name=>Composer\InstalledVersions::getPrettyVersion($name)]); }
    foreach (['app/AI/OAuth/OAuthConnectionService.php','app/Http/Controllers/KingOAuthController.php','app/Mcp/Security/McpAccess.php','app/Providers/KingMcpServiceProvider.php','config/king-mcp.php'] as $file) { $emit('sha256', [$file=>hash_file('sha256',$file)]); }
    $svc = file_get_contents('app/AI/OAuth/OAuthConnectionService.php');
    $provider = file_get_contents('app/Providers/KingMcpServiceProvider.php');
    $emit('source_markers', ['refresh_resource_fallback'=>str_contains($svc, "array_key_exists('resource', \$input)"),'nullable_expiry'=>str_contains($svc, 'expires_at?->isFuture()'),'mcp_challenge_exclusion'=>str_contains($provider,'withoutMiddleware(\\Laravel\\Mcp\\Server\\Middleware\\AddWwwAuthenticateHeader::class)')]);
    $stage = 'database-config';
    $con = (new Illuminate\Database\ConfigurationUrlParser)->parseConfiguration($cfg->get('database.connections.'.$cfg->get('database.default')));
    $con = array_replace($con, $con['write'] ?? []);
    if (!in_array($con['driver'] ?? '', ['mysql','mariadb'], true)) { throw new RuntimeException; }
    $host = is_array($con['host'] ?? null) ? $con['host'][0] : ($con['host'] ?? '127.0.0.1');
    $dsn = !empty($con['unix_socket']) ? 'mysql:unix_socket='.$con['unix_socket'] : 'mysql:host='.$host.';port='.($con['port'] ?? 3306);
    $options = $con['options'] ?? []; $options[PDO::ATTR_ERRMODE]=PDO::ERRMODE_EXCEPTION; $options[PDO::ATTR_TIMEOUT]=5;
    $stage = 'database-connect';
    $pdo = new PDO($dsn.';dbname='.$con['database'].';charset=utf8mb4', $con['username'], $con['password'], $options);
    unset($con,$options,$dsn,$host);
    foreach ([
        'db_clock'=>"SELECT UTC_TIMESTAMP() AS clock_utc, NOW() AS clock_db, @@session.time_zone AS session_timezone",
        'migration'=>"SELECT migration FROM migrations WHERE migration='2026_12_15_000001_allow_persistent_king_oauth_connections'",
        'connections'=>"SELECT id,provider,authorized_at,connected_at,last_activity_at,expires_at,revoked_at FROM king_ai_connections ORDER BY id DESC LIMIT 6",
        'refreshes'=>"SELECT id,connection_id,created_at,used_at,expires_at FROM king_oauth_artifacts WHERE kind='refresh' ORDER BY id DESC LIMIT 12",
        'access_tokens'=>"SELECT id,oauth_connection_id,created_at,expires_at,revoked_at FROM king_mcp_tokens WHERE oauth_connection_id IS NOT NULL ORDER BY id DESC LIMIT 12"
    ] as $label=>$sql) { $stage='database-query-'.$label; $emit($label,$pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC)); }
    $stage = 'audit';
    if (is_readable('storage/logs/king-mcp-audit.log')) {
        $rows=[]; $file=new SplFileObject('storage/logs/king-mcp-audit.log'); $file->seek(PHP_INT_MAX); $last=$file->key(); $file->seek(max(0,$last-1500));
        while (!$file->eof()) { $line=$file->fgets(); if (!preg_match('/\{.*\}/',$line,$m)) {continue;} $row=json_decode($m[0],true); if (is_array($row) && str_starts_with($row['event']??'','oauth_')) { $rows[]=['time'=>substr($line,0,21),'event'=>$row['event'],'token_id'=>$row['token_id']??null]; } }
        $emit('oauth_audit',array_slice($rows,-15));
    }
} catch (Throwable $e) {
    echo 'DIAGNOSTIC_FAILED_STAGE='.$stage.PHP_EOL;
    echo 'ERROR_CLASS='.get_class($e).PHP_EOL;
    if ($e instanceof PDOException) { echo 'SQLSTATE='.($e->errorInfo[0] ?? $e->getCode()).PHP_EOL.'DRIVER_CODE='.($e->errorInfo[1] ?? 'unknown').PHP_EOL; }
    exit(1);
}
PHP
printf '\n=== RECENT TOKEN ENDPOINT STATUS; NO REQUEST BODIES ===\n'
find /var/log/nginx -maxdepth 1 -type f -name '*access*.log' -exec awk '$7 == "/oauth/king/token" { print $4, $5, $6, $7, "HTTP=" $9 }' {} + | tail -n 25
printf '\n=== END; NO CONFIG OR DATABASE CHANGES ===\n'
