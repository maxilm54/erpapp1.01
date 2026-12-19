-- 076: Notas de credito/debito de compras, retenciones/percepciones y certificados, padron y cache IDFiscal
-- Compatible MySQL/MariaDB con guardas.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

-- ==================================================================
-- Facturas de compra: imputacion de NC/ND a la factura original
-- ==================================================================
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'factura_original_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `facturas_compra` ADD COLUMN `factura_original_id` INT DEFAULT NULL AFTER `orden_compra_id`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'motivo_ajuste');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `facturas_compra` ADD COLUMN `motivo_ajuste` VARCHAR(255) DEFAULT NULL AFTER `clase_comprobante`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND INDEX_NAME = 'idx_fc_original');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `facturas_compra` ADD KEY `idx_fc_original` (`factura_original_id`)',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ==================================================================
-- Regimenes de retencion/percepcion: ampliar tipo
-- ==================================================================
ALTER TABLE `regimenes_retencion`
  MODIFY COLUMN `tipo` ENUM('GANANCIAS','IVA','IIBB','SUSS','PERCEPCION','OTRO') NOT NULL;

INSERT IGNORE INTO `regimenes_retencion`
  (`codigo`,`nombre`,`tipo`,`tributo_afip_id`,`alicuota`,`minimo_no_imponible`,`base_calculo`)
VALUES
  ('PERCEPCION_IVA','Percepcion de IVA (configurar alicuota)','PERCEPCION',6,0.000,0,'TOTAL'),
  ('PERCEPCION_IIBB','Percepcion de IIBB (configurar alicuota)','PERCEPCION',7,0.000,0,'NETO');

-- ==================================================================
-- Retenciones/percepciones practicadas en ordenes de pago
-- ==================================================================
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'retenciones' AND COLUMN_NAME = 'tipo');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `retenciones` ADD COLUMN `tipo` ENUM(''RETENCION'',''PERCEPCION'') NOT NULL DEFAULT ''RETENCION'' AFTER `regimen_id`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'retenciones' AND COLUMN_NAME = 'regimen_codigo');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `retenciones` ADD COLUMN `regimen_codigo` VARCHAR(30) DEFAULT NULL AFTER `tipo`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'retenciones' AND COLUMN_NAME = 'regimen_nombre');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `retenciones` ADD COLUMN `regimen_nombre` VARCHAR(150) DEFAULT NULL AFTER `regimen_codigo`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'retenciones' AND COLUMN_NAME = 'estado');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `retenciones` ADD COLUMN `estado` ENUM(''EMITIDA'',''ANULADA'') NOT NULL DEFAULT ''EMITIDA'' AFTER `importe_usd`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'retenciones' AND COLUMN_NAME = 'observaciones');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `retenciones` ADD COLUMN `observaciones` TEXT DEFAULT NULL AFTER `estado`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'retenciones' AND COLUMN_NAME = 'anulado_at');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `retenciones` ADD COLUMN `anulado_at` DATETIME DEFAULT NULL AFTER `observaciones`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'retenciones' AND COLUMN_NAME = 'anulado_por');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `retenciones` ADD COLUMN `anulado_por` INT DEFAULT NULL AFTER `anulado_at`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'retenciones' AND COLUMN_NAME = 'motivo_anulacion');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `retenciones` ADD COLUMN `motivo_anulacion` VARCHAR(255) DEFAULT NULL AFTER `anulado_por`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'retenciones' AND INDEX_NAME = 'idx_ret_regimen');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `retenciones` ADD KEY `idx_ret_regimen` (`regimen_id`)',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'retenciones' AND INDEX_NAME = 'idx_ret_tipo');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `retenciones` ADD KEY `idx_ret_tipo` (`tipo`)',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ==================================================================
-- Certificados de retencion/percepcion
-- ==================================================================
CREATE TABLE IF NOT EXISTS `certificados_retencion` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `numero` INT NOT NULL,
  `numero_formateado` VARCHAR(40) NOT NULL,
  `tipo` ENUM('RETENCION','PERCEPCION') NOT NULL,
  `retencion_id` INT NOT NULL,
  `orden_pago_id` INT NOT NULL,
  `proveedor_id` INT NOT NULL,
  `regimen_id` INT NOT NULL,
  `jurisdiccion_id` INT DEFAULT NULL,
  `fecha` DATE NOT NULL,
  `base_imponible` DECIMAL(18,6) NOT NULL DEFAULT 0,
  `alicuota` DECIMAL(6,3) NOT NULL DEFAULT 0,
  `importe` DECIMAL(18,6) NOT NULL DEFAULT 0,
  `moneda_codigo` CHAR(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT 1,
  `importe_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `importe_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `pdf_path` VARCHAR(255) DEFAULT NULL,
  `estado` ENUM('EMITIDO','ANULADO') NOT NULL DEFAULT 'EMITIDO',
  `motivo_anulacion` VARCHAR(255) DEFAULT NULL,
  `usuario_id` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cert_ret_numero` (`numero`),
  UNIQUE KEY `uq_cert_ret_retencion` (`retencion_id`),
  KEY `idx_cert_ret_orden` (`orden_pago_id`),
  KEY `idx_cert_ret_proveedor` (`proveedor_id`),
  KEY `idx_cert_ret_fecha` (`fecha`),
  KEY `idx_cert_ret_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Certificados emitidos por retenciones y percepciones practicadas';

INSERT IGNORE INTO `numeradores` (`tipo`,`ultimo_numero`,`incremento`,`prefijo`)
VALUES ('CERTIFICADO_RETENCION',0,1,'CR-');

-- ==================================================================
-- Cache de consultas de padron (IDFiscal)
-- ==================================================================
CREATE TABLE IF NOT EXISTS `padron_consultas` (
  `cuit` VARCHAR(11) NOT NULL,
  `fuente` VARCHAR(30) NOT NULL DEFAULT 'IDFISCAL',
  `payload_json` LONGTEXT DEFAULT NULL,
  `consultado_at` DATETIME NOT NULL,
  `expires_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`cuit`),
  KEY `idx_padron_expira` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Cache local de consultas de padron fiscal';

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (76, 'Compras NC/ND, retenciones/percepciones con certificados, padron IDFiscal y cache');
