-- 062: Base bimonetaria
-- Monedas con codigo ISO/AFIP, tabla de cotizaciones y configuracion monetaria.
-- Compatible MySQL/MariaDB: los ADD COLUMN/ADD KEY usan guarda de information_schema.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

-- ------------------------------------------------------------------
-- monedas.codigo_iso
-- ------------------------------------------------------------------
SET @existe := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'monedas' AND COLUMN_NAME = 'codigo_iso'
);
SET @sql := IF(@existe = 0,
  'ALTER TABLE `monedas` ADD COLUMN `codigo_iso` CHAR(3) NOT NULL DEFAULT ''ARS'' AFTER `simbolo`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------------
-- monedas.afip_codigo
-- ------------------------------------------------------------------
SET @existe := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'monedas' AND COLUMN_NAME = 'afip_codigo'
);
SET @sql := IF(@existe = 0,
  'ALTER TABLE `monedas` ADD COLUMN `afip_codigo` VARCHAR(3) NOT NULL DEFAULT ''PES'' AFTER `codigo_iso`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------------
-- monedas.decimales
-- ------------------------------------------------------------------
SET @existe := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'monedas' AND COLUMN_NAME = 'decimales'
);
SET @sql := IF(@existe = 0,
  'ALTER TABLE `monedas` ADD COLUMN `decimales` TINYINT NOT NULL DEFAULT 2 AFTER `afip_codigo`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------------
-- monedas.activo
-- ------------------------------------------------------------------
SET @existe := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'monedas' AND COLUMN_NAME = 'activo'
);
SET @sql := IF(@existe = 0,
  'ALTER TABLE `monedas` ADD COLUMN `activo` TINYINT(1) NOT NULL DEFAULT 1 AFTER `decimales`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------------
-- Normalizacion de las monedas existentes (antes del indice)
-- ------------------------------------------------------------------
UPDATE `monedas` SET `codigo_iso` = 'ARS', `afip_codigo` = 'PES', `decimales` = 2
WHERE `simbolo` = '$' OR `nombre` LIKE 'Peso Argentino%';

UPDATE `monedas` SET `codigo_iso` = 'USD', `afip_codigo` = 'DOL', `decimales` = 2
WHERE `simbolo` IN ('U$D', 'US$', 'USD') OR `nombre` LIKE 'Dolar%' OR `nombre` LIKE 'Dólar%';

UPDATE `monedas` SET `codigo_iso` = 'EUR', `afip_codigo` = '060', `decimales` = 2
WHERE `simbolo` = '€' OR `nombre` LIKE 'Euro%';

-- ------------------------------------------------------------------
-- Indice por codigo ISO. No es UNIQUE a proposito: un tenant podria tener
-- mas de una fila legacy con el mismo simbolo y no queremos romper la
-- migracion. El codigo nuevo resuelve siempre por codigo_iso con LIMIT 1.
-- ------------------------------------------------------------------
SET @existe := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'monedas' AND INDEX_NAME = 'idx_monedas_codigo_iso'
);
SET @sql := IF(@existe = 0,
  'ALTER TABLE `monedas` ADD KEY `idx_monedas_codigo_iso` (`codigo_iso`)',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------------
-- cotizaciones
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cotizaciones` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `fecha` DATE NOT NULL,
  `hora` TIME NOT NULL,
  `moneda_codigo` CHAR(3) NOT NULL DEFAULT 'USD',
  `fuente` VARCHAR(20) NOT NULL,
  `compra` DECIMAL(18,6) DEFAULT NULL,
  `venta` DECIMAL(18,6) DEFAULT NULL,
  `valor_usado` DECIMAL(18,6) NOT NULL,
  `lado` ENUM('COMPRA','VENTA') NOT NULL DEFAULT 'VENTA',
  `actualizado_api_at` DATETIME DEFAULT NULL,
  `obtenido_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `origen_dato` ENUM('API','HISTORICO','CACHE','MANUAL') NOT NULL DEFAULT 'API',
  `payload_json` JSON DEFAULT NULL,
  `usuario_id` INT DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cotizacion_dia_fuente` (`fecha`, `fuente`, `lado`),
  KEY `idx_cotizacion_fecha` (`fecha`),
  KEY `idx_cotizacion_fuente` (`fuente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Cotizacion del dolar por dia, fuente y lado';

-- ------------------------------------------------------------------
-- configuracion_monetaria
-- ------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `configuracion_monetaria` (
  `id` TINYINT NOT NULL DEFAULT 1,
  `fuente_interna` VARCHAR(20) NOT NULL DEFAULT 'BLUE',
  `fuente_fiscal` VARCHAR(20) NOT NULL DEFAULT 'OFICIAL',
  `lado` ENUM('COMPRA','VENTA') NOT NULL DEFAULT 'VENTA',
  `refresco_minutos` INT NOT NULL DEFAULT 15,
  `permitir_override` TINYINT(1) NOT NULL DEFAULT 1,
  `actualizado_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Configuracion de cotizacion del tenant';

INSERT IGNORE INTO `configuracion_monetaria`
  (`id`, `fuente_interna`, `fuente_fiscal`, `lado`, `refresco_minutos`, `permitir_override`)
VALUES
  (1, 'BLUE', 'OFICIAL', 'VENTA', 15, 1);

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (62, 'Bimonetario: monedas ISO/AFIP, cotizaciones y configuracion monetaria');
