-- 074: permitir registrar en mails_log el envio de ordenes de compra.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

SET @tipoActual := (
  SELECT COLUMN_TYPE FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'mails_log' AND COLUMN_NAME = 'tipo'
);

SET @sql := IF(@tipoActual NOT LIKE '%ORDEN_COMPRA%',
  "ALTER TABLE `mails_log` MODIFY COLUMN `tipo` ENUM('REMITO','PAGO','ORDEN_COMPRA') NOT NULL",
  'SET @dummy := 0'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (74, 'Envio de ordenes de compra en mails_log');
