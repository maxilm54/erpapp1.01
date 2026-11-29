-- 050: Listas de precios de venta
-- La configuracion usar_listas_precios (default apagada) habilita elegir una
-- lista al crear un presupuesto. La lista base siempre existe y refleja el
-- precio de venta del producto (productos.precio_venta).

CREATE TABLE IF NOT EXISTS `listas_precios` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `es_base` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `user_create` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_listas_precios_activo` (`activo`),
  KEY `idx_listas_precios_base` (`es_base`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Listas de precios de venta por tenant';

CREATE TABLE IF NOT EXISTS `listas_precios_detalle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `lista_precio_id` int(11) NOT NULL,
  `producto_id` int(11) NOT NULL,
  `precio` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lista_producto` (`lista_precio_id`,`producto_id`),
  KEY `producto_id` (`producto_id`),
  CONSTRAINT `fk_listaprecio_detalle_lista`
    FOREIGN KEY (`lista_precio_id`) REFERENCES `listas_precios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_listaprecio_detalle_producto`
    FOREIGN KEY (`producto_id`) REFERENCES `productos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Precios por producto de cada lista';

-- Lista base: siempre existe una. Sus precios son productos.precio_venta.
INSERT INTO `listas_precios` (`nombre`, `es_base`, `activo`)
SELECT 'Lista Base', 1, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM listas_precios WHERE es_base = 1);

-- La lista elegida queda registrada en el presupuesto.
SET @db_lp := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_lp AND TABLE_NAME = 'presupuestos' AND COLUMN_NAME = 'lista_precio_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `presupuestos` ADD COLUMN `lista_precio_id` int(11) DEFAULT NULL AFTER `vencimiento`',
  'SET @noop_lp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @indice := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_lp AND TABLE_NAME = 'presupuestos'
    AND INDEX_NAME = 'idx_presupuestos_lista_precio');
SET @sql := IF(@indice = 0,
  'ALTER TABLE `presupuestos` ADD KEY `idx_presupuestos_lista_precio` (`lista_precio_id`)',
  'SET @noop_lp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = @db_lp AND TABLE_NAME = 'presupuestos'
    AND CONSTRAINT_NAME = 'presupuestos_lista_precio_fk' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
  'ALTER TABLE `presupuestos` ADD CONSTRAINT `presupuestos_lista_precio_fk` FOREIGN KEY (`lista_precio_id`) REFERENCES `listas_precios` (`id`) ON DELETE SET NULL',
  'SET @noop_lp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `configuraciones` (`clave`, `valor`) VALUES ('usar_listas_precios', '0');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (50, 'Listas de precios para presupuestos');
