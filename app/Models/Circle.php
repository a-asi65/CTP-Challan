<?php
// app/Models/Circle.php

namespace App\Models;

use App\Core\Database;

class Circle
{
    public static function all(): array
    {
        $sql = "SELECT c.*, COUNT(s.id) as sector_count 
                FROM `circles` c 
                LEFT JOIN `sectors` s ON s.circle_id = c.id 
                GROUP BY c.id 
                ORDER BY c.circle_name ASC";
        return Database::query($sql);
    }

    public static function findById(int $id): ?array
    {
        return Database::fetchOne("SELECT * FROM `circles` WHERE `id` = :id", [':id' => $id]);
    }

    public static function findByNameOrCode(string $nameOrCode): ?array
    {
        $term = trim($nameOrCode);
        return Database::fetchOne("SELECT * FROM `circles` WHERE LOWER(`circle_name`) = LOWER(:term) OR LOWER(`circle_code`) = LOWER(:term)", [
            ':term' => $term
        ]);
    }

    public static function create(array $data): int
    {
        $sql = "INSERT INTO `circles` (`circle_name`, `circle_code`, `status`) VALUES (:name, :code, :status)";
        Database::execute($sql, [
            ':name' => trim($data['circle_name']),
            ':code' => strtoupper(trim($data['circle_code'])),
            ':status' => $data['status'] ?? 'ACTIVE'
        ]);
        return (int)Database::lastInsertId();
    }
}
