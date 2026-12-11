-- database/seeders/001_roles_seeder.sql
INSERT INTO `roles` (`id`, `role_name`, `description`) VALUES
(1, 'SUPER_ADMIN', 'Full system administration, settings, user management, and security audit log access'),
(2, 'DATA_ENTRY', 'Operational access to upload Excel spreadsheets, inspect previews, and commit ingestion batches'),
(3, 'EXECUTIVE', 'Management access to executive performance dashboards, analytics, and PDF/Excel report exports'),
(4, 'READER', 'Read-only and operational access to Sector Incharge Master and Posting Management')
ON DUPLICATE KEY UPDATE `role_name` = VALUES(`role_name`), `description` = VALUES(`description`);
