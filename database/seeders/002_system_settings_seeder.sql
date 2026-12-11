-- database/seeders/002_system_settings_seeder.sql
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('system_name', 'Challan Performance Reporting System', 'Official web application title'),
('organization_name', 'City Traffic Police Faisalabad', 'Operating agency name'),
('default_timezone', 'Asia/Karachi', 'Application server timezone'),
('max_upload_size_mb', '10', 'Maximum allowed XLSX file upload size in megabytes'),
('allowed_file_types', 'xlsx,xls', 'Comma-separated allowed file extensions for ingestion')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`), `description` = VALUES(`description`);
