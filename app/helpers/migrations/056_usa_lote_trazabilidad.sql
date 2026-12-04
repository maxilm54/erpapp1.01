-- 056 (tenant): control de lote y trazabilidad de produccion
-- usa_lote indica que el producto/MP se maneja por lote: el stock de un lote
-- es una cantidad del mismo codigo, y los movimientos deben informar el lote.
-- Las reservas de produccion guardan el lote y/o la serie de origen para que
-- el consumo y la cancelacion mantengan la trazabilidad.

ALTER TABLE `productos`
  ADD COLUMN `usa_lote` tinyint(1) NOT NULL DEFAULT 0 AFTER `usa_serie`;

ALTER TABLE `materias_primas`
  ADD COLUMN `usa_lote` tinyint(1) NOT NULL DEFAULT 0 AFTER `usa_serie`;

ALTER TABLE `reservas_materia_prima`
  ADD COLUMN `lote_id` int(11) DEFAULT NULL AFTER `deposito_id`,
  ADD COLUMN `serie_id` int(11) DEFAULT NULL AFTER `lote_id`,
  ADD KEY `lote_id` (`lote_id`),
  ADD KEY `serie_id` (`serie_id`);

ALTER TABLE `reservas_materia_prima`
  ADD CONSTRAINT `fk_reserva_mp_lote` FOREIGN KEY (`lote_id`) REFERENCES `lotes` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_reserva_mp_serie` FOREIGN KEY (`serie_id`) REFERENCES `series` (`id`) ON DELETE SET NULL;

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (56, 'Control de lote y trazabilidad de produccion');