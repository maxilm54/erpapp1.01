-- 009 (master): Version de sesion por usuario
-- Al cambiar la contraseña se incrementa session_version. Auth::requireLogin
-- compara la version de la sesion contra la de la BD y cierra las sesiones
-- viejas (incluida la de otros navegadores).
-- MySQL no soporta ADD COLUMN IF NOT EXISTS: guarda portable.

SET @db_sesion := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_sesion AND TABLE_NAME = 'users' AND COLUMN_NAME = 'session_version');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `users` ADD COLUMN `session_version` int(11) NOT NULL DEFAULT 1',
  'SET @noop_sesion := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE `users` SET `session_version` = 1 WHERE `session_version` IS NULL;
