-- 072: IVA por producto/materia prima, punto de venta en numeradores y
-- numeracion formateada de cobranzas.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

-- IVA por producto
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'alicuota_iva');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `productos` ADD COLUMN `alicuota_iva` DECIMAL(5,2) NOT NULL DEFAULT 21.00 AFTER `precio_venta_usd`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- IVA por materia prima
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'materias_primas' AND COLUMN_NAME = 'alicuota_iva');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `materias_primas` ADD COLUMN `alicuota_iva` DECIMAL(5,2) NOT NULL DEFAULT 21.00 AFTER `precio_actual_usd`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Punto de venta del numerador
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'numeradores' AND COLUMN_NAME = 'punto_venta');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `numeradores` ADD COLUMN `punto_venta` INT NOT NULL DEFAULT 0 AFTER `prefijo`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Numero formateado y punto de venta de la cobranza (snapshot)
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cobranzas' AND COLUMN_NAME = 'punto_venta');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `cobranzas` ADD COLUMN `punto_venta` INT NOT NULL DEFAULT 0 AFTER `numero`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cobranzas' AND COLUMN_NAME = 'numero_formateado');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `cobranzas` ADD COLUMN `numero_formateado` VARCHAR(30) DEFAULT NULL AFTER `punto_venta`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `numeradores` (`tipo`, `ultimo_numero`, `incremento`, `prefijo`)
VALUES
  ('REMITO', 0, 1, 'R-'),
  ('PRESUPUESTO', 0, 1, 'PR-'),
  ('NOTA_PEDIDO', 0, 1, 'NP-'),
  ('DEVOLUCION', 0, 1, 'DEV-'),
  ('TRANSFERENCIA', 0, 1, 'TR-'),
  ('ORDEN_PAGO', 0, 1, 'OP-'),
  ('COBRANZA', 0, 1, 'COB-');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (72, 'IVA por producto/materia prima, punto de venta y numeracion formateada de cobranzas');
