-- 063: Bimonetario - Ventas (presupuestos, notas de pedido, remitos, devoluciones)
-- Migracion generada por app/helpers/generar_migraciones_bimonetarias.php
-- Compatible MySQL/MariaDB: cada columna/indice tiene guarda de information_schema.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'total_neto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `total_neto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'total_neto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `total_neto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'total_iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `total_iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'total_iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `total_iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'total_percepciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `total_percepciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'total_percepciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `total_percepciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'total_retenciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `total_retenciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'total_retenciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `total_retenciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_retenciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'tipo_comprobante_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `tipo_comprobante_id` INT NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'letra');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `letra` CHAR(1) NULL AFTER `tipo_comprobante_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'codigo_afip');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `codigo_afip` INT NULL AFTER `letra`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'punto_venta');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `punto_venta` INT NULL AFTER `codigo_afip`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'numero_comprobante');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `numero_comprobante` VARCHAR(20) NULL AFTER `punto_venta`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'cae');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `cae` VARCHAR(14) NULL AFTER `numero_comprobante`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'cae_vencimiento');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `cae_vencimiento` DATE NULL AFTER `cae`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'condicion_iva_receptor_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `condicion_iva_receptor_id` INT NULL AFTER `cae_vencimiento`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'doc_tipo_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `doc_tipo_receptor` INT NULL AFTER `condicion_iva_receptor_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'doc_numero_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `doc_numero_receptor` VARCHAR(20) NULL AFTER `doc_tipo_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `estado_fiscal` ENUM(''NO_FISCAL'',''PENDIENTE'',''EMITIDO'',''RECHAZADO'',''ANULADO'') NOT NULL DEFAULT ''NO_FISCAL'' AFTER `doc_numero_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'bimonetario_origen');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `bimonetario_origen` VARCHAR(20) NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'bimonetario_completo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD COLUMN `bimonetario_completo` TINYINT(1) NOT NULL DEFAULT ''0'' AFTER `bimonetario_origen`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'total_neto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `total_neto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'total_neto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `total_neto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'total_iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `total_iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'total_iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `total_iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'total_percepciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `total_percepciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'total_percepciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `total_percepciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'total_retenciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `total_retenciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'total_retenciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `total_retenciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_retenciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'tipo_comprobante_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `tipo_comprobante_id` INT NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'letra');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `letra` CHAR(1) NULL AFTER `tipo_comprobante_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'codigo_afip');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `codigo_afip` INT NULL AFTER `letra`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'punto_venta');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `punto_venta` INT NULL AFTER `codigo_afip`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'numero_comprobante');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `numero_comprobante` VARCHAR(20) NULL AFTER `punto_venta`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'cae');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `cae` VARCHAR(14) NULL AFTER `numero_comprobante`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'cae_vencimiento');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `cae_vencimiento` DATE NULL AFTER `cae`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'condicion_iva_receptor_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `condicion_iva_receptor_id` INT NULL AFTER `cae_vencimiento`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'doc_tipo_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `doc_tipo_receptor` INT NULL AFTER `condicion_iva_receptor_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'doc_numero_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `doc_numero_receptor` VARCHAR(20) NULL AFTER `doc_tipo_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `estado_fiscal` ENUM(''NO_FISCAL'',''PENDIENTE'',''EMITIDO'',''RECHAZADO'',''ANULADO'') NOT NULL DEFAULT ''NO_FISCAL'' AFTER `doc_numero_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'bimonetario_origen');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `bimonetario_origen` VARCHAR(20) NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'bimonetario_completo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD COLUMN `bimonetario_completo` TINYINT(1) NOT NULL DEFAULT ''0'' AFTER `bimonetario_origen`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'total_neto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `total_neto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'total_neto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `total_neto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'total_iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `total_iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'total_iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `total_iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'total_percepciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `total_percepciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'total_percepciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `total_percepciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'total_retenciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `total_retenciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'total_retenciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `total_retenciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_retenciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'tipo_comprobante_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `tipo_comprobante_id` INT NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'letra');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `letra` CHAR(1) NULL AFTER `tipo_comprobante_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'codigo_afip');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `codigo_afip` INT NULL AFTER `letra`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'punto_venta');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `punto_venta` INT NULL AFTER `codigo_afip`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'numero_comprobante');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `numero_comprobante` VARCHAR(20) NULL AFTER `punto_venta`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'cae');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `cae` VARCHAR(14) NULL AFTER `numero_comprobante`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'cae_vencimiento');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `cae_vencimiento` DATE NULL AFTER `cae`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'condicion_iva_receptor_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `condicion_iva_receptor_id` INT NULL AFTER `cae_vencimiento`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'doc_tipo_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `doc_tipo_receptor` INT NULL AFTER `condicion_iva_receptor_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'doc_numero_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `doc_numero_receptor` VARCHAR(20) NULL AFTER `doc_tipo_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `estado_fiscal` ENUM(''NO_FISCAL'',''PENDIENTE'',''EMITIDO'',''RECHAZADO'',''ANULADO'') NOT NULL DEFAULT ''NO_FISCAL'' AFTER `doc_numero_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'bimonetario_origen');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `bimonetario_origen` VARCHAR(20) NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'bimonetario_completo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD COLUMN `bimonetario_completo` TINYINT(1) NOT NULL DEFAULT ''0'' AFTER `bimonetario_origen`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'total_neto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `total_neto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'total_neto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `total_neto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'total_iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `total_iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'total_iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `total_iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'total_percepciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `total_percepciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'total_percepciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `total_percepciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'total_retenciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `total_retenciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'total_retenciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `total_retenciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_retenciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'tipo_comprobante_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `tipo_comprobante_id` INT NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'letra');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `letra` CHAR(1) NULL AFTER `tipo_comprobante_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'codigo_afip');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `codigo_afip` INT NULL AFTER `letra`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'punto_venta');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `punto_venta` INT NULL AFTER `codigo_afip`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'numero_comprobante');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `numero_comprobante` VARCHAR(20) NULL AFTER `punto_venta`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'cae');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `cae` VARCHAR(14) NULL AFTER `numero_comprobante`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'cae_vencimiento');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `cae_vencimiento` DATE NULL AFTER `cae`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'condicion_iva_receptor_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `condicion_iva_receptor_id` INT NULL AFTER `cae_vencimiento`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'doc_tipo_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `doc_tipo_receptor` INT NULL AFTER `condicion_iva_receptor_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'doc_numero_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `doc_numero_receptor` VARCHAR(20) NULL AFTER `doc_tipo_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `estado_fiscal` ENUM(''NO_FISCAL'',''PENDIENTE'',''EMITIDO'',''RECHAZADO'',''ANULADO'') NOT NULL DEFAULT ''NO_FISCAL'' AFTER `doc_numero_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'bimonetario_origen');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `bimonetario_origen` VARCHAR(20) NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND COLUMN_NAME = 'bimonetario_completo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD COLUMN `bimonetario_completo` TINYINT(1) NOT NULL DEFAULT ''0'' AFTER `bimonetario_origen`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS'' AFTER `precio`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'precio_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD COLUMN `precio_ars` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'precio_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD COLUMN `precio_usd` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `precio_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'importe_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD COLUMN `importe_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'importe_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD COLUMN `importe_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `importe_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'alicuota_iva');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD COLUMN `alicuota_iva` DECIMAL(5,2) NOT NULL DEFAULT ''0'' AFTER `importe_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD COLUMN `iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `alicuota_iva`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD COLUMN `iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'descuento_pct');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD COLUMN `descuento_pct` DECIMAL(5,2) NOT NULL DEFAULT ''0'' AFTER `iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS'' AFTER `precio`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'precio_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `precio_ars` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'precio_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `precio_usd` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `precio_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'importe_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `importe_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'importe_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `importe_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `importe_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'alicuota_iva');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `alicuota_iva` DECIMAL(5,2) NOT NULL DEFAULT ''0'' AFTER `importe_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `alicuota_iva`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'descuento_pct');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `descuento_pct` DECIMAL(5,2) NOT NULL DEFAULT ''0'' AFTER `iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS'' AFTER `precio_unitario`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'precio_unitario_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `precio_unitario_ars` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'precio_unitario_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `precio_unitario_usd` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `precio_unitario_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'importe_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `importe_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_unitario_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'importe_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `importe_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `importe_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'alicuota_iva');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `alicuota_iva` DECIMAL(5,2) NOT NULL DEFAULT ''0'' AFTER `importe_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `alicuota_iva`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'descuento_pct');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `descuento_pct` DECIMAL(5,2) NOT NULL DEFAULT ''0'' AFTER `iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS'' AFTER `precio_unitario`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND COLUMN_NAME = 'precio_unitario_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD COLUMN `precio_unitario_ars` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND COLUMN_NAME = 'precio_unitario_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD COLUMN `precio_unitario_usd` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `precio_unitario_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND COLUMN_NAME = 'importe_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD COLUMN `importe_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_unitario_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND COLUMN_NAME = 'importe_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD COLUMN `importe_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `importe_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND COLUMN_NAME = 'alicuota_iva');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD COLUMN `alicuota_iva` DECIMAL(5,2) NOT NULL DEFAULT ''0'' AFTER `importe_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND COLUMN_NAME = 'iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD COLUMN `iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `alicuota_iva`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND COLUMN_NAME = 'iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD COLUMN `iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND COLUMN_NAME = 'descuento_pct');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD COLUMN `descuento_pct` DECIMAL(5,2) NOT NULL DEFAULT ''0'' AFTER `iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_reembolsos' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_reembolsos` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS'' AFTER `monto`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_reembolsos' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_reembolsos` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_reembolsos' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_reembolsos` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_reembolsos' AND COLUMN_NAME = 'monto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_reembolsos` ADD COLUMN `monto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_reembolsos' AND COLUMN_NAME = 'monto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_reembolsos` ADD COLUMN `monto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND INDEX_NAME = 'idx_presupuestos_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD KEY `idx_presupuestos_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos' AND INDEX_NAME = 'idx_presupuestos_estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos` ADD KEY `idx_presupuestos_estado_fiscal` (`estado_fiscal`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND INDEX_NAME = 'idx_notas_pedido_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD KEY `idx_notas_pedido_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido' AND INDEX_NAME = 'idx_notas_pedido_estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido` ADD KEY `idx_notas_pedido_estado_fiscal` (`estado_fiscal`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND INDEX_NAME = 'idx_remitos_salida_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD KEY `idx_remitos_salida_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida' AND INDEX_NAME = 'idx_remitos_salida_estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida` ADD KEY `idx_remitos_salida_estado_fiscal` (`estado_fiscal`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND INDEX_NAME = 'idx_devoluciones_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD KEY `idx_devoluciones_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones' AND INDEX_NAME = 'idx_devoluciones_estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones` ADD KEY `idx_devoluciones_estado_fiscal` (`estado_fiscal`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'presupuestos_detalle' AND INDEX_NAME = 'idx_presupuestos_detalle_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `presupuestos_detalle` ADD KEY `idx_presupuestos_detalle_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'notas_pedido_detalle' AND INDEX_NAME = 'idx_notas_pedido_detalle_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `notas_pedido_detalle` ADD KEY `idx_notas_pedido_detalle_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'remitos_salida_detalle' AND INDEX_NAME = 'idx_remitos_salida_detalle_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `remitos_salida_detalle` ADD KEY `idx_remitos_salida_detalle_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'devoluciones_detalle' AND INDEX_NAME = 'idx_devoluciones_detalle_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `devoluciones_detalle` ADD KEY `idx_devoluciones_detalle_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (63, 'Bimonetario: ventas con importes ARS/USD, cotizacion y campos fiscales');
