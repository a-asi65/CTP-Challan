-- database/migrations/004_create_sectors_table.sql
CREATE TABLE IF NOT EXISTS `sectors` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sector_name` VARCHAR(100) NOT NULL UNIQUE,
  `sector_code` VARCHAR(20) NOT NULL UNIQUE,
  `circle_id` INT NULL,
  `status` ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_sectors_circle` FOREIGN KEY (`circle_id`) REFERENCES `circles`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
