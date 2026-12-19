-- 066: Bimonetario - Catalogo, produccion y SDCOMP (productos, MP, listas, procesos, comprobantes internos)
-- Migracion generada por app/helpers/generar_migraciones_bimonetarias.php
-- Compatible MySQL/MariaDB: cada columna/indice tiene guarda de information_schema.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'moneda_venta_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos` ADD COLUMN `moneda_venta_codigo` CHAR(3) NOT NULL DEFAULT ''ARS'' AFTER `precio_venta`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'precio_venta_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos` ADD COLUMN `precio_venta_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `moneda_venta_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'precio_venta_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos` ADD COLUMN `precio_venta_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_venta_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'cotizacion_actualizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos` ADD COLUMN `cotizacion_actualizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `precio_venta_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'precio_actualizado_at');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos` ADD COLUMN `precio_actualizado_at` DATETIME NULL AFTER `cotizacion_actualizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'materias_primas' AND COLUMN_NAME = 'moneda_precio_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `materias_primas` ADD COLUMN `moneda_precio_codigo` CHAR(3) NOT NULL DEFAULT ''ARS'' AFTER `precio_actual`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'materias_primas' AND COLUMN_NAME = 'precio_actual_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `materias_primas` ADD COLUMN `precio_actual_ars` DECIMAL(18,3) NOT NULL DEFAULT ''0'' AFTER `moneda_precio_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'materias_primas' AND COLUMN_NAME = 'precio_actual_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `materias_primas` ADD COLUMN `precio_actual_usd` DECIMAL(18,3) NOT NULL DEFAULT ''0'' AFTER `precio_actual_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'materias_primas' AND COLUMN_NAME = 'cotizacion_actualizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `materias_primas` ADD COLUMN `cotizacion_actualizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `precio_actual_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'materias_primas' AND COLUMN_NAME = 'precio_actualizado_at');
SET @sql := IF(@existe = 0, 'ALTER TABLE `materias_primas` ADD COLUMN `precio_actualizado_at` DATETIME NULL AFTER `cotizacion_actualizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos_costos' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos_costos` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos_costos' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos_costos` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos_costos' AND COLUMN_NAME = 'precio_compra_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos_costos` ADD COLUMN `precio_compra_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos_costos' AND COLUMN_NAME = 'precio_compra_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos_costos` ADD COLUMN `precio_compra_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_compra_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos_costos' AND COLUMN_NAME = 'costo_fijo_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos_costos` ADD COLUMN `costo_fijo_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_compra_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos_costos' AND COLUMN_NAME = 'costo_fijo_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos_costos` ADD COLUMN `costo_fijo_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `costo_fijo_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'listas_precios' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `listas_precios` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'listas_precios_detalle' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `listas_precios_detalle` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'listas_precios_detalle' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `listas_precios_detalle` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'listas_precios_detalle' AND COLUMN_NAME = 'precio_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `listas_precios_detalle` ADD COLUMN `precio_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'listas_precios_detalle' AND COLUMN_NAME = 'precio_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `listas_precios_detalle` ADD COLUMN `precio_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'historial_cambio_precios' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `historial_cambio_precios` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'historial_cambio_precios' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `historial_cambio_precios` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'historial_cambio_precios' AND COLUMN_NAME = 'precio_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `historial_cambio_precios` ADD COLUMN `precio_ars` DECIMAL(18,3) NOT NULL DEFAULT ''0'' AFTER `precio`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'historial_cambio_precios' AND COLUMN_NAME = 'precio_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `historial_cambio_precios` ADD COLUMN `precio_usd` DECIMAL(18,3) NOT NULL DEFAULT ''0'' AFTER `precio_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'recetas_procesos' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `recetas_procesos` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'recetas_procesos' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `recetas_procesos` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'recetas_procesos' AND COLUMN_NAME = 'costo_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `recetas_procesos` ADD COLUMN `costo_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `costo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'recetas_procesos' AND COLUMN_NAME = 'costo_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `recetas_procesos` ADD COLUMN `costo_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `costo_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados' AND COLUMN_NAME = 'monto_total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados` ADD COLUMN `monto_total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados' AND COLUMN_NAME = 'monto_total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados` ADD COLUMN `monto_total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados' AND COLUMN_NAME = 'saldo_pendiente_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados` ADD COLUMN `saldo_pendiente_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_total_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados' AND COLUMN_NAME = 'saldo_pendiente_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados` ADD COLUMN `saldo_pendiente_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_pendiente_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_detalle' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_detalle` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_detalle' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_detalle` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_detalle' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_detalle` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_detalle' AND COLUMN_NAME = 'precio_unitario_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_detalle` ADD COLUMN `precio_unitario_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_unitario`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_detalle' AND COLUMN_NAME = 'precio_unitario_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_detalle` ADD COLUMN `precio_unitario_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_unitario_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_detalle' AND COLUMN_NAME = 'importe_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_detalle` ADD COLUMN `importe_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `precio_unitario_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_detalle' AND COLUMN_NAME = 'importe_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_detalle` ADD COLUMN `importe_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `importe_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_pagos' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_pagos` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_pagos' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_pagos` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_pagos' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_pagos` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_pagos' AND COLUMN_NAME = 'monto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_pagos` ADD COLUMN `monto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados_pagos' AND COLUMN_NAME = 'monto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados_pagos` ADD COLUMN `monto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'compras' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `compras` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'compras' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `compras` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'compras' AND COLUMN_NAME = 'total_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `compras` ADD COLUMN `total_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'compras' AND COLUMN_NAME = 'total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `compras` ADD COLUMN `total_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'compras_detalle' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `compras_detalle` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'compras_detalle' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `compras_detalle` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'compras_detalle' AND COLUMN_NAME = 'precio_unitario_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `compras_detalle` ADD COLUMN `precio_unitario_ars` DECIMAL(18,3) NOT NULL DEFAULT ''0'' AFTER `precio_unitario`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'compras_detalle' AND COLUMN_NAME = 'precio_unitario_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `compras_detalle` ADD COLUMN `precio_unitario_usd` DECIMAL(18,3) NOT NULL DEFAULT ''0'' AFTER `precio_unitario_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos' AND INDEX_NAME = 'idx_productos_moneda_venta');
SET @sql := IF(@existe = 0, 'ALTER TABLE `productos` ADD KEY `idx_productos_moneda_venta` (`moneda_venta_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'materias_primas' AND INDEX_NAME = 'idx_mp_moneda_precio');
SET @sql := IF(@existe = 0, 'ALTER TABLE `materias_primas` ADD KEY `idx_mp_moneda_precio` (`moneda_precio_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'listas_precios' AND INDEX_NAME = 'idx_listas_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `listas_precios` ADD KEY `idx_listas_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_no_declarados' AND INDEX_NAME = 'idx_mnd_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_no_declarados` ADD KEY `idx_mnd_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (66, 'Bimonetario: catalogo, produccion y SDCOMP con importes ARS/USD');
