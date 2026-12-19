-- Migracion 078: impuestos opcionales de venta y tratamiento de IVA por linea.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

-- impuestos.ambito
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'impuestos' AND COLUMN_NAME = 'ambito');
SET @sql := IF(@agregar, 'ALTER TABLE impuestos ADD COLUMN ambito ENUM(''NACIONAL'',''PROVINCIAL'',''MUNICIPAL'',''OTRO'') NOT NULL DEFAULT ''NACIONAL'' AFTER tipo', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- impuestos.modo
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'impuestos' AND COLUMN_NAME = 'modo');
SET @sql := IF(@agregar, 'ALTER TABLE impuestos ADD COLUMN modo ENUM(''AGREGAR'',''INCLUIDO'') NOT NULL DEFAULT ''AGREGAR'' AFTER ambito', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- impuestos.aplica_venta
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'impuestos' AND COLUMN_NAME = 'aplica_venta');
SET @sql := IF(@agregar, 'ALTER TABLE impuestos ADD COLUMN aplica_venta TINYINT(1) NOT NULL DEFAULT 1 AFTER modo', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- impuestos.aplica_compra
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'impuestos' AND COLUMN_NAME = 'aplica_compra');
SET @sql := IF(@agregar, 'ALTER TABLE impuestos ADD COLUMN aplica_compra TINYINT(1) NOT NULL DEFAULT 1 AFTER aplica_venta', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- impuestos.orden
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'impuestos' AND COLUMN_NAME = 'orden');
SET @sql := IF(@agregar, 'ALTER TABLE impuestos ADD COLUMN orden INT NOT NULL DEFAULT 0 AFTER activo', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- presupuestos_detalle.tratamiento_iva
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'tratamiento_iva');
SET @sql := IF(@agregar, 'ALTER TABLE presupuestos_detalle ADD COLUMN tratamiento_iva ENUM(''GRAVADO'',''EXENTO'',''NO_GRAVADO'',''EXPORTACION'') NOT NULL DEFAULT ''GRAVADO'' AFTER alicuota_iva', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- notas_pedido_detalle.tratamiento_iva
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'tratamiento_iva');
SET @sql := IF(@agregar, 'ALTER TABLE notas_pedido_detalle ADD COLUMN tratamiento_iva ENUM(''GRAVADO'',''EXENTO'',''NO_GRAVADO'',''EXPORTACION'') NOT NULL DEFAULT ''GRAVADO'' AFTER alicuota_iva', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- remitos_salida_detalle.tratamiento_iva
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'tratamiento_iva');
SET @sql := IF(@agregar, 'ALTER TABLE remitos_salida_detalle ADD COLUMN tratamiento_iva ENUM(''GRAVADO'',''EXENTO'',''NO_GRAVADO'',''EXPORTACION'') NOT NULL DEFAULT ''GRAVADO'' AFTER alicuota_iva', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- comprobante_tributos.modo
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobante_tributos' AND COLUMN_NAME = 'modo');
SET @sql := IF(@agregar, 'ALTER TABLE comprobante_tributos ADD COLUMN modo ENUM(''AGREGAR'',''INCLUIDO'') NOT NULL DEFAULT ''AGREGAR'' AFTER importe_usd', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- comprobante_tributos.ambito
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobante_tributos' AND COLUMN_NAME = 'ambito');
SET @sql := IF(@agregar, 'ALTER TABLE comprobante_tributos ADD COLUMN ambito ENUM(''NACIONAL'',''PROVINCIAL'',''MUNICIPAL'',''OTRO'') NOT NULL DEFAULT ''NACIONAL'' AFTER modo', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- comprobante_tributos.sobre
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobante_tributos' AND COLUMN_NAME = 'sobre');
SET @sql := IF(@agregar, 'ALTER TABLE comprobante_tributos ADD COLUMN sobre ENUM(''NETO'',''TOTAL'',''GRAVADO'') NOT NULL DEFAULT ''NETO'' AFTER ambito', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- comprobante_tributos.base_minima
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobante_tributos' AND COLUMN_NAME = 'base_minima');
SET @sql := IF(@agregar, 'ALTER TABLE comprobante_tributos ADD COLUMN base_minima DECIMAL(18,2) NOT NULL DEFAULT 0.00 AFTER sobre', 'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
