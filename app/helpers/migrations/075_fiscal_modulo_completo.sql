-- 075: Modulo fiscal completo ARCA
-- Datos de comprobantes, snapshots fiscales, detalle de compras, libros IVA
-- y cierres de periodos. Compatible MySQL/MariaDB con guardas.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

-- ==================================================================
-- Tratamiento de IVA en catalogo de ventas
-- ==================================================================
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'productos' AND COLUMN_NAME = 'tratamiento_iva');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `productos` ADD COLUMN `tratamiento_iva` ENUM(''GRAVADO'',''EXENTO'',''NO_GRAVADO'',''EXPORTACION'') NOT NULL DEFAULT ''GRAVADO'' AFTER `alicuota_iva`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'materias_primas' AND COLUMN_NAME = 'tratamiento_iva');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `materias_primas` ADD COLUMN `tratamiento_iva` ENUM(''GRAVADO'',''EXENTO'',''NO_GRAVADO'',''EXPORTACION'') NOT NULL DEFAULT ''GRAVADO'' AFTER `alicuota_iva`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ==================================================================
-- Comprobantes fiscales: estado y datos completos
-- ==================================================================
ALTER TABLE `comprobantes_fiscales`
  MODIFY COLUMN `estado` ENUM('BORRADOR','PENDIENTE','EMITIDO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'BORRADOR';

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'letra');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `letra` CHAR(1) NOT NULL DEFAULT ''X'' AFTER `tipo_comprobante_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'codigo_afip');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `codigo_afip` INT DEFAULT NULL AFTER `letra`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'clase');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `clase` VARCHAR(20) NOT NULL DEFAULT ''FACTURA'' AFTER `codigo_afip`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'concepto');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `concepto` TINYINT NOT NULL DEFAULT 1 AFTER `clase`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'servicio_desde');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `servicio_desde` DATE DEFAULT NULL AFTER `concepto`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'servicio_hasta');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `servicio_hasta` DATE DEFAULT NULL AFTER `servicio_desde`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'vencimiento_pago');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `vencimiento_pago` DATE DEFAULT NULL AFTER `servicio_hasta`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'razon_social_emisor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `razon_social_emisor` VARCHAR(200) DEFAULT NULL AFTER `vencimiento_pago`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'cuit_emisor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `cuit_emisor` VARCHAR(11) DEFAULT NULL AFTER `razon_social_emisor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'domicilio_emisor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `domicilio_emisor` VARCHAR(255) DEFAULT NULL AFTER `cuit_emisor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'condicion_iva_emisor_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `condicion_iva_emisor_id` INT DEFAULT NULL AFTER `domicilio_emisor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'razon_social_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `razon_social_receptor` VARCHAR(200) DEFAULT NULL AFTER `condicion_iva_emisor_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'domicilio_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `domicilio_receptor` VARCHAR(255) DEFAULT NULL AFTER `razon_social_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'ingresos_brutos_receptor');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `ingresos_brutos_receptor` VARCHAR(30) DEFAULT NULL AFTER `domicilio_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'origen_modulo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `origen_modulo` VARCHAR(30) DEFAULT NULL AFTER `ingresos_brutos_receptor`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'origen_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `origen_id` INT DEFAULT NULL AFTER `origen_modulo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'motivo');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `motivo` VARCHAR(255) DEFAULT NULL AFTER `origen_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'observaciones');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `observaciones` TEXT DEFAULT NULL AFTER `motivo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'anulado_at');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `anulado_at` DATETIME DEFAULT NULL AFTER `estado`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'anulado_por');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `anulado_por` INT DEFAULT NULL AFTER `anulado_at`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND COLUMN_NAME = 'motivo_anulacion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD COLUMN `motivo_anulacion` VARCHAR(255) DEFAULT NULL AFTER `anulado_por`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales' AND INDEX_NAME = 'idx_cf_pv_tipo_numero');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales` ADD KEY `idx_cf_pv_tipo_numero` (`punto_venta`,`tipo_comprobante_id`,`numero`)', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ==================================================================
-- Detalle de comprobantes fiscales: campos adicionales
-- ==================================================================
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales_detalle' AND COLUMN_NAME = 'producto_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales_detalle` ADD COLUMN `producto_id` INT DEFAULT NULL AFTER `comprobante_fiscal_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales_detalle' AND COLUMN_NAME = 'materia_prima_id');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales_detalle` ADD COLUMN `materia_prima_id` INT DEFAULT NULL AFTER `producto_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales_detalle' AND COLUMN_NAME = 'unidad_medida');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales_detalle` ADD COLUMN `unidad_medida` VARCHAR(20) DEFAULT NULL AFTER `materia_prima_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales_detalle' AND COLUMN_NAME = 'tratamiento_iva');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales_detalle` ADD COLUMN `tratamiento_iva` ENUM(''GRAVADO'',''EXENTO'',''NO_GRAVADO'',''EXPORTACION'') NOT NULL DEFAULT ''GRAVADO'' AFTER `alicuota_iva`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales_detalle' AND COLUMN_NAME = 'descuento_pct');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales_detalle` ADD COLUMN `descuento_pct` DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER `precio_unitario`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales_detalle' AND COLUMN_NAME = 'neto_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales_detalle` ADD COLUMN `neto_usd` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `neto_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales_detalle' AND COLUMN_NAME = 'iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales_detalle` ADD COLUMN `iva_usd` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'comprobantes_fiscales_detalle' AND COLUMN_NAME = 'total_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `comprobantes_fiscales_detalle` ADD COLUMN `total_usd` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `total_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ==================================================================
-- Facturas de compra: datos fiscales y detalle
-- ==================================================================
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'clase_comprobante');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `clase_comprobante` VARCHAR(20) NOT NULL DEFAULT ''FACTURA'' AFTER `tipo_fiscal`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'fecha_registracion');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `fecha_registracion` DATE DEFAULT NULL AFTER `fecha_factura`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'neto_no_gravado_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `neto_no_gravado_ars` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `monto_base_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'exento_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `exento_ars` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `neto_no_gravado_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'neto_no_gravado_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `neto_no_gravado_usd` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `neto_no_gravado_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'exento_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `exento_usd` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `neto_no_gravado_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'percepcion_iva_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `percepcion_iva_ars` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `monto_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'percepcion_iibb_ars');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `percepcion_iibb_ars` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `percepcion_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'percepcion_iva_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `percepcion_iva_usd` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `percepcion_iva_ars`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'facturas_compra' AND COLUMN_NAME = 'percepcion_iibb_usd');
SET @sql := IF(@existe = 0, 'ALTER TABLE `facturas_compra` ADD COLUMN `percepcion_iibb_usd` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `percepcion_iva_usd`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS `facturas_compra_detalle` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `factura_compra_id` INT NOT NULL,
  `descripcion` VARCHAR(255) NOT NULL,
  `cantidad` DECIMAL(12,3) NOT NULL DEFAULT 1.000,
  `precio_unitario` DECIMAL(18,6) NOT NULL DEFAULT 0,
  `alicuota_iva` DECIMAL(5,2) NOT NULL DEFAULT 0,
  `tratamiento_iva` ENUM('GRAVADO','EXENTO','NO_GRAVADO','EXPORTACION') NOT NULL DEFAULT 'GRAVADO',
  `neto_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `iva_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_ars` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `neto_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `iva_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_usd` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `moneda_codigo` CHAR(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` DECIMAL(18,6) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_fcd_factura` (`factura_compra_id`),
  CONSTRAINT `fk_fcd_factura` FOREIGN KEY (`factura_compra_id`)
    REFERENCES `facturas_compra` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Detalle y desglose de IVA de facturas de compra';

-- ==================================================================
-- Libros IVA: periodos y cierres con historial
-- ==================================================================
CREATE TABLE IF NOT EXISTS `libros_iva_periodos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `periodo` CHAR(7) NOT NULL,
  `estado` ENUM('ABIERTO','CERRADO') NOT NULL DEFAULT 'ABIERTO',
  `version_cierre` INT NOT NULL DEFAULT 0,
  `fecha_cierre` DATETIME DEFAULT NULL,
  `usuario_cierre_id` INT DEFAULT NULL,
  `fecha_reapertura` DATETIME DEFAULT NULL,
  `usuario_reapertura_id` INT DEFAULT NULL,
  `motivo_reapertura` VARCHAR(255) DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_libros_iva_periodo` (`periodo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Estado de cierre mensual de los libros IVA';

CREATE TABLE IF NOT EXISTS `libros_iva_cierres` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `periodo` CHAR(7) NOT NULL,
  `version` INT NOT NULL,
  `fecha_cierre` DATETIME NOT NULL,
  `usuario_id` INT NOT NULL,
  `observaciones` TEXT DEFAULT NULL,
  `ventas_json` LONGTEXT DEFAULT NULL,
  `compras_json` LONGTEXT DEFAULT NULL,
  `totales_json` LONGTEXT DEFAULT NULL,
  `hash` CHAR(64) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_libros_iva_cierre_version` (`periodo`,`version`),
  KEY `idx_libros_iva_cierre_periodo` (`periodo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Snapshots inmutables de cierres de Libro IVA con rectificativas';

-- ==================================================================
-- Punto de venta inicial si no existe ninguno
-- ==================================================================
INSERT INTO `puntos_venta` (`numero`, `descripcion`, `tipo`, `activo`)
SELECT 1, 'Punto de venta 1 (configurar en Facturacion)', 'ELECTRONICO', 1
WHERE NOT EXISTS (SELECT 1 FROM `puntos_venta`);

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'proveedores' AND COLUMN_NAME = 'observaciones_gral');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `proveedores` ADD COLUMN `observaciones_gral` TEXT DEFAULT NULL AFTER `direccion`',
  'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `cuentas_contables` (`codigo`,`nombre`,`tipo`,`padre_id`,`nivel`,`acepta_movimiento`)
SELECT '1260','Percepciones y Retenciones Sufridas','ACTIVO',id,2,1 FROM `cuentas_contables` WHERE `codigo`='1000';

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (75, 'Fiscal ARCA: comprobantes completos, detalle de compras, tratamientos IVA y libros IVA con cierres');
