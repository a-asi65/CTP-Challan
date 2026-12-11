-- database/seeders/003_users_seeder.sql
-- Default password for all seeded accounts: password123
INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `role_id`, `status`) VALUES
(1, 'admin', 'cto@ctpfsd.gop.pk', 'y$RiyFW.G2TwugXz4ZBwuthuvAmN.Gze1bSEbev6CVNHnd7hjPlX3C.', 'Chief Traffic Officer', 1, 'ACTIVE'),
(2, 'dsp_circle1', 'dsp1@ctpfsd.gop.pk', 'y$RiyFW.G2TwugXz4ZBwuthuvAmN.Gze1bSEbev6CVNHnd7hjPlX3C.', 'DSP Traffic Circle 1', 3, 'ACTIVE'),
(3, 'operator', 'operator@ctpfsd.gop.pk', 'y$RiyFW.G2TwugXz4ZBwuthuvAmN.Gze1bSEbev6CVNHnd7hjPlX3C.', 'Challan Data Entry Operator', 2, 'ACTIVE')
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`), `role_id` = VALUES(`role_id`), `status` = VALUES(`status`);
