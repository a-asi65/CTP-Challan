<?php
// app/Models/ImportBatch.php

namespace App\Models;

use App\Core\Database;

class ImportBatch
{
    public static function findByHash(string $hash): ?array
    {
        return Database::fetchOne("SELECT * FROM `import_batches` WHERE `file_hash` = :hash", [':hash' => $hash]);
    }

    public static function create(array $data): int
    {
        $existing = self::findByHash($data['file_hash']);
        if ($existing) {
            $sql = "UPDATE `import_batches` SET 
                    `file_name` = :file_name,
                    `import_type` = :import_type,
                    `period_start` = :period_start,
                    `period_end` = :period_end,
                    `uploaded_by` = :uploaded_by,
                    `records_found` = :records_found,
                    `records_imported` = :records_imported,
                    `records_skipped` = :records_skipped,
                    `records_failed` = :records_failed,
                    `status` = :status,
                    `error_log` = :error_log,
                    `upload_date` = CURRENT_TIMESTAMP 
                    WHERE `id` = :id";
            Database::execute($sql, [
                ':id' => $existing['id'],
                ':file_name' => $data['file_name'],
                ':import_type' => $data['import_type'] ?? 'CURRENT',
                ':period_start' => $data['period_start'] ?? null,
                ':period_end' => $data['period_end'] ?? null,
                ':uploaded_by' => $data['uploaded_by'] ?? null,
                ':records_found' => $data['records_found'] ?? 0,
                ':records_imported' => $data['records_imported'] ?? 0,
                ':records_skipped' => $data['records_skipped'] ?? 0,
                ':records_failed' => $data['records_failed'] ?? 0,
                ':status' => $data['status'] ?? 'COMPLETED',
                ':error_log' => !empty($data['error_log']) ? json_encode($data['error_log'], JSON_UNESCAPED_UNICODE) : null,
            ]);
            return (int)$existing['id'];
        }

        $sql = "INSERT INTO `import_batches` 
                (`file_name`, `file_hash`, `import_type`, `period_start`, `period_end`, `uploaded_by`, `records_found`, `records_imported`, `records_skipped`, `records_failed`, `status`, `error_log`) 
                VALUES (:file_name, :file_hash, :import_type, :period_start, :period_end, :uploaded_by, :records_found, :records_imported, :records_skipped, :records_failed, :status, :error_log)";
        
        Database::execute($sql, [
            ':file_name' => $data['file_name'],
            ':file_hash' => $data['file_hash'],
            ':import_type' => $data['import_type'] ?? 'CURRENT',
            ':period_start' => $data['period_start'] ?? null,
            ':period_end' => $data['period_end'] ?? null,
            ':uploaded_by' => $data['uploaded_by'] ?? null,
            ':records_found' => $data['records_found'] ?? 0,
            ':records_imported' => $data['records_imported'] ?? 0,
            ':records_skipped' => $data['records_skipped'] ?? 0,
            ':records_failed' => $data['records_failed'] ?? 0,
            ':status' => $data['status'] ?? 'COMPLETED',
            ':error_log' => !empty($data['error_log']) ? json_encode($data['error_log'], JSON_UNESCAPED_UNICODE) : null,
        ]);

        return (int)Database::lastInsertId();
    }

    public static function all(): array
    {
        $sql = "SELECT b.*, u.full_name as importer_name, u.username 
                FROM `import_batches` b 
                LEFT JOIN `users` u ON b.uploaded_by = u.id 
                ORDER BY b.upload_date DESC";
        return Database::query($sql);
    }

    public static function findById(int $id): ?array
    {
        $sql = "SELECT b.*, u.full_name as importer_name 
                FROM `import_batches` b 
                LEFT JOIN `users` u ON b.uploaded_by = u.id 
                WHERE b.id = :id";
        return Database::fetchOne($sql, [':id' => $id]);
    }
}
