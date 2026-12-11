-- OPCOM Meeting Productivity Tracker Database Schema (phpMyAdmin & MySQL 5.7+/8+/MariaDB Compatible)
CREATE DATABASE IF NOT EXISTS `opcom_tracker` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `opcom_tracker`;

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

-- MySQL Triggers (also assist direct inserts/updates via phpMyAdmin)
DROP TRIGGER IF EXISTS `trg_action_items_before_insert`;
DROP TRIGGER IF EXISTS `trg_action_items_before_update`;

DELIMITER $$

CREATE TRIGGER `trg_action_items_before_insert`
BEFORE INSERT ON `action_items`
FOR EACH ROW
BEGIN
    DECLARE v_next_num INT DEFAULT 1;
    DECLARE v_user_name VARCHAR(150);

    IF NEW.action_code IS NULL OR TRIM(NEW.action_code) = '' THEN
        SELECT COALESCE(MAX(CAST(SUBSTRING(action_code, 4) AS UNSIGNED)), 0) + 1
          INTO v_next_num
          FROM action_items
         WHERE action_code REGEXP '^OP-[0-9]+$';
        SET NEW.action_code = CONCAT('OP-', LPAD(v_next_num, 3, '0'));
    END IF;

    IF NEW.accountable_user_id IS NOT NULL AND (NEW.accountable_person IS NULL OR TRIM(NEW.accountable_person) = '') THEN
        SELECT full_name INTO v_user_name FROM users WHERE id = NEW.accountable_user_id LIMIT 1;
        IF v_user_name IS NOT NULL THEN
            SET NEW.accountable_person = v_user_name;
        END IF;
    END IF;
END$$

CREATE TRIGGER `trg_action_items_before_update`
BEFORE UPDATE ON `action_items`
FOR EACH ROW
BEGIN
    DECLARE v_user_name VARCHAR(150);

    IF NEW.accountable_user_id IS NOT NULL AND (NEW.accountable_user_id <> OLD.accountable_user_id OR NEW.accountable_person IS NULL OR TRIM(NEW.accountable_person) = '') THEN
        SELECT full_name INTO v_user_name FROM users WHERE id = NEW.accountable_user_id LIMIT 1;
        IF v_user_name IS NOT NULL THEN
            SET NEW.accountable_person = v_user_name;
        END IF;
    END IF;
END$$

DELIMITER ;
