<?php

// Local read-only verification. Prints hashes/counts, never content or credentials.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    $connection = DB::connection();
    $settings = $connection->getConfig();
    if (! app()->environment('local') || $connection->getDriverName() !== 'mysql'
        || ($settings['host'] ?? '') !== '127.0.0.1' || (string) ($settings['port'] ?? '') !== '3306'
        || $connection->getDatabaseName() !== 'noor' || ! empty($settings['unix_socket'])) {
        throw new RuntimeException();
    }
    $pdo = $connection->getPdo();
    $pdo->exec('START TRANSACTION READ ONLY');
    $snapshot = [];
    foreach (['pages', 'templates', 'media', 'media_usages', 'settings', 'forms', 'projects', 'products', 'services'] as $table) {
        $exists = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $exists->execute([$table]);
        if (! $exists->fetchColumn()) {
            continue;
        }
        $rows = $pdo->query('SELECT * FROM `'.$table.'`')->fetchAll(PDO::FETCH_ASSOC);
        $digests = array_map(fn ($row) => hash('sha256', json_encode($row, JSON_THROW_ON_ERROR)), $rows);
        sort($digests);
        $snapshot[$table] = ['count' => count($rows), 'sha256' => hash('sha256', implode('', $digests))];
    }
    $pdo->rollBack();
    echo json_encode($snapshot, JSON_THROW_ON_ERROR);
} catch (Throwable) {
    // Do not render exception messages, SQL, bindings, or a Laravel debug page.
    fwrite(STDERR, "Local content fingerprint unavailable; details withheld.\n");
    exit(1);
}
