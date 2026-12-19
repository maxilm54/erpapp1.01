-- 071: Detalle de comprobantes fiscales y jurisdiccion IIBB
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

CREATE TABLE IF NOT EXISTS `comprobantes_fiscales_detalle` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `comprobante_fiscal_id` INT NOT NULL,
  `descripcion` VARCHAR(255) NOT NULL,
  `cantidad` DECIMAL(12,3) NOT NULL DEFAULT 1.000,
  `precio_unitario` DECIMAL(18,6) NOT NULL DEFAULT 0,
  `alicuota_iva` DECIMAL(5,2) NOT NULL DEFAULT 0,
  `neto_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `iva_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `moneda_codigo` CHAR(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT 1,
  `precio_unitario_ars` DECIMAL(18,6) NOT NULL DEFAULT 0,
  `precio_unitario_usd` DECIMAL(18,6) NOT NULL DEFAULT 0,
  `importe_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `importe_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_cfd_comprobante` (`comprobante_fiscal_id`),
  CONSTRAINT `fk_cfd_comprobante` FOREIGN KEY (`comprobante_fiscal_id`)
    REFERENCES `comprobantes_fiscales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Detalle de items de comprobantes fiscales';

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'jurisdiccion_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `jurisdiccion_id` INT DEFAULT NULL AFTER `doc_numero_receptor`',
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (71, 'Detalle de comprobantes fiscales y jurisdiccion IIBB');