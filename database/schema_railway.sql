-- BioPulse schema (MySQL 8.0/9.x and MariaDB 10.4+ compatible)
-- Idempotent CREATE TABLE IF NOT EXISTS statements only; safe on fresh DBs.

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(160) DEFAULT NULL,
  `email_verified_at` datetime DEFAULT NULL,
  `age` tinyint(3) UNSIGNED DEFAULT NULL,
  `sex` enum('male','female','other') DEFAULT NULL,
  `activity_level` enum('sedentary','light','moderate','active','very_active') NOT NULL DEFAULT 'moderate',
  `preferred_units` enum('metric','imperial') NOT NULL DEFAULT 'metric',
  `preferred_theme` enum('dark','light') NOT NULL DEFAULT 'dark',
  `is_pregnant_or_postpartum` tinyint(1) NOT NULL DEFAULT 0,
  `medical_notes_flag` tinyint(1) NOT NULL DEFAULT 0,
  `onboarding_completed_at` datetime DEFAULT NULL,
  `terms_accepted_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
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
  `recorded_date` date DEFAULT NULL,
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
  KEY `idx_ha_user_recorded` (`user_id`, `recorded_date`),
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
  KEY `idx_rl_user_endpoint_time` (`user_id`, `endpoint`, `requested_at`),
  CONSTRAINT `fk_rl_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Single-use expiring tokens for email verification & password reset (stores SHA-256 hash only)
CREATE TABLE IF NOT EXISTS `auth_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `purpose` enum('email_verify','password_reset') NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_token_hash` (`token_hash`),
  KEY `idx_at_user_purpose` (`user_id`, `purpose`, `created_at`),
  CONSTRAINT `fk_at_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Login attempt throttling / brute-force protection (stores hashed IP + username identifier)
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_hash` char(64) NOT NULL,
  `identifier` varchar(160) NOT NULL,
  `succeeded` tinyint(1) NOT NULL DEFAULT 0,
  `attempted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_la_ip_time` (`ip_hash`, `attempted_at`),
  KEY `idx_la_id_time` (`identifier`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Privacy-safe event counters (no PHI, no emails, no passwords, no prompts)
CREATE TABLE IF NOT EXISTS `analytics_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_name` varchar(50) NOT NULL,
  `meta_json` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ae_event_time` (`event_name`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Non-sensitive audit log for security events (password changes, deletions, verifications)
CREATE TABLE IF NOT EXISTS `security_audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `event_type` varchar(60) NOT NULL,
  `ip_hash` char(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sal_user_time` (`user_id`, `created_at`),
  KEY `idx_sal_event_time` (`event_type`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
