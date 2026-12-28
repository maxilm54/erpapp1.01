/*
  ============================================================
  SCHEMA PARA TENANT - BASELINE COMPLETO
  ============================================================
  Generado desde tenant_dmtech con todas las migraciones aplicadas.
  Incluye estructura, vistas, trigger y semillas base.
  Un tenant nuevo queda en el ultimo schema_version y no necesita
  correr las migraciones historicas.
  ============================================================
*/

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET time_zone = '-03:00';

-- Tabla act_bd
CREATE TABLE IF NOT EXISTS `act_bd` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `descripcion` varchar(150) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla alicuotas_iibb
CREATE TABLE IF NOT EXISTS `alicuotas_iibb` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `jurisdiccion_id` int(11) NOT NULL,
  `actividad` varchar(150) DEFAULT NULL,
  `alicuota` decimal(6,3) NOT NULL DEFAULT 0.000,
  `tipo` enum('PERCEPCION','RETENCION','IMPUESTO') NOT NULL DEFAULT 'IMPUESTO',
  `vigencia_desde` date DEFAULT NULL,
  `vigencia_hasta` date DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_iibb_jurisdiccion` (`jurisdiccion_id`),
  KEY `idx_iibb_tipo` (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla alicuotas_iva
CREATE TABLE IF NOT EXISTS `alicuotas_iva` (
  `id` int(11) NOT NULL,
  `porcentaje` decimal(5,2) NOT NULL,
  `nombre` varchar(40) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla arca_credenciales
CREATE TABLE IF NOT EXISTS `arca_credenciales` (
  `id` tinyint(4) NOT NULL DEFAULT 1,
  `ambiente` enum('HOMOLOGACION','PRODUCCION') NOT NULL DEFAULT 'HOMOLOGACION',
  `cuit` varchar(11) NOT NULL,
  `certificado_path` varchar(255) NOT NULL,
  `clave_path` varchar(255) NOT NULL,
  `token` text DEFAULT NULL,
  `sign` text DEFAULT NULL,
  `token_expira` datetime DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `actualizado_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Credenciales WSAA/WSFEv1 del tenant. Los archivos van en storage/empresa_N/arca';

