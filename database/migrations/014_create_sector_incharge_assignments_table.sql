-- database/migrations/014_create_sector_incharge_assignments_table.sql

CREATE TABLE IF NOT EXISTS `sector_incharge_assignments` (
    `id` BIGINT AUTO_INCREMENT PRIMARY KEY,
    `sector_id` INT NOT NULL,
    `circle_id` INT NOT NULL,
    `officer_id` INT NOT NULL,
    `effective_from` DATE NOT NULL,
    `effective_to` DATE NULL,
    `status` ENUM('ACTIVE', 'CLOSED', 'CANCELLED') NOT NULL DEFAULT 'ACTIVE',
    `reason` VARCHAR(255) NULL,
    `remarks` TEXT NULL,
    `created_by` INT NULL,
    `updated_by` INT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_incharge_sector` FOREIGN KEY (`sector_id`) REFERENCES `sectors`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_incharge_circle` FOREIGN KEY (`circle_id`) REFERENCES `circles`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_incharge_officer` FOREIGN KEY (`officer_id`) REFERENCES `officers`(`id`) ON DELETE CASCADE,
    INDEX `idx_incharge_sector_dates` (`sector_id`, `status`, `effective_from`, `effective_to`),
    INDEX `idx_incharge_officer_dates` (`officer_id`, `status`, `effective_from`, `effective_to`),
    INDEX `idx_incharge_dates` (`effective_from`, `effective_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
