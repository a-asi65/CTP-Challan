<?php
// bin/clear_tables.php

require_once __DIR__ . '/../vendor/autoload.php';

die("Database Protection: Automatic table clearing is permanently disabled to protect live production data.\n");

use App\Core\Database;

echo "=======================================================\n";
echo "City Traffic Police Faisalabad — Clearing Operational Data\n";
echo "=======================================================\n\n";

try {
    $pdo = Database::getInstance();
    
    // Disable Foreign Key Checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0;");

    $tablesToClear = ['challans', 'import_batches', 'audit_logs'];
    
    foreach ($tablesToClear as $t) {
        $pdo->exec("TRUNCATE TABLE `{$t}`;");
        echo "  - [✓] Cleared table: `{$t}`\n";
    }

    // Re-enable Foreign Key Checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1;");

    // Clear uploads directory
    $uploadsDir = __DIR__ . '/../storage/uploads';
    if (is_dir($uploadsDir)) {
        foreach (glob($uploadsDir . '/*') as $file) {
            if (is_file($file) && basename($file) !== '.gitkeep') {
                unlink($file);
            }
        }
    }

    echo "\n=======================================================\n";
    echo "Master Data Status (PRESERVED):\n";
    echo "  - Sectors & Officers Master Data Intact\n";
    echo "=======================================================\n";
    echo "[✓] OPERATIONAL DATA CLEARED SUCCESSFULLY!\n";
    echo "=======================================================\n";
} catch (Exception $e) {
    echo "\n[✗] Error clearing tables: " . $e->getMessage() . "\n";
    exit(1);
}
