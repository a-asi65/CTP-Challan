<?php
// app/Models/Challan.php

namespace App\Models;

use App\Core\Database;

class Challan
{
    public static function findById(int $id): ?array
    {
        $sql = "SELECT c.*, s.sector_name, o.officer_name, o.badge_number 
                FROM `challans` c 
                JOIN `sectors` s ON c.sector_id = s.id 
                JOIN `officers` o ON c.officer_id = o.id 
                WHERE c.id = :id";
        return Database::fetchOne($sql, [':id' => $id]);
    }

    public static function countByBatch(int $batchId): int
    {
        $row = Database::fetchOne("SELECT COUNT(*) as cnt FROM `challans` WHERE `import_batch_id` = :batch_id", [':batch_id' => $batchId]);
        return (int)($row['cnt'] ?? 0);
    }
}
