-- Migracion 079: historial de consumo de MP en produccion y limpieza de reservas de OP canceladas.
-- No usar punto y coma dentro de comentarios.

-- Backfill: cada reserva ya CONSUMIDA genera su movimiento informativo CONSUMO.
-- La reserva original ya descontó stock como SALIDA RESERVA, por eso el CONSUMO
-- no vuelve a restar stock y solo deja trazabilidad en el historial.
INSERT INTO movimientos_stock
(tipo, origen, referencia_id, materia_prima_id, deposito_id, lote_id, serie_id,
 cantidad, motivo, observaciones, usuario_id, created_at)
SELECT
    'CONSUMO',
    'OP',
    r.orden_produccion_id,
    r.materia_prima_id,
    r.deposito_id,
    r.lote_id,
    r.serie_id,
    r.cantidad,
    '',
    CONCAT('Consumo de MP por produccion OP ID: ', r.orden_produccion_id),
    COALESCE(op.usuario_id, 1),
    COALESCE(r.procesado_at, r.updated_at, r.created_at)
FROM reservas_materia_prima r
JOIN ordenes_produccion op ON op.id = r.orden_produccion_id
WHERE r.estado = 'CONSUMIDO'
  AND r.cantidad > 0
  AND NOT EXISTS (
      SELECT 1
      FROM movimientos_stock m
      WHERE m.tipo = 'CONSUMO'
        AND m.origen = 'OP'
        AND m.referencia_id = r.orden_produccion_id
        AND m.materia_prima_id = r.materia_prima_id
        AND m.cantidad = r.cantidad
        AND m.deposito_id <=> r.deposito_id
        AND m.lote_id <=> r.lote_id
        AND m.serie_id <=> r.serie_id
  );

-- Las OP canceladas con el flujo anterior podian dejar filas RESERVADO.
-- El stock ya se habia devuelto con ENTRADA CANCELACION_OP, asi que solo se
-- liberan las reservas para que no sigan figurando como reservadas.
UPDATE reservas_materia_prima r
JOIN ordenes_produccion op ON op.id = r.orden_produccion_id
SET r.estado = 'LIBERADO',
    r.procesado_at = COALESCE(r.procesado_at, NOW())
WHERE op.estado = 'CANCELADA'
  AND r.estado = 'RESERVADO';
