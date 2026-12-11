-- database/migrations/010_seed_official_circles_and_sectors.sql
-- Official Master Structure for City Traffic Police Faisalabad: 7 Circles, 20 Sectors

-- 1. Insert 7 Official Circles
INSERT INTO `circles` (`id`, `circle_code`, `circle_name`, `status`) VALUES
(1, 'CIR-CIV', 'Civil Lines', 'ACTIVE'),
(2, 'CIR-CTY', 'City', 'ACTIVE'),
(3, 'CIR-KOT', 'Kotwali', 'ACTIVE'),
(4, 'CIR-PEO', 'Peoples Colony', 'ACTIVE'),
(5, 'CIR-MAD', 'Madina Town', 'ACTIVE'),
(6, 'CIR-JAR', 'Jaranwala', 'ACTIVE'),
(7, 'CIR-SAD', 'Sadar', 'ACTIVE')
ON DUPLICATE KEY UPDATE `circle_name` = VALUES(`circle_name`), `status` = 'ACTIVE';

-- 2. Insert 20 Official Sectors linked to their parent Circle
INSERT INTO `sectors` (`id`, `sector_code`, `sector_name`, `circle_id`, `status`) VALUES
-- Circle 1: Civil Lines
(1, 'SEC-CIV01', 'Civil Line', 1, 'ACTIVE'),
(2, 'SEC-SAR01', 'Sargodha Road', 1, 'ACTIVE'),
(3, 'SEC-MIL01', 'Millat Town', 1, 'ACTIVE'),
(4, 'SEC-LOR01', 'Lorry Adda', 1, 'ACTIVE'),

-- Circle 2: City
(5, 'SEC-GTS01', 'GTS', 2, 'ACTIVE'),
(6, 'SEC-CL101', 'Clock Tower I', 2, 'ACTIVE'),
(7, 'SEC-CL201', 'Clock Tower II', 2, 'ACTIVE'),

-- Circle 3: Kotwali
(8, 'SEC-KOT01', 'Kotwali', 3, 'ACTIVE'),
(9, 'SEC-GUL01', 'Gulberg', 3, 'ACTIVE'),
(10, 'SEC-JHA01', 'Jhang Road', 3, 'ACTIVE'),

-- Circle 4: Peoples Colony
(11, 'SEC-PEO01', 'Peoples Colony', 4, 'ACTIVE'),
(12, 'SEC-SAM01', 'Saman Abad', 4, 'ACTIVE'),

-- Circle 5: Madina Town
(13, 'SEC-DGR01', 'D Ground', 5, 'ACTIVE'),
(14, 'SEC-ABD01', 'Abdullah Pur', 5, 'ACTIVE'),

-- Circle 6: Jaranwala
(15, 'SEC-JAR01', 'Jaranwala', 6, 'ACTIVE'),
(16, 'SEC-KHU01', 'Khurrianwala', 6, 'ACTIVE'),
(17, 'SEC-JHU01', 'Jhumra', 6, 'ACTIVE'),

-- Circle 7: Sadar
(18, 'SEC-PEN01', 'Pensra', 7, 'ACTIVE'),
(19, 'SEC-TAN01', 'Tandlianwala', 7, 'ACTIVE'),
(20, 'SEC-SAM02', 'Samundri', 7, 'ACTIVE')
ON DUPLICATE KEY UPDATE `sector_name` = VALUES(`sector_name`), `circle_id` = VALUES(`circle_id`), `status` = 'ACTIVE';
