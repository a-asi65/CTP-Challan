-- database/migrations/011_create_officer_sector_postings_table.sql
-- Officer / Warden Sector Posting History Model for City Traffic Police Faisalabad

CREATE TABLE IF NOT EXISTS `officer_sector_postings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `officer_id` INT NOT NULL,
  `circle_id` INT NOT NULL,
  `sector_id` INT NOT NULL,
  `posting_start_date` DATE NOT NULL,
  `posting_end_date` DATE NULL,
  `status` ENUM('ACTIVE', 'ENDED') NOT NULL DEFAULT 'ACTIVE',
  `remarks` VARCHAR(255) NULL,
  `created_by` INT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_postings_officer` FOREIGN KEY (`officer_id`) REFERENCES `officers`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_postings_circle` FOREIGN KEY (`circle_id`) REFERENCES `circles`(`id`),
  CONSTRAINT `fk_postings_sector` FOREIGN KEY (`sector_id`) REFERENCES `sectors`(`id`),
  CONSTRAINT `fk_postings_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_posting_officer_dates` (`officer_id`, `posting_start_date`, `posting_end_date`),
  INDEX `idx_posting_sector_dates` (`sector_id`, `posting_start_date`, `posting_end_date`),
  INDEX `idx_posting_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial Seed for Officers with existing assigned sectors
INSERT INTO `officer_sector_postings` (`officer_id`, `circle_id`, `sector_id`, `posting_start_date`, `status`, `remarks`)
SELECT 
    o.id as officer_id,
    s.circle_id,
    o.current_sector_id as sector_id,
    '2026-01-01' as posting_start_date,
    'ACTIVE' as status,
    'Initial master assignment seeding' as remarks
FROM `officers` o
JOIN `sectors` s ON o.current_sector_id = s.id
WHERE o.current_sector_id IS NOT NULL AND NOT EXISTS (
    SELECT 1 FROM `officer_sector_postings` osp WHERE osp.officer_id = o.id
);
