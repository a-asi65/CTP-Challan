-- database/migrations/005_create_officers_table.sql
CREATE TABLE IF NOT EXISTS `officers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `officer_name` VARCHAR(100) NOT NULL,
  `badge_number` VARCHAR(50) NOT NULL UNIQUE,
  `designation` VARCHAR(50) NOT NULL DEFAULT 'Traffic Warden',
  `current_sector_id` INT NULL,
  `status` ENUM('ACTIVE', 'INACTIVE', 'TRANSFERRED') NOT NULL DEFAULT 'ACTIVE',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_officers_sector` FOREIGN KEY (`current_sector_id`) REFERENCES `sectors`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
