-- 014: Datos fiscales de la empresa (ARCA)
-- Columnas aditivas en tenants. Compatible MySQL/MariaDB con guardas.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='tenants' AND COLUMN_NAME='condicion_iva_id');
SET @sql := IF(@existe=0, 'ALTER TABLE `tenants` ADD COLUMN `condicion_iva_id` INT DEFAULT NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='tenants' AND COLUMN_NAME='ingresos_brutos');
SET @sql := IF(@existe=0, 'ALTER TABLE `tenants` ADD COLUMN `ingresos_brutos` VARCHAR(30) DEFAULT NULL AFTER `condicion_iva_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='tenants' AND COLUMN_NAME='inicio_actividades');
SET @sql := IF(@existe=0, 'ALTER TABLE `tenants` ADD COLUMN `inicio_actividades` DATE DEFAULT NULL AFTER `ingresos_brutos`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='tenants' AND COLUMN_NAME='provincia_id');
SET @sql := IF(@existe=0, 'ALTER TABLE `tenants` ADD COLUMN `provincia_id` INT DEFAULT NULL AFTER `inicio_actividades`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='tenants' AND COLUMN_NAME='domicilio_fiscal');
SET @sql := IF(@existe=0, 'ALTER TABLE `tenants` ADD COLUMN `domicilio_fiscal` VARCHAR(255) DEFAULT NULL AFTER `provincia_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='tenants' AND COLUMN_NAME='codigo_postal');
SET @sql := IF(@existe=0, 'ALTER TABLE `tenants` ADD COLUMN `codigo_postal` VARCHAR(10) DEFAULT NULL AFTER `domicilio_fiscal`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='tenants' AND COLUMN_NAME='ambiente_arca');
SET @sql := IF(@existe=0, 'ALTER TABLE `tenants` ADD COLUMN `ambiente_arca` ENUM(''HOMOLOGACION'',''PRODUCCION'') NOT NULL DEFAULT ''HOMOLOGACION'' AFTER `codigo_postal`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
