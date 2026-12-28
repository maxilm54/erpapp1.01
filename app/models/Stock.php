<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/models/Deposito.php';
class Stock extends Model
{
    public function stockProductos(?int $depositoId = null, string $buscar = '', bool $verTodos = false): array
    {
        $depositoFilter = '';
        $params = [];
        if ($depositoId) {
            $principalId = (new Deposito())->principalId();
            $depositoFilter = ((int)$depositoId === $principalId)
                ? ' AND (m.deposito_id = :deposito_id OR m.deposito_id IS NULL)'
                : ' AND m.deposito_id = :deposito_id';
            $params[':deposito_id'] = $depositoId;
        }

        $where = [];
        if (!$verTodos) {
            $where[] = 'stock > 0';
        }
        if ($buscar !== '') {
            $where[] = '(p.sku LIKE :buscar_sku OR p.nombre LIKE :buscar_nombre)';
            $like = '%' . $buscar . '%';
            $params[':buscar_sku'] = $like;
            $params[':buscar_nombre'] = $like;
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $stmt = $this->db->prepare("
            SELECT
                p.id,
                p.sku,
                p.nombre,
                p.stock_minimo,
                p.stock_maximo,
                p.stock_critico,
                stock,
                CASE
                    WHEN p.stock_critico > 0 AND stock <= p.stock_critico THEN 'critico'
                    WHEN p.stock_minimo > 0 AND stock <= p.stock_minimo THEN 'bajo'
                    WHEN p.stock_maximo > 0 AND stock >= p.stock_maximo THEN 'alto'
                    ELSE 'normal'
                END AS estado
            FROM (
                SELECT
                    p.id,
                    p.sku,
                    p.nombre,
                    p.stock_minimo,
                    p.stock_maximo,
                    p.stock_critico,
                    COALESCE(SUM(
                        CASE
                            WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                            WHEN m.tipo = 'SALIDA' THEN -m.cantidad
                        END
                    ),0) AS stock
                FROM productos p
                LEFT JOIN movimientos_stock m ON m.producto_id = p.id{$depositoFilter}
                GROUP BY p.id
            ) AS p
            {$whereSql}
            ORDER BY
                CASE
                    WHEN p.stock_critico > 0 AND stock <= p.stock_critico THEN 1
                    WHEN p.stock_maximo > 0 AND stock >= p.stock_maximo THEN 2
                    WHEN p.stock_minimo > 0 AND stock <= p.stock_minimo THEN 3
                    ELSE 4
                END,
                stock ASC;
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function stockMateriasPrimas(?int $depositoId = null, string $buscar = '', bool $verTodos = false): array
    {
        $depositoFilter = '';
        $reservaDepositoFilter = '';
        $params = [];
        if ($depositoId) {
            $principalId = (new Deposito())->principalId();
            $depositoFilter = ((int)$depositoId === $principalId)
                ? ' AND (m.deposito_id = :deposito_id OR m.deposito_id IS NULL)'
                : ' AND m.deposito_id = :deposito_id';
            $reservaDepositoFilter = ((int)$depositoId === $principalId)
                ? ' AND (r.deposito_id = :reserva_deposito_id OR r.deposito_id IS NULL)'
                : ' AND r.deposito_id = :reserva_deposito_id';
            $params[':deposito_id'] = $depositoId;
            $params[':reserva_deposito_id'] = $depositoId;
        }

        $where = [];
        if ($buscar !== '') {
            $where[] = '(mp.nombre LIKE :buscar_nombre OR mp.sku LIKE :buscar_sku)';
            $like = '%' . $buscar . '%';
            $params[':buscar_nombre'] = $like;
            $params[':buscar_sku'] = $like;
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $havingSql = $verTodos ? '' : 'HAVING (stock + stockreserva) > 0';

        $stmt = $this->db->prepare("
            SELECT
                mp.id,
                mp.nombre,
                um.nombre AS unidad_medida,
                esp.presentacion,
                mp.stock_minimo,
                mp.stock_maximo,
                mp.stock_critico,
                COALESCE(SUM(
                    CASE
                        WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                        WHEN m.tipo = 'SALIDA' THEN -m.cantidad
                    END
                ),0) AS stock,
                (
                    SELECT COALESCE(SUM(r.cantidad), 0)
                    FROM reservas_materia_prima r
                    WHERE r.materia_prima_id = mp.id
                      AND r.estado = 'RESERVADO'
                      {$reservaDepositoFilter}
                ) AS stockreserva,
                (
                    SELECT COALESCE(SUM(
                        CASE
                            WHEN m2.tipo IN ('ENTRADA','AJUSTE') THEN m2.cantidad
                            WHEN m2.tipo = 'SALIDA' THEN -m2.cantidad
                        END
                    ), 0)
                    FROM movimientos_stock m2
                    JOIN depositos d2 ON d2.id = m2.deposito_id AND d2.es_sobrante = 1 AND d2.activo = 1
                    WHERE m2.materia_prima_id = mp.id
                ) AS stock_sobrante,
                CASE
                    WHEN mp.stock_critico > 0
                        AND COALESCE(SUM(
                            CASE
                                WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                                WHEN m.tipo = 'SALIDA' THEN -m.cantidad
                            END
                        ),0) <= mp.stock_critico
                    THEN 'critico'
                    WHEN mp.stock_minimo > 0
                        AND COALESCE(SUM(
                            CASE
                                WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                                WHEN m.tipo = 'SALIDA' THEN -m.cantidad
                            END
                        ),0) <= mp.stock_minimo
                    THEN 'bajo'
                    WHEN mp.stock_maximo > 0
                        AND COALESCE(SUM(
                            CASE
                                WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                                WHEN m.tipo = 'SALIDA' THEN -m.cantidad
                            END
                        ),0) >= mp.stock_maximo
                    THEN 'alto'
                    ELSE 'normal'
                END AS estado
            FROM materias_primas mp
            LEFT JOIN unidad_medida um ON um.id_medida = mp.id_unidadmedida
            LEFT JOIN materias_primas_especificaciones esp ON esp.materia_prima_id = mp.id
            LEFT JOIN movimientos_stock m ON m.materia_prima_id = mp.id{$depositoFilter}
            {$whereSql}
            GROUP BY mp.id
            {$havingSql}
            ORDER BY
                CASE
                    WHEN mp.stock_critico > 0
                        AND COALESCE(SUM(
                            CASE
                                WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                                WHEN m.tipo = 'SALIDA' THEN -m.cantidad
                            END
                        ),0) <= mp.stock_critico THEN 1
                    WHEN mp.stock_maximo > 0
                        AND COALESCE(SUM(
                            CASE
                                WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                                WHEN m.tipo = 'SALIDA' THEN -m.cantidad
                            END
                        ),0) >= mp.stock_maximo THEN 2
                    WHEN mp.stock_minimo > 0
                        AND COALESCE(SUM(
                            CASE
                                WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                                WHEN m.tipo = 'SALIDA' THEN -m.cantidad
                            END
                        ),0) <= mp.stock_minimo THEN 3
                    ELSE 4
                END,
                stock ASC;
        ");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function stockDesglosadoPorDeposito(int $productoId): array
    {
        $stmt = $this->db->prepare("
            SELECT d.id AS deposito_id, d.nombre AS deposito_nombre,
                   COALESCE(SUM(
                       CASE WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                            WHEN m.tipo = 'SALIDA' THEN -m.cantidad END
                   ), 0) AS stock
            FROM depositos d
            LEFT JOIN movimientos_stock m ON m.deposito_id = d.id AND m.producto_id = ?
            WHERE d.activo = 1
            GROUP BY d.id, d.nombre
            HAVING stock != 0
            ORDER BY d.nombre
        ");
        $stmt->execute([$productoId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}