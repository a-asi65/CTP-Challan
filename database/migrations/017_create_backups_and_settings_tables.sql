-- database/migrations/017_create_backups_and_settings_tables.sql

CREATE TABLE IF NOT EXISTS `backups` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `backup_settings` (
  `setting_key` VARCHAR(64) PRIMARY KEY,
  `setting_value` TEXT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial default backup settings
INSERT INTO `backup_settings` (`setting_key`, `setting_value`) VALUES
('backup_auto_enabled', '1'),
('backup_frequency', 'daily'),
('backup_time', '02:00'),
('backup_types_auto', 'complete'),
('retention_daily', '7'),
('retention_weekly', '4'),
('retention_monthly', '12'),
('min_free_space_mb', '500'),
('auto_verify', '1')
ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;
