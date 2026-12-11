<?php
// app/Models/BackupSetting.php

namespace App\Models;

use App\Core\Database;
use Throwable;

class BackupSetting
{
    private static bool $tablesChecked = false;

    public static function ensureTablesExist(): void
    {
        if (self::$tablesChecked) {
            return;
        }

        try {
            $check = Database::fetchOne("SHOW TABLES LIKE 'backup_settings'");
            if (!$check) {
                self::createTables();
            }
        } catch (Throwable $e) {
            self::createTables();
        }

        self::$tablesChecked = true;
    }

    private static function createTables(): void
    {
        try {
            $sqlBackups = "CREATE TABLE IF NOT EXISTS `backups` (
              `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
              `backup_id` VARCHAR(64) NOT NULL UNIQUE,
              `backup_type` ENUM('database', 'application', 'complete') NOT NULL DEFAULT 'complete',
              `file_path` VARCHAR(500) NOT NULL,
              `file_name` VARCHAR(255) NOT NULL,
              `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
              `checksum` VARCHAR(128) NULL,
              `status` ENUM('pending', 'success', 'failed') NOT NULL DEFAULT 'pending',
              `verification_status` ENUM('unverified', 'verified', 'failed') NOT NULL DEFAULT 'unverified',
              `verified_at` DATETIME NULL,
              `created_by_type` ENUM('manual', 'automatic') NOT NULL DEFAULT 'manual',
              `created_by_user_id` INT NULL,
              `db_name` VARCHAR(100) NULL,
              `db_version` VARCHAR(50) NULL,
              `app_version` VARCHAR(50) NULL,
              `manifest_data` LONGTEXT NULL,
              `error_message` TEXT NULL,
              `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
              `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
              CONSTRAINT `fk_backups_user` FOREIGN KEY (`created_by_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
              INDEX `idx_backups_status` (`status`),
              INDEX `idx_backups_type` (`backup_type`),
              INDEX `idx_backups_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

            $sqlSettings = "CREATE TABLE IF NOT EXISTS `backup_settings` (
              `setting_key` VARCHAR(64) PRIMARY KEY,
              `setting_value` TEXT NULL,
              `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

            $sqlInsert = "INSERT INTO `backup_settings` (`setting_key`, `setting_value`) VALUES
              ('backup_auto_enabled', '1'),
              ('backup_frequency', 'daily'),
              ('backup_time', '02:00'),
              ('backup_types_auto', 'complete'),
              ('retention_daily', '7'),
              ('retention_weekly', '4'),
              ('retention_monthly', '12'),
              ('min_free_space_mb', '500'),
              ('auto_verify', '1')
              ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;";

            Database::execute($sqlBackups);
            Database::execute($sqlSettings);
            Database::execute($sqlInsert);
        } catch (Throwable $e) {
            // Silently ignore if already created or permission issue
        }
    }

    public static function all(): array
    {
        self::ensureTablesExist();
        try {
            $rows = Database::query("SELECT setting_key, setting_value FROM `backup_settings`");
            $settings = [];
            foreach ($rows as $r) {
                $settings[$r['setting_key']] = $r['setting_value'];
            }
            return array_merge(self::defaults(), $settings);
        } catch (Throwable $e) {
            return self::defaults();
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        self::ensureTablesExist();
        try {
            $row = Database::fetchOne("SELECT setting_value FROM `backup_settings` WHERE setting_key = :key", [':key' => $key]);
            if ($row && isset($row['setting_value'])) {
                return $row['setting_value'];
            }
        } catch (Throwable $e) {
            // fallback to default
        }
        $defaults = self::defaults();
        return $defaults[$key] ?? $default;
    }

    public static function set(string $key, ?string $value): bool
    {
        self::ensureTablesExist();
        try {
            $sql = "INSERT INTO `backup_settings` (`setting_key`, `setting_value`) 
                    VALUES (:key, :value) 
                    ON DUPLICATE KEY UPDATE `setting_value` = :value_update";
            return Database::execute($sql, [
                ':key' => $key,
                ':value' => $value,
                ':value_update' => $value,
            ]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function saveMany(array $settings): void
    {
        foreach ($settings as $k => $v) {
            self::set((string)$k, (string)$v);
        }
    }

    public static function defaults(): array
    {
        return [
            'backup_auto_enabled' => '1',
            'backup_frequency'    => 'daily',
            'backup_time'         => '02:00',
            'backup_types_auto'   => 'complete',
            'retention_daily'     => '7',
            'retention_weekly'    => '4',
            'retention_monthly'   => '12',
            'min_free_space_mb'   => '500',
            'auto_verify'         => '1',
            'last_auto_run'       => '',
        ];
    }
}

