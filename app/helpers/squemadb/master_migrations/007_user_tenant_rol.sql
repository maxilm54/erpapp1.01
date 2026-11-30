-- 007 (master): Rol por empresa
-- El rol deja de ser global: cada asignacion user_tenant puede tener su
-- propio rol_clave, que es el que usa Auth::getRolEfectivo() y Access.
-- users.rol queda como fallback global (y para SUPERADMIN).
--
-- MySQL no soporta ADD COLUMN IF NOT EXISTS, asi que se usa la guarda
-- portable de information_schema + PREPARE.

SET @db_roles := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_roles AND TABLE_NAME = 'user_tenant' AND COLUMN_NAME = 'rol_clave');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `user_tenant` ADD COLUMN `rol_clave` varchar(50) DEFAULT NULL AFTER `tenant_id`',
  'SET @noop_roles := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

UPDATE `user_tenant` ut
INNER JOIN `users` u ON u.id = ut.user_id
SET ut.rol_clave = u.rol
WHERE ut.rol_clave IS NULL;
