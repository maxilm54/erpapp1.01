<?php

class AjusteStock extends Model
{
    /**
     * Historial de movimientos con filtros opcionales.
     *
     * La columna "series" se resuelve segun el origen del movimiento:
     * compras (OC), remitos, devoluciones, transferencias y produccion.
     * No se agrega un serie_id a movimientos_stock porque un movimiento puede
     * abarcar varias series.
     */
    public function all(array $filtros = []): array
    {
        // Permite listar ordenes con muchas series sin truncar el GROUP_CONCAT.
        try {
            $this->db->exec("SET SESSION group_concat_max_len = 1000000");
        } catch (Throwable $e) {
            error_log('[AjusteStock] No se pudo ampliar group_concat_max_len: ' . $e->getMessage());
        }

        $sqlBase = "
            SELECT
                m.created_at,
                m.tipo,
                m.origen,
                m.referencia_id,
                m.cantidad,
                m.observaciones,
                m.motivo,
                u.nombre AS usuario,
                p.nombre AS producto,
                p.sku AS producto_sku,
                mp.nombre AS materia_prima,
                mp.sku AS materia_prima_sku,
                d.nombre AS deposito,
                l.codigo_lote,
                l.fecha_vencimiento,
                COALESCE(
                    ds.numero_serie,
                    (
                        SELECT GROUP_CONCAT(DISTINCT s.numero_serie ORDER BY s.numero_serie SEPARATOR ', ')
                        FROM series s
                        WHERE (
                            (m.producto_id IS NOT NULL AND s.producto_id = m.producto_id)
                            OR (m.materia_prima_id IS NOT NULL AND s.materia_prima_id = m.materia_prima_id)
                        )
                        AND (
                            (m.origen = 'OC' AND s.ingreso_id = m.referencia_id)
                            OR (m.origen = 'REMITO_SALIDA' AND s.remito_salida_id = m.referencia_id)
                            OR (m.origen IN ('DEVOLUCION', 'DEVOLUCION_DESCARTE') AND s.devolucion_id = m.referencia_id)
                            OR (m.origen IN ('TRANSFERENCIA', 'ANULACION_TRANSFERENCIA') AND s.transferencia_id = m.referencia_id)
                            OR (m.origen IN ('OP', 'RESERVA') AND s.orden_produccion_id = m.referencia_id)
                        )
                    )
                ) AS series
            FROM movimientos_stock m
            JOIN users u ON u.id = m.usuario_id
            LEFT JOIN productos p ON p.id = m.producto_id
            LEFT JOIN materias_primas mp ON mp.id = m.materia_prima_id
            LEFT JOIN depositos d ON d.id = m.deposito_id
            LEFT JOIN lotes l ON l.id = m.lote_id
            LEFT JOIN series ds ON ds.id = m.serie_id
        ";

        $where = [];
        $params = [];

        $buscar = trim((string)($filtros['buscar'] ?? ''));
        if ($buscar !== '') {
            $like = '%' . $buscar . '%';
            $where[] = "(
                t.producto LIKE :q1 OR t.materia_prima LIKE :q2
                OR t.series LIKE :q3 OR t.codigo_lote LIKE :q4
                OR t.origen LIKE :q5 OR t.tipo LIKE :q6
                OR t.motivo LIKE :q7 OR t.observaciones LIKE :q8
                OR t.usuario LIKE :q9 OR t.deposito LIKE :q10
                OR CAST(t.referencia_id AS CHAR) LIKE :q11
                OR t.producto_sku LIKE :q12 OR t.materia_prima_sku LIKE :q13
            )";
            $params = [
                ':q1' => $like, ':q2' => $like, ':q3' => $like,
                ':q4' => $like, ':q5' => $like, ':q6' => $like,
                ':q7' => $like, ':q8' => $like, ':q9' => $like,
                ':q10' => $like, ':q11' => $like, ':q12' => $like,
                ':q13' => $like,
            ];
        }

        $origen = trim((string)($filtros['origen'] ?? ''));
        if ($origen !== '') {
            $where[] = 't.origen = :origen';
            $params[':origen'] = $origen;
        }

