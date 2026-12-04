-- 059 (tenant): numero de serie puntual en cada movimiento de stock
-- Cuando un movimiento representa una unidad individual, guarda su serie_id.
-- Los movimientos agregados (por ejemplo, un remito de 5 series) se dividen
-- en un movimiento por serie para que el historial muestre 1 serie por fila.
-- Compatible con MySQL/MariaDB sin funciones de ventana (sin ROW_NUMBER).

SET @db_serie_mov := DATABASE();

SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db_serie_mov AND TABLE_NAME = 'movimientos_stock' AND COLUMN_NAME = 'serie_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `movimientos_stock` ADD COLUMN `serie_id` int(11) DEFAULT NULL AFTER `lote_id`',
  'SET @noop_059 := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = @db_serie_mov AND TABLE_NAME = 'movimientos_stock' AND INDEX_NAME = 'serie_id');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `movimientos_stock` ADD KEY `serie_id` (`serie_id`)',
  'SET @noop_059 := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @existe := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE CONSTRAINT_SCHEMA = @db_serie_mov AND TABLE_NAME = 'movimientos_stock'
    AND CONSTRAINT_NAME = 'fk_movimiento_serie' AND CONSTRAINT_TYPE = 'FOREIGN KEY');
SET @sql := IF(@existe = 0,
  'ALTER TABLE `movimientos_stock` ADD CONSTRAINT `fk_movimiento_serie` FOREIGN KEY (`serie_id`) REFERENCES `series` (`id`) ON DELETE SET NULL',
  'SET @noop_059 := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Backfill de compras: empareja el enesimo movimiento de un ingreso/producto
-- con la enesima serie de ese mismo ingreso/producto. El numero de orden se
-- calcula con una subconsulta correlacionada para no depender de ROW_NUMBER.
UPDATE `movimientos_stock` m
JOIN (
  SELECT m1.id,
         (SELECT COUNT(*)
          FROM `movimientos_stock` m2
          WHERE m2.origen = 'OC'
            AND m2.referencia_id = m1.referencia_id
            AND COALESCE(m2.producto_id, m2.materia_prima_id) = COALESCE(m1.producto_id, m1.materia_prima_id)
            AND m2.id <= m1.id) AS rn
  FROM `movimientos_stock` m1
  WHERE m1.origen = 'OC' AND m1.referencia_id IS NOT NULL
    AND (m1.producto_id IS NOT NULL OR m1.materia_prima_id IS NOT NULL)
) mov ON mov.id = m.id
JOIN (
  SELECT s1.id,
         s1.ingreso_id,
         COALESCE(s1.producto_id, s1.materia_prima_id) AS item_id,
         (SELECT COUNT(*)
          FROM `series` s2
          WHERE s2.ingreso_id = s1.ingreso_id
            AND COALESCE(s2.producto_id, s2.materia_prima_id) = COALESCE(s1.producto_id, s1.materia_prima_id)
            AND s2.id <= s1.id) AS rn
  FROM `series` s1
  WHERE s1.ingreso_id IS NOT NULL
) ser ON ser.ingreso_id = m.referencia_id
     AND ser.item_id = COALESCE(m.producto_id, m.materia_prima_id)
     AND ser.rn = mov.rn
SET m.serie_id = ser.id
WHERE m.origen = 'OC' AND m.serie_id IS NULL;

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (59, 'Serie puntual en movimientos de stock');
