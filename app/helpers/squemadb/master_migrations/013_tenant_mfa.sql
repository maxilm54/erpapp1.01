-- 013 (master): MFA configurable por empresa
-- Permite al superadmin exigir o no la verificacion en dos pasos (TOTP)
-- para los usuarios de cada empresa. Por defecto queda exigida para no
-- cambiar el comportamiento actual de las instalaciones existentes.
-- Guarda portable para MySQL/MariaDB (no usar ADD COLUMN IF NOT EXISTS).

SET @db_mfa_tenant := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_mfa_tenant AND TABLE_NAME = 'tenants' AND COLUMN_NAME = 'mfa_habilitado');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `tenants` ADD COLUMN `mfa_habilitado` tinyint(1) NOT NULL DEFAULT 1',
  'SET @noop_mfa_tenant := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
