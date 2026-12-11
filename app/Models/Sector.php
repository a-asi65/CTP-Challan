<?php
// app/Models/Sector.php

namespace App\Models;

use App\Core\Database;

class Sector
{
    public static function all(): array
    {
        $sql = "SELECT s.*, c.circle_name, c.circle_code, COUNT(o.id) as officer_count 
                FROM `sectors` s 
                LEFT JOIN `circles` c ON s.circle_id = c.id 
                LEFT JOIN `officers` o ON o.current_sector_id = s.id 
                GROUP BY s.id, c.circle_name, c.circle_code 
                ORDER BY s.sector_name ASC";
        $rows = Database::query($sql);
        foreach ($rows as &$row) {
            $row['name'] = $row['sector_name'];
            $row['code'] = $row['sector_code'];
        }
        return $rows;
    }

    public static function findById(int $id): ?array
    {
        $sql = "SELECT s.*, c.circle_name, c.circle_code 
                FROM `sectors` s 
                LEFT JOIN `circles` c ON s.circle_id = c.id 
                WHERE s.id = :id";
        $row = Database::fetchOne($sql, [':id' => $id]);
        if ($row) {
            $row['name'] = $row['sector_name'];
            $row['code'] = $row['sector_code'];
        }
        return $row;
    }

    public static function getByCircleId(int $circleId): array
    {
        $sql = "SELECT s.*, c.circle_name, c.circle_code 
                FROM `sectors` s 
                JOIN `circles` c ON s.circle_id = c.id 
                WHERE s.circle_id = :circle_id AND s.status = 'ACTIVE' 
                ORDER BY s.sector_name ASC";
        $rows = Database::query($sql, [':circle_id' => $circleId]);
        foreach ($rows as &$row) {
            $row['name'] = $row['sector_name'];
            $row['code'] = $row['sector_code'];
        }
        return $rows;
    }

    public static function findByName(string $name): ?array
    {
        $term = trim($name);
        $row = Database::fetchOne("SELECT * FROM `sectors` WHERE LOWER(`sector_name`) = LOWER(:term1) OR LOWER(`sector_code`) = LOWER(:term2)", [
            ':term1' => $term,
            ':term2' => $term
        ]);
        if ($row) {
            $row['name'] = $row['sector_name'];
            $row['code'] = $row['sector_code'];
        }
        return $row;
    }

    public static function generateUniqueSectorCode(string $sectorName): string
    {
        $cleanName = strtoupper(preg_replace('/[^A-Za-z]/', '', $sectorName));
        $prefix = 'SEC-' . (substr($cleanName, 0, 3) ?: 'FSD');

        $seq = 10;
        do {
            $candidate = $prefix . sprintf('%02d', $seq++);
        } while (self::findByName($candidate) !== null);

        return $candidate;
    }

    public static function create(array $data): int
    {
        $name = trim($data['sector_name'] ?? $data['name'] ?? '');
        $code = strtoupper(trim($data['sector_code'] ?? $data['code'] ?? ''));

        if ($code === '') {
            $code = self::generateUniqueSectorCode($name);
        }

        $sql = "INSERT INTO `sectors` (`sector_name`, `sector_code`, `circle_id`, `status`) 
                VALUES (:name, :code, :circle_id, :status)";
        Database::execute($sql, [
            ':name' => $name,
            ':code' => $code,
            ':circle_id' => !empty($data['circle_id']) ? (int)$data['circle_id'] : null,
            ':status' => strtoupper($data['status'] ?? 'ACTIVE')
        ]);
        return (int)Database::lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $name = trim($data['sector_name'] ?? $data['name'] ?? '');
        $code = strtoupper(trim($data['sector_code'] ?? $data['code'] ?? ''));

        $sql = "UPDATE `sectors` SET `sector_name` = :name, `sector_code` = :code, `circle_id` = :circle_id, `status` = :status WHERE `id` = :id";
        return Database::execute($sql, [
            ':id' => $id,
            ':name' => $name,
            ':code' => $code,
            ':circle_id' => !empty($data['circle_id']) ? (int)$data['circle_id'] : null,
            ':status' => strtoupper($data['status'] ?? 'ACTIVE')
        ]);
    }
}
