<?php
/**
 * Applies schema.sql to the configured database.
 * Run from the CLI:  php init_db.php
 */
require __DIR__ . '/db.php';

$sql = file_get_contents(__DIR__ . '/schema.sql');
if ($sql === false) {
    fwrite(STDERR, "Cannot read schema.sql\n");
    exit(1);
}

try {
    db()->exec($sql);
    echo "Database initialised successfully.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'DB init failed: ' . $e->getMessage() . "\n");
    exit(1);
}
