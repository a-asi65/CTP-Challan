-- database/migrations/006_create_import_batches_table.sql
CREATE TABLE IF NOT EXISTS `import_batches` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `file_name` VARCHAR(255) NOT NULL,
  `file_hash` VARCHAR(64) NOT NULL UNIQUE,
  `uploaded_by` INT NULL,
  `upload_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `records_found` INT NOT NULL DEFAULT 0,
  `records_imported` INT NOT NULL DEFAULT 0,
  `records_skipped` INT NOT NULL DEFAULT 0,
  `records_failed` INT NOT NULL DEFAULT 0,
  `status` ENUM('PENDING', 'COMPLETED', 'FAILED', 'PARTIAL') NOT NULL DEFAULT 'COMPLETED',
  `error_log` JSON NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_batches_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
