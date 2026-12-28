-- Migracion 081: numeracion de ordenes de produccion por numerador ORDEN_PRODUCCION y PDF de la OP.
-- No usar punto y coma dentro de comentarios.

-- Numerador base ORDEN_PRODUCCION.
INSERT IGNORE INTO `numeradores` (`tipo`, `ultimo_numero`, `incremento`, `prefijo`) VALUES
('ORDEN_PRODUCCION', 0, 1, 'PROD-');

SET @db := DATABASE();

-- ordenes_produccion.numero
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_produccion' AND COLUMN_NAME = 'numero');
SET @sql := IF(@agregar,
    'ALTER TABLE ordenes_produccion ADD COLUMN numero INT NULL AFTER nota_pedido_id',
    'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ordenes_produccion.punto_venta
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_produccion' AND COLUMN_NAME = 'punto_venta');
SET @sql := IF(@agregar,
    'ALTER TABLE ordenes_produccion ADD COLUMN punto_venta INT NULL AFTER numero',
    'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ordenes_produccion.numero_comprobante
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_produccion' AND COLUMN_NAME = 'numero_comprobante');
SET @sql := IF(@agregar,
    'ALTER TABLE ordenes_produccion ADD COLUMN numero_comprobante VARCHAR(20) NULL AFTER punto_venta',
    'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ordenes_produccion.pdf_path
SET @agregar := (SELECT COUNT(*) = 0 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'ordenes_produccion' AND COLUMN_NAME = 'pdf_path');
SET @sql := IF(@agregar,
    'ALTER TABLE ordenes_produccion ADD COLUMN pdf_path VARCHAR(255) NULL AFTER numero_comprobante',
    'SET @noop := 0');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Backfill: las OP existentes toman los numeros siguientes del numerador.
SET @n := (SELECT COALESCE(ultimo_numero, 0) FROM numeradores WHERE tipo = 'ORDEN_PRODUCCION' LIMIT 1);
SET @pv := (SELECT COALESCE(punto_venta, 0) FROM numeradores WHERE tipo = 'ORDEN_PRODUCCION' LIMIT 1);
SET @pref := (SELECT COALESCE(prefijo, '') FROM numeradores WHERE tipo = 'ORDEN_PRODUCCION' LIMIT 1);

UPDATE ordenes_produccion
SET numero = (@n := @n + 1),
    punto_venta = @pv,
    numero_comprobante = CONCAT(@pref, LPAD(@pv, 5, '0'), '-', LPAD(@n, 8, '0'))
WHERE numero IS NULL
ORDER BY created_at ASC, id ASC;

UPDATE numeradores
SET ultimo_numero = @n
WHERE tipo = 'ORDEN_PRODUCCION' AND ultimo_numero < @n;
