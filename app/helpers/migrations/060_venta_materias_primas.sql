-- 060 (tenant): venta de materias primas
-- Permite presupuestar, armar notas de pedido y remitar materias primas.
-- Cada linea de venta puede apuntar a un producto o a una materia prima
-- (nunca a ambos). Se activa con la configuracion usar_venta_mp (default apagada).
-- El stock, los lotes y las series de la MP se manejan igual que en el resto
-- del sistema, usando movimientos_stock.materia_prima_id.

SET @db_venta_mp := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_venta_mp AND TABLE_NAME = 'presupuestos_detalle' AND COLUMN_NAME = 'materia_prima_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `presupuestos_detalle` ADD COLUMN `materia_prima_id` int(11) DEFAULT NULL AFTER `producto_id`',
  'SET @noop_venta_mp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_venta_mp AND TABLE_NAME = 'presupuestos_detalle' AND INDEX_NAME = 'idx_presupuestos_detalle_mp');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `presupuestos_detalle` ADD KEY `idx_presupuestos_detalle_mp` (`materia_prima_id`)',
  'SET @noop_venta_mp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = @db_venta_mp AND TABLE_NAME = 'presupuestos_detalle'
    AND CONSTRAINT_NAME = 'presupuestos_detalle_mp_fk' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
  'ALTER TABLE `presupuestos_detalle` ADD CONSTRAINT `presupuestos_detalle_mp_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`) ON DELETE SET NULL',
  'SET @noop_venta_mp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_venta_mp AND TABLE_NAME = 'notas_pedido_detalle' AND COLUMN_NAME = 'materia_prima_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `notas_pedido_detalle` ADD COLUMN `materia_prima_id` int(11) DEFAULT NULL AFTER `producto_id`',
  'SET @noop_venta_mp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_venta_mp AND TABLE_NAME = 'notas_pedido_detalle' AND INDEX_NAME = 'idx_notas_pedido_detalle_mp');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `notas_pedido_detalle` ADD KEY `idx_notas_pedido_detalle_mp` (`materia_prima_id`)',
  'SET @noop_venta_mp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = @db_venta_mp AND TABLE_NAME = 'notas_pedido_detalle'
    AND CONSTRAINT_NAME = 'notas_pedido_detalle_mp_fk' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
  'ALTER TABLE `notas_pedido_detalle` ADD CONSTRAINT `notas_pedido_detalle_mp_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`) ON DELETE SET NULL',
  'SET @noop_venta_mp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_venta_mp AND TABLE_NAME = 'remitos_salida_detalle' AND COLUMN_NAME = 'materia_prima_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `remitos_salida_detalle` ADD COLUMN `materia_prima_id` int(11) DEFAULT NULL AFTER `producto_id`',
  'SET @noop_venta_mp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_venta_mp AND TABLE_NAME = 'remitos_salida_detalle' AND INDEX_NAME = 'idx_remitos_salida_detalle_mp');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `remitos_salida_detalle` ADD KEY `idx_remitos_salida_detalle_mp` (`materia_prima_id`)',
  'SET @noop_venta_mp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @fk := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = @db_venta_mp AND TABLE_NAME = 'remitos_salida_detalle'
    AND CONSTRAINT_NAME = 'remitos_salida_detalle_mp_fk' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
SET @sql := IF(@fk = 0,
  'ALTER TABLE `remitos_salida_detalle` ADD CONSTRAINT `remitos_salida_detalle_mp_fk` FOREIGN KEY (`materia_prima_id`) REFERENCES `materias_primas` (`id`) ON DELETE SET NULL',
  'SET @noop_venta_mp := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `configuraciones` (`clave`, `valor`) VALUES ('usar_venta_mp', '0');
INSERT IGNORE INTO `configuraciones` (`clave`, `valor`) VALUES ('venta_mp_ganancia_pct', '0');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`) VALUES (60, 'Venta de materias primas');
