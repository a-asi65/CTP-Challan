-- database/migrations/015_create_violation_codes_table.sql
USE `ctp_challan_db`;

-- 1. Master Violation Codes Table (Code + Description/Name)
CREATE TABLE IF NOT EXISTS `violation_codes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` INT NOT NULL UNIQUE,
  `name` VARCHAR(150) NOT NULL,
  `status` ENUM('ACTIVE', 'INACTIVE') NOT NULL DEFAULT 'ACTIVE',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_violation_code_num` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Seed Official Violation Codes
INSERT INTO `violation_codes` (`code`, `name`) VALUES
(1, 'Exceeding prescribed speed limit'),
(2, 'Carrying passengers in a public service vehicle exceeding permissible limit'),
(3, 'Violation of traffic signals'),
(4, 'Riding a two-wheel motorcycle without crash helmet'),
(5, 'Using tinted glasses or black paper on vehicle windows'),
(6, 'Violation of line, lane, or zebra crossing discipline'),
(7, 'Driving a motor vehicle without a valid driving license'),
(8, 'Illegal, obstructive, or improper parking on public roads'),
(9, 'Using mobile phone or hand-held device while driving'),
(12, 'Overloading goods or excess passengers'),
(13, 'Operating vehicle without route permit or fitness certificate'),
(18, 'Reckless, rash, or dangerous driving endangering public safety'),
(19, 'Non-display of registration number plate or improper plate placement'),
(21, 'Display of unauthorized, fancy, or non-standard number plate'),
(24, 'Emitting excessive smoke or environmental pollution')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 3. Add nullable violation_code_id foreign key column to challans table if not already existing
SET @dropdown_col_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE() 
      AND TABLE_NAME = 'challans' 
      AND COLUMN_NAME = 'violation_code_id'
);

SET @sql = IF(@dropdown_col_exists = 0, 
    'ALTER TABLE `challans` ADD COLUMN `violation_code_id` INT NULL AFTER `fine_amount`, ADD CONSTRAINT `fk_challans_violation_code` FOREIGN KEY (`violation_code_id`) REFERENCES `violation_codes`(`id`) ON DELETE SET NULL, ADD INDEX `idx_violation_code_id` (`violation_code_id`)', 
    'SELECT 1'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
