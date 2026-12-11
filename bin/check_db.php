<?php
// bin/check_db.php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\Database;

$pdo = Database::getInstance();
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

echo "Current Database Summary:\n";
echo "----------------------------------------\n";
foreach ($tables as $t) {
    $count = $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
    echo str_pad($t, 20) . ": " . $count . " rows\n";
}
