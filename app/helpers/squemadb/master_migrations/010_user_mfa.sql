-- 010 (master): MFA (TOTP) para SUPERADMIN
-- Columnas en users + codigos de recuperacion de un solo uso.
-- Guardas portables para MySQL/MariaDB: no usar ADD COLUMN IF NOT EXISTS.

SET @db_mfa := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_mfa AND TABLE_NAME = 'users' AND COLUMN_NAME = 'mfa_enabled');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `users` ADD COLUMN `mfa_enabled` tinyint(1) NOT NULL DEFAULT 0',
  'SET @noop_mfa_enabled := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_mfa AND TABLE_NAME = 'users' AND COLUMN_NAME = 'mfa_secret');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `users` ADD COLUMN `mfa_secret` varchar(64) DEFAULT NULL',
  'SET @noop_mfa_secret := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_mfa AND TABLE_NAME = 'users' AND COLUMN_NAME = 'mfa_last_used_step');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `users` ADD COLUMN `mfa_last_used_step` bigint(20) DEFAULT NULL',
  'SET @noop_mfa_step := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_mfa AND TABLE_NAME = 'users' AND COLUMN_NAME = 'mfa_enrolled_at');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `users` ADD COLUMN `mfa_enrolled_at` timestamp NULL DEFAULT NULL',
  'SET @noop_mfa_enrolled := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `mfa_recovery_codes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `used_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_mfa_recovery_user` (`user_id`, `used_at`),
  CONSTRAINT `fk_mfa_recovery_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
