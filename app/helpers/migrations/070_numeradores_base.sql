-- 070: Numeradores base que faltaban en instalaciones nuevas
-- REMITO y PRESUPUESTO se usan en el circuito de ventas pero no estaban
-- sembrados en el baseline. INSERT IGNORE no pisa numeradores existentes.

INSERT IGNORE INTO `numeradores` (`tipo`, `ultimo_numero`, `incremento`, `prefijo`) VALUES
('REMITO', 0, 1, 'R-'),
('PRESUPUESTO', 0, 1, 'PR-');

INSERT IGNORE INTO `act_bd` (`id`, `descripcion`)
VALUES (70, 'Numeradores base REMITO y PRESUPUESTO para instalaciones nuevas');