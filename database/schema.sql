-- database/schema.sql
CREATE DATABASE IF NOT EXISTS `ctp_challan_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ctp_challan_db`;

DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `challans`;
DROP TABLE IF EXISTS `import_batches`;
DROP TABLE IF EXISTS `officers`;
DROP TABLE IF EXISTS `sectors`;
DROP TABLE IF EXISTS `users`;

-- 1. Users table (RBAC)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'executive', 'operator', 'viewer') NOT NULL DEFAULT 'operator',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Master Sectors
CREATE TABLE `sectors` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Master Officers / Wardens
CREATE TABLE `officers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `belt_no` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `rank` VARCHAR(50) NOT NULL DEFAULT 'Traffic Warden',
  `current_sector_id` INT NULL,
  `status` ENUM('active', 'transferred', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_officers_sector` FOREIGN KEY (`current_sector_id`) REFERENCES `sectors`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Import Batches
CREATE TABLE `import_batches` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `file_name` VARCHAR(255) NOT NULL,
  `file_hash` VARCHAR(64) NOT NULL UNIQUE,
  `uploaded_by` INT NULL,
  `records_found` INT NOT NULL DEFAULT 0,
  `records_imported` INT NOT NULL DEFAULT 0,
  `records_skipped` INT NOT NULL DEFAULT 0,
  `records_failed` INT NOT NULL DEFAULT 0,
  `status` VARCHAR(50) NOT NULL DEFAULT 'COMPLETED',
  `error_log` JSON NULL,
  `upload_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_import_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Challan Records (7 Business Fields Schema with PSID Primary Unique Key)
CREATE TABLE `challans` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `psid` VARCHAR(64) NOT NULL UNIQUE,
  `challan_date` DATE NOT NULL,
  `officer_id` INT NOT NULL,
  `sector_id` INT NOT NULL,
  `violator_name` VARCHAR(150) NOT NULL DEFAULT '',
  `vehicle_type` VARCHAR(64) NOT NULL DEFAULT 'Motorcycle',
  `fine_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `import_batch_id` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_challans_officer` FOREIGN KEY (`officer_id`) REFERENCES `officers`(`id`),
  CONSTRAINT `fk_challans_sector` FOREIGN KEY (`sector_id`) REFERENCES `sectors`(`id`),
  CONSTRAINT `fk_challans_batch` FOREIGN KEY (`import_batch_id`) REFERENCES `import_batches`(`id`) ON DELETE CASCADE,
  INDEX `idx_challan_date` (`challan_date`),
  INDEX `idx_officer_id` (`officer_id`),
  INDEX `idx_sector_id` (`sector_id`),
  INDEX `idx_vehicle_type` (`vehicle_type`),
  INDEX `idx_import_batch_id` (`import_batch_id`),
  INDEX `idx_reporting_composite` (`challan_date`, `sector_id`, `officer_id`),
  UNIQUE KEY `uk_challans_psid` (`psid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Audit Logs
CREATE TABLE `audit_logs` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NULL,
  `action` VARCHAR(64) NOT NULL,
  `entity_type` VARCHAR(64) NULL,
  `entity_id` VARCHAR(64) NULL,
  `details` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` VARCHAR(255) NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
