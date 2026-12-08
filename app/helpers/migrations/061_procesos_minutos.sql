-- 061 (tenant): tiempos de procesos de receta en minutos
-- Los procesos de receta pasan de horas a minutos. Se convierten los valores
-- existentes (x60) y se renombra la columna para que la unidad no quede
-- ambigua. Tambien se convierte el snapshot de los procesos de las OPs ya
-- creadas (ordenes_produccion_procesos).
-- MySQL no soporta RENAME COLUMN IF EXISTS, asi que se consulta
-- information_schema + PREPARE (igual que en migraciones anteriores).
-- En un tenant nuevo, la 038 crea las tablas con horas_por_unidad y esta
-- migracion las convierte y renombra. Los valores nuevos ya nacen en minutos.

SET @db_procesos := DATABASE();

SET @rec_horas := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_procesos AND TABLE_NAME = 'recetas_procesos' AND COLUMN_NAME = 'horas_por_unidad');
SET @rec_minutos := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_procesos AND TABLE_NAME = 'recetas_procesos' AND COLUMN_NAME = 'minutos_por_unidad');
SET @sql := IF(@rec_horas = 1 AND @rec_minutos = 0,
  'UPDATE `recetas_procesos` SET `horas_por_unidad` = ROUND(`horas_por_unidad` * 60, 4)',
  'SET @noop_procesos := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(@rec_horas = 1 AND @rec_minutos = 0,
  'ALTER TABLE `recetas_procesos` CHANGE COLUMN `horas_por_unidad` `minutos_por_unidad` decimal(10,4) NOT NULL DEFAULT 0.0000 COMMENT ''Minutos estimados por pieza en este proceso''',
  'SET @noop_procesos := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @op_horas := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_procesos AND TABLE_NAME = 'ordenes_produccion_procesos' AND COLUMN_NAME = 'horas_por_unidad');
SET @op_minutos := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_procesos AND TABLE_NAME = 'ordenes_produccion_procesos' AND COLUMN_NAME = 'minutos_por_unidad');
SET @sql := IF(@op_horas = 1 AND @op_minutos = 0,
  'UPDATE `ordenes_produccion_procesos` SET `horas_por_unidad` = ROUND(`horas_por_unidad` * 60, 4)',
  'SET @noop_procesos := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(@op_horas = 1 AND @op_minutos = 0,
  'ALTER TABLE `ordenes_produccion_procesos` CHANGE COLUMN `horas_por_unidad` `minutos_por_unidad` decimal(10,4) NOT NULL DEFAULT 0.0000 COMMENT ''Snapshot de minutos estimados por pieza en este proceso''',
  'SET @noop_procesos := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (61, 'Tiempos de procesos de receta en minutos');
