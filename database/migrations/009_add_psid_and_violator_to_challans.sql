-- database/migrations/009_add_psid_and_violator_to_challans.sql
-- Add PSID and Violator Name columns to challans table and create unique index on PSID

ALTER TABLE `challans` 
  ADD COLUMN `psid` VARCHAR(64) NULL AFTER `id`,
  ADD COLUMN `violator_name` VARCHAR(150) NOT NULL DEFAULT '' AFTER `sector_id`;

-- Drop old 5-field index if present
ALTER TABLE `challans` DROP INDEX `uk_challan_5field`;

-- Create UNIQUE INDEX on PSID
ALTER TABLE `challans` ADD UNIQUE KEY `uk_challans_psid` (`psid`);
