<?php
// run_migrations.php - aplica migrations SQL simples usando PDO from config.php
require_once __DIR__ . '/config.php';

$sqlFile = __DIR__ . '/migrations/create_certificate_jobs.sql';
if (!is_file($sqlFile)) {
    echo "Migration file not found: $sqlFile\n";
    exit(1);
}

$sql = file_get_contents($sqlFile);
if ($sql === false) {
    echo "Failed to read migration file\n";
    exit(1);
}

try {
    $pdo->exec($sql);
    echo "Migration applied successfully.\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    exit(2);
}

return 0;
