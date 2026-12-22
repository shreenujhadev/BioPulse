-- ============================================================================
-- BioPulse Final Database Migration (Non-destructive)
-- Compatible with MariaDB 10.4+ (XAMPP) and MySQL 8.0+
-- Preserves all existing `users` and `bmi_records` data.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `biopulse`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE `biopulse`;

-- 1. Users table (base + profile/settings columns)
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `full_name` varchar(100) DEFAULT NULL AFTER `username`,
  ADD COLUMN IF NOT EXISTS `email` varchar(160) DEFAULT NULL AFTER `full_name`,
  ADD COLUMN IF NOT EXISTS `age` tinyint(3) UNSIGNED DEFAULT NULL AFTER `email`,
  ADD COLUMN IF NOT EXISTS `sex` enum('male','female','other') DEFAULT NULL AFTER `age`,
  ADD COLUMN IF NOT EXISTS `activity_level` enum('sedentary','light','moderate','active','very_active') NOT NULL DEFAULT 'moderate' AFTER `sex`,
  ADD COLUMN IF NOT EXISTS `preferred_units` enum('metric','imperial') NOT NULL DEFAULT 'metric' AFTER `activity_level`,
  ADD COLUMN IF NOT EXISTS `is_pregnant_or_postpartum` tinyint(1) NOT NULL DEFAULT 0 AFTER `preferred_units`,
  ADD COLUMN IF NOT EXISTS `medical_notes_flag` tinyint(1) NOT NULL DEFAULT 0 AFTER `is_pregnant_or_postpartum`,
  ADD COLUMN IF NOT EXISTS `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`;

SET @idx_exists := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'uniq_users_email'
);
SET @sql_idx := IF(@idx_exists = 0, 'ALTER TABLE `users` ADD UNIQUE KEY `uniq_users_email` (`email`)', 'SELECT 1');
PREPARE stmt FROM @sql_idx;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Legacy BMI records (preserved untouched for backward compatibility)
CREATE TABLE IF NOT EXISTS `bmi_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `height_cm` float NOT NULL,
  `weight_kg` float NOT NULL,
  `bmi_score` float NOT NULL,
  `ai_suggestion` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `bmi_records_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Health assessments (BMI, BMR, TDEE, WHR, Healthy Weight Range)
CREATE TABLE IF NOT EXISTS `health_assessments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `height_cm` decimal(5,2) NOT NULL,
  `weight_kg` decimal(5,2) NOT NULL,
  `age` tinyint(3) UNSIGNED DEFAULT NULL,
  `sex` enum('male','female','other') DEFAULT NULL,
  `waist_cm` decimal(5,2) DEFAULT NULL,
  `hip_cm` decimal(5,2) DEFAULT NULL,
  `activity_level` enum('sedentary','light','moderate','active','very_active') NOT NULL DEFAULT 'moderate',
  `bmi_score` decimal(5,2) NOT NULL,
  `bmi_category` varchar(60) NOT NULL,
  `bmr_kcal` decimal(7,1) DEFAULT NULL,
  `tdee_kcal` decimal(7,1) DEFAULT NULL,
  `whr_ratio` decimal(4,2) DEFAULT NULL,
  `whr_risk` varchar(40) DEFAULT NULL,
  `healthy_weight_min_kg` decimal(5,2) DEFAULT NULL,
  `healthy_weight_max_kg` decimal(5,2) DEFAULT NULL,
  `ai_suggestion` text DEFAULT NULL,
  `source` enum('calculator','bmi_legacy','migrated') NOT NULL DEFAULT 'calculator',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ha_user_created` (`user_id`, `created_at`),
  CONSTRAINT `fk_ha_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 4. Gemini AI 7-day sample meal plans
CREATE TABLE IF NOT EXISTS `meal_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(120) NOT NULL,
  `goal` enum('loss','maintenance','gain') NOT NULL DEFAULT 'maintenance',
  `diet_preference` enum('vegetarian','non_vegetarian','vegan') NOT NULL DEFAULT 'vegetarian',
  `cuisine_preference` enum('indian','international','mixed') NOT NULL DEFAULT 'indian',
  `allergies` varchar(300) DEFAULT NULL,
  `budget_preference` enum('budget','moderate','flexible') NOT NULL DEFAULT 'budget',
  `daily_calories_target` smallint(5) UNSIGNED DEFAULT NULL,
  `safety_note` text DEFAULT NULL,
  `plan_json` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_mp_user_created` (`user_id`, `created_at`),
  CONSTRAINT `fk_mp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 5. Rate limiting for Gemini API requests
CREATE TABLE IF NOT EXISTS `api_rate_limits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `endpoint` varchar(40) NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rl_user_time` (`user_id`, `requested_at`),
  CONSTRAINT `fk_rl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Note: Existing out-of-scope tables from earlier iterations (if present) are
-- intentionally NOT dropped automatically to preserve historical user data.
