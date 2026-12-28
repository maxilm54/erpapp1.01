-- Migracion 080: estado BORRADOR y plan de reserva para aprobacion manual de ordenes de produccion.
-- No usar punto y coma dentro de comentarios.

SET @db := DATABASE();

-- ordenes_produccion.estado: agregar BORRADOR antes de PENDIENTE.
SET @cambiar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_produccion'
      AND COLUMN_NAME = 'estado' AND COLUMN_TYPE LIKE '%BORRADOR%');
SET @sql := IF(@cambiar,
    'ALTER TABLE ordenes_produccion MODIFY COLUMN estado ENUM(''BORRADOR'',''PENDIENTE'',''EN_PRODUCCION'',''FINALIZADA'',''CANCELADA'') NOT NULL DEFAULT ''PENDIENTE''',
    'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ordenes_produccion.reserva_plan: guarda las fuentes elegidas para reservar al aprobar.
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_produccion' AND COLUMN_NAME = 'reserva_plan');
SET @sql := IF(@agregar,
    'ALTER TABLE ordenes_produccion ADD COLUMN reserva_plan LONGTEXT NULL AFTER nota_pedido_id',
    'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
