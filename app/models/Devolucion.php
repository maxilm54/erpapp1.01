<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/models/Numerador.php';
require_once BASE_PATH . '/app/models/Cuentacorrientecliente.php';
require_once BASE_PATH . '/app/models/CajaBanco.php';
require_once BASE_PATH . '/app/models/Lote.php';
require_once BASE_PATH . '/app/models/Serie.php';
require_once BASE_PATH . '/app/helpers/AsientoAutomatico.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';

class Devolucion extends Model
{
    protected string $table = 'devoluciones';

    public function all(): array
    {
        return $this->db->query("
            SELECT d.*,
                   c.razon_social AS nombre_cliente,
                   u.nombre AS nombre_usuario,
                   r.numero AS remito_numero
            FROM devoluciones d
            LEFT JOIN clientes c ON c.id = d.cliente_id
            LEFT JOIN users u ON u.id = d.usuario_id
            LEFT JOIN remitos_salida r ON r.id = d.remito_id
            ORDER BY d.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT d.*,
                   COALESCE(c.razon_social, 'Sin cliente') AS nombre_cliente,
                   c.cuit, c.email AS cliente_email, c.direccion AS cliente_direccion,
                   c.telefono AS cliente_telefono, c.localidad AS cliente_localidad,
                   u.nombre AS nombre_usuario,
                   r.numero AS remito_numero, r.created_at AS remito_fecha
            FROM devoluciones d
            LEFT JOIN clientes c ON c.id = d.cliente_id
            LEFT JOIN users u ON u.id = d.usuario_id
            LEFT JOIN remitos_salida r ON r.id = d.remito_id
            WHERE d.id = ?
        ");
        $stmt->execute([$id]);
        $devolucion = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$devolucion) return null;

        $stmt = $this->db->prepare("
            SELECT dd.*, p.nombre AS producto_nombre
            FROM devoluciones_detalle dd
            LEFT JOIN productos p ON p.id = dd.producto_id
            WHERE dd.devolucion_id = ?
        ");
        $stmt->execute([$id]);
        $devolucion['detalle'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare("
            SELECT dr.*, cb.nombre AS caja_nombre
            FROM devoluciones_reembolsos dr
            LEFT JOIN tesoreria_cuentas cb ON cb.id = dr.caja_banco_id
            WHERE dr.devolucion_id = ?
        ");
        $stmt->execute([$id]);
        $devolucion['reembolsos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $devolucion;
    }

    public function findFromRemito(int $remitoId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT r.*,
                   COALESCE(r.cliente_nombre, c.razon_social) AS cliente_nombre,
                   COALESCE(r.cliente_id, np.cliente_id) AS cliente_id
            FROM remitos_salida r
            LEFT JOIN notas_pedido np ON np.id = r.nota_pedido_id
            LEFT JOIN clientes c ON c.id = r.cliente_id OR (np.id IS NOT NULL AND c.id = np.cliente_id)
            WHERE r.id = ?
        ");
        $stmt->execute([$remitoId]);
        $remito = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$remito) return null;

        $stmt = $this->db->prepare("
            SELECT rsd.*, rsd.cantidad AS CantRem, p.nombre AS producto_nombre,
                   p.usa_serie, p.usa_lote,
                   (SELECT COALESCE(SUM(
                       CASE
                           WHEN tipo IN ('ENTRADA','AJUSTE') THEN cantidad
                           WHEN tipo = 'SALIDA' THEN -cantidad
                       END
                   ),0) FROM movimientos_stock WHERE producto_id = rsd.producto_id) AS stock_actual
            FROM remitos_salida_detalle rsd
            LEFT JOIN productos p ON p.id = rsd.producto_id
            WHERE rsd.remito_id = ?
        ");
        $stmt->execute([$remitoId]);
        $remito['detalle'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare("
            SELECT dd.producto_id, COALESCE(SUM(dd.cantidad_total), 0) AS ya_devuelto
            FROM devoluciones d
            JOIN devoluciones_detalle dd ON dd.devolucion_id = d.id
            WHERE d.remito_id = ? AND d.estado != 'ANULADA'
            GROUP BY dd.producto_id
        ");
        $stmt->execute([$remitoId]);
        $devueltoMap = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $devueltoMap[(int)$row['producto_id']] = (float)$row['ya_devuelto'];
        }

        $stmtSeries = $this->db->prepare("
            SELECT id, numero_serie, lote_id
            FROM series
            WHERE remito_salida_id = ? AND producto_id = ?
              AND estado = 'REMITIDO' AND activo = 1
            ORDER BY id
        ");
        $stmtLotes = $this->db->prepare("
            SELECT DISTINCT l.id, l.codigo_lote, l.fecha_vencimiento
            FROM movimientos_stock m
            JOIN lotes l ON l.id = m.lote_id
            WHERE m.origen = 'REMITO_SALIDA' AND m.referencia_id = ?
              AND m.producto_id = ? AND m.tipo = 'SALIDA'
            ORDER BY l.fecha_vencimiento, l.codigo_lote
        ");
        foreach ($remito['detalle'] as &$item) {
            $pid = (int)$item['producto_id'];
            $item['ya_devuelto'] = $devueltoMap[$pid] ?? 0;
            $item['pendiente_devolver'] = (float)$item['CantRem'] - ($devueltoMap[$pid] ?? 0);

            $item['series'] = [];
            if (!empty($item['usa_serie'])) {
                $stmtSeries->execute([$remitoId, $pid]);
                $item['series'] = $stmtSeries->fetchAll(PDO::FETCH_ASSOC);
            }

            $item['lotes'] = [];
            if (!empty($item['usa_lote']) && empty($item['usa_serie'])) {
                $stmtLotes->execute([$remitoId, $pid]);
                $item['lotes'] = $stmtLotes->fetchAll(PDO::FETCH_ASSOC);
            }
        }
        unset($item);

        return $remito;
    }

    public function create(array $data, array $items, array $reembolsos): int
    {
        try {
            $this->db->beginTransaction();
            $cc = new CuentaCorrienteCliente();
            $numero = (new Numerador())->siguiente('DEVOLUCION');

            $cotDev = DocumentoBimonetario::cotizacion($data['cotizacion'] ?? null);
            $cotDefault = (float)$cotDev['valor'];
            if ($cotDefault <= 0) { $cotDefault = 1; }
            $totalArs = 0.0;
            $totalUsd = 0.0;

            $clienteId = (int)$data['cliente_id'];
            $usuarioId = (int)$data['usuario_id'];
            $remitoId = (int)$data['remito_id'];
            $motivo = $data['motivo'];

            $stmtLock = $this->db->prepare("
                SELECT rsd.producto_id, rsd.cantidad AS CantRem
                FROM remitos_salida_detalle rsd
                WHERE rsd.remito_id = ?
                FOR UPDATE
            ");
            $stmtLock->execute([$remitoId]);
            $remitoCantidades = [];
            while ($row = $stmtLock->fetch(PDO::FETCH_ASSOC)) {
                $remitoCantidades[(int)$row['producto_id']] = (float)$row['CantRem'];
            }

            $stmtDev = $this->db->prepare("
                SELECT dd.producto_id, COALESCE(SUM(dd.cantidad_total), 0) AS ya_devuelto
                FROM devoluciones d
                JOIN devoluciones_detalle dd ON dd.devolucion_id = d.id
                WHERE d.remito_id = ? AND d.estado != 'ANULADA'
                GROUP BY dd.producto_id
            ");
            $stmtDev->execute([$remitoId]);
            $devueltoMap = [];
            while ($row = $stmtDev->fetch(PDO::FETCH_ASSOC)) {
                $devueltoMap[(int)$row['producto_id']] = (float)$row['ya_devuelto'];
            }

            foreach ($items as $item) {
                $pid = (int)$item['producto_id'];
                if (!isset($remitoCantidades[$pid])) {
                    throw new Exception("El producto #{$pid} no pertenece a este remito.");
                }
                $pendiente = $remitoCantidades[$pid] - ($devueltoMap[$pid] ?? 0.0);
                if ((float)$item['cantidad_total'] > $pendiente + 0.01) {
                    throw new Exception(
                        "La cantidad a devolver del producto #{$pid} (" . number_format((float)$item['cantidad_total'], 2, ',', '.') . ") " .
                        "supera lo pendiente (" . number_format($pendiente, 2, ',', '.') . ")."
                    );
                }
            }

            $stmt = $this->db->prepare("
                INSERT INTO devoluciones
                    (numero, remito_id, cliente_id, usuario_id, motivo, estado,
                     moneda_codigo, cotizacion, cotizacion_id, total_ars, total_usd,
                     letra, estado_fiscal)
                VALUES (?, ?, ?, ?, ?, 'PENDIENTE', 'ARS', ?, ?, 0, 0, 'X', 'NO_FISCAL')
            ");
            $stmt->execute([$numero, $remitoId, $clienteId, $usuarioId, $motivo, $cotDefault, $cotDev['id'] ?: null]);
            $devolucionId = (int)$this->db->lastInsertId();

            $clienteNombre = $data['cliente_nombre'] ?? null;
            if (empty($clienteNombre)) {
                $stmtCli = $this->db->prepare("SELECT razon_social FROM clientes WHERE id = ?");
                $stmtCli->execute([$clienteId]);
                $clienteNombre = $stmtCli->fetchColumn() ?: null;
            }

            $totalDevolucion = 0;
            $totalIvaArs = 0;
            $totalIvaUsd = 0;

            foreach ($items as $item) {
                $productoId = (int)$item['producto_id'];
                $cantidadTotal = (float)$item['cantidad_total'];
                $cantidadReingresa = (float)$item['cantidad_reingresa'];
                $cantidadDescarta = (float)$item['cantidad_descarta'];
                $condicion = $item['condicion'];
                $precioUnitario = (float)$item['precio_unitario'];
                $observacionesItem = $item['observaciones'] ?? null;

                if ($cantidadTotal <= 0) continue;

                if ($cantidadReingresa != $cantidadTotal) {
                    throw new Exception("La cantidad reingresa debe ser igual a la cantidad total devuelta para el producto #{$productoId}");
                }
                if ($cantidadDescarta > $cantidadReingresa) {
                    throw new Exception("La cantidad descarta no puede superar la cantidad reingresa para el producto #{$productoId}");
                }

                $stmtFlags = $this->db->prepare("SELECT usa_serie, usa_lote FROM productos WHERE id = ?");
                $stmtFlags->execute([$productoId]);
                $flagsProducto = $stmtFlags->fetch(PDO::FETCH_ASSOC) ?: [];
                $usaSerie = !empty($flagsProducto['usa_serie']);
                $usaLote = !empty($flagsProducto['usa_lote']);
                $seriesItem = !empty($item['series']) && is_array($item['series'])
                    ? array_values(array_unique(array_map('intval', $item['series'])))
                    : [];

                if ($usaSerie) {
                    if ($cantidadDescarta > 0) {
                        throw new Exception("Los artículos con N° de serie no admiten descarte en esta devolución: usá un ajuste posterior.");
                    }
                    if (count($seriesItem) !== (int)round($cantidadTotal)) {
                        throw new Exception(
                            "El producto #{$productoId} controla serie: seleccioná exactamente "
                            . (int)round($cantidadTotal) . ' número(s) de serie.'
                        );
                    }

                    $serieModel = new Serie();
                    $loteSerie = null;
                    $seriesData = [];
                    foreach ($seriesItem as $serieId) {
                        $serie = $serieModel->find((int)$serieId);
                        if (!$serie
                            || (int)$serie['producto_id'] !== $productoId
                            || (int)$serie['remito_salida_id'] !== $remitoId
                            || ($serie['estado'] ?? '') !== 'REMITIDO'
                            || (int)($serie['activo'] ?? 0) !== 1) {
                            throw new Exception("La serie #$serieId no pertenece al remito o no está disponible para devolución.");
                        }
                        if ($loteSerie === null && !empty($serie['lote_id'])) {
                            $loteSerie = (int)$serie['lote_id'];
                        }
                        $seriesData[(int)$serieId] = $serie;
                    }
                    if ($loteSerie !== null) {
                        $item['lote_id'] = $loteSerie;
                    }
                } elseif ($usaLote) {
                    if (empty($item['lote_id'])) {
                        throw new Exception("El producto #{$productoId} controla lote: seleccioná el lote devuelto.");
                    }
                    $lote = (new Lote())->find((int)$item['lote_id']);
                    if (!$lote || (int)$lote['producto_id'] !== $productoId || (int)($lote['activo'] ?? 1) !== 1) {
                        throw new Exception("El lote seleccionado no pertenece al producto #{$productoId}.");
                    }
                }

                $monedaItem = strtoupper((string)($item['moneda_codigo'] ?? 'ARS'));
                $cotItem = (float)($item['cotizacion'] ?? $cotDefault);
                if ($cotItem <= 0) { $cotItem = $cotDefault; }
                $precioItemArs = (float)($item['precio_unitario_ars'] ?? 0);
                $precioItemUsd = (float)($item['precio_unitario_usd'] ?? 0);
                if ($precioItemArs == 0.0 && $precioItemUsd == 0.0) {
                    $precioItemArs = $monedaItem === 'USD' ? $precioUnitario * $cotItem : $precioUnitario;
                    $precioItemUsd = $monedaItem === 'USD' ? $precioUnitario : ($cotItem > 0 ? $precioUnitario / $cotItem : 0);
                }
                $subtotal = round($precioItemArs * $cantidadTotal, 2);
                $subtotalUsd = round($precioItemUsd * $cantidadTotal, 2);

                $alicuotaItem = isset($item['alicuota_iva']) && $item['alicuota_iva'] !== ''
                    ? (float)$item['alicuota_iva']
                    : null;
                if ($alicuotaItem === null) {
                    $stmtAlic = $this->db->prepare(
                        "SELECT alicuota_iva FROM remitos_salida_detalle
                         WHERE remito_id = ? AND producto_id = ? LIMIT 1"
                    );
                    $stmtAlic->execute([$remitoId, $productoId]);
                    $alicuotaItem = (float)($stmtAlic->fetchColumn() ?: 0);
                }
                $ivaItemArs = round($subtotal * $alicuotaItem / 100, 2);
                $ivaItemUsd = round($subtotalUsd * $alicuotaItem / 100, 2);

                $this->db->prepare("
                    INSERT INTO devoluciones_detalle
                        (devolucion_id, producto_id, cantidad_total, cantidad_reingresa, cantidad_descarta,
                         condicion, precio_unitario, observaciones,
                         moneda_codigo, cotizacion, cotizacion_id,
                         precio_unitario_ars, precio_unitario_usd, importe_ars, importe_usd,
                         alicuota_iva, iva_ars, iva_usd)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([
                    $devolucionId, $productoId, $cantidadTotal,
                    $cantidadReingresa, $cantidadDescarta,
                    $condicion, $precioUnitario, $observacionesItem,
                    $monedaItem, $cotItem, $cotDev['id'] ?: null,
                    $precioItemArs, $precioItemUsd, $subtotal, $subtotalUsd,
                    $alicuotaItem, $ivaItemArs, $ivaItemUsd,
                ]);

                $totalArs += $subtotal + $ivaItemArs;
                $totalUsd += $subtotalUsd + $ivaItemUsd;
                $totalIvaArs += $ivaItemArs;
                $totalIvaUsd += $ivaItemUsd;
                $totalDevolucion += $subtotal + $ivaItemArs;

if ($cantidadReingresa > 0) {
                    if ($usaSerie && !empty($seriesData)) {
                        // Un movimiento por serie para que el historial
                        // muestre el numero propio en cada fila.
                        $stmtMovSerie = $this->db->prepare("
                            INSERT INTO movimientos_stock
                            (tipo, origen, referencia_id, producto_id, cantidad, deposito_id, lote_id, serie_id, motivo, observaciones, usuario_id)
                            VALUES ('ENTRADA', 'DEVOLUCION', ?, ?, 1, ?, ?, ?, 'Reingreso por devolución', ?, ?)
                        ");
                        foreach ($seriesData as $serieId => $serie) {
                            $stmtMovSerie->execute([
                                $devolucionId, $productoId,
                                $item['deposito_id'] ?? null,
                                $serie['lote_id'] ?? null,
                                (int)$serieId,
                                'Devolución #DEV-' . str_pad($numero, 6, '0', STR_PAD_LEFT),
                                $usuarioId
                            ]);
                        }
                    } else {
                        $this->db->prepare("
                            INSERT INTO movimientos_stock
                            (tipo, origen, referencia_id, producto_id, cantidad, deposito_id, lote_id, motivo, observaciones, usuario_id)
                            VALUES ('ENTRADA', 'DEVOLUCION', ?, ?, ?, ?, ?, 'Reingreso por devolución', ?, ?)
                        ")->execute([
                            $devolucionId, $productoId, $cantidadReingresa,
                            $item['deposito_id'] ?? null,
                            $item['lote_id'] ?? null,
                            'Devolución #DEV-' . str_pad($numero, 6, '0', STR_PAD_LEFT),
                            $usuarioId
                        ]);
                    }
                }

                if ($cantidadDescarta > 0) {
                    $this->db->prepare("
                        INSERT INTO movimientos_stock
                        (tipo, origen, referencia_id, producto_id, cantidad, deposito_id, lote_id, motivo, observaciones, usuario_id)
                        VALUES ('SALIDA', 'DEVOLUCION_DESCARTE', ?, ?, ?, ?, ?, 'Descarte por devolución', ?, ?)
                    ")->execute([
                        $devolucionId, $productoId, $cantidadDescarta,
                        $item['deposito_id'] ?? null,
                        $item['lote_id'] ?? null,
                        'Descarte devolución #DEV-' . str_pad($numero, 6, '0', STR_PAD_LEFT),
                        $usuarioId
                    ]);
                }

                if ($cantidadDescarta > 0) {
                    $this->db->prepare("
                        INSERT INTO movimientos_stock
                        (tipo, origen, referencia_id, producto_id, cantidad, motivo, observaciones, usuario_id)
                        VALUES ('SALIDA', 'DEVOLUCION_DESCARTE', ?, ?, ?, 'Descarte por devolución', ?, ?)
                    ")->execute([
                        $devolucionId, $productoId, $cantidadDescarta,
                        'Descarte devolución #DEV-' . str_pad($numero, 6, '0', STR_PAD_LEFT),
                        $usuarioId
                    ]);
                }

                if ($usaSerie && !empty($seriesItem)) {
                    $serieModel = new Serie();
                    foreach ($seriesItem as $serieId) {
                        $serieModel->marcarEnDevolucion((int)$serieId, $devolucionId);
                        $serieModel->marcarDisponible((int)$serieId, $item['deposito_id'] ?? null);
                    }
                }

                $montoCreditoOriginal = $monedaItem === 'USD' ? $subtotalUsd : $subtotal;
                $cc->registrarCredito(
                    $clienteId,
                    $montoCreditoOriginal,
                    'DEVOLUCION',
                    $devolucionId,
                    $usuarioId,
                    'Devolución #DEV-' . str_pad($numero, 6, '0', STR_PAD_LEFT) . ' - ' . ($item['producto_nombre'] ?? ''),
                    $clienteNombre,
                    $monedaItem,
                    $cotItem,
                    $subtotalUsd
                );

                try {
                    $asientoAuto = new AsientoAutomatico();
                    $asientoAuto->ventaDevolucion($clienteId, $subtotal, $devolucionId, $usuarioId, $clienteNombre);
                } catch (Exception $e) {
                    error_log("Error generando asiento para devolución #{$devolucionId}: " . $e->getMessage());
                }
            }

            foreach ($reembolsos as $reembolso) {
                $metodo = $reembolso['metodo'];
                $monto = (float)$reembolso['monto'];
                $cajaBancoId = !empty($reembolso['caja_banco_id']) ? (int)$reembolso['caja_banco_id'] : null;
                $obsReembolso = $reembolso['observaciones'] ?? null;

                if ($monto <= 0) continue;

                if (in_array($metodo, ['EFECTIVO', 'TRANSFERENCIA']) && $cajaBancoId) {
                    $stmtCaja = $this->db->prepare("
                        SELECT nombre, saldo_actual FROM tesoreria_cuentas WHERE id = ? FOR UPDATE
                    ");
                    $stmtCaja->execute([$cajaBancoId]);
                    $cajaRow = $stmtCaja->fetch(PDO::FETCH_ASSOC);
                    if (!$cajaRow) {
                        throw new Exception("La caja/banco #{$cajaBancoId} no existe.");
                    }
                    $saldoCaja = (float)$cajaRow['saldo_actual'];
                    if ($saldoCaja < $monto - 0.01) {
                        throw new Exception(
                            "El saldo de «{$cajaRow['nombre']}» ($" . number_format($saldoCaja, 2, ',', '.') . ") " .
                            "no alcanza para cubrir el reembolso de $" . number_format($monto, 2, ',', '.') . " en {$metodo}."
                        );
                    }
                }

                $this->db->prepare("
                    INSERT INTO devoluciones_reembolsos
                    (devolucion_id, metodo, monto, caja_banco_id, observaciones,
                     moneda_codigo, cotizacion, monto_ars, monto_usd)
                    VALUES (?, ?, ?, ?, ?, 'ARS', ?, ?, ?)
                ")->execute([
                    $devolucionId, $metodo, $monto, $cajaBancoId, $obsReembolso,
                    $cotDefault, $monto, $cotDefault > 0 ? round($monto / $cotDefault, 2) : 0,
                ]);

                if (in_array($metodo, ['EFECTIVO', 'TRANSFERENCIA']) && $cajaBancoId) {
                    $cajaModel = new CajaBanco();
                    $cajaModel->registrarMovimiento([
                        'caja_banco_id'     => $cajaBancoId,
                        'fecha'             => date('Y-m-d'),
                        'tipo'              => 'EGRESO',
                        'monto'             => $monto,
                        'descripcion'       => "Reembolso devolución #DEV-" . str_pad($numero, 6, '0', STR_PAD_LEFT),
                        'referencia_modulo' => 'DEVOLUCIONES',
                        'referencia_tipo'   => 'REEMBOLSO',
                        'referencia_id'     => $devolucionId,
                        'usuario_id'        => $usuarioId,
                    ]);

                    try {
                        $asientoAuto = new AsientoAutomatico();
                        $asientoAuto->ventaReembolso($clienteId, $monto, $devolucionId, $usuarioId, $cajaBancoId, $clienteNombre);
                    } catch (Exception $e) {
                        error_log("Error generando asiento reembolso devolución #{$devolucionId}: " . $e->getMessage());
                    }
                }
            }

            $this->db->prepare("
                UPDATE devoluciones
                SET estado = 'PROCESADA', total_ars = ?, total_usd = ?,
                    total_neto_ars = ?, total_neto_usd = ?,
                    total_iva_ars = ?, total_iva_usd = ?
                WHERE id = ?
            ")->execute([
                round($totalArs, 2), round($totalUsd, 2),
                round($totalArs - $totalIvaArs, 2), round($totalUsd - $totalIvaUsd, 2),
                round($totalIvaArs, 2), round($totalIvaUsd, 2),
                $devolucionId,
            ]);

            $this->db->commit();
            return $devolucionId;

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('Error al crear devolución: ' . $e->getMessage() . ' - ' . __FILE__ . ':' . __LINE__);
            throw new Exception('Error al crear devolución: ' . $e->getMessage());
        }
    }

    public function anular(int $id, int $usuarioId, string $motivo): void
    {
        try {
            $this->db->beginTransaction();
            $devolucion = $this->find($id);
            if (!$devolucion) throw new Exception('Devolución no encontrada');
            if ($devolucion['estado'] === 'ANULADA') throw new Exception('La devolución ya está anulada');

            $cc = new CuentaCorrienteCliente();
            $clienteId = (int)$devolucion['cliente_id'];
            $clienteNombre = $devolucion['nombre_cliente'] ?? null;

            foreach ($devolucion['detalle'] as $item) {
                $subtotal = (float)$item['precio_unitario'] * (float)$item['cantidad_total'];

$this->db->prepare("
                    INSERT INTO movimientos_stock
                    (tipo, origen, referencia_id, producto_id, cantidad, observaciones, usuario_id)
                    VALUES ('SALIDA', 'ANULACION_DEVOLUCION', ?, ?, ?, 'Anulación devolución', ?)
                ")->execute([
                    $id, $item['producto_id'], $item['cantidad_total'],
                    'Anulación de devolución #DEV-' . str_pad($devolucion['numero'], 6, '0', STR_PAD_LEFT),
                    $usuarioId
                ]);

                if ((float)$item['cantidad_reingresa'] > 0) {
                    $this->db->prepare("
                        INSERT INTO movimientos_stock
                        (tipo, origen, referencia_id, producto_id, cantidad, observaciones, usuario_id)
                        VALUES ('SALIDA', 'ANULACION_DEVOLUCION', ?, ?, ?, 'Reverso reingreso por anulación', ?)
                    ")->execute([
                        $id, $item['producto_id'], $item['cantidad_reingresa'],
                        'Reverso reingreso devolución #DEV-' . str_pad($devolucion['numero'], 6, '0', STR_PAD_LEFT),
                        $usuarioId
                    ]);
                }

                $cc->registrarDebito(
                    $clienteId,
                    $subtotal,
                    'ANULACION_DEVOLUCION',
                    $id,
                    $usuarioId,
                    'Anulación devolución #DEV-' . str_pad($devolucion['numero'], 6, '0', STR_PAD_LEFT),
                    $clienteNombre
                );
            }

            // Las series devueltas vuelven al estado REMITIDO del remito original.
            $stmtSeriesDev = $this->db->prepare("SELECT id FROM series WHERE devolucion_id = ?");
            $stmtSeriesDev->execute([$id]);
            foreach ($stmtSeriesDev->fetchAll(PDO::FETCH_COLUMN) as $serieId) {
                $this->db->prepare("
                    UPDATE series
                    SET estado = 'REMITIDO', activo = 1, deposito_id = NULL, updated_at = NOW()
                    WHERE id = ?
                ")->execute([(int)$serieId]);
            }

            foreach ($devolucion['reembolsos'] as $reembolso) {
                if (in_array($reembolso['metodo'], ['EFECTIVO', 'TRANSFERENCIA']) && $reembolso['caja_banco_id']) {
                    $cajaModel = new CajaBanco();
                    $cajaModel->registrarMovimiento([
                        'caja_banco_id'     => $reembolso['caja_banco_id'],
                        'fecha'             => date('Y-m-d'),
                        'tipo'              => 'INGRESO',
                        'monto'             => (float)$reembolso['monto'],
                        'descripcion'       => "Reverso reembolso devolución #DEV-" . str_pad($devolucion['numero'], 6, '0', STR_PAD_LEFT),
                        'referencia_modulo' => 'DEVOLUCIONES',
                        'referencia_tipo'   => 'ANULACION_REEMBOLSO',
                        'referencia_id'     => $id,
                        'usuario_id'        => $usuarioId,
                    ]);
                }
            }

            $this->db->prepare("
                UPDATE devoluciones
                SET estado = 'ANULADA', motivo_anulacion = ?, anulado_at = NOW()
                WHERE id = ?
            ")->execute([$motivo, $id]);

            $this->db->commit();

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('Error al anular devolución: ' . $e->getMessage() . ' - ' . __FILE__ . ':' . __LINE__);
            throw new Exception('Error al anular devolución: ' . $e->getMessage());
        }
    }

    public function generarYGuardarPdf(int $id): string
    {
        $devolucion = $this->find($id);
        if (!$devolucion) throw new Exception('Devolución no encontrada');

        $html = $this->renderPdfHtml($devolucion);

        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        $dir = empresaStoragePath("devoluciones");
        if (!is_dir($dir)) mkdir($dir, 0775, true);

        $filename = "devolucion_" . str_pad($devolucion['numero'], 6, '0', STR_PAD_LEFT) . ".pdf";
        $fullPath = $dir . '/' . $filename;
        file_put_contents($fullPath, $dompdf->output());

        $hash = hash_file('sha256', $fullPath);
        $this->db->prepare("UPDATE devoluciones SET pdf_path = ?, pdf_hash = ? WHERE id = ?")
            ->execute([$fullPath, $hash, $id]);

        return $fullPath;
    }

    private function renderPdfHtml(array $devolucion): string
    {
        $empresa = ['nombre'=>'', 'cuit'=>'', 'email'=>'', 'telefono'=>'', 'direccion'=>'', 'logo'=>'', 'logo_file'=>null];
        $logo = '';
        try {
            $masterDb = Database::getMaster();
            $empRow = $masterDb->query("SELECT id, nombre, cuit, email, telefono, direccion, logo FROM tenants WHERE id = " . (int)(Auth::getTenantId() ?? 0))->fetch(PDO::FETCH_ASSOC);
            if ($empRow) {
                $empresa['nombre']    = $empRow['nombre'] ?? 'Empresa';
                $empresa['cuit']      = $empRow['cuit'] ?? '';
                $empresa['email']     = $empRow['email'] ?? '';
                $empresa['telefono']  = $empRow['telefono'] ?? '';
                $empresa['direccion'] = $empRow['direccion'] ?? '';
                $empresa['logo_file'] = $empRow['logo'] ?? null;
                if (!empty($empRow['logo'])) {
                    $logoFile = BASE_PATH . "/public/uploads/img_config/empresa_{$empRow['id']}/{$empRow['logo']}";
                    if (file_exists($logoFile)) {
                        $empresa['logo'] = 'data:image/png;base64,' . base64_encode(file_get_contents($logoFile));
                        $logo = $empresa['logo'];
                    }
                }
            }
        } catch (Exception $e) {
            error_log("[DEVOLUCION PDF] Error cargando empresa: " . $e->getMessage());
        }

        ob_start();
        require BASE_PATH . '/app/views/pdf/devolucion.php';
        return ob_get_clean();
    }

    public function search(string $q): array
    {
        if (strlen($q) < 2) return [];

        return $this->db->query("
            SELECT d.id, d.numero, d.estado, d.created_at,
                   COALESCE(c.razon_social, 'Sin cliente') AS nombre_cliente,
                   r.numero AS remito_numero
            FROM devoluciones d
            LEFT JOIN clientes c ON c.id = d.cliente_id
            LEFT JOIN remitos_salida r ON r.id = d.remito_id
            WHERE d.numero LIKE '%{$q}%'
               OR c.razon_social LIKE '%{$q}%'
            ORDER BY d.id DESC
            LIMIT 20
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
}
