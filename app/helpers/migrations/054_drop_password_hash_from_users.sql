-- 054 (tenant): quitar password_hash de la copia local de users
-- La autenticacion siempre se valida contra la BD master. La tabla users de
-- cada tenant solo existe para FKs y nombre visible, no necesita el hash.
-- Guarda portable para no fallar si el schema base ya no trae la columna.

SET @db_hash := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_hash AND TABLE_NAME = 'users' AND COLUMN_NAME = 'password_hash');
SET @sql := IF(@existe = 1,
  'ALTER TABLE `users` DROP COLUMN `password_hash`',
  'SET @noop_hash := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
