-- 069: Modulo de Cobranzas
-- Una cobranza puede tener varios pagos/cheques y se aplica a una o varias
-- deudas (remitos). El excedente queda como saldo a favor del cliente.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

CREATE TABLE IF NOT EXISTS `cobranzas` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `numero` INT NOT NULL,
  `cliente_id` INT NOT NULL,
  `cliente_nombre` VARCHAR(150) DEFAULT NULL,
  `fecha` DATE NOT NULL,
  `moneda_codigo` CHAR(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT 1,
  `total_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_aplicado_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_aplicado_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `saldo_favor_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `saldo_favor_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `estado` ENUM('CONFIRMADA','ANULADA') NOT NULL DEFAULT 'CONFIRMADA',
  `observaciones` TEXT DEFAULT NULL,
  `usuario_id` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `anulada_at` DATETIME DEFAULT NULL,
  `anulado_por` INT DEFAULT NULL,
  `motivo_anulacion` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cobranza_numero` (`numero`),
  KEY `idx_cobranza_cliente` (`cliente_id`),
  KEY `idx_cobranza_fecha` (`fecha`),
  KEY `idx_cobranza_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Cabecera de cobranzas con multiples pagos/cheques y aplicacion a deudas';

CREATE TABLE IF NOT EXISTS `cobranza_aplicaciones` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `cobranza_id` INT NOT NULL,
  `pago_id` INT DEFAULT NULL,
  `cliente_id` INT NOT NULL,
  `remito_id` INT DEFAULT NULL,
  `tipo` ENUM('REMITO','SALDO_FAVOR') NOT NULL DEFAULT 'REMITO',
  `moneda_codigo` CHAR(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT 1,
  `monto` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `monto_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `monto_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `usuario_id` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_aplicacion_cobranza` (`cobranza_id`),
  KEY `idx_aplicacion_pago` (`pago_id`),
  KEY `idx_aplicacion_remito` (`remito_id`),
  KEY `idx_aplicacion_cliente` (`cliente_id`),
  KEY `idx_aplicacion_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Aplicacion de una cobranza a remitos o saldo a favor';

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pagos' AND COLUMN_NAME = 'cobranza_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `pagos` ADD COLUMN `cobranza_id` INT DEFAULT NULL AFTER `remito_id`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'pagos' AND INDEX_NAME = 'idx_pagos_cobranza');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `pagos` ADD KEY `idx_pagos_cobranza` (`cobranza_id`)',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `numeradores` (`tipo`, `ultimo_numero`, `incremento`, `prefijo`)
VALUES ('COBRANZA', 0, 1, 'COB-');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (69, 'Cobranzas: cabecera, aplicaciones a remitos, saldo a favor y pagos/cheques multiples');