<?php
// app/Models/Officer.php

namespace App\Models;

use App\Core\Database;

class Officer
{
    public static function all(): array
    {
        $sql = "SELECT o.*, s.sector_name, s.sector_code, c.circle_name, c.circle_code,
                       p.posting_start_date as posted_since
                FROM `officers` o 
                LEFT JOIN `sectors` s ON o.current_sector_id = s.id 
                LEFT JOIN `circles` c ON s.circle_id = c.id
                LEFT JOIN `officer_sector_postings` p ON p.officer_id = o.id AND p.status = 'ACTIVE'
                ORDER BY o.officer_name ASC";
        $rows = Database::query($sql);
        foreach ($rows as &$row) {
            $row['name'] = $row['officer_name'];
            $row['belt_no'] = $row['badge_number'];
            $row['rank'] = $row['designation'];
            $row['current_sector_name'] = $row['sector_name'] ?? 'Unassigned';
            $row['current_circle_name'] = $row['circle_name'] ?? 'Unassigned';
        }
        return $rows;
    }

    public static function findById(int $id): ?array
    {
        $sql = "SELECT o.*, s.sector_name, s.sector_code, c.circle_name, c.circle_code,
                       p.posting_start_date as posted_since
                FROM `officers` o 
                LEFT JOIN `sectors` s ON o.current_sector_id = s.id 
                LEFT JOIN `circles` c ON s.circle_id = c.id
                LEFT JOIN `officer_sector_postings` p ON p.officer_id = o.id AND p.status = 'ACTIVE'
                WHERE o.id = :id";
        $row = Database::fetchOne($sql, [':id' => $id]);
        if ($row) {
            $row['name'] = $row['officer_name'];
            $row['belt_no'] = $row['badge_number'];
            $row['rank'] = $row['designation'];
            $row['current_sector_name'] = $row['sector_name'] ?? 'Unassigned';
            $row['current_circle_name'] = $row['circle_name'] ?? 'Unassigned';
        }
        return $row;
    }

    public static function findByBadgeNumber(string $badgeNumber): ?array
    {
        $term = trim($badgeNumber);
        $sql = "SELECT o.*, s.sector_name 
                FROM `officers` o 
                LEFT JOIN `sectors` s ON o.current_sector_id = s.id 
                WHERE LOWER(o.badge_number) = LOWER(:term)";
        $row = Database::fetchOne($sql, [':term' => $term]);
        if ($row) {
            $row['name'] = $row['officer_name'];
            $row['belt_no'] = $row['badge_number'];
            $row['rank'] = $row['designation'];
        }
        return $row;
    }

    public static function findByBadgeOrName(string $badgeOrName): ?array
    {
        $term = trim($badgeOrName);
        $sql = "SELECT o.*, s.sector_name 
                FROM `officers` o 
                LEFT JOIN `sectors` s ON o.current_sector_id = s.id 
                WHERE LOWER(o.badge_number) = LOWER(:term1) OR LOWER(o.officer_name) = LOWER(:term2)";
        $row = Database::fetchOne($sql, [':term1' => $term, ':term2' => $term]);
        if ($row) {
            $row['name'] = $row['officer_name'];
            $row['belt_no'] = $row['badge_number'];
            $row['rank'] = $row['designation'];
        }
        return $row;
    }

    public static function generateUniqueBadgeNumber(string $officerName): string
    {
        $cleanName = strtoupper(preg_replace('/[^A-Za-z]/', '', $officerName));
        $prefix = 'TW-' . (substr($cleanName, 0, 3) ?: 'FSD');

        $seq = 101;
        do {
            $candidate = $prefix . '-' . sprintf('%03d', $seq++);
        } while (self::findByBadgeNumber($candidate) !== null);

        return $candidate;
    }

    public static function create(array $data): int
    {
        $name = trim($data['officer_name'] ?? $data['name'] ?? '');
        $badge = strtoupper(trim($data['badge_number'] ?? $data['belt_no'] ?? ''));

        if ($badge === '') {
            $badge = self::generateUniqueBadgeNumber($name);
        }

        $designation = $data['designation'] ?? $data['rank'] ?? 'Traffic Warden';

        $sql = "INSERT INTO `officers` (`officer_name`, `badge_number`, `designation`, `current_sector_id`, `status`) 
                VALUES (:name, :badge_number, :designation, :sector_id, :status)";
        Database::execute($sql, [
            ':name' => $name,
            ':badge_number' => $badge,
            ':designation' => $designation,
            ':sector_id' => !empty($data['current_sector_id']) ? (int)$data['current_sector_id'] : null,
            ':status' => strtoupper($data['status'] ?? 'ACTIVE')
        ]);
        return (int)Database::lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $name = trim($data['officer_name'] ?? $data['name'] ?? '');
        $badge = strtoupper(trim($data['badge_number'] ?? $data['belt_no'] ?? ''));
        $designation = $data['designation'] ?? $data['rank'] ?? 'Traffic Warden';

        $sql = "UPDATE `officers` SET `officer_name` = :name, `badge_number` = :badge_number, 
                `designation` = :designation, `current_sector_id` = :sector_id, `status` = :status WHERE `id` = :id";
        return Database::execute($sql, [
            ':id' => $id,
            ':name' => $name,
            ':badge_number' => $badge,
            ':designation' => $designation,
            ':sector_id' => !empty($data['current_sector_id']) ? (int)$data['current_sector_id'] : null,
            ':status' => strtoupper($data['status'] ?? 'ACTIVE')
        ]);
    }
}
