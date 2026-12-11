-- database/migrations/016_create_challan_violation_codes_table.sql
USE `ctp_challan_db`;

-- 1. Create Junction Table for Multiple Violation Codes per Challan
CREATE TABLE IF NOT EXISTS `challan_violation_codes` (
  `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
  `challan_id` BIGINT NOT NULL,
  `violation_code_id` INT NOT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uk_challan_violation` (`challan_id`, `violation_code_id`),
  INDEX `idx_cvc_challan_id` (`challan_id`),
  INDEX `idx_cvc_vcode_id` (`violation_code_id`),
  CONSTRAINT `fk_cvc_challan` FOREIGN KEY (`challan_id`) REFERENCES `challans`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cvc_vcode` FOREIGN KEY (`violation_code_id`) REFERENCES `violation_codes`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Migrate existing single violation code relationships into the junction table
INSERT IGNORE INTO `challan_violation_codes` (`challan_id`, `violation_code_id`)
SELECT `id`, `violation_code_id`
FROM `challans`
WHERE `violation_code_id` IS NOT NULL;
