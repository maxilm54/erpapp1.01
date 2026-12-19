-- 068: Comprobantes fiscales, tributos, retenciones y cuentas contables nuevas
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

-- ==================================================================
-- Comprobantes fiscales (cabecera)
-- ==================================================================
CREATE TABLE IF NOT EXISTS `comprobantes_fiscales` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `tipo_comprobante_id` INT NOT NULL,
  `punto_venta` INT NOT NULL,
  `numero` INT NOT NULL,
  `fecha` DATE NOT NULL,
  `cliente_id` INT DEFAULT NULL,
  `proveedor_id` INT DEFAULT NULL,
  `condicion_iva_receptor_id` INT DEFAULT NULL,
  `doc_tipo_receptor` INT DEFAULT NULL,
  `doc_numero_receptor` VARCHAR(20) DEFAULT NULL,
  `moneda_codigo` CHAR(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT 1,
  `neto_gravado` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `neto_no_gravado` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `exento` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `iva_21` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `iva_105` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `iva_27` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `iva_5` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `iva_25` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `percepciones` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `cae` VARCHAR(14) DEFAULT NULL,
  `cae_vencimiento` DATE DEFAULT NULL,
  `estado` ENUM('BORRADOR','EMITIDO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'BORRADOR',
  `request_json` JSON DEFAULT NULL,
  `response_json` JSON DEFAULT NULL,
  `comprobante_asociado_id` INT DEFAULT NULL,
  `usuario_id` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pv_numero` (`punto_venta`,`numero`,`tipo_comprobante_id`),
  KEY `idx_cf_tipo` (`tipo_comprobante_id`),
  KEY `idx_cf_fecha` (`fecha`),
  KEY `idx_cf_cliente` (`cliente_id`),
  KEY `idx_cf_proveedor` (`proveedor_id`),
  KEY `idx_cf_estado` (`estado`),
  KEY `idx_cf_cae` (`cae`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Comprobantes fiscales emitidos/recibidos con CAE y totales ARS/USD';

-- ==================================================================
-- Tributos del comprobante (percepciones, IIBB, internos, etc.)
-- ==================================================================
CREATE TABLE IF NOT EXISTS `comprobante_tributos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `comprobante_modulo` VARCHAR(30) NOT NULL,
  `comprobante_id` INT NOT NULL,
  `tipo` ENUM('IVA','PERCEPCION_IVA','PERCEPCION_IIBB','IIBB','IMPUESTO_INTERNO','MUNICIPAL','OTRO') NOT NULL,
  `tributo_afip_id` INT DEFAULT NULL,
  `impuesto_id` INT DEFAULT NULL,
  `jurisdiccion_id` INT DEFAULT NULL,
  `regimen_id` INT DEFAULT NULL,
  `descripcion` VARCHAR(150) DEFAULT NULL,
  `base_imponible` DECIMAL(18,6) NOT NULL DEFAULT 0,
  `alicuota` DECIMAL(6,3) NOT NULL DEFAULT 0,
  `importe` DECIMAL(18,6) NOT NULL DEFAULT 0,
  `moneda_codigo` CHAR(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT 1,
  `importe_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `importe_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_ct_comprobante` (`comprobante_modulo`,`comprobante_id`),
  KEY `idx_ct_tipo` (`tipo`),
  KEY `idx_ct_jurisdiccion` (`jurisdiccion_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tributos y percepciones asociados a un comprobante';

-- ==================================================================
-- Retenciones practicadas en pagos
-- ==================================================================
CREATE TABLE IF NOT EXISTS `retenciones` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `pago_id` INT DEFAULT NULL,
  `orden_pago_id` INT DEFAULT NULL,
  `proveedor_id` INT DEFAULT NULL,
  `cliente_id` INT DEFAULT NULL,
  `regimen_id` INT NOT NULL,
  `jurisdiccion_id` INT DEFAULT NULL,
  `numero_certificado` VARCHAR(50) DEFAULT NULL,
  `fecha` DATE NOT NULL,
  `base_imponible` DECIMAL(18,6) NOT NULL DEFAULT 0,
  `alicuota` DECIMAL(6,3) NOT NULL DEFAULT 0,
  `importe` DECIMAL(18,6) NOT NULL DEFAULT 0,
  `moneda_codigo` CHAR(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT 1,
  `importe_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `importe_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `usuario_id` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ret_pago` (`pago_id`),
  KEY `idx_ret_orden` (`orden_pago_id`),
  KEY `idx_ret_proveedor` (`proveedor_id`),
  KEY `idx_ret_cliente` (`cliente_id`),
  KEY `idx_ret_fecha` (`fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Retenciones impositivas (Ganancias, IVA, IIBB, SUSS)';

-- ==================================================================
-- Cuentas contables nuevas (sin chocar con el plan existente)
-- ==================================================================
INSERT IGNORE INTO `cuentas_contables` (`codigo`,`nombre`,`tipo`,`padre_id`,`nivel`,`acepta_movimiento`)
SELECT '1250','IVA Credito Fiscal','ACTIVO',id,2,1 FROM `cuentas_contables` WHERE `codigo`='1000';

INSERT IGNORE INTO `cuentas_contables` (`codigo`,`nombre`,`tipo`,`padre_id`,`nivel`,`acepta_movimiento`)
SELECT '2450','IVA Debito Fiscal','PASIVO',id,2,1 FROM `cuentas_contables` WHERE `codigo`='2000';

INSERT IGNORE INTO `cuentas_contables` (`codigo`,`nombre`,`tipo`,`padre_id`,`nivel`,`acepta_movimiento`)
SELECT '2460','Percepciones a Depositar','PASIVO',id,2,1 FROM `cuentas_contables` WHERE `codigo`='2000';

INSERT IGNORE INTO `cuentas_contables` (`codigo`,`nombre`,`tipo`,`padre_id`,`nivel`,`acepta_movimiento`)
SELECT '2461','Retenciones a Depositar','PASIVO',id,2,1 FROM `cuentas_contables` WHERE `codigo`='2000';

INSERT IGNORE INTO `cuentas_contables` (`codigo`,`nombre`,`tipo`,`padre_id`,`nivel`,`acepta_movimiento`)
SELECT '2470','IIBB a Pagar','PASIVO',id,2,1 FROM `cuentas_contables` WHERE `codigo`='2000';

INSERT IGNORE INTO `cuentas_contables` (`codigo`,`nombre`,`tipo`,`padre_id`,`nivel`,`acepta_movimiento`)
SELECT '4900','Diferencia de Cambio Ganancia','INGRESO',id,2,1 FROM `cuentas_contables` WHERE `codigo`='4000';

INSERT IGNORE INTO `cuentas_contables` (`codigo`,`nombre`,`tipo`,`padre_id`,`nivel`,`acepta_movimiento`)
SELECT '5900','Diferencia de Cambio Perdida','EGRESO',id,2,1 FROM `cuentas_contables` WHERE `codigo`='5000';

INSERT IGNORE INTO `act_bd` (`id`,`descripcion`)
VALUES (68, 'Fiscal ARCA: comprobantes fiscales, tributos, retenciones y cuentas contables de IVA/diferencia de cambio');
