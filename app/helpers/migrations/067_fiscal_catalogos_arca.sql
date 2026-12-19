-- 067: Catalogos fiscales ARCA
-- Tipos de comprobante, condiciones IVA, tipos de documento, alicuotas,
-- tributos, jurisdicciones, regimenes de retencion y datos fiscales de ABM.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

-- ==================================================================
-- Tipos de comprobante (AFIP + internos)
-- ==================================================================
CREATE TABLE IF NOT EXISTS `tipos_comprobante` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `codigo_afip` INT DEFAULT NULL,
  `letra` CHAR(1) NOT NULL,
  `nombre` VARCHAR(120) NOT NULL,
  `clase` ENUM('FACTURA','NOTA_DEBITO','NOTA_CREDITO','RECIBO','REMITO','PRESUPUESTO','NOTA_PEDIDO','COMPROBANTE_INTERNO') NOT NULL,
  `discrimina_iva` TINYINT(1) NOT NULL DEFAULT 0,
  `requiere_cae` TINYINT(1) NOT NULL DEFAULT 0,
  `es_fiscal` TINYINT(1) NOT NULL DEFAULT 1,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tipo_codigo` (`codigo_afip`, `letra`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tipos de comprobante ARCA y comprobantes internos';

INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 1,'A','Factura A','FACTURA',1,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=1 AND `letra`='A');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 2,'A','Nota de Debito A','NOTA_DEBITO',1,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=2 AND `letra`='A');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 3,'A','Nota de Credito A','NOTA_CREDITO',1,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=3 AND `letra`='A');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 4,'A','Recibo A','RECIBO',1,0,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=4 AND `letra`='A');

INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 6,'B','Factura B','FACTURA',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=6 AND `letra`='B');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 7,'B','Nota de Debito B','NOTA_DEBITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=7 AND `letra`='B');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 8,'B','Nota de Credito B','NOTA_CREDITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=8 AND `letra`='B');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 9,'B','Recibo B','RECIBO',0,0,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=9 AND `letra`='B');

INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 11,'C','Factura C','FACTURA',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=11 AND `letra`='C');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 12,'C','Nota de Debito C','NOTA_DEBITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=12 AND `letra`='C');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 13,'C','Nota de Credito C','NOTA_CREDITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=13 AND `letra`='C');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 15,'C','Recibo C','RECIBO',0,0,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=15 AND `letra`='C');

INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 19,'E','Factura de Exportacion','FACTURA',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=19 AND `letra`='E');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 20,'E','Nota de Debito E','NOTA_DEBITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=20 AND `letra`='E');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 21,'E','Nota de Credito E','NOTA_CREDITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=21 AND `letra`='E');

INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 51,'M','Factura M','FACTURA',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=51 AND `letra`='M');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 52,'M','Nota de Debito M','NOTA_DEBITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=52 AND `letra`='M');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 53,'M','Nota de Credito M','NOTA_CREDITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=53 AND `letra`='M');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 54,'M','Recibo M','RECIBO',0,0,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=54 AND `letra`='M');

INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 91,'R','Remito','REMITO',0,0,0
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=91 AND `letra`='R');

INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT NULL,'X','Comprobante interno','COMPROBANTE_INTERNO',0,0,0
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip` IS NULL AND `letra`='X');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT NULL,'R','Remito interno','REMITO',0,0,0
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip` IS NULL AND `letra`='R');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT NULL,'P','Presupuesto','PRESUPUESTO',0,0,0
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip` IS NULL AND `letra`='P');
INSERT INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT NULL,'N','Nota de pedido','NOTA_PEDIDO',0,0,0
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip` IS NULL AND `letra`='N');

-- ==================================================================
-- Condiciones frente al IVA
-- ==================================================================
CREATE TABLE IF NOT EXISTS `condiciones_iva` (
  `id` INT NOT NULL,
  `nombre` VARCHAR(120) NOT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `condiciones_iva` (`id`,`nombre`) VALUES
(1,'IVA Responsable Inscripto'),
(4,'IVA Sujeto Exento'),
(5,'Consumidor Final'),
(6,'Responsable Monotributo'),
(7,'Sujeto No Categorizado'),
(8,'Proveedor del Exterior'),
(9,'Cliente del Exterior'),
(10,'IVA Liberado - Ley 19.640'),
(13,'Monotributista Social'),
(15,'IVA No Alcanzado'),
(16,'Monotributo Trabajador Independiente Promovido');

-- ==================================================================
-- Tipos de documento
-- ==================================================================
CREATE TABLE IF NOT EXISTS `tipos_documento` (
  `id` INT NOT NULL,
  `nombre` VARCHAR(80) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tipos_documento` (`id`,`nombre`) VALUES
