-- database/seeders.sql
USE `ctp_challan_db`;

-- 1. Seed Users (password for all: password123)
-- Hash generated via password_hash('password123', PASSWORD_BCRYPT)
INSERT INTO `users` (`id`, `name`, `username`, `email`, `password`, `role`, `status`) VALUES
(1, 'Chief Traffic Officer', 'admin', 'cto@ctpfsd.gop.pk', 'y$RiyFW.G2TwugXz4ZBwuthuvAmN.Gze1bSEbev6CVNHnd7hjPlX3C.', 'admin', 'active'),
(2, 'DSP Traffic Circle 1', 'dsp_circle1', 'dsp1@ctpfsd.gop.pk', 'y$RiyFW.G2TwugXz4ZBwuthuvAmN.Gze1bSEbev6CVNHnd7hjPlX3C.', 'executive', 'active'),
(3, 'Challan Data Operator', 'operator', 'operator@ctpfsd.gop.pk', 'y$RiyFW.G2TwugXz4ZBwuthuvAmN.Gze1bSEbev6CVNHnd7hjPlX3C.', 'operator', 'active'),
(4, 'Audit Inspector', 'viewer', 'audit@ctpfsd.gop.pk', 'y$RiyFW.G2TwugXz4ZBwuthuvAmN.Gze1bSEbev6CVNHnd7hjPlX3C.', 'viewer', 'active')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 2. Seed Sectors (Faisalabad CTP Sectors)
INSERT INTO `sectors` (`id`, `code`, `name`, `description`, `status`) VALUES
(1, 'SEC-01', 'Clock Tower / City Circle', 'Central commercial core, Ghanta Ghar & 8 Bazaars', 'active'),
(2, 'SEC-02', 'Peoples Colony', 'Residential & Commercial hub, D-Ground & ChenOne Road', 'active'),
(3, 'SEC-03', 'Gulberg / Canal Road', 'Canal Expressway & Ivy Hospital Junction', 'active'),
(4, 'SEC-04', 'Madina Town', 'Susan Road & University Avenue', 'active'),
(5, 'SEC-05', 'Civil Lines', 'District Courts, Commissioner Office & Station Road', 'active'),
(6, 'SEC-06', 'Samanabad', 'Jhang Road & Samanabad Roundabout', 'active'),
(7, 'SEC-07', 'Sargodha Road', 'Inter-city highway & Motorway Interchange sector', 'active')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 3. Seed Officers (Traffic Wardens)
INSERT INTO `officers` (`id`, `belt_no`, `name`, `rank`, `current_sector_id`, `status`) VALUES
(1, 'TW-101', 'Muhammad Ali Raza', 'Sub-Inspector Traffic', 1, 'active'),
(2, 'TW-102', 'Tariq Mehmood', 'Senior Traffic Warden', 1, 'active'),
(3, 'TW-103', 'Usman Ghani', 'Traffic Warden', 2, 'active'),
(4, 'TW-104', 'Asif Javed', 'Traffic Warden', 2, 'active'),
(5, 'TW-105', 'Shahid Iqbal', 'Senior Traffic Warden', 3, 'active'),
(6, 'TW-106', 'Bilal Ahmed Khan', 'Traffic Warden', 3, 'active'),
(7, 'TW-107', 'Zulqarnain Haider', 'Traffic Warden', 4, 'active'),
(8, 'TW-108', 'Rashid Minhas', 'Senior Traffic Warden', 4, 'active'),
(9, 'TW-109', 'Imran Nazir', 'Traffic Warden', 5, 'active'),
(10, 'TW-110', 'Kamran Akmal', 'Traffic Warden', 6, 'active')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 4. Seed Offenses
INSERT INTO `offenses` (`id`, `code`, `name`, `category`, `default_fine`, `status`) VALUES
(1, 'OFF-01', 'Signal Violation (Red Light)', 'Moving Violation', 1000.00, 'active'),
(2, 'OFF-02', 'Riding Without Helmet', 'Safety Equipment', 500.00, 'active'),
(3, 'OFF-03', 'Over Speeding', 'Moving Violation', 1500.00, 'active'),
(4, 'OFF-04', 'One-Way Violation', 'Moving Violation', 2000.00, 'active'),
(5, 'OFF-05', 'Tinted Glasses / Black Papers', 'Vehicle Modification', 1000.00, 'active'),
(6, 'OFF-06', 'Line / Lane / Zebra Crossing Violation', 'Lane Discipline', 500.00, 'active'),
(7, 'OFF-07', 'Driving Without Valid License', 'Documentation', 2000.00, 'active'),
(8, 'OFF-08', 'Illegal / Improper Parking', 'Parking Violation', 500.00, 'active'),
(9, 'OFF-09', 'Using Mobile Phone While Driving', 'Safety Violation', 1000.00, 'active')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);
