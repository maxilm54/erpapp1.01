-- 057 (tenant): vincular series con transferencias entre depositos
-- Permite mover unidades con numero de serie y mantener su trazabilidad
-- durante el transito, la recepcion y la anulacion de la transferencia.

ALTER TABLE `series`
  ADD COLUMN `transferencia_id` int(11) DEFAULT NULL AFTER `orden_produccion_id`,
  ADD KEY `transferencia_id` (`transferencia_id`);

ALTER TABLE `series`
  ADD CONSTRAINT `fk_serie_transferencia` FOREIGN KEY (`transferencia_id`)
  REFERENCES `transferencias_depositos` (`id`) ON DELETE SET NULL;

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (57, 'Series vinculadas a transferencias entre depositos');