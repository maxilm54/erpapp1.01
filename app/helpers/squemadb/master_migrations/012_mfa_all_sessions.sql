-- 012 (master): MFA obligatorio para todos los usuarios
-- Al desplegar MFA para todas las cuentas se invalidan las sesiones existentes.
-- Asi nadie sigue operando con una sesion abierta antes del cambio: en el
-- siguiente request se le pide login y alta/verificacion de MFA.
-- Guarda portable por si la 009 (session_version) todavia no se aplico.

SET @db_mfa_todos := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_mfa_todos AND TABLE_NAME = 'users' AND COLUMN_NAME = 'session_version');
SET @sql := IF(@existe = 1,
  'UPDATE `users` SET `session_version` = `session_version` + 1',
  'SET @noop_mfa_todos := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
