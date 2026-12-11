<?php
// app/Models/ViolationCode.php

namespace App\Models;

use App\Core\Database;

class ViolationCode
{
    public static function all(): array
    {
        return Database::query("SELECT * FROM `violation_codes` ORDER BY `code` ASC");
    }

    public static function search(string $term = ''): array
    {
        $term = trim($term);
        if ($term === '') {
            return self::all();
        }

        if (is_numeric($term)) {
            $sql = "SELECT * FROM `violation_codes` 
                    WHERE `code` = :code_int OR `name` LIKE :term_wild 
                    ORDER BY `code` ASC";
            return Database::query($sql, [
                ':code_int' => (int)$term,
                ':term_wild' => '%' . $term . '%'
            ]);
        }

        $sql = "SELECT * FROM `violation_codes` 
                WHERE `name` LIKE :term_wild 
                ORDER BY `code` ASC";
        return Database::query($sql, [':term_wild' => '%' . $term . '%']);
    }

    public static function findById(int $id): ?array
    {
        return Database::fetchOne("SELECT * FROM `violation_codes` WHERE `id` = :id", [':id' => $id]);
    }

    public static function findByCode(int|string $code): ?array
    {
        $codeInt = (int)$code;
        return Database::fetchOne("SELECT * FROM `violation_codes` WHERE `code` = :code", [':code' => $codeInt]);
    }

    public static function create(array $data): int
    {
        $sql = "INSERT INTO `violation_codes` (`code`, `name`, `status`) 
                VALUES (:code, :name, :status)";
        Database::execute($sql, [
            ':code' => (int)$data['code'],
            ':name' => trim((string)$data['name']),
            ':status' => $data['status'] ?? 'ACTIVE'
        ]);
        return (int)Database::lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $sql = "UPDATE `violation_codes` 
                SET `name` = :name, `updated_at` = NOW() 
                WHERE `id` = :id AND `code` = :code";
        return Database::execute($sql, [
            ':id' => $id,
            ':code' => (int)$data['code'],
            ':name' => trim((string)$data['name']),
        ]);
    }

    public static function getLookupMap(): array
    {
        $rows = self::all();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['code']] = $r;
        }
        return $map;
    }

    public static function getIdLookupMap(): array
    {
        $rows = self::all();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['id']] = $r;
        }
        return $map;
    }
}
