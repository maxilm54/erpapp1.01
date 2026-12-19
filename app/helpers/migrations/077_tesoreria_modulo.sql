-- 077: Modulo propio de Tesoreria (cuentas, movimientos y transferencias)
-- Compatible MySQL/MariaDB con guardas.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

-- ==================================================================
-- Renombrar las tablas heredadas a Tesoreria
-- ==================================================================
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.TABLES
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'cajas_bancos') > 0
  AND (SELECT COUNT(*) FROM information_schema.TABLES
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_cuentas') = 0,
  'RENAME TABLE `cajas_bancos` TO `tesoreria_cuentas`',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.TABLES
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'movimientos_caja') > 0
  AND (SELECT COUNT(*) FROM information_schema.TABLES
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos') = 0,
  'RENAME TABLE `movimientos_caja` TO `tesoreria_movimientos`',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ==================================================================
-- tesoreria_cuentas: quitar la columna legacy moneda (duplicada de moneda_codigo)
-- ==================================================================
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_cuentas' AND COLUMN_NAME = 'moneda') > 0,
  'UPDATE `tesoreria_cuentas` SET `moneda_codigo` = IF(UPPER(COALESCE(`moneda`, '''')) = ''USD'', ''USD'', ''ARS'') WHERE `moneda` IS NOT NULL AND `moneda` <> ''''',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_cuentas' AND COLUMN_NAME = 'moneda') > 0,
  'ALTER TABLE `tesoreria_cuentas` DROP COLUMN `moneda`',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ==================================================================
-- tesoreria_movimientos: columnas propias del modulo
-- ==================================================================
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos' AND COLUMN_NAME = 'caja_banco_id') > 0
  AND (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos' AND COLUMN_NAME = 'cuenta_id') = 0,
  'ALTER TABLE `tesoreria_movimientos` CHANGE COLUMN `caja_banco_id` `cuenta_id` INT(11) NOT NULL',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Normalizar movimientos legacy de tipo TRANSFERENCIA antes de ajustar el enum
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos' AND COLUMN_NAME = 'tipo'
     AND COLUMN_TYPE LIKE '%TRANSFERENCIA%') > 0,
  'UPDATE `tesoreria_movimientos` SET `tipo` = ''EGRESO'' WHERE `tipo` = ''TRANSFERENCIA''',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos' AND COLUMN_NAME = 'tipo'
     AND COLUMN_TYPE LIKE '%TRANSFERENCIA%') > 0,
  'ALTER TABLE `tesoreria_movimientos` MODIFY COLUMN `tipo` ENUM(''INGRESO'',''EGRESO'') NOT NULL',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos' AND COLUMN_NAME = 'transferencia_id') = 0,
  'ALTER TABLE `tesoreria_movimientos` ADD COLUMN `transferencia_id` INT(11) DEFAULT NULL AFTER `asiento_contable_id`',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos' AND COLUMN_NAME = 'contraparte_cuenta_id') = 0,
  'ALTER TABLE `tesoreria_movimientos` ADD COLUMN `contraparte_cuenta_id` INT(11) DEFAULT NULL AFTER `transferencia_id`',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos' AND COLUMN_NAME = 'reverso_de_id') = 0,
  'ALTER TABLE `tesoreria_movimientos` ADD COLUMN `reverso_de_id` INT(11) DEFAULT NULL AFTER `contraparte_cuenta_id`',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ==================================================================
-- tesoreria_transferencias
-- ==================================================================
CREATE TABLE IF NOT EXISTS `tesoreria_transferencias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL,
  `cuenta_origen_id` int(11) NOT NULL,
  `cuenta_destino_id` int(11) NOT NULL,
  `monto_origen` decimal(14,2) NOT NULL,
  `moneda_origen` char(3) NOT NULL DEFAULT 'ARS',
  `monto_destino` decimal(14,2) NOT NULL,
  `moneda_destino` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `descripcion` varchar(255) DEFAULT NULL,
  `asiento_contable_id` int(11) DEFAULT NULL,
  `reverso_de_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tesoreria_transf_fecha` (`fecha`),
  KEY `idx_tesoreria_transf_origen` (`cuenta_origen_id`),
  KEY `idx_tesoreria_transf_destino` (`cuenta_destino_id`),
  KEY `idx_tesoreria_transf_asiento` (`asiento_contable_id`),
  KEY `idx_tesoreria_transf_reverso` (`reverso_de_id`),
  KEY `idx_tesoreria_transf_usuario` (`usuario_id`),
  CONSTRAINT `tesoreria_transf_origen_fk` FOREIGN KEY (`cuenta_origen_id`) REFERENCES `tesoreria_cuentas` (`id`),
  CONSTRAINT `tesoreria_transf_destino_fk` FOREIGN KEY (`cuenta_destino_id`) REFERENCES `tesoreria_cuentas` (`id`),
  CONSTRAINT `tesoreria_transf_asiento_fk` FOREIGN KEY (`asiento_contable_id`) REFERENCES `asientos_contables` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tesoreria_transf_reverso_fk` FOREIGN KEY (`reverso_de_id`) REFERENCES `tesoreria_transferencias` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tesoreria_transf_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Transferencias entre cuentas de tesoreria';

-- ==================================================================
-- Indices y claves foraneas de tesoreria_movimientos
-- ==================================================================
SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos' AND INDEX_NAME = 'idx_tesoreria_mov_cuenta_fecha') = 0,
  'ALTER TABLE `tesoreria_movimientos` ADD KEY `idx_tesoreria_mov_cuenta_fecha` (`cuenta_id`,`fecha`)',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos' AND INDEX_NAME = 'idx_tesoreria_mov_transferencia') = 0,
  'ALTER TABLE `tesoreria_movimientos` ADD KEY `idx_tesoreria_mov_transferencia` (`transferencia_id`)',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos' AND INDEX_NAME = 'idx_tesoreria_mov_contraparte') = 0,
  'ALTER TABLE `tesoreria_movimientos` ADD KEY `idx_tesoreria_mov_contraparte` (`contraparte_cuenta_id`)',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos' AND INDEX_NAME = 'idx_tesoreria_mov_reverso') = 0,
  'ALTER TABLE `tesoreria_movimientos` ADD KEY `idx_tesoreria_mov_reverso` (`reverso_de_id`)',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos'
     AND CONSTRAINT_NAME = 'tesoreria_mov_transferencia_fk') = 0,
  'ALTER TABLE `tesoreria_movimientos` ADD CONSTRAINT `tesoreria_mov_transferencia_fk` FOREIGN KEY (`transferencia_id`) REFERENCES `tesoreria_transferencias` (`id`) ON DELETE SET NULL',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos'
     AND CONSTRAINT_NAME = 'tesoreria_mov_contraparte_fk') = 0,
  'ALTER TABLE `tesoreria_movimientos` ADD CONSTRAINT `tesoreria_mov_contraparte_fk` FOREIGN KEY (`contraparte_cuenta_id`) REFERENCES `tesoreria_cuentas` (`id`) ON DELETE SET NULL',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql := IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = @db AND TABLE_NAME = 'tesoreria_movimientos'
     AND CONSTRAINT_NAME = 'tesoreria_mov_reverso_fk') = 0,
  'ALTER TABLE `tesoreria_movimientos` ADD CONSTRAINT `tesoreria_mov_reverso_fk` FOREIGN KEY (`reverso_de_id`) REFERENCES `tesoreria_movimientos` (`id`) ON DELETE SET NULL',
  'SET @noop := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
