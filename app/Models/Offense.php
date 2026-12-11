<?php
// app/Models/Offense.php

namespace App\Models;

use App\Core\Database;

class Offense
{
    public static function all(): array
    {
        return Database::query("SELECT * FROM `offenses` ORDER BY `name` ASC");
    }

    public static function findById(int $id): ?array
    {
        return Database::fetchOne("SELECT * FROM `offenses` WHERE `id` = :id", [':id' => $id]);
    }

    public static function findByNameOrCode(string $nameOrCode): ?array
    {
        $term = trim($nameOrCode);
        return Database::fetchOne("SELECT * FROM `offenses` WHERE LOWER(`name`) = LOWER(:term) OR LOWER(`code`) = LOWER(:term)", [
            ':term' => $term
        ]);
    }

    public static function create(array $data): int
    {
        $sql = "INSERT INTO `offenses` (`code`, `name`, `category`, `default_fine`, `status`) 
                VALUES (:code, :name, :category, :default_fine, :status)";
        Database::execute($sql, [
            ':code' => strtoupper($data['code']),
            ':name' => trim($data['name']),
            ':category' => $data['category'] ?? 'General Violation',
            ':default_fine' => $data['default_fine'] ?? 500.00,
            ':status' => $data['status'] ?? 'active'
        ]);
        return (int)Database::lastInsertId();
    }
}
