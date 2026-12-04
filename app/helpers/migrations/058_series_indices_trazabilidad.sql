-- 058 (tenant): indices para la trazabilidad de series en el historial
-- El historial de movimientos resuelve las series por el origen/referencia
-- del movimiento. Estos indices evitan escaneos completos de series por fila.

ALTER TABLE `series`
  ADD KEY `idx_serie_ingreso` (`ingreso_id`),
  ADD KEY `idx_serie_remito` (`remito_salida_id`),
  ADD KEY `idx_serie_devolucion` (`devolucion_id`),
  ADD KEY `idx_serie_op` (`orden_produccion_id`);

INSERT IGNORE INTO act_bd (id, descripcion) VALUES (58, 'Indices de series para trazabilidad en movimientos');