(80,'CUIT'),(86,'CUIL'),(87,'CDI'),(89,'LC'),(90,'LE'),
(91,'CI Extranjera'),(92,'En Tramite'),(93,'Acta de Nacimiento'),
(94,'Pasaporte'),(95,'CI Bs As RNP'),(96,'DNI'),
(99,'Sin identificar / Ventas globales diarias');

-- ==================================================================
-- Alicuotas de IVA (codigo AFIP)
-- ==================================================================
CREATE TABLE IF NOT EXISTS `alicuotas_iva` (
  `id` INT NOT NULL,
  `porcentaje` DECIMAL(5,2) NOT NULL,
  `nombre` VARCHAR(40) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `alicuotas_iva` (`id`,`porcentaje`,`nombre`) VALUES
(3,0.00,'0%'),(4,10.50,'10,5%'),(5,21.00,'21%'),
(6,27.00,'27%'),(8,5.00,'5%'),(9,2.50,'2,5%');

-- ==================================================================
-- Tributos AFIP
-- ==================================================================
CREATE TABLE IF NOT EXISTS `tributos_afip` (
  `id` INT NOT NULL,
  `nombre` VARCHAR(120) NOT NULL,
  `tipo` ENUM('NACIONAL','PROVINCIAL','MUNICIPAL','PERCEPCION','RETENCION','OTRO') NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `tributos_afip` (`id`,`nombre`,`tipo`) VALUES
(1,'Impuestos nacionales','NACIONAL'),
(2,'Impuestos provinciales','PROVINCIAL'),
(3,'Tributos municipales','MUNICIPAL'),
(4,'Impuestos internos','NACIONAL'),
(5,'Ingresos Brutos (IIBB)','PROVINCIAL'),
(6,'Percepcion de IVA','PERCEPCION'),
(7,'Percepcion de IIBB','PERCEPCION'),
(8,'Percepciones por tributos municipales','MUNICIPAL'),
(9,'Otras percepciones','PERCEPCION'),
(10,'Impuesto interno a nivel item','NACIONAL'),
(13,'Percepcion de IVA a no categorizado','PERCEPCION'),
(14,'Retencion IIGG - RG 830','RETENCION'),
(15,'Retencion IVA - RG 3873','RETENCION'),
(16,'Pago a cuenta IVA - RG 3873','RETENCION'),
(17,'Percepcion IVA RG 3873','PERCEPCION'),
(18,'Retencion IVA - RG 2616/2009','RETENCION'),
(19,'Retencion Ganancias - RG 2616/2009','RETENCION'),
(99,'Otros','OTRO');

-- ==================================================================
-- Jurisdicciones (ARCA 0-24 / Convenio Multilateral 901-924)
-- ==================================================================
CREATE TABLE IF NOT EXISTS `jurisdicciones` (
  `id` INT NOT NULL,
  `codigo_cm` INT NOT NULL,
  `nombre` VARCHAR(80) NOT NULL,
  `codigo_iibb` VARCHAR(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jurisdiccion_cm` (`codigo_cm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `jurisdicciones` (`id`,`codigo_cm`,`nombre`) VALUES
(0,901,'Ciudad Autonoma de Buenos Aires'),
(1,902,'Buenos Aires'),(2,903,'Catamarca'),(3,904,'Cordoba'),
(4,905,'Corrientes'),(5,906,'Entre Rios'),(6,907,'Jujuy'),
(7,908,'Mendoza'),(8,909,'La Rioja'),(9,910,'Salta'),
(10,911,'San Juan'),(11,912,'San Luis'),(12,913,'Santa Fe'),
(13,914,'Santiago del Estero'),(14,915,'Tucuman'),(16,916,'Chaco'),
(17,917,'Chubut'),(18,918,'Formosa'),(19,919,'Misiones'),
(20,920,'Neuquen'),(21,921,'La Pampa'),(22,922,'Rio Negro'),
(23,923,'Santa Cruz'),(24,924,'Tierra del Fuego');

-- ==================================================================
-- Regimenes de retencion / percepcion
-- ==================================================================
CREATE TABLE IF NOT EXISTS `regimenes_retencion` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(30) NOT NULL,
  `nombre` VARCHAR(150) NOT NULL,
  `tipo` ENUM('GANANCIAS','IVA','IIBB','SUSS','OTRO') NOT NULL,
  `tributo_afip_id` INT DEFAULT NULL,
  `jurisdiccion_id` INT DEFAULT NULL,
  `alicuota` DECIMAL(6,3) NOT NULL DEFAULT 0,
  `minimo_no_imponible` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `base_calculo` ENUM('NETO','TOTAL','GRAVADO','IVA') NOT NULL DEFAULT 'NETO',
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_regimen_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `regimenes_retencion`
  (`codigo`,`nombre`,`tipo`,`tributo_afip_id`,`alicuota`,`minimo_no_imponible`,`base_calculo`)
VALUES
  ('GANANCIAS_RG830','Retencion Ganancias RG 830','GANANCIAS',14,2.000,0,'NETO'),
  ('IVA_RG2854','Retencion IVA RG 2854','IVA',15,10.500,0,'IVA'),
  ('IVA_RG3873','Retencion IVA RG 3873','IVA',16,0.000,0,'IVA'),
  ('IIBB_CM','Retencion/Percepcion IIBB Convenio Multilateral','IIBB',7,0.000,0,'NETO'),
  ('SUSS','Retencion Seguridad Social','SUSS',NULL,0.000,0,'NETO');

-- ==================================================================
-- Alicuotas provinciales de IIBB (ABM)
-- ==================================================================
CREATE TABLE IF NOT EXISTS `alicuotas_iibb` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `jurisdiccion_id` INT NOT NULL,
  `actividad` VARCHAR(150) DEFAULT NULL,
  `alicuota` DECIMAL(6,3) NOT NULL DEFAULT 0,
  `tipo` ENUM('PERCEPCION','RETENCION','IMPUESTO') NOT NULL DEFAULT 'IMPUESTO',
  `vigencia_desde` DATE DEFAULT NULL,
  `vigencia_hasta` DATE DEFAULT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_iibb_jurisdiccion` (`jurisdiccion_id`),
  KEY `idx_iibb_tipo` (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================================================================
-- Datos fiscales de la empresa (tenant)
-- ==================================================================
CREATE TABLE IF NOT EXISTS `puntos_venta` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `numero` INT NOT NULL,
  `descripcion` VARCHAR(100) DEFAULT NULL,
  `tipo` ENUM('WEB','CONTROLADOR_FISCAL','ELECTRONICO') NOT NULL DEFAULT 'ELECTRONICO',
  `ultimo_numero` INT NOT NULL DEFAULT 0,
  `arca_habilitado` TINYINT(1) NOT NULL DEFAULT 1,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_punto_venta` (`numero`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `arca_credenciales` (
  `id` TINYINT NOT NULL DEFAULT 1,
  `ambiente` ENUM('HOMOLOGACION','PRODUCCION') NOT NULL DEFAULT 'HOMOLOGACION',
  `cuit` VARCHAR(11) NOT NULL,
  `certificado_path` VARCHAR(255) NOT NULL,
  `clave_path` VARCHAR(255) NOT NULL,
  `token` TEXT DEFAULT NULL,
  `sign` TEXT DEFAULT NULL,
  `token_expira` DATETIME DEFAULT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `actualizado_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Credenciales WSAA/WSFEv1 del tenant. Los archivos van en storage/empresa_N/arca';

-- ==================================================================
-- impuestos: columnas fiscales
-- ==================================================================
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='impuestos' AND COLUMN_NAME='tipo');
SET @sql := IF(@existe=0, 'ALTER TABLE `impuestos` ADD COLUMN `tipo` ENUM(''IVA'',''PERCEPCION_IVA'',''PERCEPCION_IIBB'',''IIBB'',''IMPUESTO_INTERNO'',''MUNICIPAL'',''OTRO'') NOT NULL DEFAULT ''IVA'' AFTER `porcentaje`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='impuestos' AND COLUMN_NAME='codigo_afip');
SET @sql := IF(@existe=0, 'ALTER TABLE `impuestos` ADD COLUMN `codigo_afip` INT DEFAULT NULL AFTER `tipo`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='impuestos' AND COLUMN_NAME='codigo_afip_iva');
SET @sql := IF(@existe=0, 'ALTER TABLE `impuestos` ADD COLUMN `codigo_afip_iva` INT DEFAULT NULL AFTER `codigo_afip`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='impuestos' AND COLUMN_NAME='jurisdiccion_id');
SET @sql := IF(@existe=0, 'ALTER TABLE `impuestos` ADD COLUMN `jurisdiccion_id` INT DEFAULT NULL AFTER `codigo_afip_iva`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='impuestos' AND COLUMN_NAME='base_minima');
SET @sql := IF(@existe=0, 'ALTER TABLE `impuestos` ADD COLUMN `base_minima` DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER `jurisdiccion_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='impuestos' AND COLUMN_NAME='sobre');
SET @sql := IF(@existe=0, 'ALTER TABLE `impuestos` ADD COLUMN `sobre` ENUM(''NETO'',''TOTAL'',''GRAVADO'') NOT NULL DEFAULT ''NETO'' AFTER `base_minima`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ==================================================================
-- clientes / proveedores: datos fiscales
-- ==================================================================
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='clientes' AND COLUMN_NAME='condicion_iva_id');
SET @sql := IF(@existe=0, 'ALTER TABLE `clientes` ADD COLUMN `condicion_iva_id` INT DEFAULT NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='clientes' AND COLUMN_NAME='tipo_documento');
SET @sql := IF(@existe=0, 'ALTER TABLE `clientes` ADD COLUMN `tipo_documento` INT DEFAULT NULL AFTER `condicion_iva_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='clientes' AND COLUMN_NAME='numero_documento');
SET @sql := IF(@existe=0, 'ALTER TABLE `clientes` ADD COLUMN `numero_documento` VARCHAR(20) DEFAULT NULL AFTER `tipo_documento`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='clientes' AND COLUMN_NAME='ingresos_brutos');
SET @sql := IF(@existe=0, 'ALTER TABLE `clientes` ADD COLUMN `ingresos_brutos` VARCHAR(30) DEFAULT NULL AFTER `numero_documento`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='clientes' AND COLUMN_NAME='jurisdiccion_iibb');
SET @sql := IF(@existe=0, 'ALTER TABLE `clientes` ADD COLUMN `jurisdiccion_iibb` INT DEFAULT NULL AFTER `ingresos_brutos`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='clientes' AND COLUMN_NAME='agente_percepcion');
SET @sql := IF(@existe=0, 'ALTER TABLE `clientes` ADD COLUMN `agente_percepcion` TINYINT(1) NOT NULL DEFAULT 0 AFTER `jurisdiccion_iibb`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='clientes' AND COLUMN_NAME='agente_retencion');
SET @sql := IF(@existe=0, 'ALTER TABLE `clientes` ADD COLUMN `agente_retencion` TINYINT(1) NOT NULL DEFAULT 0 AFTER `agente_percepcion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='proveedores' AND COLUMN_NAME='condicion_iva_id');
SET @sql := IF(@existe=0, 'ALTER TABLE `proveedores` ADD COLUMN `condicion_iva_id` INT DEFAULT NULL', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='proveedores' AND COLUMN_NAME='tipo_documento');
SET @sql := IF(@existe=0, 'ALTER TABLE `proveedores` ADD COLUMN `tipo_documento` INT DEFAULT NULL AFTER `condicion_iva_id`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='proveedores' AND COLUMN_NAME='numero_documento');
SET @sql := IF(@existe=0, 'ALTER TABLE `proveedores` ADD COLUMN `numero_documento` VARCHAR(20) DEFAULT NULL AFTER `tipo_documento`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='proveedores' AND COLUMN_NAME='ingresos_brutos');
SET @sql := IF(@existe=0, 'ALTER TABLE `proveedores` ADD COLUMN `ingresos_brutos` VARCHAR(30) DEFAULT NULL AFTER `numero_documento`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='proveedores' AND COLUMN_NAME='jurisdiccion_iibb');
SET @sql := IF(@existe=0, 'ALTER TABLE `proveedores` ADD COLUMN `jurisdiccion_iibb` INT DEFAULT NULL AFTER `ingresos_brutos`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='proveedores' AND COLUMN_NAME='agente_percepcion');
SET @sql := IF(@existe=0, 'ALTER TABLE `proveedores` ADD COLUMN `agente_percepcion` TINYINT(1) NOT NULL DEFAULT 0 AFTER `jurisdiccion_iibb`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='proveedores' AND COLUMN_NAME='agente_retencion');
SET @sql := IF(@existe=0, 'ALTER TABLE `proveedores` ADD COLUMN `agente_retencion` TINYINT(1) NOT NULL DEFAULT 0 AFTER `agente_percepcion`', 'SET @dummy := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `act_bd` (`id`,`descripcion`)
VALUES (67, 'Fiscal ARCA: catalogos de comprobantes, IVA, tributos, jurisdicciones, retenciones y datos fiscales de ABM');
