-- 073: Precios de compra de productos y materias primas, con IVA y
-- proveedor prioritario opcional.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos_costos' AND COLUMN_NAME = 'alicuota_iva');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `productos_costos` ADD COLUMN `alicuota_iva` DECIMAL(5,2) NOT NULL DEFAULT 21.00 AFTER `precio_compra_usd`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos_costos' AND COLUMN_NAME = 'proveedor_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `productos_costos` ADD COLUMN `proveedor_id` INT DEFAULT NULL AFTER `alicuota_iva`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'materias_primas' AND COLUMN_NAME = 'proveedor_prioritario_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `materias_primas` ADD COLUMN `proveedor_prioritario_id` INT DEFAULT NULL AFTER `alicuota_iva`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (73, 'Precios de compra de productos y materias primas con IVA y proveedor prioritario');
