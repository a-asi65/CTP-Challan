-- database/migrations/013_add_indexes_and_summary_tables.sql

-- 1. Create performance indexes on challans if not existing
ALTER TABLE `challans` ADD INDEX `idx_date_sector_officer_fine` (`challan_date`, `sector_id`, `officer_id`, `fine_amount`);
ALTER TABLE `challans` ADD INDEX `idx_date_officer_fine` (`challan_date`, `officer_id`, `fine_amount`);
ALTER TABLE `challans` ADD INDEX `idx_sector_date_fine` (`sector_id`, `challan_date`, `fine_amount`);
ALTER TABLE `challans` ADD INDEX `idx_vehicle_date_fine` (`vehicle_type`, `challan_date`, `fine_amount`);
ALTER TABLE `challans` ADD INDEX `idx_date_id` (`challan_date` DESC, `id` DESC);

-- 2. Create daily sector summary aggregation table
CREATE TABLE IF NOT EXISTS `daily_sector_summaries` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `challan_date` DATE NOT NULL,
    `sector_id` INT NOT NULL,
    `challan_count` INT NOT NULL DEFAULT 0,
    `total_fine` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_date_sector` (`challan_date`, `sector_id`),
    KEY `idx_sector_date` (`sector_id`, `challan_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Create daily officer summary aggregation table
CREATE TABLE IF NOT EXISTS `daily_officer_summaries` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `challan_date` DATE NOT NULL,
    `officer_id` INT NOT NULL,
    `sector_id` INT NOT NULL,
    `challan_count` INT NOT NULL DEFAULT 0,
    `total_fine` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_date_officer_sector` (`challan_date`, `officer_id`, `sector_id`),
    KEY `idx_officer_date` (`officer_id`, `challan_date`),
    KEY `idx_sector_date` (`sector_id`, `challan_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Create daily vehicle summary aggregation table
CREATE TABLE IF NOT EXISTS `daily_vehicle_summaries` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `challan_date` DATE NOT NULL,
    `sector_id` INT NOT NULL,
    `vehicle_type` VARCHAR(64) NOT NULL,
    `challan_count` INT NOT NULL DEFAULT 0,
    `total_fine` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_date_sector_vehicle` (`challan_date`, `sector_id`, `vehicle_type`),
    KEY `idx_vehicle_date` (`vehicle_type`, `challan_date`),
    KEY `idx_sector_date` (`sector_id`, `challan_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
