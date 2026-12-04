-- 055 (tenant): agregar la unidad de medida milimetros (mm)
-- 1 m = 1000 mm. La equivalencia entre la unidad de compra y la de stock se
-- configura por materia prima con id_unidadcompra + factor_conversion
-- (unidades de stock que entran en 1 unidad de compra).
-- Ej: stock en mm y compra en M -> factor_conversion = 1000.

INSERT INTO `unidad_medida` (`nombre`, `detalle`, `activo`)
SELECT 'mm', 'Producto que se mide en mm (1000 mm = 1 M)', 1
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM `unidad_medida` WHERE LOWER(`nombre`) = 'mm' LIMIT 1
);

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (55, 'Unidad de medida milimetros');
