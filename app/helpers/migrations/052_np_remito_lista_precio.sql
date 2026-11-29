-- 052: Lista de precios en Notas de Pedido y remitos manuales
-- Permite registrar que lista se uso cuando el documento se carga sin
-- presupuesto. En la NP manual y en el remito manual los precios se toman de
-- esa lista (y despues se pueden editar).

SET @db_lp := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_lp AND TABLE_NAME = 'notas_pedido' AND COLUMN_NAME = 'lista_precio_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `notas_pedido` ADD COLUMN `lista_precio_id` int(11) DEFAULT NULL AFTER `presupuesto_id`',
  'SET @noop_lpdoc := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @indice := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_lp AND TABLE_NAME = 'notas_pedido'
    AND INDEX_NAME = 'idx_notas_pedido_lista_precio');
SET @sql := IF(@indice = 0,
  'ALTER TABLE `notas_pedido` ADD KEY `idx_notas_pedido_lista_precio` (`lista_precio_id`)',
  'SET @noop_lpdoc := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = @db_lp AND TABLE_NAME = 'notas_pedido'
    AND CONSTRAINT_NAME = 'notas_pedido_lista_precio_fk' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
  'ALTER TABLE `notas_pedido` ADD CONSTRAINT `notas_pedido_lista_precio_fk` FOREIGN KEY (`lista_precio_id`) REFERENCES `listas_precios` (`id`) ON DELETE SET NULL',
  'SET @noop_lpdoc := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_lp AND TABLE_NAME = 'remitos_salida' AND COLUMN_NAME = 'lista_precio_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `remitos_salida` ADD COLUMN `lista_precio_id` int(11) DEFAULT NULL AFTER `nota_pedido_id`',
  'SET @noop_lpdoc := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @indice := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_lp AND TABLE_NAME = 'remitos_salida'
    AND INDEX_NAME = 'idx_remitos_salida_lista_precio');
SET @sql := IF(@indice = 0,
  'ALTER TABLE `remitos_salida` ADD KEY `idx_remitos_salida_lista_precio` (`lista_precio_id`)',
  'SET @noop_lpdoc := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = @db_lp AND TABLE_NAME = 'remitos_salida'
    AND CONSTRAINT_NAME = 'remitos_salida_lista_precio_fk' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
  'ALTER TABLE `remitos_salida` ADD CONSTRAINT `remitos_salida_lista_precio_fk` FOREIGN KEY (`lista_precio_id`) REFERENCES `listas_precios` (`id`) ON DELETE SET NULL',
  'SET @noop_lpdoc := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (52, 'Lista de precios en Notas de Pedido y remitos manuales');
