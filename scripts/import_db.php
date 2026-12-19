<?php
/**
 * CLI script to import database.sql into the configured MySQL database.
 * Usage: php scripts/import_db.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once dirname(__DIR__) . '/config/db.php';

$sqlFile = dirname(__DIR__) . '/database.sql';
if (!is_file($sqlFile)) {
    fwrite(STDERR, "database.sql not found at {$sqlFile}\n");
    exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false) {
    fwrite(STDERR, "Failed to read database.sql\n");
    exit(1);
}

try {
    $pdo = getPDO();
    $pdo->exec($sql);
    echo "Successfully imported database.sql into " . (getenv('DB_NAME') ?: 'staysafe') . ".\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Import failed: " . $e->getMessage() . "\n");
    exit(1);
}
