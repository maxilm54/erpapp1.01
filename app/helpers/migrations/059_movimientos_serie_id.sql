-- 059 (tenant): numero de serie puntual en cada movimiento de stock
-- Cuando un movimiento representa una unidad individual, guarda su serie_id.
-- Los movimientos agregados (por ejemplo, un remito de 5 series) se dividen
-- en un movimiento por serie para que el historial muestre 1 serie por fila.

ALTER TABLE `movimientos_stock`
  ADD COLUMN `serie_id` int(11) DEFAULT NULL AFTER `lote_id`,
  ADD KEY `serie_id` (`serie_id`);

ALTER TABLE `movimientos_stock`
  ADD CONSTRAINT `fk_movimiento_serie` FOREIGN KEY (`serie_id`)
  REFERENCES `series` (`id`) ON DELETE SET NULL;

-- Backfill de compras: empareja el enesimo movimiento de un ingreso/producto
-- con la enesima serie de ese mismo ingreso/producto.
UPDATE `movimientos_stock` m
JOIN (
  SELECT id,
         ROW_NUMBER() OVER (
           PARTITION BY referencia_id, COALESCE(producto_id, materia_prima_id)
           ORDER BY id
         ) AS rn
  FROM `movimientos_stock`
  WHERE origen = 'OC' AND referencia_id IS NOT NULL
    AND (producto_id IS NOT NULL OR materia_prima_id IS NOT NULL)
) mov ON mov.id = m.id
JOIN (
  SELECT s.id,
         s.ingreso_id,
         COALESCE(s.producto_id, s.materia_prima_id) AS item_id,
         ROW_NUMBER() OVER (
           PARTITION BY s.ingreso_id, COALESCE(s.producto_id, s.materia_prima_id)
           ORDER BY s.id
         ) AS rn
  FROM `series` s
  WHERE s.ingreso_id IS NOT NULL
) ser ON ser.ingreso_id = m.referencia_id
     AND ser.item_id = COALESCE(m.producto_id, m.materia_prima_id)
     AND ser.rn = mov.rn
SET m.serie_id = ser.id
WHERE m.origen = 'OC' AND m.serie_id IS NULL;

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (59, 'Serie puntual en movimientos de stock');