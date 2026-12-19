<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/models/Numerador.php';
require_once BASE_PATH . '/app/models/Cobro.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';

/**
 * Cobranza: agrupa uno o varios pagos/cheques y los aplica a una o varias
 * deudas (remitos). El excedente queda como saldo a favor del cliente.
 *
 * La ctacte sigue siendo la fuente de verdad del saldo del cliente: cada pago
 * se registra con Cobro::registrar() (que acredita la ctacte). Esta tabla y
 * `cobranza_aplicaciones` agregan la trazabilidad de QUE deuda se pago.
 */
class Cobranza extends Model
{
    protected string $table = 'cobranzas';

    /**
     * Deudas pendientes del cliente, agrupadas por remito y moneda.
     * Descuenta aplicaciones de cobranzas, devoluciones y pagos legacy.
     */
    public function deudasCliente(int $clienteId): array
    {
        $stmt = $this->db->prepare("
            SELECT d.referencia_id AS remito_id,
                   d.cliente_id,
                   d.moneda_codigo,
                   MIN(d.fecha) AS fecha,
                   SUM(d.monto_ars) AS monto_ars,
                   SUM(d.monto_usd) AS monto_usd
            FROM cuentas_corriente_clientes d
            WHERE d.cliente_id = ?
              AND d.origen = 'REMITO'
              AND d.tipo = 'DEBITO'
            GROUP BY d.referencia_id, d.cliente_id, d.moneda_codigo
            ORDER BY MIN(d.fecha) ASC, d.referencia_id ASC
        ");
        $stmt->execute([$clienteId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            return [];
        }

        $aplicado = $this->aplicadoPorRemito($clienteId);
        $devoluciones = $this->devolucionesPorRemito($clienteId);
        $pagosLegacy = $this->pagosLegacyPorRemito($clienteId);

        $resultado = [];
        foreach ($rows as $r) {
            $remitoId = (int)$r['remito_id'];
            $moneda = strtoupper((string)$r['moneda_codigo']) === 'USD' ? 'USD' : 'ARS';
            $key = $remitoId . '|' . $moneda;

            $montoArs = (float)$r['monto_ars'];
            $montoUsd = (float)$r['monto_usd'];
            $apl = $aplicado[$key] ?? ['ars' => 0.0, 'usd' => 0.0];
            $dev = $devoluciones[$key] ?? ['ars' => 0.0, 'usd' => 0.0];
            $leg = $pagosLegacy[$key] ?? ['ars' => 0.0, 'usd' => 0.0];

            $saldoArs = round($montoArs - $apl['ars'] - $dev['ars'] - $leg['ars'], 2);
            $saldoUsd = round($montoUsd - $apl['usd'] - $dev['usd'] - $leg['usd'], 2);
            $saldo = $moneda === 'USD' ? $saldoUsd : $saldoArs;

            if ($saldo <= 0.01) {
                continue;
            }

            $resultado[] = [
                'remito_id' => $remitoId,
                'cliente_id' => (int)$r['cliente_id'],
                'fecha' => $r['fecha'],
                'moneda_codigo' => $moneda,
                'monto_ars' => $montoArs,
                'monto_usd' => $montoUsd,
                'aplicado_ars' => $apl['ars'],
                'aplicado_usd' => $apl['usd'],
                'devoluciones_ars' => $dev['ars'],
                'devoluciones_usd' => $dev['usd'],
                'saldo_ars' => $saldoArs,
                'saldo_usd' => $saldoUsd,
                'saldo' => $saldo,
            ];
        }

        return $resultado;
    }

    public function totalesDeudasCliente(int $clienteId): array
    {
        $ars = 0.0;
        $usd = 0.0;
        foreach ($this->deudasCliente($clienteId) as $d) {
            if ($d['moneda_codigo'] === 'USD') {
                $usd += $d['saldo'];
            } else {
                $ars += $d['saldo'];
            }
        }
        return ['ars' => round($ars, 2), 'usd' => round($usd, 2)];
    }

    /**
     * Registra una cobranza con uno o varios pagos y la aplica a las deudas.
     *
     * $deudas: [['remito_id'=>1,'moneda_codigo'=>'ARS','monto'=>1000,'cotizacion'=>1560], ...]
     * $pagos:  [['medio_pago'=>'Cheque','moneda_codigo'=>'ARS','monto'=>1000,'cotizacion'=>1560,'caja_banco_id'=>null,'cheque'=>[...]], ...]
     */
    public function registrar(array $data, array $deudas, array $pagos, array $retenciones = []): int
    {
        $clienteId = (int)($data['cliente_id'] ?? 0);
        $usuarioId = (int)($data['usuario_id'] ?? 0);
        $clienteNombre = $data['cliente_nombre'] ?? null;
        $fecha = $data['fecha'] ?? date('Y-m-d');

        if ($clienteId <= 0) {
            throw new Exception('Seleccione un cliente.');
        }
        if (empty($deudas)) {
            throw new Exception('Seleccione al menos una deuda a cobrar.');
        }
        if (empty($pagos)) {
            throw new Exception('Cargue al menos un medio de pago.');
        }

        $cotDoc = DocumentoBimonetario::cotizacion($data['cotizacion'] ?? null);
        $cotRef = (float)$cotDoc['valor'];
        if ($cotRef <= 0) { $cotRef = 1; }

        // Validar deudas contra el saldo actual
        $actuales = [];
        foreach ($this->deudasCliente($clienteId) as $d) {
            $actuales[$d['remito_id'] . '|' . $d['moneda_codigo']] = $d;
        }

        $aplicaciones = [];
        $totalAplicadoArs = 0.0;
        $totalAplicadoUsd = 0.0;
        $aplicadoPorMoneda = ['ARS' => 0.0, 'USD' => 0.0];

        foreach ($deudas as $deuda) {
            $remitoId = (int)($deuda['remito_id'] ?? 0);
            $moneda = strtoupper((string)($deuda['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
            $monto = round((float)($deuda['monto'] ?? 0), 2);
            $key = $remitoId . '|' . $moneda;

            if ($remitoId <= 0 || $monto <= 0) {
                continue;
            }
            if (!isset($actuales[$key])) {
                throw new Exception("La deuda del remito #{$remitoId} ({$moneda}) ya no esta pendiente.");
            }
            $disponible = (float)$actuales[$key]['saldo'];
            if ($monto > $disponible + 0.01) {
                throw new Exception(
                    "El monto aplicado al remito #{$remitoId} ({$moneda}) supera el saldo pendiente ("
                    . number_format($disponible, 2, ',', '.') . ').'
                );
            }

            $cot = (float)($deuda['cotizacion'] ?? $cotRef);
            if ($cot <= 0) { $cot = $cotRef; }
            $montoArs = $moneda === 'USD' ? round($monto * $cot, 2) : round($monto, 2);
            $montoUsd = $moneda === 'USD' ? round($monto, 2) : round($monto / $cot, 2);

            $aplicaciones[] = [
                'remito_id' => $remitoId,
                'moneda_codigo' => $moneda,
                'cotizacion' => $cot,
                'monto' => $monto,
                'monto_ars' => $montoArs,
                'monto_usd' => $montoUsd,
            ];
            $totalAplicadoArs += $montoArs;
            $totalAplicadoUsd += $montoUsd;
            $aplicadoPorMoneda[$moneda] += $monto;
        }

        if (empty($aplicaciones)) {
            throw new Exception('No hay aplicaciones validas para registrar.');
        }

        // Totales de pagos por moneda (antes de crear nada)
        $pagosPorMoneda = ['ARS' => 0.0, 'USD' => 0.0];
        foreach ($pagos as $p) {
            $moneda = strtoupper((string)($p['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
            $pagosPorMoneda[$moneda] += round((float)($p['monto'] ?? 0), 2);
        }
        foreach (['ARS', 'USD'] as $moneda) {
            if ($aplicadoPorMoneda[$moneda] > $pagosPorMoneda[$moneda] + 0.01) {
                throw new Exception(
                    "Lo aplicado en {$moneda} (" . number_format($aplicadoPorMoneda[$moneda], 2, ',', '.')
                    . ") supera lo cobrado en {$moneda} ("
                    . number_format($pagosPorMoneda[$moneda], 2, ',', '.') . ').'
                );
            }
        }

        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $numData = (new Numerador())->siguienteConFormato('COBRANZA');
            $numero = (int)$numData['numero'];

            $stmt = $this->db->prepare("
                INSERT INTO cobranzas
                    (numero, punto_venta, numero_formateado, cliente_id, cliente_nombre, fecha, moneda_codigo, cotizacion,
                     total_ars, total_usd, total_aplicado_ars, total_aplicado_usd,
                     saldo_favor_ars, saldo_favor_usd, estado, observaciones, usuario_id)
                VALUES (?, ?, ?, ?, ?, ?, 'ARS', ?, 0, 0, 0, 0, 0, 0, 'CONFIRMADA', ?, ?)
            ");
            $stmt->execute([
                $numero,
                (int)$numData['punto_venta'],
                $numData['formateado'],
                $clienteId,
                $clienteNombre,
                $fecha,
                $cotRef,
                trim((string)($data['observaciones'] ?? '')) ?: null,
                $usuarioId,
            ]);
            $cobranzaId = (int)$this->db->lastInsertId();

            $cobroModel = new Cobro();
            $pagoIds = [];
            $totalPagosArs = 0.0;
            $totalPagosUsd = 0.0;

            foreach ($pagos as $pago) {
                $moneda = strtoupper((string)($pago['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
                $monto = round((float)($pago['monto'] ?? 0), 2);
                if ($monto <= 0) continue;

                $cotPago = (float)($pago['cotizacion'] ?? $cotRef);
                if ($cotPago <= 0) { $cotPago = $cotRef; }

                $pagoId = $cobroModel->registrar([
                    'cliente_id' => $clienteId,
                    'cliente_nombre' => $clienteNombre,
                    'monto' => $monto,
                    'moneda_codigo' => $moneda,
                    'cotizacion' => $cotPago,
                    'medio_pago' => $pago['medio_pago'] ?? 'EFECTIVO',
                    'caja_banco_id' => $pago['caja_banco_id'] ?? null,
                    'observaciones' => $pago['observaciones'] ?? ('Cobranza #' . $numero),
                    'usuario_id' => $usuarioId,
                    'cobranza_id' => $cobranzaId,
                    'cheque' => $pago['cheque'] ?? null,
                ], true);

                $pagoIds[] = $pagoId;
                $totalPagosArs += $moneda === 'USD' ? $monto * $cotPago : $monto;
                $totalPagosUsd += $moneda === 'USD' ? $monto : $monto / $cotPago;
            }

            if (empty($pagoIds)) {
                throw new Exception('No se pudo registrar ningun pago de la cobranza.');
            }

            // Retenciones/impuestos informados (opcional)
            if (!empty($retenciones)) {
                $stmtRet = $this->db->prepare("
                    INSERT INTO retenciones
                        (pago_id, cliente_id, regimen_id, jurisdiccion_id, numero_certificado,
                         fecha, base_imponible, alicuota, importe, moneda_codigo, cotizacion,
                         importe_ars, importe_usd, usuario_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                foreach ($retenciones as $ret) {
                    $regimenId = (int)($ret['regimen_id'] ?? 0);
                    $importe = round((float)($ret['importe'] ?? 0), 2);
                    if ($regimenId <= 0 || $importe <= 0) {
                        continue;
                    }
                    $monedaRet = strtoupper((string)($ret['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
                    $cotRet = (float)($ret['cotizacion'] ?? $cotRef);
                    if ($cotRet <= 0) { $cotRet = $cotRef; }
                    $importeArs = $monedaRet === 'USD' ? round($importe * $cotRet, 2) : $importe;
                    $importeUsd = $monedaRet === 'USD' ? $importe : round($importe / $cotRet, 2);
                    $stmtRet->execute([
                        $pagoIds[0],
                        $clienteId,
                        $regimenId,
                        !empty($ret['jurisdiccion_id']) ? (int)$ret['jurisdiccion_id'] : null,
                        trim((string)($ret['numero_certificado'] ?? '')) ?: null,
                        $fecha,
                        round((float)($ret['base_imponible'] ?? $importe), 2),
                        round((float)($ret['alicuota'] ?? 0), 3),
                        $importe,
                        $monedaRet,
                        $cotRet,
                        $importeArs,
                        $importeUsd,
                        $usuarioId,
                    ]);
                }
            }

            $stmtApl = $this->db->prepare("
                INSERT INTO cobranza_aplicaciones
                    (cobranza_id, pago_id, cliente_id, remito_id, tipo, moneda_codigo, cotizacion,
                     monto, monto_ars, monto_usd, activo, usuario_id)
                VALUES (?, ?, ?, ?, 'REMITO', ?, ?, ?, ?, ?, 1, ?)
            ");
            foreach ($aplicaciones as $a) {
                $stmtApl->execute([
                    $cobranzaId,
                    $pagoIds[0],
                    $clienteId,
                    $a['remito_id'],
                    $a['moneda_codigo'],
                    $a['cotizacion'],
                    $a['monto'],
                    $a['monto_ars'],
                    $a['monto_usd'],
                    $usuarioId,
                ]);
            }

            // Excedente por moneda -> saldo a favor
            $favorArs = round($pagosPorMoneda['ARS'] - $aplicadoPorMoneda['ARS'], 2);
            $favorUsd = round($pagosPorMoneda['USD'] - $aplicadoPorMoneda['USD'], 2);
            $stmtFavor = $this->db->prepare("
                INSERT INTO cobranza_aplicaciones
                    (cobranza_id, pago_id, cliente_id, remito_id, tipo, moneda_codigo, cotizacion,
                     monto, monto_ars, monto_usd, activo, usuario_id)
                VALUES (?, ?, ?, NULL, 'SALDO_FAVOR', ?, ?, ?, ?, ?, 1, ?)
            ");
            if ($favorArs > 0.01) {
                $stmtFavor->execute([
                    $cobranzaId, $pagoIds[0], $clienteId, 'ARS', $cotRef,
                    $favorArs, $favorArs, round($favorArs / $cotRef, 2), $usuarioId,
                ]);
            }
            if ($favorUsd > 0.01) {
                $stmtFavor->execute([
                    $cobranzaId, $pagoIds[0], $clienteId, 'USD', $cotRef,
                    $favorUsd, round($favorUsd * $cotRef, 2), $favorUsd, $usuarioId,
                ]);
            }

            $this->db->prepare("
                UPDATE cobranzas
                SET total_ars = ?, total_usd = ?,
                    total_aplicado_ars = ?, total_aplicado_usd = ?,
                    saldo_favor_ars = ?, saldo_favor_usd = ?
                WHERE id = ?
            ")->execute([
                round($totalPagosArs, 2), round($totalPagosUsd, 2),
                round($totalAplicadoArs, 2), round($totalAplicadoUsd, 2),
                $favorArs, $favorUsd, $cobranzaId,
            ]);

            if (!$inTransaction) {
                $this->db->commit();
            }
            return $cobranzaId;
        } catch (Exception $e) {
            if (!$inTransaction) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function all(): array
    {
        $rows = $this->db->query("
            SELECT c.*, COALESCE(cl.razon_social, c.cliente_nombre) AS cliente
            FROM cobranzas c
            LEFT JOIN clientes cl ON cl.id = c.cliente_id
            ORDER BY c.fecha DESC, c.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $numerador = new Numerador();
        foreach ($rows as &$row) {
            if (empty($row['numero_formateado'])) {
                $row['numero_formateado'] = $numerador->formatear(
                    'COBRANZA',
                    (int)$row['numero'],
                    !empty($row['punto_venta']) ? (int)$row['punto_venta'] : null
                );
            }
        }
        unset($row);
        return $rows;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT c.*, COALESCE(cl.razon_social, c.cliente_nombre) AS cliente
            FROM cobranzas c
            LEFT JOIN clientes cl ON cl.id = c.cliente_id
            WHERE c.id = ?
        ");
        $stmt->execute([$id]);
        $cobranza = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$cobranza) return null;

        if (empty($cobranza['numero_formateado'])) {
            $cobranza['numero_formateado'] = (new Numerador())->formatear(
                'COBRANZA',
                (int)$cobranza['numero'],
                !empty($cobranza['punto_venta']) ? (int)$cobranza['punto_venta'] : null
            );
        }

        $stmt = $this->db->prepare("
            SELECT p.*, ch.numero AS cheque_numero, ch.banco AS cheque_banco,
                   ch.estado AS cheque_estado, ch.fecha_vencimiento AS cheque_vencimiento
            FROM pagos p
            LEFT JOIN cheques ch ON ch.pago_id = p.id
            WHERE p.cobranza_id = ?
            ORDER BY p.id
        ");
        $stmt->execute([$id]);
        $cobranza['pagos'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare("
            SELECT a.*, r.numero AS remito_numero
            FROM cobranza_aplicaciones a
            LEFT JOIN remitos_salida r ON r.id = a.remito_id
            WHERE a.cobranza_id = ?
            ORDER BY a.tipo DESC, a.id
        ");
        $stmt->execute([$id]);
        $cobranza['aplicaciones'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $cobranza;
    }

    public function anular(int $id, int $usuarioId, string $motivo): void
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new Exception('Indique el motivo de anulacion.');
        }

        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("SELECT * FROM cobranzas WHERE id = ? FOR UPDATE");
            $stmt->execute([$id]);
            $cobranza = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$cobranza) {
                throw new Exception('Cobranza no encontrada.');
            }
            if ($cobranza['estado'] === 'ANULADA') {
                throw new Exception('La cobranza ya esta anulada.');
            }

            $stmtPagos = $this->db->prepare("SELECT id FROM pagos WHERE cobranza_id = ? AND (anulado IS NULL OR anulado = 0)");
            $stmtPagos->execute([$id]);
            $pagos = $stmtPagos->fetchAll(PDO::FETCH_COLUMN);

            $cobroModel = new Cobro();
            foreach ($pagos as $pagoId) {
                $cobroModel->anular((int)$pagoId, $usuarioId);
            }

            $this->db->prepare("UPDATE cobranza_aplicaciones SET activo = 0 WHERE cobranza_id = ?")->execute([$id]);
            $this->db->prepare("
                UPDATE cobranzas
                SET estado = 'ANULADA', anulada_at = NOW(), anulado_por = ?, motivo_anulacion = ?
                WHERE id = ?
            ")->execute([$usuarioId, $motivo, $id]);

            if (!$inTransaction) {
                $this->db->commit();
            }
        } catch (Exception $e) {
            if (!$inTransaction) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function aplicadoPorRemito(int $clienteId): array
    {
        $stmt = $this->db->prepare("
            SELECT remito_id, moneda_codigo,
                   COALESCE(SUM(monto_ars), 0) AS ars,
                   COALESCE(SUM(monto_usd), 0) AS usd
            FROM cobranza_aplicaciones
            WHERE cliente_id = ? AND activo = 1 AND tipo = 'REMITO' AND remito_id IS NOT NULL
            GROUP BY remito_id, moneda_codigo
        ");
        $stmt->execute([$clienteId]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(int)$r['remito_id'] . '|' . strtoupper($r['moneda_codigo'])] = [
                'ars' => (float)$r['ars'],
                'usd' => (float)$r['usd'],
            ];
        }
        return $out;
    }

    private function devolucionesPorRemito(int $clienteId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT dv.remito_id, dd.moneda_codigo,
                       COALESCE(SUM(dd.importe_ars), 0) AS ars,
                       COALESCE(SUM(dd.importe_usd), 0) AS usd
                FROM devoluciones dv
                JOIN devoluciones_detalle dd ON dd.devolucion_id = dv.id
                WHERE dv.cliente_id = ? AND dv.estado != 'ANULADA'
                GROUP BY dv.remito_id, dd.moneda_codigo
            ");
            $stmt->execute([$clienteId]);
            $out = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $out[(int)$r['remito_id'] . '|' . strtoupper($r['moneda_codigo'])] = [
                    'ars' => (float)$r['ars'],
                    'usd' => (float)$r['usd'],
                ];
            }
            return $out;
        } catch (Throwable $e) {
            return [];
        }
    }

    private function pagosLegacyPorRemito(int $clienteId): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT remito_id, moneda_codigo,
                       COALESCE(SUM(monto_ars), 0) AS ars,
                       COALESCE(SUM(monto_usd), 0) AS usd
                FROM pagos
                WHERE cliente_id = ?
                  AND remito_id IS NOT NULL
                  AND (anulado IS NULL OR anulado = 0)
                  AND cobranza_id IS NULL
                GROUP BY remito_id, moneda_codigo
            ");
            $stmt->execute([$clienteId]);
            $out = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $out[(int)$r['remito_id'] . '|' . strtoupper($r['moneda_codigo'])] = [
                    'ars' => (float)$r['ars'],
                    'usd' => (float)$r['usd'],
                ];
            }
            return $out;
        } catch (Throwable $e) {
            return [];
        }
    }
}