        $tipo = trim((string)($filtros['tipo'] ?? ''));
        if ($tipo !== '') {
            $where[] = 't.tipo = :tipo';
            $params[':tipo'] = $tipo;
        }

        $desde = trim((string)($filtros['fecha_desde'] ?? ''));
        if ($desde !== '') {
            $where[] = 'DATE(t.created_at) >= :desde';
            $params[':desde'] = $desde;
        }

        $hasta = trim((string)($filtros['fecha_hasta'] ?? ''));
        if ($hasta !== '') {
            $where[] = 'DATE(t.created_at) <= :hasta';
            $params[':hasta'] = $hasta;
        }

        $sql = 'SELECT * FROM (' . $sqlBase . ') t';
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY t.created_at DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Origenes distintos para el combo de filtros. */
    public function origenes(): array
    {
        return $this->db->query("
            SELECT DISTINCT origen
            FROM movimientos_stock
            WHERE origen IS NOT NULL AND origen <> ''
            ORDER BY origen
        ")->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Tipos distintos para el combo de filtros. */
    public function tipos(): array
    {
        return $this->db->query("
            SELECT DISTINCT tipo
            FROM movimientos_stock
            WHERE tipo IS NOT NULL AND tipo <> ''
            ORDER BY tipo
        ")->fetchAll(PDO::FETCH_COLUMN);
    }
    public function ajustarProducto(
        int $productoId,
        float $cantidad,
        string $motivo,
        int $usuarioId,
        string $tipo,
        string $obs,
        ?int $depositoId = null,
        ?int $loteId = null
    ): void {
        $this->db->beginTransaction();

        try {
            if ($cantidad == 0) {
            throw new Exception('La cantidad no puede ser 0');
            }

            $this->db->prepare("
                INSERT INTO movimientos_stock
                (tipo, origen, producto_id, cantidad, deposito_id, lote_id, motivo, observaciones, usuario_id)
                VALUES (?, 'AJUSTE_STOCK', ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $tipo,
                $productoId,
                $cantidad,
                $depositoId,
                $loteId,
                $motivo,
                $obs,
                $usuarioId
            ]);

            $this->db->commit();
            $_SESSION['success'] = 'Stock de producto ajustado correctamente';
            error_log('Stock de producto id ' . $productoId . ' ajustado correctamente por usuario id ' . $usuarioId . '-'.__FILE__.'-'.__LINE__);
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error al ajustar stock: ' . $e->getMessage();
            error_log('Error al ajustar stock de producto id ' . $productoId . ' : ' . $e->getMessage().__FILE__.':'.__LINE__);
            $this->db->rollBack();
            header('Location: ' . BASE_URL . '/ajustesstock');
            exit;
        }
    }

    public function ajustarMateriaPrima(
        int $mpId,
        float $cantidad,
        string $motivo,
        int $usuarioId,
        string $tipo,
        string $obs,
        ?int $depositoId = null,
        ?int $loteId = null
    ): void {
        $this->db->beginTransaction();

        try {
            if ($cantidad == 0) {
            throw new Exception('La cantidad no puede ser 0');
            }
            $this->db->prepare("
                INSERT INTO movimientos_stock
                (tipo, origen, materia_prima_id, cantidad, deposito_id, lote_id, motivo, observaciones, usuario_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $tipo,
                'AJUSTE_STOCK',
                $mpId,
                $cantidad,
                $depositoId,
                $loteId,
                $motivo,
                $obs,
                $usuarioId
            ]);

            $this->db->commit();
            $_SESSION['success'] = 'Stock de materia prima ajustado correctamente';
            error_log('Stock de materia prima id ' . $mpId . ' ajustado correctamente por usuario id ' . $usuarioId . '-'.__FILE__.'-'.__LINE__);
        } catch (Exception $e) {
            $_SESSION['error'] = 'Error al ajustar stock de materia prima id ' . $mpId . ' : ' . $e->getMessage();
            error_log('Error al ajustar stock de materia prima id ' . $mpId . ' : ' . $e->getMessage().'-'.__FILE__.'-'.__LINE__);
            $this->db->rollBack();
            header('Location: ' . BASE_URL . '/ajustesstock');
            exit;
        }
    }
}
