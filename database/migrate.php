<?php
// database/migrate.php

require_once __DIR__ . '/../vendor/autoload.php';

$config = require __DIR__ . '/../config/database.php';

echo "=======================================================\n";
echo "City Traffic Police Faisalabad - Migration Runner\n";
echo "=======================================================\n\n";

try {
    // 1. Connect to MySQL without dbname first
    $dsnNoDb = sprintf("mysql:host=%s;port=%d;charset=%s", $config['host'], $config['port'], $config['charset']);
    $pdo = new PDO($dsnNoDb, $config['username'], $config['password'], $config['options']);
    
    $dbname = $config['dbname'];
    $pdo->exec("DROP DATABASE IF EXISTS `$dbname`");
    $pdo->exec("CREATE DATABASE `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "[✓] Database `$dbname` fresh initialized.\n";

    // 2. Connect with database selected
    $dsnWithDb = sprintf("mysql:host=%s;port=%d;dbname=%s;charset=%s", $config['host'], $config['port'], $dbname, $config['charset']);
    $pdo = new PDO($dsnWithDb, $config['username'], $config['password'], $config['options']);

    // 3. Execute Migration SQL Files in sorted order
    $migrationsDir = __DIR__ . '/migrations';
    $migrationFiles = glob($migrationsDir . '/*.sql');
    sort($migrationFiles);

    echo "\nRunning Migrations:\n";
    foreach ($migrationFiles as $file) {
        $filename = basename($file);
        $sql = file_get_contents($file);
        $pdo->exec($sql);
        echo "  - [✓] Executed: {$filename}\n";
    }

    // 4. Execute Seeder SQL Files in sorted order
    $seedersDir = __DIR__ . '/seeders';
    $seederFiles = glob($seedersDir . '/*.sql');
    sort($seederFiles);

    echo "\nRunning Seeders:\n";
    foreach ($seederFiles as $file) {
        $filename = basename($file);
        $sql = file_get_contents($file);
        $pdo->exec($sql);
        echo "  - [✓] Executed: {$filename}\n";
    }

    // 5. Update user password hashes properly
    $passwordHash = password_hash('password123', PASSWORD_BCRYPT);
    $stmt = $pdo->prepare("UPDATE `users` SET `password` = :pass");
    $stmt->execute([':pass' => $passwordHash]);
    echo "\n[✓] User credentials initialized (Default Password for all seeded users: password123).\n";

    echo "\n=======================================================\n";
    echo "[✓] ALL MIGRATIONS AND SEEDERS COMPLETED SUCCESSFULLY!\n";
    echo "=======================================================\n";
} catch (PDOException $e) {
    echo "\n[✗] Migration Failed: " . $e->getMessage() . "\n";
    exit(1);
}
