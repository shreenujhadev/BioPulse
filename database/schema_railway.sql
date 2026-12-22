-- BioPulse fresh schema (MySQL 8.0+ and MariaDB 10.4+ compatible)
-- Uses CREATE TABLE IF NOT EXISTS only (no CREATE DATABASE / USE / ALTER ... IF NOT EXISTS),
-- so it works cleanly inside any pre-created database (e.g., Railway's `railway` DB).

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `age` tinyint(3) UNSIGNED DEFAULT NULL,
  `sex` enum('male','female','other') DEFAULT NULL,
  `activity_level` enum('sedentary','light','moderate','active','very_active') NOT NULL DEFAULT 'moderate',
  `preferred_units` enum('metric','imperial') NOT NULL DEFAULT 'metric',
  `is_pregnant_or_postpartum` tinyint(1) NOT NULL DEFAULT 0,
  `medical_notes_flag` tinyint(1) NOT NULL DEFAULT 0,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `bmi_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `height_cm` float NOT NULL,
  `weight_kg` float NOT NULL,
  `bmi_score` float NOT NULL,
  `ai_suggestion` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `bmi_records_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ha_user_created` (`user_id`, `created_at`),
  CONSTRAINT `fk_ha_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_mp_user_created` (`user_id`, `created_at`),
  CONSTRAINT `fk_mp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `api_rate_limits` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `endpoint` varchar(40) NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rl_user_time` (`user_id`, `requested_at`),
  CONSTRAINT `fk_rl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
