-- database/migrations/007_create_challans_table.sql
CREATE TABLE IF NOT EXISTS `challans` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `challan_date` DATE NOT NULL,
  `officer_id` INT NOT NULL,
  `sector_id` INT NOT NULL,
  `vehicle_type` VARCHAR(64) NOT NULL DEFAULT 'Motorcycle',
  `fine_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `import_batch_id` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_challans_sector` FOREIGN KEY (`sector_id`) REFERENCES `sectors`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_challans_officer` FOREIGN KEY (`officer_id`) REFERENCES `officers`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_challans_batch` FOREIGN KEY (`import_batch_id`) REFERENCES `import_batches`(`id`) ON DELETE CASCADE,
  INDEX `idx_challan_date` (`challan_date`),
  INDEX `idx_sector_id` (`sector_id`),
  INDEX `idx_officer_id` (`officer_id`),
  INDEX `idx_vehicle_type` (`vehicle_type`),
  INDEX `idx_import_batch_id` (`import_batch_id`),
  INDEX `idx_reporting_composite` (`challan_date`, `sector_id`, `officer_id`),
  UNIQUE KEY `uk_challan_5field` (`challan_date`, `officer_id`, `sector_id`, `vehicle_type`, `fine_amount`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
