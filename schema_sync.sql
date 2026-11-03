-- SkillSync Database Schema Synchronization Script
-- Run this script in phpMyAdmin on your hosting server to ensure 100% table and column compatibility.

-- 1. Ensure users table has all required columns
ALTER TABLE `users` 
    ADD COLUMN IF NOT EXISTS `role` ENUM('user', 'moderator', 'support_admin', 'analytics_admin', 'super_admin') DEFAULT 'user',
    ADD COLUMN IF NOT EXISTS `is_verified` TINYINT(1) DEFAULT 0,
    ADD COLUMN IF NOT EXISTS `otp_code` VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS `otp_expires_at` TIMESTAMP NULL,
    ADD COLUMN IF NOT EXISTS `status` ENUM('Active', 'Suspended') DEFAULT 'Active',
    ADD COLUMN IF NOT EXISTS `profile_image` VARCHAR(255) NULL,
    ADD COLUMN IF NOT EXISTS `timezone` VARCHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS `last_active_at` TIMESTAMP NULL;

-- 2. Announcements table
CREATE TABLE IF NOT EXISTS `announcements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `cta_text` VARCHAR(100),
    `cta_link` VARCHAR(255),
    `start_date` DATE,
    `end_date` DATE,
    `is_active` BOOLEAN DEFAULT TRUE,
    `created_by` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Announcement Views tracking table
CREATE TABLE IF NOT EXISTS `announcement_views` (
    `user_id` INT NOT NULL,
    `announcement_id` INT NOT NULL,
    `viewed_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`, `announcement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Email logs table
CREATE TABLE IF NOT EXISTS `email_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `recipient` VARCHAR(255) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `status` ENUM('Sent', 'Failed') DEFAULT 'Sent',
    `error_message` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Notifications table updates
ALTER TABLE `notifications`
    ADD COLUMN IF NOT EXISTS `type` ENUM('exchange_request', 'exchange_accepted', 'exchange_rejected', 'session_proposed', 'session_confirmed', 'announcement', 'system') DEFAULT 'system';

-- 6. Sessions table timezone additions
ALTER TABLE `sessions`
    ADD COLUMN IF NOT EXISTS `canonical_start_utc` DATETIME NULL,
    ADD COLUMN IF NOT EXISTS `creator_timezone` VARCHAR(64) NULL;

-- 7. Audit logs table
CREATE TABLE IF NOT EXISTS `audit_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `admin_id` INT NOT NULL,
    `action` VARCHAR(255) NOT NULL,
    `target_type` VARCHAR(100),
    `target_id` INT,
    `reason` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`admin_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 8. Reports table
CREATE TABLE IF NOT EXISTS `reports` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `reported_by` INT NOT NULL,
    `reported_user_id` INT NULL,
    `target_type` ENUM('user', 'skill', 'exchange', 'conversation', 'session') NOT NULL,
    `target_id` INT NOT NULL,
    `reason` TEXT NOT NULL,
    `status` ENUM('Pending', 'Under Review', 'Resolved', 'Dismissed') DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`reported_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`reported_user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

