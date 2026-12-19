-- 064: Bimonetario - Compras (OC, ingresos, facturas de compra, ordenes de pago, gastos)
-- Migracion generada por app/helpers/generar_migraciones_bimonetarias.php
-- Compatible MySQL/MariaDB: cada columna/indice tiene guarda de information_schema.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'total_neto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `total_neto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'total_neto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `total_neto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'total_iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `total_iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'total_iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `total_iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'total_percepciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `total_percepciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'total_percepciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `total_percepciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'total_retenciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `total_retenciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'total_retenciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `total_retenciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_retenciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'bimonetario_origen');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `bimonetario_origen` VARCHAR(20) NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND COLUMN_NAME = 'bimonetario_completo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD COLUMN `bimonetario_completo` TINYINT(1) NOT NULL DEFAULT ''0'' AFTER `bimonetario_origen`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS'' AFTER `precio_unitario`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND COLUMN_NAME = 'precio_unitario_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD COLUMN `precio_unitario_ars` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND COLUMN_NAME = 'precio_unitario_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD COLUMN `precio_unitario_usd` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `precio_unitario_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND COLUMN_NAME = 'importe_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD COLUMN `importe_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_unitario_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND COLUMN_NAME = 'importe_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD COLUMN `importe_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `importe_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND COLUMN_NAME = 'alicuota_iva');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD COLUMN `alicuota_iva` DECIMAL(5,2) NOT NULL DEFAULT ''0'' AFTER `importe_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND COLUMN_NAME = 'iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD COLUMN `iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `alicuota_iva`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND COLUMN_NAME = 'iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD COLUMN `iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND COLUMN_NAME = 'descuento_pct');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD COLUMN `descuento_pct` DECIMAL(5,2) NOT NULL DEFAULT ''0'' AFTER `iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ingresos_mercaderia_detalle' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ingresos_mercaderia_detalle` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS'' AFTER `cantidad`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ingresos_mercaderia_detalle' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ingresos_mercaderia_detalle` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ingresos_mercaderia_detalle' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ingresos_mercaderia_detalle` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ingresos_mercaderia_detalle' AND COLUMN_NAME = 'precio_unitario');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ingresos_mercaderia_detalle` ADD COLUMN `precio_unitario` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ingresos_mercaderia_detalle' AND COLUMN_NAME = 'precio_unitario_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ingresos_mercaderia_detalle` ADD COLUMN `precio_unitario_ars` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `precio_unitario`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ingresos_mercaderia_detalle' AND COLUMN_NAME = 'precio_unitario_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ingresos_mercaderia_detalle` ADD COLUMN `precio_unitario_usd` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `precio_unitario_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ingresos_mercaderia_detalle' AND COLUMN_NAME = 'importe_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ingresos_mercaderia_detalle` ADD COLUMN `importe_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_unitario_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ingresos_mercaderia_detalle' AND COLUMN_NAME = 'importe_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ingresos_mercaderia_detalle` ADD COLUMN `importe_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `importe_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'total_neto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `total_neto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'total_neto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `total_neto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'total_iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `total_iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'total_iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `total_iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'total_percepciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `total_percepciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'total_percepciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `total_percepciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'total_retenciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `total_retenciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'total_retenciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `total_retenciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_retenciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'tipo_comprobante_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `tipo_comprobante_id` INT NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'letra');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `letra` CHAR(1) NULL AFTER `tipo_comprobante_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'codigo_afip');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `codigo_afip` INT NULL AFTER `letra`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'punto_venta');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `punto_venta` INT NULL AFTER `codigo_afip`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'numero_comprobante');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `numero_comprobante` VARCHAR(20) NULL AFTER `punto_venta`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'cae');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `cae` VARCHAR(14) NULL AFTER `numero_comprobante`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'cae_vencimiento');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `cae_vencimiento` DATE NULL AFTER `cae`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'condicion_iva_receptor_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `condicion_iva_receptor_id` INT NULL AFTER `cae_vencimiento`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'doc_tipo_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `doc_tipo_receptor` INT NULL AFTER `condicion_iva_receptor_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'doc_numero_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `doc_numero_receptor` VARCHAR(20) NULL AFTER `doc_tipo_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `estado_fiscal` ENUM(''NO_FISCAL'',''PENDIENTE'',''EMITIDO'',''RECHAZADO'',''ANULADO'') NOT NULL DEFAULT ''NO_FISCAL'' AFTER `doc_numero_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'bimonetario_origen');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `bimonetario_origen` VARCHAR(20) NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'bimonetario_completo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `bimonetario_completo` TINYINT(1) NOT NULL DEFAULT ''0'' AFTER `bimonetario_origen`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'condicion_iva_emisor_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `condicion_iva_emisor_id` INT NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'tipo_documento_emisor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `tipo_documento_emisor` INT NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'numero_documento_emisor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `numero_documento_emisor` VARCHAR(20) NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'monto_base_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `monto_base_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'monto_base_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `monto_base_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_base_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'monto_iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `monto_iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_base_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'monto_iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `monto_iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'monto_total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `monto_total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'monto_total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `monto_total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra_ocs' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra_ocs` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS'' AFTER `monto_asignado`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra_ocs' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra_ocs` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra_ocs' AND COLUMN_NAME = 'monto_asignado_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra_ocs` ADD COLUMN `monto_asignado_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra_ocs' AND COLUMN_NAME = 'monto_asignado_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra_ocs` ADD COLUMN `monto_asignado_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_asignado_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_pago' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_pago` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_pago' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_pago` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_pago' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_pago` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_pago' AND COLUMN_NAME = 'monto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_pago` ADD COLUMN `monto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_pago' AND COLUMN_NAME = 'monto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_pago` ADD COLUMN `monto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_pago' AND COLUMN_NAME = 'retenciones_total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_pago` ADD COLUMN `retenciones_total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_pago' AND COLUMN_NAME = 'retenciones_total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_pago` ADD COLUMN `retenciones_total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `retenciones_total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_pago' AND COLUMN_NAME = 'neto_pagado_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_pago` ADD COLUMN `neto_pagado_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `retenciones_total_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_pago' AND COLUMN_NAME = 'neto_pagado_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_pago` ADD COLUMN `neto_pagado_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `neto_pagado_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'total_neto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `total_neto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'total_neto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `total_neto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'total_iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `total_iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_neto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'total_iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `total_iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'total_percepciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `total_percepciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'total_percepciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `total_percepciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'total_retenciones_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `total_retenciones_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_percepciones_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'total_retenciones_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `total_retenciones_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_retenciones_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'tipo_comprobante_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `tipo_comprobante_id` INT NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'letra');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `letra` CHAR(1) NULL AFTER `tipo_comprobante_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'codigo_afip');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `codigo_afip` INT NULL AFTER `letra`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'punto_venta');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `punto_venta` INT NULL AFTER `codigo_afip`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'numero_comprobante');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `numero_comprobante` VARCHAR(20) NULL AFTER `punto_venta`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'cae');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `cae` VARCHAR(14) NULL AFTER `numero_comprobante`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'cae_vencimiento');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `cae_vencimiento` DATE NULL AFTER `cae`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'condicion_iva_receptor_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `condicion_iva_receptor_id` INT NULL AFTER `cae_vencimiento`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'doc_tipo_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `doc_tipo_receptor` INT NULL AFTER `condicion_iva_receptor_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'doc_numero_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `doc_numero_receptor` VARCHAR(20) NULL AFTER `doc_tipo_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `estado_fiscal` ENUM(''NO_FISCAL'',''PENDIENTE'',''EMITIDO'',''RECHAZADO'',''ANULADO'') NOT NULL DEFAULT ''NO_FISCAL'' AFTER `doc_numero_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'bimonetario_origen');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `bimonetario_origen` VARCHAR(20) NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'bimonetario_completo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `bimonetario_completo` TINYINT(1) NOT NULL DEFAULT ''0'' AFTER `bimonetario_origen`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'monto_total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `monto_total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'monto_total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `monto_total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'monto_base_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `monto_base_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_total_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'monto_base_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `monto_base_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_base_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'monto_impuesto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `monto_impuesto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_base_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'monto_impuesto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `monto_impuesto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_impuesto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'alicuota_iva');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `alicuota_iva` DECIMAL(5,2) NOT NULL DEFAULT ''0'' AFTER `monto_impuesto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'percepcion_iibb_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `percepcion_iibb_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `alicuota_iva`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'percepcion_iibb_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `percepcion_iibb_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `percepcion_iibb_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'percepcion_iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `percepcion_iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `percepcion_iibb_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'percepcion_iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `percepcion_iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `percepcion_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'retencion_ganancias_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `retencion_ganancias_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `percepcion_iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'retencion_ganancias_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `retencion_ganancias_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `retencion_ganancias_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'retencion_iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `retencion_iva_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `retencion_ganancias_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'retencion_iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `retencion_iva_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `retencion_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'retencion_iibb_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `retencion_iibb_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `retencion_iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND COLUMN_NAME = 'retencion_iibb_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD COLUMN `retencion_iibb_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `retencion_iibb_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra' AND INDEX_NAME = 'idx_ordenes_compra_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra` ADD KEY `idx_ordenes_compra_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND INDEX_NAME = 'idx_facturas_compra_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD KEY `idx_facturas_compra_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND INDEX_NAME = 'idx_facturas_compra_estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD KEY `idx_facturas_compra_estado_fiscal` (`estado_fiscal`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND INDEX_NAME = 'idx_gastos_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD KEY `idx_gastos_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'gastos' AND INDEX_NAME = 'idx_gastos_estado_fiscal');
SET @sql := IF(@existe = 0, 'ALTER TABLE `gastos` ADD KEY `idx_gastos_estado_fiscal` (`estado_fiscal`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_compra_detalle' AND INDEX_NAME = 'idx_ordenes_compra_detalle_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ordenes_compra_detalle` ADD KEY `idx_ordenes_compra_detalle_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ingresos_mercaderia_detalle' AND INDEX_NAME = 'idx_ingresos_mercaderia_detalle_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `ingresos_mercaderia_detalle` ADD KEY `idx_ingresos_mercaderia_detalle_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (64, 'Bimonetario: compras con importes ARS/USD, IVA y campos fiscales');
