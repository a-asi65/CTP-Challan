<?php
// app/Models/Backup.php

namespace App\Models;

use App\Core\Database;
use Throwable;

class Backup
{
    public static function all(array $filters = []): array
    {
        BackupSetting::ensureTablesExist();
        try {
            $sql = "SELECT b.*, u.full_name as created_by_name, u.username as created_by_username 
                    FROM `backups` b 
                    LEFT JOIN `users` u ON b.created_by_user_id = u.id 
                    WHERE 1=1";
            $params = [];

            if (!empty($filters['backup_type'])) {
                $sql .= " AND b.backup_type = :type";
                $params[':type'] = $filters['backup_type'];
            }

            if (!empty($filters['status'])) {
                $sql .= " AND b.status = :status";
                $params[':status'] = $filters['status'];
            }

            if (!empty($filters['verification_status'])) {
                $sql .= " AND b.verification_status = :vstatus";
                $params[':vstatus'] = $filters['verification_status'];
            }

            if (!empty($filters['created_by_type'])) {
                $sql .= " AND b.created_by_type = :ctype";
                $params[':ctype'] = $filters['created_by_type'];
            }

            if (!empty($filters['date_from'])) {
                $sql .= " AND b.created_at >= :date_from";
                $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
            }

            if (!empty($filters['date_to'])) {
                $sql .= " AND b.created_at <= :date_to";
                $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
            }

            $sql .= " ORDER BY b.created_at DESC";

            if (isset($filters['limit'])) {
                $sql .= " LIMIT " . (int)$filters['limit'];
            }

            return Database::query($sql, $params);
        } catch (Throwable $e) {
            return [];
        }
    }

    public static function findById(int $id): ?array
    {
        BackupSetting::ensureTablesExist();
        try {
            $sql = "SELECT b.*, u.full_name as created_by_name, u.username as created_by_username 
                    FROM `backups` b 
                    LEFT JOIN `users` u ON b.created_by_user_id = u.id 
                    WHERE b.id = :id";
            return Database::fetchOne($sql, [':id' => $id]);
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function findByBackupId(string $backupId): ?array
    {
        BackupSetting::ensureTablesExist();
        try {
            $sql = "SELECT b.*, u.full_name as created_by_name, u.username as created_by_username 
                    FROM `backups` b 
                    LEFT JOIN `users` u ON b.created_by_user_id = u.id 
                    WHERE b.backup_id = :bid";
            return Database::fetchOne($sql, [':bid' => trim($backupId)]);
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function create(array $data): int
    {
        BackupSetting::ensureTablesExist();
        $sql = "INSERT INTO `backups` (
                    `backup_id`, `backup_type`, `file_path`, `file_name`, `file_size`, 
                    `checksum`, `status`, `verification_status`, `verified_at`, 
                    `created_by_type`, `created_by_user_id`, `db_name`, `db_version`, 
                    `app_version`, `manifest_data`, `error_message`
                ) VALUES (
                    :backup_id, :backup_type, :file_path, :file_name, :file_size, 
                    :checksum, :status, :verification_status, :verified_at, 
                    :created_by_type, :created_by_user_id, :db_name, :db_version, 
                    :app_version, :manifest_data, :error_message
                )";

        $manifestJson = is_array($data['manifest_data'] ?? null) 
            ? json_encode($data['manifest_data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) 
            : ($data['manifest_data'] ?? null);

        Database::execute($sql, [
            ':backup_id'           => $data['backup_id'],
            ':backup_type'         => $data['backup_type'] ?? 'complete',
            ':file_path'           => $data['file_path'],
            ':file_name'           => $data['file_name'],
            ':file_size'           => (int)($data['file_size'] ?? 0),
            ':checksum'            => $data['checksum'] ?? null,
            ':status'              => $data['status'] ?? 'pending',
            ':verification_status' => $data['verification_status'] ?? 'unverified',
            ':verified_at'         => $data['verified_at'] ?? null,
            ':created_by_type'     => $data['created_by_type'] ?? 'manual',
            ':created_by_user_id' => $data['created_by_user_id'] ?? null,
            ':db_name'             => $data['db_name'] ?? null,
            ':db_version'          => $data['db_version'] ?? null,
            ':app_version'         => $data['app_version'] ?? null,
            ':manifest_data'       => $manifestJson,
            ':error_message'       => $data['error_message'] ?? null,
        ]);

        return (int)Database::lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        BackupSetting::ensureTablesExist();
        $fields = [];
        $params = [':id' => $id];

        foreach ($data as $k => $v) {
            if ($k === 'id') continue;
            if ($k === 'manifest_data' && is_array($v)) {
                $v = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            $fields[] = "`$k` = :$k";
            $params[":$k"] = $v;
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE `backups` SET " . implode(', ', $fields) . " WHERE `id` = :id";
        return Database::execute($sql, $params);
    }

    public static function delete(int $id): bool
    {
        BackupSetting::ensureTablesExist();
        return Database::execute("DELETE FROM `backups` WHERE `id` = :id", [':id' => $id]);
    }

    public static function countSuccessful(): int
    {
        BackupSetting::ensureTablesExist();
        try {
            $row = Database::fetchOne("SELECT COUNT(*) as cnt FROM `backups` WHERE `status` = 'success'");
            return (int)($row['cnt'] ?? 0);
        } catch (Throwable $e) {
            return 0;
        }
    }

    public static function getStats(): array
    {
        BackupSetting::ensureTablesExist();
        $defaultStats = [
            'total' => 0, 'successful' => 0, 'failed' => 0,
            'verified' => 0, 'unverified' => 0, 'verification_failed' => 0, 'total_size_bytes' => 0,
            'last_successful_backup' => null,
            'last_verified_backup' => null
        ];

        try {
            $sql = "SELECT 
                        COUNT(*) as total,
                        SUM(CASE WHEN `status` = 'success' THEN 1 ELSE 0 END) as successful,
                        SUM(CASE WHEN `status` = 'failed' THEN 1 ELSE 0 END) as failed,
                        SUM(CASE WHEN `verification_status` = 'verified' THEN 1 ELSE 0 END) as verified,
                        SUM(CASE WHEN `verification_status` = 'unverified' THEN 1 ELSE 0 END) as unverified,
                        SUM(CASE WHEN `verification_status` = 'failed' THEN 1 ELSE 0 END) as verification_failed,
                        SUM(CASE WHEN `status` = 'success' THEN `file_size` ELSE 0 END) as total_size_bytes
                    FROM `backups`";
            
            $stats = Database::fetchOne($sql) ?: $defaultStats;

            $lastSuccess = Database::fetchOne("SELECT * FROM `backups` WHERE `status` = 'success' ORDER BY `created_at` DESC LIMIT 1");
            $lastVerified = Database::fetchOne("SELECT * FROM `backups` WHERE `verification_status` = 'verified' ORDER BY `verified_at` DESC LIMIT 1");

            $stats['last_successful_backup'] = $lastSuccess;
            $stats['last_verified_backup'] = $lastVerified;

            return $stats;
        } catch (Throwable $e) {
            return $defaultStats;
        }
    }
}

