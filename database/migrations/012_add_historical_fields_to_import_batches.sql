-- database/migrations/012_add_historical_fields_to_import_batches.sql
-- Add historical import fields to import_batches table

ALTER TABLE `import_batches` 
  ADD COLUMN `import_type` ENUM('CURRENT', 'HISTORICAL') NOT NULL DEFAULT 'CURRENT' AFTER `file_hash`,
  ADD COLUMN `period_start` DATE NULL AFTER `import_type`,
  ADD COLUMN `period_end` DATE NULL AFTER `period_start`;