-- Tabla asientos_contables
CREATE TABLE IF NOT EXISTS `asientos_contables` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `descripcion` varchar(500) NOT NULL,
  `tipo` enum('OPERACION','APERTURA','CIERRE','AJUSTE') NOT NULL DEFAULT 'OPERACION',
  `origen_modulo` varchar(50) DEFAULT NULL,
  `origen_tipo` varchar(50) DEFAULT NULL,
  `origen_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `total_debe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_haber_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_debe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_haber_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  KEY `fecha` (`fecha`),
  KEY `origen` (`origen_modulo`,`origen_tipo`,`origen_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_asientos_contables_moneda` (`moneda_codigo`),
  CONSTRAINT `asientos_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla asientos_detalle
CREATE TABLE IF NOT EXISTS `asientos_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `asiento_id` int(11) NOT NULL,
  `cuenta_contable_id` int(11) NOT NULL,
  `debe` decimal(14,2) NOT NULL DEFAULT 0.00,
  `haber` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `importe_origen` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `debe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `haber_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `asiento_id` (`asiento_id`),
  KEY `cuenta_contable_id` (`cuenta_contable_id`),
  CONSTRAINT `asiento_detalle_asiento_fk` FOREIGN KEY (`asiento_id`) REFERENCES `asientos_contables` (`id`) ON DELETE CASCADE,
  CONSTRAINT `asiento_detalle_cuenta_fk` FOREIGN KEY (`cuenta_contable_id`) REFERENCES `cuentas_contables` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla campos_personalizados
CREATE TABLE IF NOT EXISTS `campos_personalizados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `modulo` varchar(30) NOT NULL COMMENT 'PRESUPUESTO | NOTA_PEDIDO | REMITO_SALIDA | ORDEN_COMPRA',
  `nombre` varchar(150) NOT NULL COMMENT 'Etiqueta que se muestra en el formulario',
  `tipo` varchar(10) NOT NULL DEFAULT 'texto' COMMENT 'texto | numero | fecha',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_modulo` (`modulo`,`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Campos extra configurables por modulo (Configuraciones)';

-- Tabla campos_personalizados_valores
CREATE TABLE IF NOT EXISTS `campos_personalizados_valores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `campo_id` int(11) NOT NULL COMMENT 'FK a campos_personalizados',
  `modulo` varchar(30) NOT NULL COMMENT 'Modulo del documento que guarda el valor (puede heredarse, ej NOTA_PEDIDO con campo de PRESUPUESTO)',
  `documento_id` int(11) NOT NULL,
  `campo_nombre` varchar(150) DEFAULT NULL COMMENT 'Snapshot del nombre al guardar (historial)',
  `valor` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doc_campo` (`modulo`,`documento_id`,`campo_id`),
  KEY `idx_campo` (`campo_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Valores de los campos personalizados por documento';

-- Tabla categorias_gastos_ingresos
CREATE TABLE IF NOT EXISTS `categorias_gastos_ingresos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `tipo` enum('INGRESO','GASTO') NOT NULL DEFAULT 'GASTO',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categoria` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Categorias de ingresos y gastos de la cuenta corriente de la empresa';

-- Tabla categorias_mp_id
CREATE TABLE IF NOT EXISTS `categorias_mp_id` (
  `id_categoria` int(3) NOT NULL AUTO_INCREMENT,
  `categoria_nombre` varchar(50) NOT NULL DEFAULT '0',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_categoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla certificados_retencion
CREATE TABLE IF NOT EXISTS `certificados_retencion` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` int(11) NOT NULL,
  `numero_formateado` varchar(40) NOT NULL,
  `tipo` enum('RETENCION','PERCEPCION') NOT NULL,
  `retencion_id` int(11) NOT NULL,
  `orden_pago_id` int(11) NOT NULL,
  `proveedor_id` int(11) NOT NULL,
  `regimen_id` int(11) NOT NULL,
  `jurisdiccion_id` int(11) DEFAULT NULL,
  `fecha` date NOT NULL,
  `base_imponible` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `alicuota` decimal(6,3) NOT NULL DEFAULT 0.000,
  `importe` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `importe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `pdf_path` varchar(255) DEFAULT NULL,
  `estado` enum('EMITIDO','ANULADO') NOT NULL DEFAULT 'EMITIDO',
  `motivo_anulacion` varchar(255) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cert_ret_numero` (`numero`),
  UNIQUE KEY `uq_cert_ret_retencion` (`retencion_id`),
  KEY `idx_cert_ret_orden` (`orden_pago_id`),
  KEY `idx_cert_ret_proveedor` (`proveedor_id`),
  KEY `idx_cert_ret_fecha` (`fecha`),
  KEY `idx_cert_ret_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Certificados emitidos por retenciones y percepciones practicadas';

-- Tabla cheques
CREATE TABLE IF NOT EXISTS `cheques` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pago_id` int(11) DEFAULT NULL,
  `cliente_id` int(11) NOT NULL,
  `cliente_nombre` varchar(150) DEFAULT NULL,
  `proveedor_id` int(11) DEFAULT NULL,
  `tipo` enum('FISICO','ECHEQ') NOT NULL DEFAULT 'FISICO',
  `numero` varchar(50) NOT NULL,
  `banco` varchar(100) NOT NULL,
  `sucursal` varchar(100) DEFAULT NULL,
  `titular` varchar(150) DEFAULT NULL,
  `cuit` varchar(20) DEFAULT NULL,
  `fecha_emision` date DEFAULT NULL,
  `fecha_vencimiento` date NOT NULL,
  `fecha_acreditacion` date DEFAULT NULL,
  `endosado_at` datetime DEFAULT NULL,
  `monto` decimal(12,2) NOT NULL,
  `estado` enum('EN_CARTERA','DEPOSITADO','COBRADO','ENDOSADO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'EN_CARTERA',
  `observaciones` text DEFAULT NULL,
  `caja_banco_id` int(11) DEFAULT NULL,
  `movimiento_caja_id` int(11) DEFAULT NULL,
  `cuenta_corriente_empresa_id` int(11) DEFAULT NULL,
  `asiento_cartera_id` int(11) DEFAULT NULL,
  `asiento_cobro_id` int(11) DEFAULT NULL,
  `asiento_endoso_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `ultimo_aviso_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cheque_pago` (`pago_id`),
  KEY `idx_cheque_cliente` (`cliente_id`),
  KEY `idx_cheque_vencimiento` (`fecha_vencimiento`),
  KEY `idx_cheque_estado` (`estado`),
  KEY `idx_cheque_caja` (`caja_banco_id`),
  KEY `idx_cheque_proveedor` (`proveedor_id`),
  KEY `idx_cheque_movimiento` (`movimiento_caja_id`),
  KEY `idx_cheque_cce` (`cuenta_corriente_empresa_id`),
  KEY `idx_cheques_moneda` (`moneda_codigo`),
  CONSTRAINT `fk_cheque_caja` FOREIGN KEY (`caja_banco_id`) REFERENCES `tesoreria_cuentas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cheque_cce` FOREIGN KEY (`cuenta_corriente_empresa_id`) REFERENCES `cuentas_corrientes_empresa` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cheque_cliente` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `fk_cheque_movimiento` FOREIGN KEY (`movimiento_caja_id`) REFERENCES `tesoreria_movimientos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cheque_pago` FOREIGN KEY (`pago_id`) REFERENCES `pagos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cheque_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cheques de terceros recibidos en cobranzas: datos, cartera y vencimientos';

-- Tabla clientes
CREATE TABLE IF NOT EXISTS `clientes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `razon_social` varchar(150) NOT NULL,
  `cuit` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `direccion` varchar(255) DEFAULT NULL,
  `contacto` varchar(100) DEFAULT NULL,
  `es_distribuidor` enum('Si','No') NOT NULL DEFAULT 'No',
  `nomenclador` varchar(20) DEFAULT NULL COMMENT 'Sufijo de codigo para variantes de producto del cliente (ej: PIST)',
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `localidad` varchar(100) NOT NULL,
  `observaciones_gral` text DEFAULT NULL,
  `obs_financieras` text DEFAULT NULL,
  `condicion_iva_id` int(11) DEFAULT NULL,
  `tipo_documento` int(11) DEFAULT NULL,
  `numero_documento` varchar(20) DEFAULT NULL,
  `ingresos_brutos` varchar(30) DEFAULT NULL,
  `jurisdiccion_iibb` int(11) DEFAULT NULL,
  `agente_percepcion` tinyint(1) NOT NULL DEFAULT 0,
  `agente_retencion` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cuit` (`cuit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla cobranzas
CREATE TABLE IF NOT EXISTS `cobranzas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` int(11) NOT NULL,
  `punto_venta` int(11) NOT NULL DEFAULT 0,
  `numero_formateado` varchar(30) DEFAULT NULL,
  `cliente_id` int(11) NOT NULL,
  `cliente_nombre` varchar(150) DEFAULT NULL,
  `fecha` date NOT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_aplicado_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_aplicado_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_favor_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_favor_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `estado` enum('CONFIRMADA','ANULADA') NOT NULL DEFAULT 'CONFIRMADA',
  `observaciones` text DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `anulada_at` datetime DEFAULT NULL,
  `anulado_por` int(11) DEFAULT NULL,
  `motivo_anulacion` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cobranza_numero` (`numero`),
  KEY `idx_cobranza_cliente` (`cliente_id`),
  KEY `idx_cobranza_fecha` (`fecha`),
  KEY `idx_cobranza_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cabecera de cobranzas con multiples pagos/cheques y aplicacion a deudas';

-- Tabla cobranza_aplicaciones
CREATE TABLE IF NOT EXISTS `cobranza_aplicaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cobranza_id` int(11) NOT NULL,
  `pago_id` int(11) DEFAULT NULL,
  `cliente_id` int(11) NOT NULL,
  `remito_id` int(11) DEFAULT NULL,
  `tipo` enum('REMITO','SALDO_FAVOR') NOT NULL DEFAULT 'REMITO',
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `monto` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `usuario_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_aplicacion_cobranza` (`cobranza_id`),
  KEY `idx_aplicacion_pago` (`pago_id`),
  KEY `idx_aplicacion_remito` (`remito_id`),
  KEY `idx_aplicacion_cliente` (`cliente_id`),
  KEY `idx_aplicacion_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Aplicacion de una cobranza a remitos o saldo a favor';

-- Tabla compras
CREATE TABLE IF NOT EXISTS `compras` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `proveedor_id` int(11) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  `usuario_id` int(11) NOT NULL,
  `estado` enum('CARGADA','CONFIRMADA') DEFAULT 'CONFIRMADA',
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `compras_proveedor_fk` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`),
  CONSTRAINT `compras_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla compras_detalle
CREATE TABLE IF NOT EXISTS `compras_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `compra_id` int(11) NOT NULL,
  `materia_prima_id` int(11) NOT NULL,
  `cantidad` decimal(10,3) NOT NULL,
  `precio_unitario` decimal(12,3) NOT NULL DEFAULT 0.000,
  `precio_unitario_ars` decimal(18,3) NOT NULL DEFAULT 0.000,
  `precio_unitario_usd` decimal(18,3) NOT NULL DEFAULT 0.000,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  PRIMARY KEY (`id`),
  KEY `compra_id` (`compra_id`),
  KEY `materia_prima_id` (`materia_prima_id`),
  CONSTRAINT `compras_detalle_compra_fk` FOREIGN KEY (`compra_id`) REFERENCES `compras` (`id`) ON DELETE CASCADE,
  CONSTRAINT `compras_detalle_mp_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla comprobantes_fiscales
CREATE TABLE IF NOT EXISTS `comprobantes_fiscales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo_comprobante_id` int(11) NOT NULL,
  `letra` char(1) NOT NULL DEFAULT 'X',
  `codigo_afip` int(11) DEFAULT NULL,
  `clase` varchar(20) NOT NULL DEFAULT 'FACTURA',
  `concepto` tinyint(4) NOT NULL DEFAULT 1,
  `servicio_desde` date DEFAULT NULL,
  `servicio_hasta` date DEFAULT NULL,
  `vencimiento_pago` date DEFAULT NULL,
  `razon_social_emisor` varchar(200) DEFAULT NULL,
  `cuit_emisor` varchar(11) DEFAULT NULL,
  `domicilio_emisor` varchar(255) DEFAULT NULL,
  `condicion_iva_emisor_id` int(11) DEFAULT NULL,
  `razon_social_receptor` varchar(200) DEFAULT NULL,
  `domicilio_receptor` varchar(255) DEFAULT NULL,
  `ingresos_brutos_receptor` varchar(30) DEFAULT NULL,
  `origen_modulo` varchar(30) DEFAULT NULL,
  `origen_id` int(11) DEFAULT NULL,
  `motivo` varchar(255) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `punto_venta` int(11) NOT NULL,
  `numero` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `proveedor_id` int(11) DEFAULT NULL,
  `condicion_iva_receptor_id` int(11) DEFAULT NULL,
  `doc_tipo_receptor` int(11) DEFAULT NULL,
  `doc_numero_receptor` varchar(20) DEFAULT NULL,
  `jurisdiccion_id` int(11) DEFAULT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `neto_gravado` decimal(18,2) NOT NULL DEFAULT 0.00,
  `neto_no_gravado` decimal(18,2) NOT NULL DEFAULT 0.00,
  `exento` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_21` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_105` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_27` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_5` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_25` decimal(18,2) NOT NULL DEFAULT 0.00,
  `percepciones` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `cae` varchar(14) DEFAULT NULL,
  `cae_vencimiento` date DEFAULT NULL,
  `estado` enum('BORRADOR','PENDIENTE','EMITIDO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'BORRADOR',
  `anulado_at` datetime DEFAULT NULL,
  `anulado_por` int(11) DEFAULT NULL,
  `motivo_anulacion` varchar(255) DEFAULT NULL,
  `request_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`request_json`)),
  `response_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`response_json`)),
  `comprobante_asociado_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pv_numero` (`punto_venta`,`numero`,`tipo_comprobante_id`),
  KEY `idx_cf_tipo` (`tipo_comprobante_id`),
  KEY `idx_cf_fecha` (`fecha`),
  KEY `idx_cf_cliente` (`cliente_id`),
  KEY `idx_cf_proveedor` (`proveedor_id`),
  KEY `idx_cf_estado` (`estado`),
  KEY `idx_cf_cae` (`cae`),
  KEY `idx_cf_pv_tipo_numero` (`punto_venta`,`tipo_comprobante_id`,`numero`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Comprobantes fiscales emitidos/recibidos con CAE y totales ARS/USD';

-- Tabla comprobantes_fiscales_detalle
CREATE TABLE IF NOT EXISTS `comprobantes_fiscales_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `comprobante_fiscal_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `unidad_medida` varchar(20) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` decimal(12,3) NOT NULL DEFAULT 1.000,
  `precio_unitario` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `descuento_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tratamiento_iva` enum('GRAVADO','EXENTO','NO_GRAVADO','EXPORTACION') NOT NULL DEFAULT 'GRAVADO',
  `neto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `neto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `precio_unitario_ars` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `precio_unitario_usd` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `importe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_cfd_comprobante` (`comprobante_fiscal_id`),
  CONSTRAINT `fk_cfd_comprobante` FOREIGN KEY (`comprobante_fiscal_id`) REFERENCES `comprobantes_fiscales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Detalle de items de comprobantes fiscales';

-- Tabla comprobante_tributos
CREATE TABLE IF NOT EXISTS `comprobante_tributos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `comprobante_modulo` varchar(30) NOT NULL,
  `comprobante_id` int(11) NOT NULL,
  `tipo` enum('IVA','PERCEPCION_IVA','PERCEPCION_IIBB','IIBB','IMPUESTO_INTERNO','MUNICIPAL','OTRO') NOT NULL,
  `tributo_afip_id` int(11) DEFAULT NULL,
  `impuesto_id` int(11) DEFAULT NULL,
  `jurisdiccion_id` int(11) DEFAULT NULL,
  `regimen_id` int(11) DEFAULT NULL,
  `descripcion` varchar(150) DEFAULT NULL,
  `base_imponible` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `alicuota` decimal(6,3) NOT NULL DEFAULT 0.000,
  `importe` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `importe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `modo` enum('AGREGAR','INCLUIDO') NOT NULL DEFAULT 'AGREGAR',
  `ambito` enum('NACIONAL','PROVINCIAL','MUNICIPAL','OTRO') NOT NULL DEFAULT 'NACIONAL',
  `sobre` enum('NETO','TOTAL','GRAVADO') NOT NULL DEFAULT 'NETO',
  `base_minima` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_ct_comprobante` (`comprobante_modulo`,`comprobante_id`),
  KEY `idx_ct_tipo` (`tipo`),
  KEY `idx_ct_jurisdiccion` (`jurisdiccion_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tributos y percepciones asociados a un comprobante';

-- Tabla conciliaciones_bancarias
CREATE TABLE IF NOT EXISTS `conciliaciones_bancarias` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `caja_banco_id` int(11) NOT NULL,
  `fecha_conciliacion` date NOT NULL,
  `saldo_segun_banco` decimal(14,2) NOT NULL DEFAULT 0.00,
  `saldo_segun_sistema` decimal(14,2) NOT NULL DEFAULT 0.00,
  `diferencia` decimal(14,2) NOT NULL DEFAULT 0.00,
  `observaciones` text DEFAULT NULL,
  `estado` enum('PENDIENTE','CONCILIADA') NOT NULL DEFAULT 'PENDIENTE',
  `usuario_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `saldo_segun_banco_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_segun_banco_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_segun_sistema_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_segun_sistema_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `caja_banco_id` (`caja_banco_id`),
  KEY `estado` (`estado`),
  KEY `concilia_usuario_fk` (`usuario_id`),
  CONSTRAINT `concilia_caja_fk` FOREIGN KEY (`caja_banco_id`) REFERENCES `tesoreria_cuentas` (`id`),
  CONSTRAINT `concilia_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla conciliaciones_detalle
CREATE TABLE IF NOT EXISTS `conciliaciones_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `conciliacion_id` int(11) NOT NULL,
  `movimiento_caja_id` int(11) DEFAULT NULL,
  `fecha_movimiento` date NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `monto` decimal(14,2) NOT NULL,
  `conciliado` tinyint(1) NOT NULL DEFAULT 0,
  `numero_transaccion` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `conciliacion_id` (`conciliacion_id`),
  KEY `movimiento_caja_id` (`movimiento_caja_id`),
  CONSTRAINT `concilia_det_concilia_fk` FOREIGN KEY (`conciliacion_id`) REFERENCES `conciliaciones_bancarias` (`id`) ON DELETE CASCADE,
  CONSTRAINT `concilia_det_movimiento_fk` FOREIGN KEY (`movimiento_caja_id`) REFERENCES `tesoreria_movimientos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla condiciones_iva
CREATE TABLE IF NOT EXISTS `condiciones_iva` (
  `id` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla configuraciones
CREATE TABLE IF NOT EXISTS `configuraciones` (
  `clave` varchar(50) NOT NULL,
  `valor` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Configuraciones del tenant (clave/valor) administradas desde el menu Empresa';

-- Tabla configuracion_monetaria
CREATE TABLE IF NOT EXISTS `configuracion_monetaria` (
  `id` tinyint(4) NOT NULL DEFAULT 1,
  `fuente_interna` varchar(20) NOT NULL DEFAULT 'BLUE',
  `fuente_fiscal` varchar(20) NOT NULL DEFAULT 'OFICIAL',
  `lado` enum('COMPRA','VENTA') NOT NULL DEFAULT 'VENTA',
  `refresco_minutos` int(11) NOT NULL DEFAULT 15,
  `permitir_override` tinyint(1) NOT NULL DEFAULT 1,
  `actualizado_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Configuracion de cotizacion del tenant';

-- Tabla conversiones
CREATE TABLE IF NOT EXISTS `conversiones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_base_id` int(11) NOT NULL,
  `producto_presentacion_id` int(11) NOT NULL,
  `factor` decimal(10,4) NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `producto_base_id` (`producto_base_id`),
  KEY `producto_presentacion_id` (`producto_presentacion_id`),
  CONSTRAINT `conversiones_base_fk` FOREIGN KEY (`producto_base_id`) REFERENCES `productos` (`id`),
  CONSTRAINT `conversiones_presentacion_fk` FOREIGN KEY (`producto_presentacion_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla cotizaciones
CREATE TABLE IF NOT EXISTS `cotizaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'USD',
  `fuente` varchar(20) NOT NULL,
  `compra` decimal(18,6) DEFAULT NULL,
  `venta` decimal(18,6) DEFAULT NULL,
  `valor_usado` decimal(18,6) NOT NULL,
  `lado` enum('COMPRA','VENTA') NOT NULL DEFAULT 'VENTA',
  `actualizado_api_at` datetime DEFAULT NULL,
  `obtenido_at` datetime NOT NULL DEFAULT current_timestamp(),
  `origen_dato` enum('API','HISTORICO','CACHE','MANUAL') NOT NULL DEFAULT 'API',
  `payload_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`payload_json`)),
  `usuario_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cotizacion_dia_fuente` (`fecha`,`fuente`,`lado`),
  KEY `idx_cotizacion_fecha` (`fecha`),
  KEY `idx_cotizacion_fuente` (`fuente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cotizacion del dolar por dia, fuente y lado';

-- Tabla creditos_bancarios
CREATE TABLE IF NOT EXISTS `creditos_bancarios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `caja_banco_id` int(11) NOT NULL COMMENT 'Cuenta donde se recibe el desembolso',
  `entidad` varchar(150) NOT NULL COMMENT 'Nombre del banco/entidad financiera',
  `monto_original` decimal(14,2) NOT NULL,
  `tasa_interes` decimal(5,2) DEFAULT 0.00 COMMENT 'Tasa anual %',
  `cantidad_cuotas` int(11) NOT NULL DEFAULT 1,
  `monto_cuota` decimal(14,2) NOT NULL DEFAULT 0.00,
  `fecha_desembolso` date NOT NULL,
  `fecha_vencimiento` date DEFAULT NULL COMMENT 'Fecha de vencimiento ultima cuota',
  `tipo` enum('FIJO','VARIABLE') NOT NULL DEFAULT 'FIJO',
  `moneda` enum('ARS','USD') NOT NULL DEFAULT 'ARS',
  `estado` enum('ACTIVO','PAGADO','CANCELADO') NOT NULL DEFAULT 'ACTIVO',
  `saldo_actual` decimal(14,2) NOT NULL DEFAULT 0.00,
  `observaciones` text DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `monto_original_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_original_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_cuota_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_cuota_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_actual_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_actual_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `credito_caja_fk` (`caja_banco_id`),
  KEY `credito_estado` (`estado`),
  KEY `credito_fecha` (`fecha_desembolso`),
  CONSTRAINT `credito_caja_fk` FOREIGN KEY (`caja_banco_id`) REFERENCES `tesoreria_cuentas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla creditos_pagos
CREATE TABLE IF NOT EXISTS `creditos_pagos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `credito_id` int(11) NOT NULL,
  `numero_cuota` int(11) NOT NULL,
  `monto` decimal(14,2) NOT NULL,
  `capital` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Porcion que va a capital',
  `interes` decimal(14,2) NOT NULL DEFAULT 0.00 COMMENT 'Porcion que va a interes',
  `fecha_vencimiento` date NOT NULL,
  `fecha_pago` date DEFAULT NULL,
  `estado` enum('PENDIENTE','PAGADO','VENCIDO') NOT NULL DEFAULT 'PENDIENTE',
  `caja_banco_id` int(11) DEFAULT NULL COMMENT 'Cuenta donde se pago',
  `asiento_contable_id` int(11) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `capital_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `capital_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `interes_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `interes_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `pago_credito_fk` (`credito_id`),
  KEY `pago_estado` (`estado`),
  KEY `pago_fecha_venc` (`fecha_vencimiento`),
  CONSTRAINT `pago_credito_fk` FOREIGN KEY (`credito_id`) REFERENCES `creditos_bancarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla cuentas_contables
CREATE TABLE IF NOT EXISTS `cuentas_contables` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `tipo` enum('ACTIVO','PASIVO','PATRIMONIO','INGRESO','EGRESO') NOT NULL,
  `padre_id` int(11) DEFAULT NULL,
  `nivel` int(11) NOT NULL DEFAULT 1,
  `acepta_movimiento` tinyint(1) NOT NULL DEFAULT 1,
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `tipo` (`tipo`),
  KEY `padre_id` (`padre_id`),
  CONSTRAINT `cuentas_padre_fk` FOREIGN KEY (`padre_id`) REFERENCES `cuentas_contables` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla cuentas_corrientes_empresa
CREATE TABLE IF NOT EXISTS `cuentas_corrientes_empresa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('INGRESO','GASTO','ENDOSO') NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `monto` decimal(14,2) NOT NULL,
  `fecha` datetime NOT NULL,
  `categoria_id` int(11) DEFAULT NULL,
  `proveedor_id` int(11) DEFAULT NULL,
  `referencia_id` int(11) DEFAULT NULL,
  `referencia_tipo` varchar(50) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_tipo` (`tipo`),
  KEY `idx_fecha` (`fecha`),
  KEY `idx_categoria` (`categoria_id`),
  KEY `idx_proveedor` (`proveedor_id`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_cuentas_corrientes_empresa_moneda` (`moneda_codigo`),
  CONSTRAINT `fk_cce_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias_gastos_ingresos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cce_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cuenta corriente de la empresa: movimientos de ingresos y gastos, con deuda por proveedor';

-- Tabla cuentas_corriente_clientes
CREATE TABLE IF NOT EXISTS `cuentas_corriente_clientes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `cliente_nombre` varchar(150) DEFAULT NULL,
  `fecha` date NOT NULL,
  `tipo` enum('DEBITO','CREDITO') NOT NULL,
  `origen` varchar(50) NOT NULL,
  `referencia_id` int(11) NOT NULL,
  `monto` decimal(14,2) NOT NULL,
  `saldo` decimal(14,2) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_moneda` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `fecha` (`fecha`),
  KEY `cta_cte_usuario_fk` (`usuario_id`),
  KEY `idx_cuentas_corriente_clientes_moneda` (`moneda_codigo`),
  CONSTRAINT `cta_cte_cliente_fk` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `cta_cte_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla depositos
CREATE TABLE IF NOT EXISTS `depositos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `es_transito` tinyint(1) NOT NULL DEFAULT 0,
  `es_sobrante` tinyint(1) NOT NULL DEFAULT 0,
  `es_reservado_np` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Depósitos/almacenes';

-- Tabla devoluciones
CREATE TABLE IF NOT EXISTS `devoluciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` int(11) NOT NULL,
  `remito_id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `motivo` text NOT NULL,
  `estado` enum('PENDIENTE','PROCESADA','ANULADA') DEFAULT 'PENDIENTE',
  `motivo_anulacion` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `anulado_at` datetime DEFAULT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `pdf_hash` char(64) DEFAULT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tipo_comprobante_id` int(11) DEFAULT NULL,
  `letra` char(1) DEFAULT NULL,
  `codigo_afip` int(11) DEFAULT NULL,
  `punto_venta` int(11) DEFAULT NULL,
  `numero_comprobante` varchar(20) DEFAULT NULL,
  `cae` varchar(14) DEFAULT NULL,
  `cae_vencimiento` date DEFAULT NULL,
  `condicion_iva_receptor_id` int(11) DEFAULT NULL,
  `doc_tipo_receptor` int(11) DEFAULT NULL,
  `doc_numero_receptor` varchar(20) DEFAULT NULL,
  `estado_fiscal` enum('NO_FISCAL','PENDIENTE','EMITIDO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'NO_FISCAL',
  `bimonetario_origen` varchar(20) DEFAULT NULL,
  `bimonetario_completo` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  KEY `idx_devoluciones_moneda` (`moneda_codigo`),
  KEY `idx_devoluciones_estado_fiscal` (`estado_fiscal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla devoluciones_detalle
CREATE TABLE IF NOT EXISTS `devoluciones_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `devolucion_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `cantidad_total` decimal(12,3) NOT NULL,
  `cantidad_reingresa` decimal(12,3) NOT NULL DEFAULT 0.000,
  `cantidad_descarta` decimal(12,3) NOT NULL DEFAULT 0.000,
  `condicion` enum('NUEVO','BUEN_ESTADO','ESTADO_REGULAR','DANADO','INSERVIBLE') NOT NULL,
  `precio_unitario` decimal(12,2) NOT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `precio_unitario_ars` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `precio_unitario_usd` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `importe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 0.00,
  `iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `descuento_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  `observaciones` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `devolucion_id` (`devolucion_id`),
  KEY `producto_id` (`producto_id`),
  KEY `idx_devoluciones_detalle_moneda` (`moneda_codigo`),
  CONSTRAINT `devoluciones_detalle_ibfk_1` FOREIGN KEY (`devolucion_id`) REFERENCES `devoluciones` (`id`) ON DELETE CASCADE,
  CONSTRAINT `devoluciones_detalle_ibfk_2` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla devoluciones_reembolsos
CREATE TABLE IF NOT EXISTS `devoluciones_reembolsos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `devolucion_id` int(11) NOT NULL,
  `metodo` enum('EFECTIVO','TRANSFERENCIA','NOTA_CREDITO') NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `caja_banco_id` int(11) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `devolucion_id` (`devolucion_id`),
  KEY `caja_banco_id` (`caja_banco_id`),
  CONSTRAINT `devoluciones_reembolsos_ibfk_1` FOREIGN KEY (`devolucion_id`) REFERENCES `devoluciones` (`id`) ON DELETE CASCADE,
  CONSTRAINT `devoluciones_reembolsos_ibfk_2` FOREIGN KEY (`caja_banco_id`) REFERENCES `tesoreria_cuentas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla documentos_adjuntos
CREATE TABLE IF NOT EXISTS `documentos_adjuntos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `modulo` enum('PRESUPUESTO','NOTA_PEDIDO','REMITO_SALIDA','PRODUCCION','ORDEN_COMPRA','PRODUCTO','MATERIA_PRIMA','RECETA') NOT NULL,
  `documento_id` int(11) NOT NULL,
  `nombre_original` varchar(255) NOT NULL COMMENT 'Nombre con el que subio el usuario',
  `nombre_guardado` varchar(255) NOT NULL COMMENT 'Nombre fisico en storage/empresa_N/adjuntos',
  `tamano` int(11) NOT NULL DEFAULT 0,
  `mime` varchar(100) DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_doc` (`modulo`,`documento_id`),
  KEY `fk_adj_usuario` (`usuario_id`),
  CONSTRAINT `fk_adj_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Archivos adjuntos de presupuestos, notas de pedido, remitos y ordenes de produccion';

-- Tabla email_config
CREATE TABLE IF NOT EXISTS `email_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `smtp_host` varchar(255) NOT NULL DEFAULT 'mail.dmtech.com.ar',
  `smtp_port` int(11) NOT NULL DEFAULT 465,
  `smtp_secure` enum('ssl','tls','none') NOT NULL DEFAULT 'ssl',
  `smtp_user` varchar(255) NOT NULL,
  `smtp_pass` varchar(255) NOT NULL,
  `smtp_from_email` varchar(255) NOT NULL,
  `smtp_from_name` varchar(255) NOT NULL DEFAULT '',
  `bcc_email` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla email_templates
CREATE TABLE IF NOT EXISTS `email_templates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('REMITO','PAGO','PRESUPUESTO','NOTA_PEDIDO','FACTURA','ORDEN_COMPRA','GENERIC') NOT NULL,
  `asunto` varchar(255) NOT NULL,
  `cuerpo_html` longtext NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `es_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tipo` (`tipo`),
  KEY `idx_activo` (`activo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla facturas_compra
CREATE TABLE IF NOT EXISTS `facturas_compra` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `proveedor_id` int(11) NOT NULL,
  `orden_compra_id` int(11) DEFAULT NULL,
  `factura_original_id` int(11) DEFAULT NULL,
  `tipo_fiscal` varchar(5) DEFAULT NULL,
  `clase_comprobante` varchar(20) NOT NULL DEFAULT 'FACTURA',
  `motivo_ajuste` varchar(255) DEFAULT NULL,
  `numero` varchar(50) NOT NULL,
  `fecha_factura` date NOT NULL,
  `fecha_registracion` date DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `moneda` int(11) NOT NULL DEFAULT 1,
  `monto_base` decimal(14,2) NOT NULL DEFAULT 0.00,
  `monto_iva` decimal(14,2) NOT NULL DEFAULT 0.00,
  `monto_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `estado` enum('REGISTRADA','ANULADA') NOT NULL DEFAULT 'REGISTRADA',
  `observaciones` text DEFAULT NULL,
  `asiento_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tipo_comprobante_id` int(11) DEFAULT NULL,
  `letra` char(1) DEFAULT NULL,
  `codigo_afip` int(11) DEFAULT NULL,
  `punto_venta` int(11) DEFAULT NULL,
  `numero_comprobante` varchar(20) DEFAULT NULL,
  `cae` varchar(14) DEFAULT NULL,
  `cae_vencimiento` date DEFAULT NULL,
  `condicion_iva_receptor_id` int(11) DEFAULT NULL,
  `doc_tipo_receptor` int(11) DEFAULT NULL,
  `doc_numero_receptor` varchar(20) DEFAULT NULL,
  `estado_fiscal` enum('NO_FISCAL','PENDIENTE','EMITIDO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'NO_FISCAL',
  `bimonetario_origen` varchar(20) DEFAULT NULL,
  `bimonetario_completo` tinyint(1) NOT NULL DEFAULT 0,
  `condicion_iva_emisor_id` int(11) DEFAULT NULL,
  `tipo_documento_emisor` int(11) DEFAULT NULL,
  `numero_documento_emisor` varchar(20) DEFAULT NULL,
  `monto_base_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `neto_no_gravado_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `neto_no_gravado_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `exento_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `exento_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_base_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `percepcion_iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `percepcion_iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `percepcion_iibb_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `percepcion_iibb_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_factura_proveedor` (`proveedor_id`),
  KEY `idx_factura_oc` (`orden_compra_id`),
  KEY `idx_factura_estado` (`estado`),
  KEY `idx_factura_fecha` (`fecha_factura`),
  KEY `idx_factura_usuario` (`usuario_id`),
  KEY `fk_factura_asiento` (`asiento_id`),
  KEY `idx_facturas_compra_moneda` (`moneda_codigo`),
  KEY `idx_facturas_compra_estado_fiscal` (`estado_fiscal`),
  KEY `idx_fc_original` (`factura_original_id`),
  CONSTRAINT `fk_factura_asiento` FOREIGN KEY (`asiento_id`) REFERENCES `asientos_contables` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_factura_oc` FOREIGN KEY (`orden_compra_id`) REFERENCES `ordenes_compra` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_factura_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`),
  CONSTRAINT `fk_factura_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Facturas de compra de proveedores';

-- Tabla facturas_compra_detalle
CREATE TABLE IF NOT EXISTS `facturas_compra_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `factura_compra_id` int(11) NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` decimal(12,3) NOT NULL DEFAULT 1.000,
  `precio_unitario` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tratamiento_iva` enum('GRAVADO','EXENTO','NO_GRAVADO','EXPORTACION') NOT NULL DEFAULT 'GRAVADO',
  `neto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `neto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  PRIMARY KEY (`id`),
  KEY `idx_fcd_factura` (`factura_compra_id`),
  CONSTRAINT `fk_fcd_factura` FOREIGN KEY (`factura_compra_id`) REFERENCES `facturas_compra` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Detalle y desglose de IVA de facturas de compra';

-- Tabla facturas_compra_ocs
CREATE TABLE IF NOT EXISTS `facturas_compra_ocs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `factura_id` int(11) NOT NULL,
  `oc_id` int(11) NOT NULL,
  `monto_asignado` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Parte del total de la factura que cubre esta OC',
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `monto_asignado_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_asignado_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_factura_oc` (`factura_id`,`oc_id`),
  KEY `idx_oc` (`oc_id`),
  CONSTRAINT `fk_fcocs_factura` FOREIGN KEY (`factura_id`) REFERENCES `facturas_compra` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fcocs_oc` FOREIGN KEY (`oc_id`) REFERENCES `ordenes_compra` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Relacion facturas de compra con ordenes de compra (una factura puede cubrir varias OCs)';

-- Tabla gastos
CREATE TABLE IF NOT EXISTS `gastos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fecha` date NOT NULL,
  `categoria` enum('PROVEEDORES','SUELDOS','SERVICIOS','ALQUILER','IMPUESTOS','OTROS') NOT NULL,
  `descripcion` varchar(255) NOT NULL,
  `orden_compra_id` int(11) DEFAULT NULL,
  `monto_total` decimal(14,2) NOT NULL DEFAULT 0.00,
  `medio_pago` enum('EFECTIVO','TRANSFERENCIA','TARJETA_CREDITO','TARJETA_DEBITO','CHEQUE','OTRO') NOT NULL DEFAULT 'TRANSFERENCIA',
  `impuesto_id` int(11) DEFAULT NULL,
  `monto_base` decimal(14,2) DEFAULT NULL,
  `monto_impuesto` decimal(14,2) DEFAULT NULL,
  `caja_banco_id` int(11) DEFAULT NULL,
  `comprobante` varchar(255) DEFAULT NULL,
  `estado` enum('BORRADOR','APROBADO','PAGADO','ANULADO') NOT NULL DEFAULT 'BORRADOR',
  `usuario_id` int(11) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tipo_comprobante_id` int(11) DEFAULT NULL,
  `letra` char(1) DEFAULT NULL,
  `codigo_afip` int(11) DEFAULT NULL,
  `punto_venta` int(11) DEFAULT NULL,
  `numero_comprobante` varchar(20) DEFAULT NULL,
  `cae` varchar(14) DEFAULT NULL,
  `cae_vencimiento` date DEFAULT NULL,
  `condicion_iva_receptor_id` int(11) DEFAULT NULL,
  `doc_tipo_receptor` int(11) DEFAULT NULL,
  `doc_numero_receptor` varchar(20) DEFAULT NULL,
  `estado_fiscal` enum('NO_FISCAL','PENDIENTE','EMITIDO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'NO_FISCAL',
  `bimonetario_origen` varchar(20) DEFAULT NULL,
  `bimonetario_completo` tinyint(1) NOT NULL DEFAULT 0,
  `monto_total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_base_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_base_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_impuesto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_impuesto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 0.00,
  `percepcion_iibb_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `percepcion_iibb_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `percepcion_iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `percepcion_iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `retencion_ganancias_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `retencion_ganancias_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `retencion_iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `retencion_iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `retencion_iibb_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `retencion_iibb_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `gastos_orden_compra_fk` (`orden_compra_id`),
  KEY `gastos_usuario_fk` (`usuario_id`),
  KEY `gastos_categoria` (`categoria`),
  KEY `gastos_estado` (`estado`),
  KEY `gastos_fecha` (`fecha`),
  KEY `gastos_impuesto_fk` (`impuesto_id`),
  KEY `gastos_caja_banco_fk` (`caja_banco_id`),
  KEY `idx_gastos_moneda` (`moneda_codigo`),
  KEY `idx_gastos_estado_fiscal` (`estado_fiscal`),
  CONSTRAINT `gastos_caja_banco_fk` FOREIGN KEY (`caja_banco_id`) REFERENCES `tesoreria_cuentas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `gastos_impuesto_fk` FOREIGN KEY (`impuesto_id`) REFERENCES `impuestos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `gastos_orden_compra_fk` FOREIGN KEY (`orden_compra_id`) REFERENCES `ordenes_compra` (`id`) ON DELETE SET NULL,
  CONSTRAINT `gastos_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla historial_cambio_precios
CREATE TABLE IF NOT EXISTS `historial_cambio_precios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL DEFAULT 0,
  `precio` decimal(12,3) NOT NULL DEFAULT 0.000,
  `precio_ars` decimal(18,3) NOT NULL DEFAULT 0.000,
  `precio_usd` decimal(18,3) NOT NULL DEFAULT 0.000,
  `change_at` datetime NOT NULL DEFAULT current_timestamp(),
  `user_change` int(11) NOT NULL DEFAULT 0,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  KEY `change_at` (`change_at`),
  CONSTRAINT `historial_precios_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla impuestos
CREATE TABLE IF NOT EXISTS `impuestos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `porcentaje` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tipo` enum('IVA','PERCEPCION_IVA','PERCEPCION_IIBB','IIBB','IMPUESTO_INTERNO','MUNICIPAL','OTRO') NOT NULL DEFAULT 'IVA',
  `ambito` enum('NACIONAL','PROVINCIAL','MUNICIPAL','OTRO') NOT NULL DEFAULT 'NACIONAL',
  `modo` enum('AGREGAR','INCLUIDO') NOT NULL DEFAULT 'AGREGAR',
  `aplica_venta` tinyint(1) NOT NULL DEFAULT 1,
  `aplica_compra` tinyint(1) NOT NULL DEFAULT 1,
  `codigo_afip` int(11) DEFAULT NULL,
  `codigo_afip_iva` int(11) DEFAULT NULL,
  `jurisdiccion_id` int(11) DEFAULT NULL,
  `base_minima` decimal(18,2) NOT NULL DEFAULT 0.00,
  `sobre` enum('NETO','TOTAL','GRAVADO') NOT NULL DEFAULT 'NETO',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `orden` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla ingresos_mercaderia
CREATE TABLE IF NOT EXISTS `ingresos_mercaderia` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_compra_id` int(11) NOT NULL,
  `proveedor_id` int(11) NOT NULL,
  `remito` varchar(20) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `fecha` timestamp NOT NULL DEFAULT current_timestamp(),
  `ing_num_indicador` int(11) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `proveedor_id_remito` (`proveedor_id`,`remito`),
  KEY `orden_compra_id` (`orden_compra_id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `ingresos_mercaderia_oc_fk` FOREIGN KEY (`orden_compra_id`) REFERENCES `ordenes_compra` (`id`),
  CONSTRAINT `ingresos_mercaderia_proveedor_fk` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`),
  CONSTRAINT `ingresos_mercaderia_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla ingresos_mercaderia_detalle
CREATE TABLE IF NOT EXISTS `ingresos_mercaderia_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ingreso_id` int(11) NOT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `oc_id` int(11) NOT NULL,
  `cantidad` decimal(10,3) NOT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `precio_unitario` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `precio_unitario_ars` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `precio_unitario_usd` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `importe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `ingreso_id` (`ingreso_id`),
  KEY `materia_prima_id` (`materia_prima_id`),
  KEY `producto_id` (`producto_id`),
  KEY `idx_ingresos_mercaderia_detalle_moneda` (`moneda_codigo`),
  CONSTRAINT `ingresos_detalle_ingreso_fk` FOREIGN KEY (`ingreso_id`) REFERENCES `ingresos_mercaderia` (`id`),
  CONSTRAINT `ingresos_detalle_mp_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`),
  CONSTRAINT `ingresos_detalle_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla jurisdicciones
CREATE TABLE IF NOT EXISTS `jurisdicciones` (
  `id` int(11) NOT NULL,
  `codigo_cm` int(11) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `codigo_iibb` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jurisdiccion_cm` (`codigo_cm`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla libros_iva_cierres
CREATE TABLE IF NOT EXISTS `libros_iva_cierres` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `periodo` char(7) NOT NULL,
  `version` int(11) NOT NULL,
  `fecha_cierre` datetime NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `ventas_json` longtext DEFAULT NULL,
  `compras_json` longtext DEFAULT NULL,
  `totales_json` longtext DEFAULT NULL,
  `hash` char(64) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_libros_iva_cierre_version` (`periodo`,`version`),
  KEY `idx_libros_iva_cierre_periodo` (`periodo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Snapshots inmutables de cierres de Libro IVA con rectificativas';

-- Tabla libros_iva_periodos
CREATE TABLE IF NOT EXISTS `libros_iva_periodos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `periodo` char(7) NOT NULL,
  `estado` enum('ABIERTO','CERRADO') NOT NULL DEFAULT 'ABIERTO',
  `version_cierre` int(11) NOT NULL DEFAULT 0,
  `fecha_cierre` datetime DEFAULT NULL,
  `usuario_cierre_id` int(11) DEFAULT NULL,
  `fecha_reapertura` datetime DEFAULT NULL,
  `usuario_reapertura_id` int(11) DEFAULT NULL,
  `motivo_reapertura` varchar(255) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_libros_iva_periodo` (`periodo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Estado de cierre mensual de los libros IVA';

-- Tabla listas_precios
CREATE TABLE IF NOT EXISTS `listas_precios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `es_base` tinyint(1) NOT NULL DEFAULT 0,
  `ajuste_porcentaje` decimal(6,2) NOT NULL DEFAULT 0.00,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `user_create` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  PRIMARY KEY (`id`),
  KEY `idx_listas_precios_activo` (`activo`),
  KEY `idx_listas_precios_base` (`es_base`),
  KEY `idx_listas_moneda` (`moneda_codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Listas de precios de venta por tenant';

-- Tabla listas_precios_detalle
CREATE TABLE IF NOT EXISTS `listas_precios_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `lista_precio_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `precio` decimal(12,2) NOT NULL DEFAULT 0.00,
  `precio_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `precio_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lista_producto` (`lista_precio_id`,`producto_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `fk_listaprecio_detalle_lista` FOREIGN KEY (`lista_precio_id`) REFERENCES `listas_precios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_listaprecio_detalle_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Precios por producto de cada lista';

-- Tabla lotes
CREATE TABLE IF NOT EXISTS `lotes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_lote` varchar(100) NOT NULL,
  `numero_serie` varchar(100) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `fecha_vencimiento` date DEFAULT NULL,
  `fecha_produccion` date DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  KEY `materia_prima_id` (`materia_prima_id`),
  KEY `codigo_lote` (`codigo_lote`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Lotes/números de lote con vencimiento';

-- Tabla mails_log
CREATE TABLE IF NOT EXISTS `mails_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('REMITO','PAGO','ORDEN_COMPRA') NOT NULL,
  `referencia_id` int(11) NOT NULL,
  `email_destino` varchar(255) NOT NULL,
  `asunto` varchar(255) DEFAULT NULL,
  `enviado_at` datetime DEFAULT current_timestamp(),
  `estado` enum('ENVIADO','ERROR') NOT NULL,
  `error` text DEFAULT NULL,
  `usuario_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `referencia_id` (`referencia_id`),
  KEY `email_destino` (`email_destino`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla materiaprima_codigos
CREATE TABLE IF NOT EXISTS `materiaprima_codigos` (
  `id_mpcodigos` int(11) NOT NULL AUTO_INCREMENT,
  `materiaprima_id` int(11) NOT NULL,
  `codigo` varchar(100) NOT NULL,
  `tipo` enum('EAN','CODE39','CODE128','UPC','INTERNO') NOT NULL,
  PRIMARY KEY (`id_mpcodigos`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `FK1_MP_ID_VS_MP_TABLA` (`materiaprima_id`),
  CONSTRAINT `FK1_MP_ID_VS_MP_TABLA` FOREIGN KEY (`materiaprima_id`) REFERENCES `materias_primas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla materias_primas
CREATE TABLE IF NOT EXISTS `materias_primas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `sku` varchar(100) NOT NULL,
  `categoria` int(3) DEFAULT NULL,
  `id_unidadmedida` int(3) NOT NULL,
  `id_unidadcompra` int(3) DEFAULT NULL,
  `factor_conversion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `stock_actual` decimal(10,3) DEFAULT 0.000,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `precio_actual` decimal(10,3) NOT NULL,
  `moneda_precio_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `precio_actual_ars` decimal(18,3) NOT NULL DEFAULT 0.000,
  `precio_actual_usd` decimal(18,3) NOT NULL DEFAULT 0.000,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 21.00,
  `tratamiento_iva` enum('GRAVADO','EXENTO','NO_GRAVADO','EXPORTACION') NOT NULL DEFAULT 'GRAVADO',
  `proveedor_prioritario_id` int(11) DEFAULT NULL,
  `cotizacion_actualizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `precio_actualizado_at` datetime DEFAULT NULL,
  `usa_serie` tinyint(1) NOT NULL DEFAULT 0,
  `usa_lote` tinyint(1) NOT NULL DEFAULT 0,
  `tipo_gestion` varchar(30) NOT NULL DEFAULT 'UNIDAD',
  `stock_minimo` decimal(10,2) DEFAULT 0.00,
  `stock_maximo` decimal(10,2) DEFAULT 0.00,
  `stock_critico` decimal(10,2) DEFAULT 0.00,
  `imagen` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`),
  KEY `categoria_vs_cate_mpFK1` (`categoria`),
  KEY `id_unidadmedida` (`id_unidadmedida`),
  KEY `fk_mp_unidadcompra` (`id_unidadcompra`),
  KEY `idx_mp_moneda_precio` (`moneda_precio_codigo`),
  CONSTRAINT `categorias_mp_fk` FOREIGN KEY (`categoria`) REFERENCES `categorias_mp_id` (`id_categoria`),
  CONSTRAINT `fk_mp_unidadcompra` FOREIGN KEY (`id_unidadcompra`) REFERENCES `unidad_medida` (`id_medida`) ON DELETE SET NULL,
  CONSTRAINT `materias_primas_um_fk` FOREIGN KEY (`id_unidadmedida`) REFERENCES `unidad_medida` (`id_medida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla materias_primas_especificaciones
CREATE TABLE IF NOT EXISTS `materias_primas_especificaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `materia_prima_id` int(11) DEFAULT NULL,
  `parametro_texto_1` varchar(50) DEFAULT NULL COMMENT 'Ej: Forma (Redondo) o Tipo de Ligamento',
  `parametro_numerico_1` decimal(10,4) DEFAULT NULL COMMENT 'Ej: Diametro (12.70) o Ancho de tela (1.50)',
  `parametro_numerico_2` decimal(10,4) DEFAULT NULL COMMENT 'Ej: Peso por metro (0.99) o Gramaje (240)',
  `presentacion` decimal(10,2) DEFAULT NULL COMMENT 'Ej: 6 metros (barra) o 50 metros (rollo)',
  `obs` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mp_especificacion` (`materia_prima_id`),
  CONSTRAINT `fk_mp_especificacion_mp` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Ficha tecnica de especificaciones de la materia prima (opcional, 1:1)';

-- Tabla monedas
CREATE TABLE IF NOT EXISTS `monedas` (
  `id_moned` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(20) NOT NULL,
  `simbolo` varchar(10) NOT NULL DEFAULT '$',
  `codigo_iso` char(3) NOT NULL DEFAULT 'ARS',
  `afip_codigo` varchar(3) NOT NULL DEFAULT 'PES',
  `decimales` tinyint(4) NOT NULL DEFAULT 2,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_moned`),
  KEY `idx_monedas_codigo_iso` (`codigo_iso`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla movimientos_no_declarados
CREATE TABLE IF NOT EXISTS `movimientos_no_declarados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('VENTA','COMPRA') NOT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `proveedor_id` int(11) DEFAULT NULL,
  `razon_social` varchar(150) DEFAULT NULL,
  `cuit` varchar(20) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `monto_total` decimal(12,2) DEFAULT 0.00,
  `estado` enum('PENDIENTE','COBRADO','PARCIAL','ANULADO') DEFAULT 'PENDIENTE',
  `saldo_pendiente` decimal(12,2) DEFAULT 0.00,
  `observaciones` text DEFAULT NULL,
  `pdf_path` varchar(500) DEFAULT NULL,
  `pdf_hash` varchar(64) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `monto_total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_pendiente_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_pendiente_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `tipo` (`tipo`),
  KEY `estado` (`estado`),
  KEY `cliente_id` (`cliente_id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_mnd_moneda` (`moneda_codigo`),
  CONSTRAINT `mnd_cliente_fk` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mnd_proveedor_fk` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mnd_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla movimientos_no_declarados_detalle
CREATE TABLE IF NOT EXISTS `movimientos_no_declarados_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `mov_no_declarado_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  `precio_unitario` decimal(12,2) DEFAULT 0.00,
  `precio_unitario_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `precio_unitario_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mov_no_declarado_id` (`mov_no_declarado_id`),
  KEY `producto_id` (`producto_id`),
  KEY `materia_prima_id` (`materia_prima_id`),
  CONSTRAINT `mndd_mov_fk` FOREIGN KEY (`mov_no_declarado_id`) REFERENCES `movimientos_no_declarados` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mndd_mp_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mndd_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla movimientos_no_declarados_pagos
CREATE TABLE IF NOT EXISTS `movimientos_no_declarados_pagos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `mov_no_declarado_id` int(11) NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `fecha` datetime DEFAULT current_timestamp(),
  `descripcion` text DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `mov_no_declarado_id` (`mov_no_declarado_id`),
  KEY `mndp_usuario_fk` (`usuario_id`),
  CONSTRAINT `mndp_mov_fk` FOREIGN KEY (`mov_no_declarado_id`) REFERENCES `movimientos_no_declarados` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mndp_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabla movimientos_stock
CREATE TABLE IF NOT EXISTS `movimientos_stock` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` enum('ENTRADA','SALIDA','AJUSTE','PRODUCIDO','RESERVA','CONSUMO') NOT NULL,
  `origen` varchar(50) NOT NULL,
  `referencia_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `deposito_id` int(11) DEFAULT NULL,
  `lote_id` int(11) DEFAULT NULL,
  `serie_id` int(11) DEFAULT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  `motivo` text NOT NULL,
  `observaciones` text DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `producto_id` (`producto_id`),
  KEY `materia_prima_id` (`materia_prima_id`),
  KEY `created_at` (`created_at`),
  KEY `tipo` (`tipo`),
  KEY `movimientos_stock_usuario_fk` (`usuario_id`),
  KEY `deposito_id` (`deposito_id`),
  KEY `lote_id` (`lote_id`),
  KEY `serie_id` (`serie_id`),
  CONSTRAINT `fk_movimiento_serie` FOREIGN KEY (`serie_id`) REFERENCES `series` (`id`) ON DELETE SET NULL,
  CONSTRAINT `movimientos_stock_materia_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`),
  CONSTRAINT `movimientos_stock_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  CONSTRAINT `movimientos_stock_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla notas_pedido
CREATE TABLE IF NOT EXISTS `notas_pedido` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `presupuesto_id` int(11) DEFAULT NULL,
  `lista_precio_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `estado` enum('BORRADOR','APROBADA','ANULADA') DEFAULT 'BORRADOR',
  `remitido` enum('SinRemitir','RemitidoParcial','RemitidoCompleto') DEFAULT 'SinRemitir',
  `produccion_pendiente` tinyint(1) NOT NULL DEFAULT 0,
  `observaciones` text DEFAULT NULL,
  `fecha_entrega` date DEFAULT NULL,
  `aviso_entrega_at` datetime DEFAULT NULL,
  `motivo_anulacion` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `anulado_at` datetime DEFAULT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tipo_comprobante_id` int(11) DEFAULT NULL,
  `letra` char(1) DEFAULT NULL,
  `codigo_afip` int(11) DEFAULT NULL,
  `punto_venta` int(11) DEFAULT NULL,
  `numero_comprobante` varchar(20) DEFAULT NULL,
  `cae` varchar(14) DEFAULT NULL,
  `cae_vencimiento` date DEFAULT NULL,
  `condicion_iva_receptor_id` int(11) DEFAULT NULL,
  `doc_tipo_receptor` int(11) DEFAULT NULL,
  `doc_numero_receptor` varchar(20) DEFAULT NULL,
  `estado_fiscal` enum('NO_FISCAL','PENDIENTE','EMITIDO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'NO_FISCAL',
  `bimonetario_origen` varchar(20) DEFAULT NULL,
  `bimonetario_completo` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `presupuesto_id` (`presupuesto_id`),
  KEY `produccion_pendiente` (`produccion_pendiente`,`estado`),
  KEY `idx_notas_pedido_lista_precio` (`lista_precio_id`),
  KEY `idx_notas_pedido_moneda` (`moneda_codigo`),
  KEY `idx_notas_pedido_estado_fiscal` (`estado_fiscal`),
  CONSTRAINT `notas_pedido_cliente_fk` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `notas_pedido_lista_precio_fk` FOREIGN KEY (`lista_precio_id`) REFERENCES `listas_precios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `notas_pedido_presupuesto_fk` FOREIGN KEY (`presupuesto_id`) REFERENCES `presupuestos` (`id`),
  CONSTRAINT `notas_pedido_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla notas_pedido_detalle
CREATE TABLE IF NOT EXISTS `notas_pedido_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nota_pedido_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `receta_id` int(11) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `cantidad` decimal(10,3) NOT NULL,
  `precio` decimal(12,2) NOT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `precio_ars` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `precio_usd` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `importe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tratamiento_iva` enum('GRAVADO','EXENTO','NO_GRAVADO','EXPORTACION') NOT NULL DEFAULT 'GRAVADO',
  `iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `descuento_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `nota_pedido_id` (`nota_pedido_id`),
  KEY `producto_id` (`producto_id`),
  KEY `receta_id` (`receta_id`),
  KEY `idx_notas_pedido_detalle_mp` (`materia_prima_id`),
  KEY `idx_notas_pedido_detalle_moneda` (`moneda_codigo`),
  CONSTRAINT `notas_pedido_detalle_mp_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `notas_pedido_detalle_nota_fk` FOREIGN KEY (`nota_pedido_id`) REFERENCES `notas_pedido` (`id`),
  CONSTRAINT `notas_pedido_detalle_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  CONSTRAINT `notas_pedido_detalle_receta_fk` FOREIGN KEY (`receta_id`) REFERENCES `recetas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla numeradores
CREATE TABLE IF NOT EXISTS `numeradores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tipo` varchar(30) DEFAULT NULL,
  `ultimo_numero` int(11) NOT NULL,
  `incremento` int(11) NOT NULL DEFAULT 1,
  `prefijo` varchar(10) DEFAULT NULL,
  `punto_venta` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tipo` (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla ordenes_compra
CREATE TABLE IF NOT EXISTS `ordenes_compra` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `proveedor_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `estado` enum('PENDIENTE','APROBADA','RECIBIDA','PARCIAL','ANULADA') DEFAULT 'PENDIENTE',
  `aprobada_at` datetime DEFAULT NULL,
  `aprobado_por` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `observaciones` text DEFAULT NULL,
  `fecha_entrega` date DEFAULT NULL,
  `aviso_entrega_at` datetime DEFAULT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `bimonetario_origen` varchar(20) DEFAULT NULL,
  `bimonetario_completo` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `proveedor_id` (`proveedor_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_oc_aprobado_por` (`aprobado_por`),
  KEY `idx_ordenes_compra_moneda` (`moneda_codigo`),
  CONSTRAINT `ordenes_compra_proveedor_fk` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`),
  CONSTRAINT `ordenes_compra_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla ordenes_compra_detalle
CREATE TABLE IF NOT EXISTS `ordenes_compra_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_compra_id` int(11) NOT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `cantidad` decimal(10,3) NOT NULL,
  `precio_unitario` decimal(12,3) NOT NULL DEFAULT 0.000,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `precio_unitario_ars` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `precio_unitario_usd` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `importe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 0.00,
  `iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `descuento_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  `moneda` int(11) NOT NULL DEFAULT 1,
  `referencia_oc` enum('STOCKLEVEL','STOCK_OP') DEFAULT 'STOCKLEVEL',
  `referencia_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `orden_compra_id` (`orden_compra_id`),
  KEY `moneda` (`moneda`),
  KEY `materia_prima_id` (`materia_prima_id`),
  KEY `producto_id` (`producto_id`),
  KEY `idx_ordenes_compra_detalle_moneda` (`moneda_codigo`),
  CONSTRAINT `orden_compra_detalle_moneda_fk` FOREIGN KEY (`moneda`) REFERENCES `monedas` (`id_moned`),
  CONSTRAINT `orden_compra_detalle_mp_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`),
  CONSTRAINT `orden_compra_detalle_oc_fk` FOREIGN KEY (`orden_compra_id`) REFERENCES `ordenes_compra` (`id`),
  CONSTRAINT `orden_compra_detalle_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla ordenes_pago
CREATE TABLE IF NOT EXISTS `ordenes_pago` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` int(11) NOT NULL,
  `proveedor_id` int(11) NOT NULL,
  `factura_compra_id` int(11) NOT NULL,
  `monto` decimal(14,2) NOT NULL DEFAULT 0.00,
  `medio_pago` enum('EFECTIVO','TRANSFERENCIA','TARJETA_CREDITO','TARJETA_DEBITO','CHEQUE','OTRO') NOT NULL DEFAULT 'TRANSFERENCIA',
  `fecha` date NOT NULL,
  `fecha_pago` datetime DEFAULT NULL,
  `caja_banco_id` int(11) DEFAULT NULL,
  `estado` enum('BORRADOR','APROBADA','PAGADA','ANULADA') NOT NULL DEFAULT 'BORRADOR',
  `observaciones` text DEFAULT NULL,
  `aprobada_at` datetime DEFAULT NULL,
  `aprobado_por` int(11) DEFAULT NULL,
  `asiento_id` int(11) DEFAULT NULL,
  `movimiento_caja_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `retenciones_total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `retenciones_total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `neto_pagado_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `neto_pagado_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_op_numero` (`numero`),
  KEY `idx_op_proveedor` (`proveedor_id`),
  KEY `idx_op_factura` (`factura_compra_id`),
  KEY `idx_op_estado` (`estado`),
  KEY `idx_op_fecha` (`fecha`),
  KEY `idx_op_caja` (`caja_banco_id`),
  KEY `idx_op_usuario` (`usuario_id`),
  KEY `fk_op_asiento` (`asiento_id`),
  KEY `fk_op_movimiento` (`movimiento_caja_id`),
  CONSTRAINT `fk_op_asiento` FOREIGN KEY (`asiento_id`) REFERENCES `asientos_contables` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_op_caja` FOREIGN KEY (`caja_banco_id`) REFERENCES `tesoreria_cuentas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_op_factura` FOREIGN KEY (`factura_compra_id`) REFERENCES `facturas_compra` (`id`),
  CONSTRAINT `fk_op_movimiento` FOREIGN KEY (`movimiento_caja_id`) REFERENCES `tesoreria_movimientos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_op_proveedor` FOREIGN KEY (`proveedor_id`) REFERENCES `proveedores` (`id`),
  CONSTRAINT `fk_op_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Ordenes de pago a proveedores por facturas de compra';

-- Tabla ordenes_produccion
CREATE TABLE IF NOT EXISTS `ordenes_produccion` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) DEFAULT NULL,
  `producto_libre` varchar(255) DEFAULT NULL,
  `cantidad` decimal(10,3) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `fecha_entrega` datetime DEFAULT NULL,
  `estado` enum('BORRADOR','PENDIENTE','EN_PRODUCCION','FINALIZADA','CANCELADA') NOT NULL DEFAULT 'PENDIENTE',
  `observaciones` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `receta_id` int(11) NOT NULL,
  `nota_pedido_id` int(11) DEFAULT NULL,
  `numero` int(11) DEFAULT NULL,
  `punto_venta` int(11) DEFAULT NULL,
  `numero_comprobante` varchar(20) DEFAULT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `reserva_plan` longtext DEFAULT NULL,
  `produccion_inicio_at` datetime DEFAULT NULL,
  `finalizada_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ordenes_produccion_nota_unique` (`nota_pedido_id`),
  KEY `producto_id` (`producto_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `receta_id` (`receta_id`),
  CONSTRAINT `ordenes_produccion_nota_fk` FOREIGN KEY (`nota_pedido_id`) REFERENCES `notas_pedido` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ordenes_produccion_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  CONSTRAINT `ordenes_produccion_receta_fk` FOREIGN KEY (`receta_id`) REFERENCES `recetas` (`id`),
  CONSTRAINT `ordenes_produccion_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla ordenes_produccion_procesos
CREATE TABLE IF NOT EXISTS `ordenes_produccion_procesos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_produccion_id` int(11) NOT NULL,
  `receta_proceso_id` int(11) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `minutos_por_unidad` decimal(10,4) NOT NULL DEFAULT 0.0000 COMMENT 'Snapshot de minutos estimados por pieza en este proceso',
  `secuencia` int(11) NOT NULL,
  `cantidad_en_proceso` decimal(12,3) NOT NULL DEFAULT 0.000,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_op_secuencia` (`orden_produccion_id`,`secuencia`),
  KEY `idx_op` (`orden_produccion_id`),
  KEY `fk_opp_receta_proceso` (`receta_proceso_id`),
  CONSTRAINT `fk_opp_op` FOREIGN KEY (`orden_produccion_id`) REFERENCES `ordenes_produccion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_opp_receta_proceso` FOREIGN KEY (`receta_proceso_id`) REFERENCES `recetas_procesos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Estado actual de las piezas en cada proceso de una OP';

-- Tabla ordenes_produccion_procesos_movimientos
CREATE TABLE IF NOT EXISTS `ordenes_produccion_procesos_movimientos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_produccion_id` int(11) NOT NULL,
  `proceso_origen_id` int(11) DEFAULT NULL,
  `proceso_destino_id` int(11) DEFAULT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  `tipo` varchar(20) NOT NULL DEFAULT 'MOVER' COMMENT 'MOVER | FINALIZAR',
  `usuario_id` int(11) DEFAULT NULL,
  `observaciones` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_op` (`orden_produccion_id`),
  KEY `fk_oppm_origen` (`proceso_origen_id`),
  KEY `fk_oppm_destino` (`proceso_destino_id`),
  CONSTRAINT `fk_oppm_destino` FOREIGN KEY (`proceso_destino_id`) REFERENCES `ordenes_produccion_procesos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_oppm_op` FOREIGN KEY (`orden_produccion_id`) REFERENCES `ordenes_produccion` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oppm_origen` FOREIGN KEY (`proceso_origen_id`) REFERENCES `ordenes_produccion_procesos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historial de piezas movidas entre procesos o finalizadas';

-- Tabla orden_produccion_detalle
CREATE TABLE IF NOT EXISTS `orden_produccion_detalle` (
  `id_tbl_ordendetalle` int(11) NOT NULL AUTO_INCREMENT,
  `orden_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `registred_at` datetime NOT NULL,
  `cantidad_producida` decimal(10,3) NOT NULL DEFAULT 0.000,
  `user_id` int(11) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `confirma_produccion` datetime DEFAULT NULL,
  PRIMARY KEY (`id_tbl_ordendetalle`),
  KEY `orden_id` (`orden_id`),
  KEY `producto_id` (`producto_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `orden_detalle_orden_fk` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_produccion` (`id`),
  CONSTRAINT `orden_detalle_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  CONSTRAINT `orden_detalle_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla padron_consultas
CREATE TABLE IF NOT EXISTS `padron_consultas` (
  `cuit` varchar(11) NOT NULL,
  `fuente` varchar(30) NOT NULL DEFAULT 'IDFISCAL',
  `payload_json` longtext DEFAULT NULL,
  `consultado_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`cuit`),
  KEY `idx_padron_expira` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cache local de consultas de padron fiscal';

-- Tabla pagos
CREATE TABLE IF NOT EXISTS `pagos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `cliente_nombre` varchar(150) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `medio_pago` varchar(50) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `caja_banco_id` int(11) DEFAULT NULL,
  `remito_id` int(11) DEFAULT NULL,
  `cobranza_id` int(11) DEFAULT NULL,
  `anulado` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_moneda` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `pagos_usuario_fk` (`usuario_id`),
  KEY `pagos_remito_fk` (`remito_id`),
  KEY `idx_pagos_moneda` (`moneda_codigo`),
  KEY `idx_pagos_cobranza` (`cobranza_id`),
  CONSTRAINT `pagos_cliente_fk` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `pagos_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla presupuestos
CREATE TABLE IF NOT EXISTS `presupuestos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cliente_id` int(11) NOT NULL,
  `estado` enum('BORRADOR','APROBADO','CANCELADO','LIBRE','ASIGNADO','ANULADO') DEFAULT 'BORRADOR',
  `usuario_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `pre_asign` enum('LIBRE','ASIGNADO','ANULADO') NOT NULL DEFAULT 'LIBRE',
  `observaciones` text DEFAULT NULL,
  `fecha_entrega` date DEFAULT NULL,
  `aviso_entrega_at` datetime DEFAULT NULL,
  `vencimiento` date DEFAULT NULL,
  `lista_precio_id` int(11) DEFAULT NULL,
  `aprobado_at` datetime DEFAULT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tipo_comprobante_id` int(11) DEFAULT NULL,
  `letra` char(1) DEFAULT NULL,
  `codigo_afip` int(11) DEFAULT NULL,
  `punto_venta` int(11) DEFAULT NULL,
  `numero_comprobante` varchar(20) DEFAULT NULL,
  `cae` varchar(14) DEFAULT NULL,
  `cae_vencimiento` date DEFAULT NULL,
  `condicion_iva_receptor_id` int(11) DEFAULT NULL,
  `doc_tipo_receptor` int(11) DEFAULT NULL,
  `doc_numero_receptor` varchar(20) DEFAULT NULL,
  `estado_fiscal` enum('NO_FISCAL','PENDIENTE','EMITIDO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'NO_FISCAL',
  `bimonetario_origen` varchar(20) DEFAULT NULL,
  `bimonetario_completo` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `idx_presupuestos_lista_precio` (`lista_precio_id`),
  KEY `idx_presupuestos_moneda` (`moneda_codigo`),
  KEY `idx_presupuestos_estado_fiscal` (`estado_fiscal`),
  CONSTRAINT `presupuestos_cliente_fk` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  CONSTRAINT `presupuestos_lista_precio_fk` FOREIGN KEY (`lista_precio_id`) REFERENCES `listas_precios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `presupuestos_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla presupuestos_detalle
CREATE TABLE IF NOT EXISTS `presupuestos_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `presupuesto_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `receta_id` int(11) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `cantidad` decimal(10,3) NOT NULL,
  `precio` decimal(12,2) NOT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `precio_ars` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `precio_usd` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `importe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tratamiento_iva` enum('GRAVADO','EXENTO','NO_GRAVADO','EXPORTACION') NOT NULL DEFAULT 'GRAVADO',
  `iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `descuento_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `presupuesto_id` (`presupuesto_id`),
  KEY `producto_id` (`producto_id`),
  KEY `receta_id` (`receta_id`),
  KEY `idx_presupuestos_detalle_mp` (`materia_prima_id`),
  KEY `idx_presupuestos_detalle_moneda` (`moneda_codigo`),
  CONSTRAINT `presupuestos_detalle_mp_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `presupuestos_detalle_presupuesto_fk` FOREIGN KEY (`presupuesto_id`) REFERENCES `presupuestos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `presupuestos_detalle_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  CONSTRAINT `presupuestos_detalle_receta_fk` FOREIGN KEY (`receta_id`) REFERENCES `recetas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla productos
CREATE TABLE IF NOT EXISTS `productos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(150) NOT NULL,
  `sku` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `precio_venta` decimal(12,2) NOT NULL,
  `moneda_venta_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `precio_venta_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `precio_venta_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 21.00,
  `tratamiento_iva` enum('GRAVADO','EXENTO','NO_GRAVADO','EXPORTACION') NOT NULL DEFAULT 'GRAVADO',
  `cotizacion_actualizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `precio_actualizado_at` datetime DEFAULT NULL,
  `usa_serie` tinyint(1) NOT NULL DEFAULT 0,
  `usa_lote` tinyint(1) NOT NULL DEFAULT 0,
  `imagen` varchar(255) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `tipo` enum('BASE','PRESENTACION') NOT NULL,
  `producto_base_id` int(11) DEFAULT NULL,
  `unidad_medida` int(11) NOT NULL DEFAULT 0,
  `stock` decimal(12,3) NOT NULL DEFAULT 0.000,
  `user_create` int(11) NOT NULL,
  `last_user_updated` int(11) NOT NULL DEFAULT 0,
  `stock_minimo` decimal(10,2) DEFAULT 0.00,
  `stock_maximo` decimal(10,2) DEFAULT 0.00,
  `stock_critico` decimal(10,2) DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`),
  KEY `producto_base_id` (`producto_base_id`),
  KEY `unidad_medida` (`unidad_medida`),
  KEY `user_create` (`user_create`),
  KEY `last_user_updated` (`last_user_updated`),
  KEY `idx_productos_moneda_venta` (`moneda_venta_codigo`),
  CONSTRAINT `productos_producto_base_fk` FOREIGN KEY (`producto_base_id`) REFERENCES `productos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `productos_unidad_medida_fk` FOREIGN KEY (`unidad_medida`) REFERENCES `unidad_medida` (`id_medida`),
  CONSTRAINT `productos_user_create_fk` FOREIGN KEY (`user_create`) REFERENCES `users` (`id`),
  CONSTRAINT `productos_user_updated_fk` FOREIGN KEY (`last_user_updated`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla productos_costos
CREATE TABLE IF NOT EXISTS `productos_costos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL,
  `precio_compra` decimal(12,2) NOT NULL DEFAULT 0.00,
  `costo_fijo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `costo_variable_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  `margen_ganancia_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `precio_compra_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `precio_compra_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 21.00,
  `proveedor_id` int(11) DEFAULT NULL,
  `costo_fijo_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `costo_fijo_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `producto_id` (`producto_id`),
  CONSTRAINT `productos_costos_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla producto_codigos
CREATE TABLE IF NOT EXISTS `producto_codigos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) NOT NULL,
  `codigo` varchar(100) NOT NULL,
  `tipo` enum('EAN','CODE39','CODE128','UPC','INTERNO') NOT NULL DEFAULT 'EAN',
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `producto_codigos_ibfk_1` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla proveedores
CREATE TABLE IF NOT EXISTS `proveedores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `razon_social` varchar(150) NOT NULL,
  `cuit` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `telefono` varchar(50) DEFAULT NULL,
  `contacto` varchar(100) NOT NULL,
  `rubro` varchar(50) NOT NULL DEFAULT 'Mani',
  `localidad` varchar(100) NOT NULL,
  `direccion` varchar(100) NOT NULL,
  `observaciones_gral` text DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `condicion_iva_id` int(11) DEFAULT NULL,
  `tipo_documento` int(11) DEFAULT NULL,
  `numero_documento` varchar(20) DEFAULT NULL,
  `ingresos_brutos` varchar(30) DEFAULT NULL,
  `jurisdiccion_iibb` int(11) DEFAULT NULL,
  `agente_percepcion` tinyint(1) NOT NULL DEFAULT 0,
  `agente_retencion` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cuit` (`cuit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla puntos_venta
CREATE TABLE IF NOT EXISTS `puntos_venta` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` int(11) NOT NULL,
  `descripcion` varchar(100) DEFAULT NULL,
  `tipo` enum('WEB','CONTROLADOR_FISCAL','ELECTRONICO') NOT NULL DEFAULT 'ELECTRONICO',
  `ultimo_numero` int(11) NOT NULL DEFAULT 0,
  `arca_habilitado` tinyint(1) NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_punto_venta` (`numero`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla recetas
CREATE TABLE IF NOT EXISTS `recetas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) DEFAULT NULL,
  `descripcion_libre` varchar(255) DEFAULT NULL,
  `nombre` varchar(100) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `user_id` int(11) NOT NULL,
  `proceso_fabrica` text DEFAULT NULL,
  `activa` int(2) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `producto_id_nombre` (`producto_id`,`nombre`),
  KEY `producto_id` (`producto_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `recetas_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `recetas_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla recetas_detalle
CREATE TABLE IF NOT EXISTS `recetas_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `receta_id` int(11) NOT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `cantidad` decimal(10,3) NOT NULL,
  `unidad` int(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `receta_id_materia_prima_id` (`receta_id`,`materia_prima_id`),
  UNIQUE KEY `receta_id_producto_id` (`receta_id`,`producto_id`),
  KEY `materia_prima_id` (`materia_prima_id`),
  KEY `unidad` (`unidad`),
  KEY `idx_recetas_detalle_producto` (`producto_id`),
  CONSTRAINT `recetas_detalle_mp_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`),
  CONSTRAINT `recetas_detalle_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`),
  CONSTRAINT `recetas_detalle_receta_fk` FOREIGN KEY (`receta_id`) REFERENCES `recetas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `recetas_detalle_um_fk` FOREIGN KEY (`unidad`) REFERENCES `unidad_medida` (`id_medida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla recetas_procesos
CREATE TABLE IF NOT EXISTS `recetas_procesos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `receta_id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `minutos_por_unidad` decimal(10,4) NOT NULL DEFAULT 0.0000 COMMENT 'Minutos estimados por pieza en este proceso',
  `costo` decimal(12,2) NOT NULL DEFAULT 0.00,
  `costo_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `costo_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `secuencia` int(11) NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  PRIMARY KEY (`id`),
  KEY `idx_receta_secuencia` (`receta_id`,`secuencia`,`activo`),
  CONSTRAINT `fk_receta_proceso_receta` FOREIGN KEY (`receta_id`) REFERENCES `recetas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Procesos de fabricacion de cada receta';

-- Tabla regimenes_retencion
CREATE TABLE IF NOT EXISTS `regimenes_retencion` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo` varchar(30) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `tipo` enum('GANANCIAS','IVA','IIBB','SUSS','PERCEPCION','OTRO') NOT NULL,
  `tributo_afip_id` int(11) DEFAULT NULL,
  `jurisdiccion_id` int(11) DEFAULT NULL,
  `alicuota` decimal(6,3) NOT NULL DEFAULT 0.000,
  `minimo_no_imponible` decimal(18,2) NOT NULL DEFAULT 0.00,
  `base_calculo` enum('NETO','TOTAL','GRAVADO','IVA') NOT NULL DEFAULT 'NETO',
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_regimen_codigo` (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla remitos_salida
CREATE TABLE IF NOT EXISTS `remitos_salida` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nota_pedido_id` int(11) DEFAULT NULL,
  `lista_precio_id` int(11) DEFAULT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `cliente_nombre` varchar(150) DEFAULT NULL,
  `cliente_cuit` varchar(20) DEFAULT NULL,
  `cliente_direccion` varchar(255) DEFAULT NULL,
  `cliente_email` varchar(150) DEFAULT NULL,
  `cliente_telefono` varchar(50) DEFAULT NULL,
  `cliente_localidad` varchar(100) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `estado` enum('CONFIRMADO') DEFAULT 'CONFIRMADO',
  `observaciones` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `numero` int(11) NOT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `pdf_hash` char(64) DEFAULT NULL,
  `firmado` tinyint(1) DEFAULT 0,
  `firmado_por` int(11) DEFAULT NULL,
  `firmado_at` datetime DEFAULT NULL,
  `entregado` tinyint(1) NOT NULL DEFAULT 0,
  `entregado_por` int(11) DEFAULT NULL,
  `entregado_at` datetime DEFAULT NULL,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `total_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_neto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_percepciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total_retenciones_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tipo_comprobante_id` int(11) DEFAULT NULL,
  `letra` char(1) DEFAULT NULL,
  `codigo_afip` int(11) DEFAULT NULL,
  `punto_venta` int(11) DEFAULT NULL,
  `numero_comprobante` varchar(20) DEFAULT NULL,
  `cae` varchar(14) DEFAULT NULL,
  `cae_vencimiento` date DEFAULT NULL,
  `condicion_iva_receptor_id` int(11) DEFAULT NULL,
  `doc_tipo_receptor` int(11) DEFAULT NULL,
  `doc_numero_receptor` varchar(20) DEFAULT NULL,
  `estado_fiscal` enum('NO_FISCAL','PENDIENTE','EMITIDO','RECHAZADO','ANULADO') NOT NULL DEFAULT 'NO_FISCAL',
  `bimonetario_origen` varchar(20) DEFAULT NULL,
  `bimonetario_completo` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  KEY `nota_pedido_id` (`nota_pedido_id`),
  KEY `cliente_id` (`cliente_id`),
  KEY `idx_remitos_entregado` (`entregado`),
  KEY `idx_remitos_salida_lista_precio` (`lista_precio_id`),
  KEY `idx_remitos_salida_moneda` (`moneda_codigo`),
  KEY `idx_remitos_salida_estado_fiscal` (`estado_fiscal`),
  CONSTRAINT `remitos_cliente_fk` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `remitos_salida_lista_precio_fk` FOREIGN KEY (`lista_precio_id`) REFERENCES `listas_precios` (`id`) ON DELETE SET NULL,
  CONSTRAINT `remitos_salida_nota_fk` FOREIGN KEY (`nota_pedido_id`) REFERENCES `notas_pedido` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla remitos_salida_detalle
CREATE TABLE IF NOT EXISTS `remitos_salida_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `remito_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `descripcion` varchar(255) DEFAULT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  `precio_unitario` decimal(12,2) NOT NULL DEFAULT 0.00,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `precio_unitario_ars` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `precio_unitario_usd` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `importe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `alicuota_iva` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tratamiento_iva` enum('GRAVADO','EXENTO','NO_GRAVADO','EXPORTACION') NOT NULL DEFAULT 'GRAVADO',
  `iva_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `iva_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `descuento_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `remito_id` (`remito_id`),
  KEY `producto_id` (`producto_id`),
  KEY `idx_remitos_salida_detalle_mp` (`materia_prima_id`),
  KEY `idx_remitos_salida_detalle_moneda` (`moneda_codigo`),
  CONSTRAINT `remitos_salida_detalle_mp_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `remitos_salida_detalle_remito_fk` FOREIGN KEY (`remito_id`) REFERENCES `remitos_salida` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `rsd_producto_fk` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla reservas_materia_prima
CREATE TABLE IF NOT EXISTS `reservas_materia_prima` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_produccion_id` int(11) NOT NULL,
  `materia_prima_id` int(11) NOT NULL,
  `deposito_id` int(11) DEFAULT NULL,
  `lote_id` int(11) DEFAULT NULL,
  `serie_id` int(11) DEFAULT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  `cantidad_asignada` decimal(12,3) NOT NULL,
  `estado` enum('RESERVADO','CONSUMIDO','LIBERADO') DEFAULT 'RESERVADO',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `procesado_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `orden_produccion_id` (`orden_produccion_id`),
  KEY `materia_prima_id` (`materia_prima_id`),
  KEY `deposito_id` (`deposito_id`),
  KEY `lote_id` (`lote_id`),
  KEY `serie_id` (`serie_id`),
  CONSTRAINT `fk_reserva_deposito` FOREIGN KEY (`deposito_id`) REFERENCES `depositos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_reserva_mp_lote` FOREIGN KEY (`lote_id`) REFERENCES `lotes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_reserva_mp_serie` FOREIGN KEY (`serie_id`) REFERENCES `series` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reservas_mp_materia_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `reservas_mp_orden_fk` FOREIGN KEY (`orden_produccion_id`) REFERENCES `ordenes_produccion` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla reservas_producto_np
CREATE TABLE IF NOT EXISTS `reservas_producto_np` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nota_pedido_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `orden_produccion_id` int(11) DEFAULT NULL,
  `deposito_origen_id` int(11) DEFAULT NULL,
  `deposito_id` int(11) NOT NULL,
  `cantidad` decimal(10,3) NOT NULL,
  `cantidad_consumida` decimal(10,3) NOT NULL DEFAULT 0.000,
  `estado` enum('RESERVADO','CONSUMIDO','LIBERADO') NOT NULL DEFAULT 'RESERVADO',
  `origen` enum('PRODUCCION','MANUAL') NOT NULL DEFAULT 'MANUAL',
  `usuario_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `nota_pedido_id` (`nota_pedido_id`),
  KEY `producto_id` (`producto_id`),
  KEY `orden_produccion_id` (`orden_produccion_id`),
  KEY `deposito_id` (`deposito_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla retenciones
CREATE TABLE IF NOT EXISTS `retenciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pago_id` int(11) DEFAULT NULL,
  `orden_pago_id` int(11) DEFAULT NULL,
  `proveedor_id` int(11) DEFAULT NULL,
  `cliente_id` int(11) DEFAULT NULL,
  `regimen_id` int(11) NOT NULL,
  `tipo` enum('RETENCION','PERCEPCION') NOT NULL DEFAULT 'RETENCION',
  `regimen_codigo` varchar(30) DEFAULT NULL,
  `regimen_nombre` varchar(150) DEFAULT NULL,
  `jurisdiccion_id` int(11) DEFAULT NULL,
  `numero_certificado` varchar(50) DEFAULT NULL,
  `fecha` date NOT NULL,
  `base_imponible` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `alicuota` decimal(6,3) NOT NULL DEFAULT 0.000,
  `importe` decimal(18,6) NOT NULL DEFAULT 0.000000,
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `importe_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `importe_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `estado` enum('EMITIDA','ANULADA') NOT NULL DEFAULT 'EMITIDA',
  `observaciones` text DEFAULT NULL,
  `anulado_at` datetime DEFAULT NULL,
  `anulado_por` int(11) DEFAULT NULL,
  `motivo_anulacion` varchar(255) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ret_pago` (`pago_id`),
  KEY `idx_ret_orden` (`orden_pago_id`),
  KEY `idx_ret_proveedor` (`proveedor_id`),
  KEY `idx_ret_cliente` (`cliente_id`),
  KEY `idx_ret_fecha` (`fecha`),
  KEY `idx_ret_regimen` (`regimen_id`),
  KEY `idx_ret_tipo` (`tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Retenciones impositivas (Ganancias, IVA, IIBB, SUSS)';

-- Tabla roles
CREATE TABLE IF NOT EXISTS `roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `clave` varchar(50) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `es_sistema` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_clave` (`clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla roles_permisos
CREATE TABLE IF NOT EXISTS `roles_permisos` (
  `rol_id` int(11) NOT NULL,
  `permiso` varchar(120) NOT NULL,
  PRIMARY KEY (`rol_id`,`permiso`),
  CONSTRAINT `roles_permisos_rol_fk` FOREIGN KEY (`rol_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla series
CREATE TABLE IF NOT EXISTS `series` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `producto_id` int(11) DEFAULT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `numero_serie` varchar(100) NOT NULL,
  `lote_id` int(11) DEFAULT NULL,
  `deposito_id` int(11) DEFAULT NULL,
  `estado` enum('DISPONIBLE','REMITIDO','EN_DEVOLUCION','BAJA','CONSUMIDO') NOT NULL DEFAULT 'DISPONIBLE',
  `remito_salida_id` int(11) DEFAULT NULL,
  `devolucion_id` int(11) DEFAULT NULL,
  `orden_produccion_id` int(11) DEFAULT NULL,
  `transferencia_id` int(11) DEFAULT NULL,
  `ingreso_id` int(11) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_serie` (`numero_serie`),
  KEY `idx_producto` (`producto_id`),
  KEY `idx_mp` (`materia_prima_id`),
  KEY `idx_deposito` (`deposito_id`),
  KEY `idx_estado` (`estado`),
  KEY `idx_lote` (`lote_id`),
  KEY `idx_series_orden_produccion` (`orden_produccion_id`),
  KEY `transferencia_id` (`transferencia_id`),
  KEY `idx_serie_ingreso` (`ingreso_id`),
  KEY `idx_serie_remito` (`remito_salida_id`),
  KEY `idx_serie_devolucion` (`devolucion_id`),
  KEY `idx_serie_op` (`orden_produccion_id`),
  CONSTRAINT `fk_serie_deposito` FOREIGN KEY (`deposito_id`) REFERENCES `depositos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_serie_lote` FOREIGN KEY (`lote_id`) REFERENCES `lotes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_serie_mp` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_serie_producto` FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_serie_transferencia` FOREIGN KEY (`transferencia_id`) REFERENCES `transferencias_depositos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `series_orden_produccion_fk` FOREIGN KEY (`orden_produccion_id`) REFERENCES `ordenes_produccion` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Unidades individuales con numero de serie (productos/MP que controlan serie)';

-- Tabla stock_mp_transito
CREATE TABLE IF NOT EXISTS `stock_mp_transito` (
  `materia_prima_id` int(11) NOT NULL,
  `cantidad` decimal(12,3) NOT NULL DEFAULT 0.000,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`materia_prima_id`),
  CONSTRAINT `stock_mp_transito_ibfk_1` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla tbl_historico_reserva_mp
CREATE TABLE IF NOT EXISTS `tbl_historico_reserva_mp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `orden_produccion_id` int(11) NOT NULL,
  `materia_prima_id` int(11) NOT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  `estado` enum('RESERVADO','CONSUMIDO','LIBERADO') DEFAULT 'CONSUMIDO',
  `created_at` datetime DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `procesado_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `orden_produccion_id` (`orden_produccion_id`),
  KEY `materia_prima_id` (`materia_prima_id`),
  CONSTRAINT `historico_mp_materia_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `historico_mp_orden_fk` FOREIGN KEY (`orden_produccion_id`) REFERENCES `ordenes_produccion` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla tesoreria_cuentas
CREATE TABLE IF NOT EXISTS `tesoreria_cuentas` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `tipo` enum('CAJA','BANCO','FONDO') NOT NULL,
  `banco` varchar(100) DEFAULT NULL,
  `numero_cuenta` varchar(50) DEFAULT NULL,
  `cbu` varchar(30) DEFAULT NULL,
  `saldo_inicial` decimal(14,2) NOT NULL DEFAULT 0.00,
  `saldo_actual` decimal(14,2) NOT NULL DEFAULT 0.00,
  `cuenta_contable_id` int(11) DEFAULT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion_ultima` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `saldo_inicial_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_inicial_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_actual_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_actual_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `tipo` (`tipo`),
  KEY `cuenta_contable_id` (`cuenta_contable_id`),
  CONSTRAINT `cajas_cuenta_contable_fk` FOREIGN KEY (`cuenta_contable_id`) REFERENCES `cuentas_contables` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla tesoreria_movimientos
CREATE TABLE IF NOT EXISTS `tesoreria_movimientos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `cuenta_id` int(11) NOT NULL,
  `fecha` date NOT NULL,
  `tipo` enum('INGRESO','EGRESO') NOT NULL,
  `monto` decimal(14,2) NOT NULL,
  `saldo_anterior` decimal(14,2) NOT NULL DEFAULT 0.00,
  `saldo_posterior` decimal(14,2) NOT NULL DEFAULT 0.00,
  `descripcion` varchar(255) DEFAULT NULL,
  `asiento_contable_id` int(11) DEFAULT NULL,
  `transferencia_id` int(11) DEFAULT NULL,
  `contraparte_cuenta_id` int(11) DEFAULT NULL,
  `reverso_de_id` int(11) DEFAULT NULL,
  `referencia_modulo` varchar(50) DEFAULT NULL,
  `referencia_tipo` varchar(50) DEFAULT NULL,
  `referencia_id` int(11) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `moneda_codigo` char(3) NOT NULL DEFAULT 'ARS',
  `cotizacion` decimal(18,6) NOT NULL DEFAULT 1.000000,
  `cotizacion_id` int(11) DEFAULT NULL,
  `monto_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `monto_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_anterior_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_anterior_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_posterior_ars` decimal(18,2) NOT NULL DEFAULT 0.00,
  `saldo_posterior_usd` decimal(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `caja_banco_id` (`cuenta_id`),
  KEY `fecha` (`fecha`),
  KEY `asiento_contable_id` (`asiento_contable_id`),
  KEY `referencia` (`referencia_modulo`,`referencia_tipo`,`referencia_id`),
  KEY `movcaja_usuario_fk` (`usuario_id`),
  KEY `idx_movimientos_caja_moneda` (`moneda_codigo`),
  KEY `idx_tesoreria_mov_cuenta_fecha` (`cuenta_id`,`fecha`),
  KEY `idx_tesoreria_mov_transferencia` (`transferencia_id`),
  KEY `idx_tesoreria_mov_contraparte` (`contraparte_cuenta_id`),
  KEY `idx_tesoreria_mov_reverso` (`reverso_de_id`),
  CONSTRAINT `movcaja_asiento_fk` FOREIGN KEY (`asiento_contable_id`) REFERENCES `asientos_contables` (`id`) ON DELETE SET NULL,
  CONSTRAINT `movcaja_caja_fk` FOREIGN KEY (`cuenta_id`) REFERENCES `tesoreria_cuentas` (`id`),
  CONSTRAINT `movcaja_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`),
  CONSTRAINT `tesoreria_mov_contraparte_fk` FOREIGN KEY (`contraparte_cuenta_id`) REFERENCES `tesoreria_cuentas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tesoreria_mov_reverso_fk` FOREIGN KEY (`reverso_de_id`) REFERENCES `tesoreria_movimientos` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tesoreria_mov_transferencia_fk` FOREIGN KEY (`transferencia_id`) REFERENCES `tesoreria_transferencias` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla tesoreria_transferencias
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
  CONSTRAINT `tesoreria_transf_asiento_fk` FOREIGN KEY (`asiento_contable_id`) REFERENCES `asientos_contables` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tesoreria_transf_destino_fk` FOREIGN KEY (`cuenta_destino_id`) REFERENCES `tesoreria_cuentas` (`id`),
  CONSTRAINT `tesoreria_transf_origen_fk` FOREIGN KEY (`cuenta_origen_id`) REFERENCES `tesoreria_cuentas` (`id`),
  CONSTRAINT `tesoreria_transf_reverso_fk` FOREIGN KEY (`reverso_de_id`) REFERENCES `tesoreria_transferencias` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tesoreria_transf_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Transferencias entre cuentas de tesoreria';

-- Tabla tipos_comprobante
CREATE TABLE IF NOT EXISTS `tipos_comprobante` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `codigo_afip` int(11) DEFAULT NULL,
  `letra` char(1) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `clase` enum('FACTURA','NOTA_DEBITO','NOTA_CREDITO','RECIBO','REMITO','PRESUPUESTO','NOTA_PEDIDO','COMPROBANTE_INTERNO') NOT NULL,
  `discrimina_iva` tinyint(1) NOT NULL DEFAULT 0,
  `requiere_cae` tinyint(1) NOT NULL DEFAULT 0,
  `es_fiscal` tinyint(1) NOT NULL DEFAULT 1,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tipo_codigo` (`codigo_afip`,`letra`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Tipos de comprobante ARCA y comprobantes internos';

-- Tabla tipos_documento
CREATE TABLE IF NOT EXISTS `tipos_documento` (
  `id` int(11) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla transferencias_depositos
CREATE TABLE IF NOT EXISTS `transferencias_depositos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `numero` int(11) NOT NULL,
  `deposito_origen_id` int(11) NOT NULL,
  `deposito_destino_id` int(11) NOT NULL,
  `observaciones` text DEFAULT NULL,
  `estado` enum('EN_TRANSITO','COMPLETADA','ANULADA') NOT NULL DEFAULT 'EN_TRANSITO',
  `recibida_at` datetime DEFAULT NULL,
  `recibida_por` int(11) DEFAULT NULL,
  `usuario_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `deposito_origen_id` (`deposito_origen_id`),
  KEY `deposito_destino_id` (`deposito_destino_id`),
  KEY `usuario_id` (`usuario_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Transferencias de stock entre depósitos';

-- Tabla transferencias_detalle
CREATE TABLE IF NOT EXISTS `transferencias_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transferencia_id` int(11) NOT NULL,
  `producto_id` int(11) DEFAULT NULL,
  `materia_prima_id` int(11) DEFAULT NULL,
  `cantidad` decimal(12,3) NOT NULL,
  `lote_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `transferencia_id` (`transferencia_id`),
  KEY `producto_id` (`producto_id`),
  KEY `materia_prima_id` (`materia_prima_id`),
  KEY `lote_id` (`lote_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Detalle de transferencias entre depósitos';

-- Tabla tributos_afip
CREATE TABLE IF NOT EXISTS `tributos_afip` (
  `id` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `tipo` enum('NACIONAL','PROVINCIAL','MUNICIPAL','PERCEPCION','RETENCION','OTRO') NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla unidad_medida
CREATE TABLE IF NOT EXISTS `unidad_medida` (
  `id_medida` int(3) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(20) NOT NULL DEFAULT '0',
  `detalle` varchar(50) DEFAULT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_medida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabla users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `email_verificado` tinyint(1) DEFAULT 0,
  `token_verificacion` varchar(255) DEFAULT NULL,
  `rol` enum('SUPERADMIN','ADMIN','USUARIO','VISITOR','GERENTE_FINANCIERO') NOT NULL DEFAULT 'USUARIO',
  `activo` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Vista vststock_movstock_materiaprima
CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `vststock_movstock_materiaprima` AS select `msmp`.`materia_prima_id` AS `materia_prima_id`,`mp`.`nombre` AS `nombre`,coalesce(sum(case when `msmp`.`tipo` in ('ENTRADA','AJUSTE') then `msmp`.`cantidad` when `msmp`.`tipo` = 'SALIDA' then -`msmp`.`cantidad` when `msmp`.`tipo` = 'RESERVA' then 0 end),0) AS `stock` from (`movimientos_stock` `msmp` left join `materias_primas` `mp` on(`mp`.`id` = `msmp`.`materia_prima_id`)) where `msmp`.`materia_prima_id` is not null group by `msmp`.`materia_prima_id`;

-- Vista vststock_movstock_producto
CREATE OR REPLACE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `vststock_movstock_producto` AS select `msp`.`producto_id` AS `producto_id`,`pd`.`nombre` AS `nombre`,coalesce(sum(case when `msp`.`tipo` in ('ENTRADA','AJUSTE') then `msp`.`cantidad` when `msp`.`tipo` = 'SALIDA' then -`msp`.`cantidad` when `msp`.`tipo` = 'RESERVA' then 0 end),0) AS `stock` from (`movimientos_stock` `msp` left join `productos` `pd` on(`pd`.`id` = `msp`.`producto_id`)) where `msp`.`producto_id` is not null group by `msp`.`producto_id`;

DROP TRIGGER IF EXISTS `historico_reserva_mp_trig`;
CREATE TRIGGER `historico_reserva_mp_trig` AFTER DELETE ON `reservas_materia_prima` FOR EACH ROW
BEGIN
    INSERT INTO tbl_historico_reserva_mp (
        orden_produccion_id,
        materia_prima_id,
        cantidad,
        estado,
        created_at,
        procesado_at
    )
    VALUES (
        OLD.orden_produccion_id,
        OLD.materia_prima_id,
        OLD.cantidad,
        OLD.estado,
        OLD.created_at,
        OLD.procesado_at
    );
END;

-- ======================================================
-- SEMILLAS BASE
-- ======================================================

INSERT IGNORE INTO `monedas` (`id_moned`,`nombre`,`simbolo`,`codigo_iso`,`afip_codigo`,`decimales`,`activo`) VALUES
(4,'Peso Argentino','$','ARS','PES',2,1),
(5,'Dolar','U','USD','DOL',2,1),
(6,'Euro','€','EUR','060',2,1);

INSERT IGNORE INTO `categorias_mp_id` (`id_categoria`,`categoria_nombre`,`activo`) VALUES
(1,'Alimenticia',1),(2,'Metalmecanica',1),(3,'Agroindustria',1),(4,'Ferreteria',1);

INSERT IGNORE INTO `unidad_medida` (`id_medida`,`nombre`,`detalle`,`activo`) VALUES
(1,'Unidad','Producto que se maneja en unidad sin decimales',1),
(2,'Kg','Producto que se maneja en kilos, con decimales',1),
(3,'L','Producto que se maneja en litros, con decimales',1),
(4,'M','Producto que se maneja en metros, con decimales',1),
(5,'mm','Producto que se mide en mm (1000 mm = 1 M)',1);

INSERT IGNORE INTO `clientes` (`id`,`razon_social`,`cuit`,`email`,`telefono`,`direccion`,`contacto`,`es_distribuidor`,`activo`,`localidad`)
VALUES (9999,'CLIENTE OCASIONAL',NULL,'soporte@dmtech.com.ar',NULL,NULL,NULL,'No',1,'-');

INSERT IGNORE INTO `configuracion_monetaria` (`id`,`fuente_interna`,`fuente_fiscal`,`lado`,`refresco_minutos`,`permitir_override`)
VALUES (1,'BLUE','OFICIAL','VENTA',15,1);

INSERT IGNORE INTO `numeradores` (`tipo`,`ultimo_numero`,`incremento`,`prefijo`) VALUES
('REMITO',0,1,'R-'),
('PRESUPUESTO',0,1,'PR-'),
('NOTA_PEDIDO',0,1,'NP-'),
('DEVOLUCION',0,1,'DEV-'),
('TRANSFERENCIA',0,1,'TR-'),
('ORDEN_PAGO',0,1,'OP-'),
('ORDEN_PRODUCCION',0,1,'PROD-'),
('COBRANZA',0,1,'COB-');

INSERT IGNORE INTO `puntos_venta` (`numero`,`descripcion`,`tipo`,`activo`) VALUES
(1,'Punto de venta 1 (configurar en Facturacion)','ELECTRONICO',1);

INSERT IGNORE INTO `cuentas_contables` (`codigo`, `nombre`, `tipo`, `padre_id`, `nivel`, `acepta_movimiento`) VALUES
('1000', 'ACTIVO', 'ACTIVO', NULL, 1, 0),
('2000', 'PASIVO', 'PASIVO', NULL, 1, 0),
('3000', 'PATRIMONIO', 'PATRIMONIO', NULL, 1, 0),
('4000', 'INGRESOS', 'INGRESO', NULL, 1, 0),
('5000', 'EGRESOS / COSTOS', 'EGRESO', NULL, 1, 0),

('1100', 'Caja', 'ACTIVO', 1, 2, 0),
('1101', 'Caja General', 'ACTIVO', 6, 3, 1),
('1102', 'Caja Chica', 'ACTIVO', 6, 3, 1),
('1200', 'Bancos', 'ACTIVO', 1, 2, 0),
('1201', 'Banco Nación', 'ACTIVO', 9, 3, 1),
('1202', 'Banco Galicia', 'ACTIVO', 9, 3, 1),
('1300', 'Fondos', 'ACTIVO', 1, 2, 0),
('1301', 'Fondo de Maniobra', 'ACTIVO', 11, 3, 1),
('1400', 'Cuentas Corrientes Clientes', 'ACTIVO', 1, 2, 1),
('1500', 'Stock - Materias Primas', 'ACTIVO', 1, 2, 1),
('1600', 'Stock - Productos', 'ACTIVO', 1, 2, 1),
('1700', 'Bienes de Uso', 'ACTIVO', 1, 2, 1),

('2100', 'Cuentas Corrientes Proveedores', 'PASIVO', 2, 2, 1),
('2200', 'Impuestos a Pagar', 'PASIVO', 2, 2, 1),
('2300', 'Sueldos a Pagar', 'PASIVO', 2, 2, 1),
('2400', 'Deudas Financieras', 'PASIVO', 2, 2, 1),

('3100', 'Capital Social', 'PATRIMONIO', 3, 2, 1),
('3200', 'Resultados Acumulados', 'PATRIMONIO', 3, 2, 1),
('3300', 'Resultado del Ejercicio', 'PATRIMONIO', 3, 2, 1),

('4100', 'Ventas de Productos', 'INGRESO', 4, 2, 1),
('4200', 'Prestación de Servicios', 'INGRESO', 4, 2, 1),
('4300', 'Otros Ingresos', 'INGRESO', 4, 2, 1),

('5100', 'Costo de Mercadería Vendida', 'EGRESO', 5, 2, 1),
('5200', 'Compras de Materia Prima', 'EGRESO', 5, 2, 1),
('5300', 'Sueldos y Cargas Sociales', 'EGRESO', 5, 2, 1),
('5400', 'Servicios (luz, gas, internet)', 'EGRESO', 5, 2, 1),
('5500', 'Alquileres', 'EGRESO', 5, 2, 1),
('5600', 'Impuestos y Tasas', 'EGRESO', 5, 2, 1),
('5700', 'Gastos Varios', 'EGRESO', 5, 2, 1),
('5800', 'Gastos Bancarios', 'EGRESO', 5, 2, 1);

INSERT IGNORE INTO act_bd (id,descripcion) VALUES (3,'Contable-Plan de Cuentas-Asientos Contables(cabecera)-Detalle de Asientos (debe/haber)-Cajas, Bancos y Fondos-Movimientos de Caja/Banco-Conciliación Bancaria-Detalle de Conciliación-Insert + Agregar número de transacción a conciliaciones');

INSERT IGNORE INTO `impuestos` (`nombre`, `codigo`, `porcentaje`) VALUES
('IVA 21%', 'IVA21', 21.00),
('IVA 10.5%', 'IVA105', 10.50),
('IVA 27%', 'IVA27', 27.00),
('IVA 2.5%', 'IVA25', 2.50),
('IVA 5%', 'IVA5', 5.00),
('Exento', 'EXENTO', 0.00),
('No Gravado', 'NOGRAV', 0.00);

INSERT IGNORE INTO act_bd (id,descripcion) VALUES (4,'Sistema de Impuestos (IVA configurable) + tabla gastos');

INSERT IGNORE INTO act_bd (id,descripcion) VALUES (5,'Add null np_id, Add columnas datos clientes, para poder realizar Remitos manuales (sin NP)');

INSERT IGNORE INTO act_bd (id,descripcion) VALUES (6,'Agregar remito_id a tbl pagos y su key, para trazabilidad');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (7, 'Movimientos No Declarados - tabla cabecera, detalle y pagos');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (8, 'Creditos bancarios - prestamos, desembolsos y cuotas');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (9, 'Agregar columnas pdf_path y pdf_hash a movimientos_no_declarados para almacenar PDFs');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (10, 'Crear tablas email_config y email_templates para configuración SMTP y plantillas por tenant');

INSERT IGNORE INTO `email_templates` (`tipo`, `asunto`, `cuerpo_html`, `activo`, `es_default`) VALUES
('REMITO', 'Remito de Salida N° {{numero}}', '<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;color:#333;margin:0;padding:0;}
.box{border:1px solid #ddd;padding:20px;max-width:600px;margin:0 auto;}
.header{border-bottom:2px solid #1a3a5c;margin-bottom:15px;padding-bottom:10px;}
.footer{font-size:12px;color:#777;margin-top:20px;border-top:1px solid #ddd;padding-top:10px;}
.total{font-size:16px;font-weight:bold;color:#1a3a5c;}
table{width:100%;border-collapse:collapse;margin:10px 0;}
th,td{border:1px solid #ddd;padding:6px 8px;text-align:left;font-size:13px;}
th{background:#f5f5f5;}
</style></head>
<body>
<div class="box">
<img src="{{logo}}" width="120">
<div class="header"><h2>Remito de Salida</h2></div>
<p>Estimado/a <strong>{{cliente_nombre}}</strong>,</p>
<p>Le enviamos adjunto el <strong>Remito N° {{numero}}</strong>,
   correspondiente a la entrega realizada el día {{fecha}}.</p>
<table>
<tr><th>Concepto</th><th>Cantidad</th><th>P. Unitario</th><th>Subtotal</th></tr>
{{>detalle_tabla}}
</table>
<p class="total">Total: ${{total}}</p>
<p>Ante cualquier consulta, no dude en contactarnos.</p>
<p>Saludos cordiales.</p>
<div class="footer">{{empresa_nombre}} &middot; {{empresa_email}}</div>
</div></body></html>', 1, 1);

INSERT IGNORE INTO `email_templates` (`tipo`, `asunto`, `cuerpo_html`, `activo`, `es_default`) VALUES
('PAGO', 'Comprobante de Pago N° {{pago_id}}', '<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;color:#333;margin:0;padding:0;}
.box{border:1px solid #ddd;padding:20px;max-width:600px;margin:0 auto;}
.header{border-bottom:2px solid #1a3a5c;margin-bottom:15px;padding-bottom:10px;}
.footer{font-size:12px;color:#777;margin-top:20px;border-top:1px solid #ddd;padding-top:10px;}
.total{font-size:18px;font-weight:bold;color:#1a3a5c;}
</style></head>
<body>
<div class="box">
<img src="{{logo}}" width="120">
<div class="header"><h2>Comprobante de Pago</h2></div>
<p>Estimado/a <strong>{{cliente_nombre}}</strong>,</p>
<p>Registramos un pago realizado el día {{fecha}}.</p>
<p class="total">Monto: ${{monto}}</p>
<p>Medio de pago: {{medio_pago}}</p>
{{#observaciones}}<p><strong>Observaciones:</strong><br>{{observaciones}}</p>{{/observaciones}}
<p>Muchas gracias por su pago.</p>
<p>Atentamente.</p>
<div class="footer">{{empresa_nombre}} &middot; {{empresa_email}}</div>
</div></body></html>', 1, 1);

INSERT IGNORE INTO `email_templates` (`tipo`, `asunto`, `cuerpo_html`, `activo`, `es_default`) VALUES
('PRESUPUESTO', 'Presupuesto N° {{numero}}', '<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;color:#333;margin:0;padding:0;}
.box{border:1px solid #ddd;padding:20px;max-width:600px;margin:0 auto;}
.header{border-bottom:2px solid #1a3a5c;margin-bottom:15px;padding-bottom:10px;}
.footer{font-size:12px;color:#777;margin-top:20px;border-top:1px solid #ddd;padding-top:10px;}
.total{font-size:16px;font-weight:bold;color:#1a3a5c;}
table{width:100%;border-collapse:collapse;margin:10px 0;}
th,td{border:1px solid #ddd;padding:6px 8px;text-align:left;font-size:13px;}
th{background:#f5f5f5;}
</style></head>
<body>
<div class="box">
<img src="{{logo}}" width="120">
<div class="header"><h2>Presupuesto</h2></div>
<p>Estimado/a <strong>{{cliente_nombre}}</strong>,</p>
<p>Le enviamos el presupuesto N° <strong>{{numero}}</strong> con fecha {{fecha}}.</p>
<table>
<tr><th>Concepto</th><th>Cantidad</th><th>P. Unitario</th><th>Subtotal</th></tr>
{{>detalle_tabla}}
</table>
<p class="total">Total: ${{total}}</p>
<p>Válido por {{dias_validez}} días.</p>
<p>Saludos cordiales.</p>
<div class="footer">{{empresa_nombre}} &middot; {{empresa_email}}</div>
</div></body></html>', 1, 1);

INSERT IGNORE INTO `email_templates` (`tipo`, `asunto`, `cuerpo_html`, `activo`, `es_default`) VALUES
('NOTA_PEDIDO', 'Nota de Pedido N° {{numero}}', '<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;color:#333;margin:0;padding:0;}
.box{border:1px solid #ddd;padding:20px;max-width:600px;margin:0 auto;}
.header{border-bottom:2px solid #1a3a5c;margin-bottom:15px;padding-bottom:10px;}
.footer{font-size:12px;color:#777;margin-top:20px;border-top:1px solid #ddd;padding-top:10px;}
.total{font-size:16px;font-weight:bold;color:#1a3a5c;}
table{width:100%;border-collapse:collapse;margin:10px 0;}
th,td{border:1px solid #ddd;padding:6px 8px;text-align:left;font-size:13px;}
th{background:#f5f5f5;}
</style></head>
<body>
<div class="box">
<img src="{{logo}}" width="120">
<div class="header"><h2>Nota de Pedido</h2></div>
<p>Estimado/a <strong>{{cliente_nombre}}</strong>,</p>
<p>Se ha registrado la Nota de Pedido N° <strong>{{numero}}</strong> con fecha {{fecha}}.</p>
<table>
<tr><th>Concepto</th><th>Cantidad</th><th>P. Unitario</th><th>Subtotal</th></tr>
{{>detalle_tabla}}
</table>
<p class="total">Total: ${{total}}</p>
<p>Saludos cordiales.</p>
<div class="footer">{{empresa_nombre}} &middot; {{empresa_email}}</div>
</div></body></html>', 1, 1);

INSERT IGNORE INTO `email_templates` (`tipo`, `asunto`, `cuerpo_html`, `activo`, `es_default`) VALUES
('ORDEN_COMPRA', 'Orden de Compra N° {{numero}}', '<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;color:#333;margin:0;padding:0;}
.box{border:1px solid #ddd;padding:20px;max-width:600px;margin:0 auto;}
.header{border-bottom:2px solid #1a3a5c;margin-bottom:15px;padding-bottom:10px;}
.footer{font-size:12px;color:#777;margin-top:20px;border-top:1px solid #ddd;padding-top:10px;}
.total{font-size:16px;font-weight:bold;color:#1a3a5c;}
table{width:100%;border-collapse:collapse;margin:10px 0;}
th,td{border:1px solid #ddd;padding:6px 8px;text-align:left;font-size:13px;}
th{background:#f5f5f5;}
</style></head>
<body>
<div class="box">
<img src="{{logo}}" width="120">
<div class="header"><h2>Orden de Compra</h2></div>
<p>Estimado/a <strong>{{proveedor_nombre}}</strong>,</p>
<p>Le enviamos la Orden de Compra N° <strong>{{numero}}</strong> con fecha {{fecha}}.</p>
<table>
<tr><th>Concepto</th><th>Cantidad</th><th>P. Unitario</th><th>Subtotal</th></tr>
{{>detalle_tabla}}
</table>
<p class="total">Total: ${{total}}</p>
<p>Saludos cordiales.</p>
<div class="footer">{{empresa_nombre}} &middot; {{empresa_email}}</div>
</div></body></html>', 1, 1);

INSERT IGNORE INTO `email_templates` (`tipo`, `asunto`, `cuerpo_html`, `activo`, `es_default`) VALUES
('GENERIC', '{{asunto}}', '<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><style>
body{font-family:Arial,sans-serif;color:#333;margin:0;padding:0;}
.box{border:1px solid #ddd;padding:20px;max-width:600px;margin:0 auto;}
.header{border-bottom:2px solid #1a3a5c;margin-bottom:15px;padding-bottom:10px;}
.footer{font-size:12px;color:#777;margin-top:20px;border-top:1px solid #ddd;padding-top:10px;}
</style></head>
<body>
<div class="box">
<img src="{{logo}}" width="120">
<div class="header"><h2>{{titulo}}</h2></div>
{{contenido}}
<div class="footer">{{empresa_nombre}} &middot; {{empresa_email}}</div>
</div></body></html>', 1, 1);

INSERT IGNORE INTO act_bd (id,descripcion) VALUES (11,'Insertar templates de email por defecto (REMITO, PAGO, PRESUPUESTO, NP, OC, GENERIC), se agrupa la mig 24 aqui para menor mantenimiento');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (12, 'Add activo column to unidad_medida and categorias_mp_id');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (13, 'Add pdf_path column to presupuestos');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (14, 'Add pdf_path to notas_pedido');

INSERT IGNORE INTO `cuentas_contables` (`codigo`, `nombre`, `tipo`, `padre_id`, `nivel`, `acepta_movimiento`) VALUES
('4400', 'Devoluciones de Ventas', 'INGRESO', 4, 2, 1),
('5110', 'Costo de Mercadería Devuelta', 'EGRESO', 5, 2, 1);

INSERT IGNORE INTO `numeradores` (`tipo`, `ultimo_numero`, `incremento`, `prefijo`) VALUES
('DEVOLUCION', 0, 1, 'DEV-');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (15, 'Módulo de Devoluciones - Tablas devoluciones, devoluciones_detalle, devoluciones_reembolsos - Cuentas contables 4400 y 5110 - Numerador DEVOLUCION');

INSERT IGNORE INTO `depositos` (`nombre`, `descripcion`) VALUES ('Depósito Principal', 'Depósito general por defecto');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (16, 'Agregado de tablas depositos y lotes, agregado de columnas deposito_id y lote_id a movimientos_stock');

INSERT IGNORE INTO `numeradores` (`tipo`, `ultimo_numero`, `incremento`, `prefijo`) VALUES
('TRANSFERENCIA', 0, 1, 'TR-');

INSERT IGNORE INTO `depositos` (`nombre`, `descripcion`, `es_transito`, `activo`)
SELECT 'En Tránsito', 'Depósito virtual para mercadería en tránsito entre depósitos', 1, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM depositos WHERE es_transito = 1 LIMIT 1);

INSERT IGNORE INTO `categorias_gastos_ingresos` (`nombre`, `tipo`) VALUES
('PROVEEDORES','GASTO'),
('SUELDOS','GASTO'),
('SERVICIOS','GASTO'),
('ALQUILER','GASTO'),
('IMPUESTOS','GASTO'),
('OTROS','GASTO'),
('VENTAS','INGRESO'),
('COBRO CLIENTES','INGRESO'),
('OTROS INGRESOS','INGRESO');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (22, 'Productos libres (sin producto_id) en presupuestos y notas de pedido');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (23, 'Cheques de terceros: datos del cheque, cartera y vencimientos');

INSERT IGNORE INTO `cuentas_contables` (`codigo`, `nombre`, `tipo`, `padre_id`, `nivel`, `acepta_movimiento`)
SELECT '1350', 'Cheques en cartera', 'ACTIVO', id, 2, 1
FROM `cuentas_contables`
WHERE `codigo` = '1000';

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (24, 'Cheques: cartera como activo, acreditacion bancaria, endosos a proveedores y cuenta contable 1350');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (25, 'OC: registro de aprobacion (aprobada_at, aprobado_por)');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (26, 'Facturas de compra: registro de facturas de proveedor con asiento de compra');

INSERT IGNORE INTO `numeradores` (`tipo`, `ultimo_numero`, `incremento`, `prefijo`) VALUES
('ORDEN_PAGO', 0, 1, 'OP-');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (27, 'Ordenes de pago: documento formal de pago de facturas de compra con numerador ORDEN_PAGO');

INSERT IGNORE INTO configuraciones (clave, valor) VALUES ('usar_nomenclador', '1');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (28, 'Nomenclador por cliente + tabla de configuraciones del tenant');

INSERT IGNORE INTO configuraciones (clave, valor) VALUES ('usar_adjuntos', '0');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (29, 'Adjuntos en documentos (PR, NP, Remito, Produccion) + config usar_adjuntos');

INSERT IGNORE INTO configuraciones (clave, valor) VALUES ('usar_adjuntos_compra', '0');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (30, 'Adjuntos en Ordenes de Compra + config usar_adjuntos_compra');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (31, 'Facturas de compra con multiples OCs (facturas_compra_ocs) + control de facturado por OC');

INSERT IGNORE INTO impuestos (nombre, codigo, porcentaje, activo)
SELECT 'IVA 0% (Comp. X / C)', 'IVA0X', 0.00, 1
WHERE NOT EXISTS (SELECT 1 FROM impuestos WHERE codigo = 'IVA0X');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (32, 'Alicuota IVA 0% para comprobantes X/C + IVA automatico en facturas de compra');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (33, 'Campos personalizados por modulo con valores por documento');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (34, 'Fecha de entrega comprometida en presupuestos, notas de pedido y ordenes de compra');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (35, 'Tipo de gestion y especificaciones tecnicas de materias primas');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (36, 'Unidad de compra y factor de conversion de materias primas');

INSERT IGNORE INTO `depositos` (`nombre`, `descripcion`, `es_sobrante`, `activo`)
SELECT 'MP sobrante', 'Restos de materia prima que no completan una presentacion', 1, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM depositos WHERE es_sobrante = 1 LIMIT 1);

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (37, 'Deposito de MP sobrante y deposito de origen en reservas de produccion');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (38, 'Procesos de fabricacion por receta y seguimiento por OP');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (39, 'Confirmacion de entrega de remitos de salida');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (40, 'Productos como componentes de recetas');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (41, 'Consumo de productos componentes de recetas en produccion');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (42, 'Costo fijo por proceso de receta');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (43, 'Inicio y fin reales de produccion');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (44, 'Vinculo Nota de Pedido - Orden de Produccion');

INSERT IGNORE INTO `depositos` (`nombre`, `descripcion`, `es_reservado_np`, `activo`)
SELECT 'Deposito Productos Reservados (NP)', 'Productos reservados para Notas de Pedido', 1, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM depositos WHERE es_reservado_np = 1 LIMIT 1);

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (45, 'Deposito de productos reservados por Nota de Pedido');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (46, 'Notas de Pedido pendientes de producir');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (47, 'Fecha de aprobacion de presupuestos y control de vencimiento');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (48, 'Adjuntos en productos, materias primas y recetas');

INSERT IGNORE INTO configuraciones (clave, valor) VALUES ('usar_recetas_libres', '0');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (49, 'Recetas libres para items de presupuesto y nota de pedido');

INSERT IGNORE INTO `listas_precios` (`nombre`, `es_base`, `activo`)
SELECT 'Lista Base', 1, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM listas_precios WHERE es_base = 1);

INSERT IGNORE INTO `configuraciones` (`clave`, `valor`) VALUES ('usar_listas_precios', '0');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (50, 'Listas de precios para presupuestos');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (51, 'Porcentaje de ajuste inicial en listas de precios');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (52, 'Lista de precios en Notas de Pedido y remitos manuales');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (55, 'Unidad de medida milimetros');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (56, 'Control de lote y trazabilidad de produccion');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (57, 'Series vinculadas a transferencias entre depositos');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (58, 'Indices de series para trazabilidad en movimientos');

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (59, 'Serie puntual en movimientos de stock');

INSERT IGNORE INTO `configuraciones` (`clave`, `valor`) VALUES ('usar_venta_mp', '0');

INSERT IGNORE INTO `configuraciones` (`clave`, `valor`) VALUES ('venta_mp_ganancia_pct', '0');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (60, 'Venta de materias primas');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (61, 'Tiempos de procesos de receta en minutos');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (62, 'Bimonetario: monedas ISO/AFIP, cotizaciones y configuracion monetaria');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (63, 'Bimonetario: ventas con importes ARS/USD, cotizacion y campos fiscales');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (64, 'Bimonetario: compras con importes ARS/USD, IVA y campos fiscales');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (65, 'Bimonetario: finanzas y contabilidad con importes ARS/USD');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (66, 'Bimonetario: catalogo, produccion y SDCOMP con importes ARS/USD');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 1,'A','Factura A','FACTURA',1,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=1 AND `letra`='A');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 2,'A','Nota de Debito A','NOTA_DEBITO',1,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=2 AND `letra`='A');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 3,'A','Nota de Credito A','NOTA_CREDITO',1,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=3 AND `letra`='A');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 4,'A','Recibo A','RECIBO',1,0,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=4 AND `letra`='A');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 6,'B','Factura B','FACTURA',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=6 AND `letra`='B');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 7,'B','Nota de Debito B','NOTA_DEBITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=7 AND `letra`='B');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 8,'B','Nota de Credito B','NOTA_CREDITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=8 AND `letra`='B');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 9,'B','Recibo B','RECIBO',0,0,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=9 AND `letra`='B');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 11,'C','Factura C','FACTURA',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=11 AND `letra`='C');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 12,'C','Nota de Debito C','NOTA_DEBITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=12 AND `letra`='C');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 13,'C','Nota de Credito C','NOTA_CREDITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=13 AND `letra`='C');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 15,'C','Recibo C','RECIBO',0,0,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=15 AND `letra`='C');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 19,'E','Factura de Exportacion','FACTURA',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=19 AND `letra`='E');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 20,'E','Nota de Debito E','NOTA_DEBITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=20 AND `letra`='E');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 21,'E','Nota de Credito E','NOTA_CREDITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=21 AND `letra`='E');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 51,'M','Factura M','FACTURA',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=51 AND `letra`='M');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 52,'M','Nota de Debito M','NOTA_DEBITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=52 AND `letra`='M');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 53,'M','Nota de Credito M','NOTA_CREDITO',0,1,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=53 AND `letra`='M');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 54,'M','Recibo M','RECIBO',0,0,1
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=54 AND `letra`='M');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT 91,'R','Remito','REMITO',0,0,0
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip`=91 AND `letra`='R');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT NULL,'X','Comprobante interno','COMPROBANTE_INTERNO',0,0,0
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip` IS NULL AND `letra`='X');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT NULL,'R','Remito interno','REMITO',0,0,0
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip` IS NULL AND `letra`='R');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT NULL,'P','Presupuesto','PRESUPUESTO',0,0,0
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip` IS NULL AND `letra`='P');

INSERT IGNORE INTO `tipos_comprobante` (`codigo_afip`,`letra`,`nombre`,`clase`,`discrimina_iva`,`requiere_cae`,`es_fiscal`)
SELECT NULL,'N','Nota de pedido','NOTA_PEDIDO',0,0,0
WHERE NOT EXISTS (SELECT 1 FROM `tipos_comprobante` WHERE `codigo_afip` IS NULL AND `letra`='N');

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

INSERT IGNORE INTO `tipos_documento` (`id`,`nombre`) VALUES
(80,'CUIT'),(86,'CUIL'),(87,'CDI'),(89,'LC'),(90,'LE'),
(91,'CI Extranjera'),(92,'En Tramite'),(93,'Acta de Nacimiento'),
(94,'Pasaporte'),(95,'CI Bs As RNP'),(96,'DNI'),
(99,'Sin identificar / Ventas globales diarias');

INSERT IGNORE INTO `alicuotas_iva` (`id`,`porcentaje`,`nombre`) VALUES
(3,0.00,'0%'),(4,10.50,'10,5%'),(5,21.00,'21%'),
(6,27.00,'27%'),(8,5.00,'5%'),(9,2.50,'2,5%');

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

INSERT IGNORE INTO `regimenes_retencion`
  (`codigo`,`nombre`,`tipo`,`tributo_afip_id`,`alicuota`,`minimo_no_imponible`,`base_calculo`)
VALUES
  ('GANANCIAS_RG830','Retencion Ganancias RG 830','GANANCIAS',14,2.000,0,'NETO'),
  ('IVA_RG2854','Retencion IVA RG 2854','IVA',15,10.500,0,'IVA'),
  ('IVA_RG3873','Retencion IVA RG 3873','IVA',16,0.000,0,'IVA'),
  ('IIBB_CM','Retencion/Percepcion IIBB Convenio Multilateral','IIBB',7,0.000,0,'NETO'),
  ('SUSS','Retencion Seguridad Social','SUSS',NULL,0.000,0,'NETO');

INSERT IGNORE INTO `act_bd` (`id`,`descripcion`)
VALUES (67, 'Fiscal ARCA: catalogos de comprobantes, IVA, tributos, jurisdicciones, retenciones y datos fiscales de ABM');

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

INSERT IGNORE INTO `numeradores` (`tipo`, `ultimo_numero`, `incremento`, `prefijo`)
VALUES ('COBRANZA', 0, 1, 'COB-');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (69, 'Cobranzas: cabecera, aplicaciones a remitos, saldo a favor y pagos/cheques multiples');

INSERT IGNORE INTO `numeradores` (`tipo`, `ultimo_numero`, `incremento`, `prefijo`) VALUES
('REMITO', 0, 1, 'R-'),
('PRESUPUESTO', 0, 1, 'PR-');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (70, 'Numeradores base REMITO y PRESUPUESTO para instalaciones nuevas');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (71, 'Detalle de comprobantes fiscales y jurisdiccion IIBB');

INSERT IGNORE INTO `numeradores` (`tipo`, `ultimo_numero`, `incremento`, `prefijo`)
VALUES
  ('REMITO', 0, 1, 'R-'),
  ('PRESUPUESTO', 0, 1, 'PR-'),
  ('NOTA_PEDIDO', 0, 1, 'NP-'),
  ('DEVOLUCION', 0, 1, 'DEV-'),
  ('TRANSFERENCIA', 0, 1, 'TR-'),
  ('ORDEN_PAGO', 0, 1, 'OP-'),
  ('COBRANZA', 0, 1, 'COB-');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (72, 'IVA por producto/materia prima, punto de venta y numeracion formateada de cobranzas');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (73, 'Precios de compra de productos y materias primas con IVA y proveedor prioritario');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (74, 'Envio de ordenes de compra en mails_log');

INSERT IGNORE INTO `cuentas_contables` (`codigo`,`nombre`,`tipo`,`padre_id`,`nivel`,`acepta_movimiento`)
SELECT '1260','Percepciones y Retenciones Sufridas','ACTIVO',id,2,1 FROM `cuentas_contables` WHERE `codigo`='1000';

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (75, 'Fiscal ARCA: comprobantes completos, detalle de compras, tratamientos IVA y libros IVA con cierres');

INSERT IGNORE INTO `regimenes_retencion`
  (`codigo`,`nombre`,`tipo`,`tributo_afip_id`,`alicuota`,`minimo_no_imponible`,`base_calculo`)
VALUES
  ('PERCEPCION_IVA','Percepcion de IVA (configurar alicuota)','PERCEPCION',6,0.000,0,'TOTAL'),
  ('PERCEPCION_IIBB','Percepcion de IIBB (configurar alicuota)','PERCEPCION',7,0.000,0,'NETO');

INSERT IGNORE INTO `numeradores` (`tipo`,`ultimo_numero`,`incremento`,`prefijo`)
VALUES ('CERTIFICADO_RETENCION',0,1,'CR-');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (76, 'Compras NC/ND, retenciones/percepciones con certificados, padron IDFiscal y cache');

INSERT IGNORE INTO `numeradores` (`tipo`, `ultimo_numero`, `incremento`, `prefijo`) VALUES
('ORDEN_PRODUCCION', 0, 1, 'PROD-');

UPDATE `impuestos` SET `tipo`='IVA', `codigo_afip_iva` = CASE
  WHEN `porcentaje` = 21.00 THEN 5
  WHEN `porcentaje` = 10.50 THEN 4
  WHEN `porcentaje` = 27.00 THEN 6
  WHEN `porcentaje` = 5.00 THEN 8
  WHEN `porcentaje` = 2.50 THEN 9
  WHEN `porcentaje` = 0.00 THEN 3
  ELSE `codigo_afip_iva` END
WHERE `tipo` = 'IVA' OR `tipo` IS NULL;

SET FOREIGN_KEY_CHECKS = 1;
