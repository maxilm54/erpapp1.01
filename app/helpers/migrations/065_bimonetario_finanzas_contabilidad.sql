-- 065: Bimonetario - Finanzas y contabilidad (pagos, cheques, ctactes, cajas, creditos, asientos)
-- Migracion generada por app/helpers/generar_migraciones_bimonetarias.php
-- Compatible MySQL/MariaDB: cada columna/indice tiene guarda de information_schema.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pagos' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `pagos` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pagos' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `pagos` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pagos' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `pagos` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pagos' AND COLUMN_NAME = 'monto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `pagos` ADD COLUMN `monto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pagos' AND COLUMN_NAME = 'monto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `pagos` ADD COLUMN `monto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pagos' AND COLUMN_NAME = 'saldo_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `pagos` ADD COLUMN `saldo_moneda` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cheques' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cheques` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cheques' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cheques` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cheques' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cheques` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cheques' AND COLUMN_NAME = 'monto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cheques` ADD COLUMN `monto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cheques' AND COLUMN_NAME = 'monto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cheques` ADD COLUMN `monto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corriente_clientes' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corriente_clientes` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corriente_clientes' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corriente_clientes` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corriente_clientes' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corriente_clientes` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corriente_clientes' AND COLUMN_NAME = 'monto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corriente_clientes` ADD COLUMN `monto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corriente_clientes' AND COLUMN_NAME = 'monto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corriente_clientes` ADD COLUMN `monto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corriente_clientes' AND COLUMN_NAME = 'saldo_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corriente_clientes` ADD COLUMN `saldo_moneda` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corriente_clientes' AND COLUMN_NAME = 'saldo_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corriente_clientes` ADD COLUMN `saldo_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_moneda`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corriente_clientes' AND COLUMN_NAME = 'saldo_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corriente_clientes` ADD COLUMN `saldo_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corrientes_empresa' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corrientes_empresa` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corrientes_empresa' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corrientes_empresa` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corrientes_empresa' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corrientes_empresa` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corrientes_empresa' AND COLUMN_NAME = 'monto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corrientes_empresa` ADD COLUMN `monto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corrientes_empresa' AND COLUMN_NAME = 'monto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corrientes_empresa` ADD COLUMN `monto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corrientes_empresa' AND COLUMN_NAME = 'saldo_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corrientes_empresa` ADD COLUMN `saldo_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corrientes_empresa' AND COLUMN_NAME = 'saldo_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corrientes_empresa` ADD COLUMN `saldo_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cajas_bancos' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cajas_bancos` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cajas_bancos' AND COLUMN_NAME = 'cotizacion_ultima');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cajas_bancos` ADD COLUMN `cotizacion_ultima` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cajas_bancos' AND COLUMN_NAME = 'saldo_inicial_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cajas_bancos` ADD COLUMN `saldo_inicial_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_ultima`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cajas_bancos' AND COLUMN_NAME = 'saldo_inicial_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cajas_bancos` ADD COLUMN `saldo_inicial_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_inicial_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cajas_bancos' AND COLUMN_NAME = 'saldo_actual_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cajas_bancos` ADD COLUMN `saldo_actual_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_inicial_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cajas_bancos' AND COLUMN_NAME = 'saldo_actual_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cajas_bancos` ADD COLUMN `saldo_actual_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_actual_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_caja' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_caja` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_caja' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_caja` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_caja' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_caja` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_caja' AND COLUMN_NAME = 'monto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_caja` ADD COLUMN `monto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_caja' AND COLUMN_NAME = 'monto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_caja` ADD COLUMN `monto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_caja' AND COLUMN_NAME = 'saldo_anterior_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_caja` ADD COLUMN `saldo_anterior_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_caja' AND COLUMN_NAME = 'saldo_anterior_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_caja` ADD COLUMN `saldo_anterior_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_anterior_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_caja' AND COLUMN_NAME = 'saldo_posterior_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_caja` ADD COLUMN `saldo_posterior_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_anterior_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_caja' AND COLUMN_NAME = 'saldo_posterior_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_caja` ADD COLUMN `saldo_posterior_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_posterior_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_bancarios' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_bancarios` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_bancarios' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_bancarios` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_bancarios' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_bancarios` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_bancarios' AND COLUMN_NAME = 'monto_original_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_bancarios` ADD COLUMN `monto_original_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_bancarios' AND COLUMN_NAME = 'monto_original_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_bancarios` ADD COLUMN `monto_original_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_original_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_bancarios' AND COLUMN_NAME = 'monto_cuota_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_bancarios` ADD COLUMN `monto_cuota_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_original_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_bancarios' AND COLUMN_NAME = 'monto_cuota_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_bancarios` ADD COLUMN `monto_cuota_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_cuota_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_bancarios' AND COLUMN_NAME = 'saldo_actual_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_bancarios` ADD COLUMN `saldo_actual_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_cuota_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_bancarios' AND COLUMN_NAME = 'saldo_actual_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_bancarios` ADD COLUMN `saldo_actual_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_actual_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_pagos' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_pagos` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_pagos' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_pagos` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_pagos' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_pagos` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_pagos' AND COLUMN_NAME = 'monto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_pagos` ADD COLUMN `monto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_pagos' AND COLUMN_NAME = 'monto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_pagos` ADD COLUMN `monto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_pagos' AND COLUMN_NAME = 'capital_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_pagos` ADD COLUMN `capital_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_pagos' AND COLUMN_NAME = 'capital_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_pagos` ADD COLUMN `capital_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `capital_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_pagos' AND COLUMN_NAME = 'interes_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_pagos` ADD COLUMN `interes_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `capital_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'creditos_pagos' AND COLUMN_NAME = 'interes_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `creditos_pagos` ADD COLUMN `interes_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `interes_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'conciliaciones_bancarias' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `conciliaciones_bancarias` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'conciliaciones_bancarias' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `conciliaciones_bancarias` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'conciliaciones_bancarias' AND COLUMN_NAME = 'saldo_segun_banco_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `conciliaciones_bancarias` ADD COLUMN `saldo_segun_banco_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'conciliaciones_bancarias' AND COLUMN_NAME = 'saldo_segun_banco_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `conciliaciones_bancarias` ADD COLUMN `saldo_segun_banco_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_segun_banco_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'conciliaciones_bancarias' AND COLUMN_NAME = 'saldo_segun_sistema_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `conciliaciones_bancarias` ADD COLUMN `saldo_segun_sistema_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_segun_banco_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'conciliaciones_bancarias' AND COLUMN_NAME = 'saldo_segun_sistema_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `conciliaciones_bancarias` ADD COLUMN `saldo_segun_sistema_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `saldo_segun_sistema_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'conciliaciones_detalle' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `conciliaciones_detalle` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'conciliaciones_detalle' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `conciliaciones_detalle` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'conciliaciones_detalle' AND COLUMN_NAME = 'monto_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `conciliaciones_detalle` ADD COLUMN `monto_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'conciliaciones_detalle' AND COLUMN_NAME = 'monto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `conciliaciones_detalle` ADD COLUMN `monto_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `monto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_contables' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_contables` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_contables' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_contables` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_contables' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_contables` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_contables' AND COLUMN_NAME = 'total_debe_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_contables` ADD COLUMN `total_debe_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_contables' AND COLUMN_NAME = 'total_haber_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_contables` ADD COLUMN `total_haber_ars` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_debe_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_contables' AND COLUMN_NAME = 'total_debe_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_contables` ADD COLUMN `total_debe_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_haber_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_contables' AND COLUMN_NAME = 'total_haber_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_contables` ADD COLUMN `total_haber_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `total_debe_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_detalle' AND COLUMN_NAME = 'moneda_codigo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_detalle` ADD COLUMN `moneda_codigo` CHAR(3) NOT NULL DEFAULT ''ARS''', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_detalle' AND COLUMN_NAME = 'cotizacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_detalle` ADD COLUMN `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT ''1'' AFTER `moneda_codigo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_detalle' AND COLUMN_NAME = 'cotizacion_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_detalle` ADD COLUMN `cotizacion_id` INT NULL AFTER `cotizacion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_detalle' AND COLUMN_NAME = 'importe_origen');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_detalle` ADD COLUMN `importe_origen` DECIMAL(18,6) NOT NULL DEFAULT ''0'' AFTER `cotizacion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_detalle' AND COLUMN_NAME = 'debe_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_detalle` ADD COLUMN `debe_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `importe_origen`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_detalle' AND COLUMN_NAME = 'haber_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_detalle` ADD COLUMN `haber_usd` DECIMAL(18,2) NOT NULL DEFAULT ''0'' AFTER `debe_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pagos' AND INDEX_NAME = 'idx_pagos_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `pagos` ADD KEY `idx_pagos_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cheques' AND INDEX_NAME = 'idx_cheques_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cheques` ADD KEY `idx_cheques_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corriente_clientes' AND INDEX_NAME = 'idx_cuentas_corriente_clientes_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corriente_clientes` ADD KEY `idx_cuentas_corriente_clientes_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cuentas_corrientes_empresa' AND INDEX_NAME = 'idx_cuentas_corrientes_empresa_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `cuentas_corrientes_empresa` ADD KEY `idx_cuentas_corrientes_empresa_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_caja' AND INDEX_NAME = 'idx_movimientos_caja_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `movimientos_caja` ADD KEY `idx_movimientos_caja_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'asientos_contables' AND INDEX_NAME = 'idx_asientos_contables_moneda');
SET @sql := IF(@existe = 0, 'ALTER TABLE `asientos_contables` ADD KEY `idx_asientos_contables_moneda` (`moneda_codigo`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (65, 'Bimonetario: finanzas y contabilidad con importes ARS/USD');
