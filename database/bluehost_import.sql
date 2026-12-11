-- Bluehost phpMyAdmin Import SQL for database: wqxgzpmy_opcom
-- Select wqxgzpmy_opcom in Bluehost phpMyAdmin -> Import tab -> choose this file.
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username` VARCHAR(60) NOT NULL,
    `full_name` VARCHAR(120) NOT NULL,
    `department` VARCHAR(120) NULL DEFAULT NULL,
    `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_username` (`username`),
    KEY `idx_users_role` (`role`),
    KEY `idx_users_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `meeting_settings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `meeting_title` VARCHAR(150) NOT NULL DEFAULT 'OPCOM | MEETING ACTION DASHBOARD',
    `meeting_subtitle` VARCHAR(255) NOT NULL DEFAULT 'Management minutes, commitments, accountability and results monitoring',
    `meeting_date` DATE NOT NULL,
    `meeting_chair` VARCHAR(100) NOT NULL DEFAULT 'OPCOM',
    `prepared_by` VARCHAR(100) NOT NULL DEFAULT 'JM',
    `next_meeting_date` DATE NULL,
    `executive_notes` TEXT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `meetings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `meeting_title` VARCHAR(150) NOT NULL DEFAULT 'OPCOM | MEETING ACTION DASHBOARD',
    `meeting_subtitle` VARCHAR(255) NOT NULL DEFAULT 'Management minutes, commitments, accountability and results monitoring',
    `meeting_date` DATE NOT NULL,
    `meeting_time` TIME NULL DEFAULT '09:00:00',
    `location` VARCHAR(150) NULL DEFAULT NULL,
    `meeting_chair` VARCHAR(100) NOT NULL DEFAULT 'OPCOM',
    `prepared_by` VARCHAR(100) NOT NULL DEFAULT 'JM',
    `attendees` TEXT NULL,
    `next_meeting_date` DATE NULL,
    `next_meeting_time` TIME NULL DEFAULT NULL,
    `next_meeting_location` VARCHAR(150) NULL DEFAULT NULL,
    `executive_notes` TEXT NULL,
    `status` ENUM('Scheduled', 'In Progress', 'Completed') NOT NULL DEFAULT 'Scheduled',
    `created_by` INT UNSIGNED NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_meetings_date` (`meeting_date`),
    CONSTRAINT `fk_meetings_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `action_items` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `action_code` VARCHAR(20) NOT NULL,
    `meeting_id` INT UNSIGNED NULL DEFAULT NULL,
    `business_area` VARCHAR(120) NOT NULL,
    `deliverable` TEXT NOT NULL,
    `actions_to_take` TEXT NULL,
    `expected_results` TEXT NULL,
    `accountable_user_id` INT UNSIGNED NULL DEFAULT NULL,
    `accountable_person` VARCHAR(150) NULL,
    `deadline` DATE NULL,
    `priority` ENUM('Critical', 'High', 'Medium', 'Low') NULL DEFAULT NULL,
    `status` ENUM('Started', 'In Progress', 'For Follow-up', 'Completed', 'Delayed') NULL DEFAULT 'Started',
    `created_by` INT UNSIGNED NULL,
    `updated_by` INT UNSIGNED NULL,
    `deleted_by` INT UNSIGNED NULL,
    `deleted_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_action_items_code` (`action_code`),
    KEY `idx_action_items_deleted_at` (`deleted_at`),
    KEY `idx_action_items_status` (`status`),
    KEY `idx_action_items_priority` (`priority`),
    KEY `idx_action_items_deadline` (`deadline`),
    KEY `idx_action_items_business_area` (`business_area`),
    KEY `idx_action_items_accountable_user` (`accountable_user_id`),
    KEY `idx_action_items_meeting` (`meeting_id`),
    CONSTRAINT `fk_action_meeting` FOREIGN KEY (`meeting_id`) REFERENCES `meetings` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_action_accountable_user` FOREIGN KEY (`accountable_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_action_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_action_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_action_deleted_by` FOREIGN KEY (`deleted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `action_item_id` INT UNSIGNED NULL,
    `user_id` INT UNSIGNED NULL,
    `event_type` ENUM('create', 'update', 'soft_delete', 'restore', 'permanent_delete') NOT NULL,
    `details` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_activity_item` (`action_item_id`),
    KEY `idx_activity_user` (`user_id`),
    CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

TRUNCATE TABLE `activity_logs`;
TRUNCATE TABLE `action_items`;
TRUNCATE TABLE `meetings`;
TRUNCATE TABLE `meeting_settings`;
TRUNCATE TABLE `users`;

INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (1,'admin','OPCOM Administrator','Executive / OPCOM','admin',1,'$2y$10$w6aeRX/v5bMrhmNguNj3V.OhROAB8PTWOkuVXtGMIJqC.ogUd3xkW','2026-12-04 14:22:58');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (2,'aian','Aian','Executive / OPCOM','user',1,'$2y$10$CBWg7HdDuCKnFqJ9hx8e7uX7CEEeS1dVsh2ToryB2c1Z0cAQk6J0K','2026-12-04 14:22:58');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (5,'cherry.esguerra','Cherry Esguerra','HR Dept','user',1,'$2y$10$HcRrlb.yGoHCsT64Muv8U.T5QhbFBNFyqnJDvMiqvdqRNINY6L53K','2026-12-04 14:39:03');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (6,'cherry','Cherry','HR Dept','user',1,'$2y$10$bk812JcreXfFFEfxQXK5f.96Q3bR6ORaHiBScqUQtNDB4hQ.KQqKm','2026-12-04 14:39:03');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (7,'cherry.esguerra.dept.managers','Cherry Esguerra/Dept Managers','HR Dept','user',1,'$2y$10$q/kvlgNGZCwaVkAVNyERtu1Xl.8jCESD0.GixKQH8HmQHyc1PQtwW','2026-12-04 14:39:03');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (8,'benedict.villafuerte','Benedict Villafuerte','IT Dept','user',1,'$2y$10$kbPaJONAo6Lq0AxH6ceIre17cM7SkOKhqVzm966NW3fU4eZ4mJ0uq','2026-12-04 14:39:03');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (9,'it.team.benedict.villafuerte','IT team/Benedict Villafuerte','IT Dept','user',1,'$2y$10$8.Z.gEUCbCI4y1D7LNWi5.QNuCNyvmsYRDMp21rqU1JlztDDUwBxi','2026-12-04 14:39:03');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (10,'wh.team.audit','WH team/Audit','Warehouse/Logistics','user',1,'$2y$10$VP4J6kcf9.0/SpuZ0hN4tOf1U403Fz54dpEjgLAWObcMga.4QrWKG','2026-12-04 14:39:03');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (11,'tess.fernando','Tess Fernando','Accounting','user',1,'$2y$10$FJfFUIKzYVgIa5xIQ7kOg.u.CfSCuMdMlJNnG/OrQZRNfuQmvdRvW','2026-12-04 14:39:03');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (12,'beth.macaranas','Beth Macaranas','Audit','user',1,'$2y$10$VKjbx7p7sN6y6tEeR/rn1uZqeJbaYcaq84Z.IR2Oe/fTvVQZh2YsC','2026-12-04 14:39:03');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (13,'lee.odette.tung','Lee Odette Tung','Merchandising','user',1,'$2y$10$DHYPHgjnT9f2FDeIageDx.mzcD2j2BwzET/9Th8YDTiKXibqBMuxq','2026-12-04 14:39:04');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (14,'josephine.tan','Josephine Tan','Operations-Concession','user',1,'$2y$10$7ghW9ZjY/AFQHhnW6xTdpO1q3DkX3vt.27zRg86ABmGx3t907aeGG','2026-12-04 14:39:04');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (15,'emy.robles','Emy Robles','Operations -Stores','user',1,'$2y$10$EEpY9pEWkA8DMGBz3TYhX.v1yF0pFPgBWKR9i/RPSVba58pdXoLHm','2026-12-04 14:39:04');
INSERT INTO `users` (`id`,`username`,`full_name`,`department`,`role`,`is_active`,`password_hash`,`created_at`) VALUES (16,'jenn.maritnez.mktg.team','Jenn Maritnez/Mktg team','Marketing','user',1,'$2y$10$Xr9PGmzcaMWpGUU928dLm.xSuLFdwozsbzMpZSizHrFQzhVeUBwp6','2026-12-04 14:39:04');

INSERT INTO `meeting_settings` (`id`,`meeting_title`,`meeting_subtitle`,`meeting_date`,`meeting_chair`,`prepared_by`,`next_meeting_date`,`executive_notes`) VALUES (1,'OPCOM | MEETING ACTION DASHBOARD','Management minutes, commitments, accountability and results monitoring','2026-12-01','OPCOM','Aian',NULL,'WHERE TO FOCUS THIS WEEK - Critical items due soonest are the HR memos (Nov 25-26) and the Holiday delivery schedule memo (Nov 27). The Town hall memo (OP-002, Critical, Nov 26) has not started. Two other not-started items are close behind: Review of Current Benefits (OP-006, Nov 29) and the new wifi provider for HO (OP-008, Dec 1). The only completed action is the final PRISM renewal quotation (OP-007).');

INSERT INTO `meetings` (`id`,`meeting_title`,`meeting_subtitle`,`meeting_date`,`meeting_time`,`location`,`meeting_chair`,`prepared_by`,`attendees`,`next_meeting_date`,`next_meeting_time`,`next_meeting_location`,`executive_notes`,`status`,`created_by`) VALUES (1,'OPCOM | MEETING ACTION DASHBOARD','Management minutes, commitments, accountability and results monitoring','2026-12-01','09:00:00','Head Office Conference Room','OPCOM','Aian','[\"Aian\",\"Cherry Esguerra\",\"Cherry\",\"Cherry Esguerra\\/Dept Managers\",\"Benedict Villafuerte\",\"IT team\\/Benedict Villafuerte\",\"WH team\\/Audit\",\"Tess Fernando\",\"Beth Macaranas\",\"Lee Odette Tung\",\"Josephine Tan\",\"Emy Robles\",\"Jenn Maritnez\\/Mktg team\"]',NULL,NULL,NULL,'WHERE TO FOCUS THIS WEEK - Critical items due soonest are the HR memos (Nov 25-26) and the Holiday delivery schedule memo (Nov 27). The Town hall memo (OP-002, Critical, Nov 26) has not started. Two other not-started items are close behind: Review of Current Benefits (OP-006, Nov 29) and the new wifi provider for HO (OP-008, Dec 1). The only completed action is the final PRISM renewal quotation (OP-007).','In Progress',1);

INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (1,'OP-001',1,'HR Dept','Memorandum: Executive New Org chart','Create memo','Approval of President for release',5,'Cherry Esguerra','2026-11-26','Critical','Completed',1,2);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (2,'OP-002',1,'HR Dept','Memorandum: for Merch/Mktg new JD','Create memo','Approval of MD, GM and President',5,'Cherry Esguerra','2026-11-26','Critical','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (3,'OP-003',1,'HR Dept','Memorandum: for Christmas Party','Create memo','Approval of MD, GM and President',5,'Cherry Esguerra','2026-11-25','Critical','Completed',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (4,'OP-004',1,'HR Dept','Memorandum: for Town hall meeting','Create memo','Approval of MD, GM and President',5,'Cherry Esguerra','2026-11-26','Critical','Started',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (5,'OP-005',1,'HR Dept','Final renewal bid from MAXICARE','prepare official bid','Review by MD/GM and approval of President',5,'Cherry Esguerra','2026-12-03','High','Completed',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (6,'OP-006',1,'HR Dept','Memorandum: OT provisions for OPS','create memo & discuss with Ops','Approval of MD/GM/President',5,'Cherry Esguerra','2026-11-27','High','Completed',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (7,'OP-007',1,'HR Dept','Memorandum: Retail Ops team','Create memo','Approval of MD/GM/President',5,'Cherry Esguerra','2026-12-07','High','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (8,'OP-008',1,'HR Dept','Recruitment of Digital specialist','recruit','GM',6,'Cherry',NULL,NULL,NULL,1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (9,'OP-009',1,'HR Dept','Review: Current Benefits','Meeting with depts','Final proposal to MD/GM/President',7,'Cherry Esguerra/Dept Managers','2026-11-29','High','Started',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (10,'OP-010',1,'IT Dept','Final quotation for PRISM renewal','For EXCOM approval','Approval',8,'Benedict Villafuerte','2026-11-24','Critical','Completed',1,2);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (11,'OP-011',1,'IT Dept','New: wifi provider for HO','For quotations','Review of quotations-MD/GM/President',8,'Benedict Villafuerte','2026-12-01','Medium','Started',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (12,'OP-012',1,'IT Dept','New: Dev Program/Process for Repeat orders','For discussion select depts','A tool to use for repeat orders',9,'IT team/Benedict Villafuerte','2026-12-07','High','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (13,'OP-013',1,'IT Dept','Project CCTV','Proposal','Remote access',9,'IT team/Benedict Villafuerte','2026-12-10',NULL,'Started',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (14,'OP-014',1,'Warehouse/Logistics','Inventory report','Conduct inventory','Total WH inventory per category',10,'WH team/Audit','2026-12-30','High','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (15,'OP-015',1,'Warehouse/Logistics','Inventory: Disposal & Donation','Dispose and Donate','Clear WH of items for Disposal and Donation',10,'WH team/Audit','2026-12-31','High','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (16,'OP-016',1,'Warehouse/Logistics','Memorandum: Holiday delivery schedules','Create memo','Approval of MD/GM, release',8,'Benedict Villafuerte','2026-11-27','Critical','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (17,'OP-017',1,'Warehouse/Logistics','Meeting: HAULER bidders','source haulers','Award/approved hauler bidder',8,'Benedict Villafuerte','2026-12-15','Critical','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (18,'OP-018',1,'Accounting','2027 Operations quota','meeting with OPS','Final approved PNL 2027 template',11,'Tess Fernando','2026-12-21','High','Started',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (19,'OP-019',1,'Accounting','Compliance Requirements alignment','generate the list','Final accountability of processing permits',11,'Tess Fernando','2026-12-04','High','Started',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (20,'OP-020',1,'Audit','Ops Standard Audit schedule proposal','Create a proposal with budget','Approval of MD/GM/President',12,'Beth Macaranas','2026-12-01','High','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (21,'OP-021',1,'Audit','Year-End Inventory','HO/Branches','Year-end Inventory report',12,'Beth Macaranas','2027-01-08','High','Started',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (22,'OP-022',1,'Merchandising','Merchandise status report (WH/BTQ/CON)','Summary evaluation of all SKU\'s','2026 Product Lifecycle Report',13,'Lee Odette Tung','2027-01-08','High','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (23,'OP-023',1,'Merchandising','Merchandise status report (2027 BTS)','BTS forecast and allocation','2027 BTS Merchanise allocation approval',13,'Lee Odette Tung','2027-01-09','High','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (24,'OP-024',1,'Merchandising','Repeat order process','For presentation to MD','for approval',13,'Lee Odette Tung','2026-12-04','High','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (25,'OP-025',1,'Operations-Concession','Memorandum: OT provisions for OPS','create memo & discuss with Ops','Approval of MD/GM/President',14,'Josephine Tan','2026-11-27','High','Completed',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (26,'OP-026',1,'Operations -Stores','Sales Report Jan-November 2026','To generate data and analyze','Identify sales factors and actionable strategies',15,'Emy Robles','2026-12-01',NULL,'In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (27,'OP-027',1,'Operations -Stores','Bazaar Management','Inventory Management for Bazaar and stores','Hit November Sales target',15,'Emy Robles','2027-01-12','High','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (28,'OP-028',1,'Operations -Stores','Policy: Using Cash Invoice','Create memo for approval','Control on manual transaction',15,'Emy Robles','2026-12-04','Critical','Started',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (29,'OP-029',1,'Operations -Stores','Rusty Lopez OUTLET store (Nangka)','Finalize transfer from Imall Leasing','Calendar of Transfer',15,'Emy Robles','2026-12-15','Critical','Started',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (30,'OP-030',1,'Operations -Stores','Compliance Requirements alignment','Prepare list','Final accountability of processing permits',15,'Emy Robles','2026-12-04','High','Started',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (31,'OP-031',1,'Marketing','Holiday campaign','Mock up and production/Bazaar promotion','Visual display, increase foot traffic',16,'Jenn Maritnez/Mktg team','2026-12-30','High','In Progress',1,1);
INSERT INTO `action_items` (`id`,`action_code`,`meeting_id`,`business_area`,`deliverable`,`actions_to_take`,`expected_results`,`accountable_user_id`,`accountable_person`,`deadline`,`priority`,`status`,`created_by`,`updated_by`) VALUES (32,'OP-032',1,'Marketing','Social media plan','Establish on line presence for Holidays','Increase following, engagement',16,'Jenn Maritnez/Mktg team','2026-12-30','High','In Progress',1,1);

SET FOREIGN_KEY_CHECKS = 1;
