-- 051: Porcentaje de ajuste inicial de las listas de precios
-- Al crear una lista se puede indicar un aumento (positivo) o descuento
-- (negativo) sobre el precio de venta del producto. Queda guardado como
-- referencia del ajuste con el que nacio la lista.

SET @db_lp := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_lp AND TABLE_NAME = 'listas_precios' AND COLUMN_NAME = 'ajuste_porcentaje');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `listas_precios` ADD COLUMN `ajuste_porcentaje` decimal(6,2) NOT NULL DEFAULT 0.00 AFTER `es_base`',
  'SET @noop_lpajuste := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (51, 'Porcentaje de ajuste inicial en listas de precios');
