<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/models/Numerador.php';
require_once BASE_PATH . '/app/models/CajaBanco.php';
require_once BASE_PATH . '/app/models/AsientoContable.php';
require_once BASE_PATH . '/app/helpers/AsientoAutomatico.php';

/**
 * Ordenes de pago a proveedores.
 *
 * Documento formal de pago de una factura de compra:
 * BORRADOR -> APROBADA -> PAGADA (o ANULADA).
 *
 * Al PAGAR genera el asiento (Debe 2100 Proveedores / Haber Caja) y el
 * egreso en la caja o banco elegida. La anulacion de una orden pagada
 * revierte asiento y caja. El saldo de la factura se calcula como
 * total facturado menos ordenes en APROBADA o PAGADA.
 */
class OrdenPago extends Model
{
    public const ESTADOS = [
        'BORRADOR' => 'Borrador',
        'APROBADA' => 'Aprobada',
        'PAGADA'   => 'Pagada',
        'ANULADA'  => 'Anulada',
    ];

    public const TRANSICIONES = [
        'BORRADOR' => ['APROBADA', 'ANULADA'],
        'APROBADA' => ['PAGADA', 'ANULADA'],
        'PAGADA'   => ['ANULADA'],
        'ANULADA'  => [],
    ];

    private Numerador $numerador;
    private CajaBanco $cajaModel;
    private AsientoContable $asientoModel;
    private AsientoAutomatico $asientoAuto;

    public function __construct()
    {
        parent::__construct();
        $this->numerador = new Numerador();
        $this->cajaModel = new CajaBanco();
        $this->asientoModel = new AsientoContable();
        $this->asientoAuto = new AsientoAutomatico();
    }

    public function all(array $filtros = []): array
    {
        $where = [];
        $params = [];

        $estado = strtoupper(trim((string)($filtros['estado'] ?? '')));
        if ($estado !== '' && isset(self::ESTADOS[$estado])) {
            $where[] = 'op.estado = ?';
            $params[] = $estado;
        }

        $proveedorId = (int)($filtros['proveedor_id'] ?? 0);
        if ($proveedorId > 0) {
            $where[] = 'op.proveedor_id = ?';
            $params[] = $proveedorId;
        }

        $texto = trim((string)($filtros['texto'] ?? ''));
        if ($texto !== '') {
            $like = '%' . $texto . '%';
            $where[] = '(p.razon_social LIKE ? OR fc.numero LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }

        $desde = trim((string)($filtros['desde'] ?? ''));
        if ($desde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $where[] = 'op.fecha >= ?';
            $params[] = $desde;
        }

        $hasta = trim((string)($filtros['hasta'] ?? ''));
        if ($hasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
            $where[] = 'op.fecha <= ?';
            $params[] = $hasta;
        }

        $sql = "
            SELECT op.*,
                   p.razon_social AS proveedor_nombre,
                   fc.numero AS factura_numero,
                   fc.tipo_fiscal AS factura_tipo,
                   fc.fecha_factura,
                   fc.monto_total AS factura_total,
                   fc.monto_base AS factura_base,
                   fc.monto_iva AS factura_iva,
                   cb.nombre AS caja_nombre,
                   u.nombre AS usuario_nombre
            FROM ordenes_pago op
            LEFT JOIN proveedores p ON p.id = op.proveedor_id
            LEFT JOIN facturas_compra fc ON fc.id = op.factura_compra_id
            LEFT JOIN tesoreria_cuentas cb ON cb.id = op.caja_banco_id
            LEFT JOIN users u ON u.id = op.usuario_id
        ";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY op.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT op.*,
                   p.razon_social AS proveedor_nombre,
                   p.cuit AS proveedor_cuit,
                   fc.numero AS factura_numero,
                   fc.tipo_fiscal AS factura_tipo,
                   fc.fecha_factura,
                   fc.monto_total AS factura_total,
                   fc.monto_base AS factura_base,
                   fc.monto_iva AS factura_iva,
                   fc.orden_compra_id,
                   cb.nombre AS caja_nombre,
                   u.nombre AS usuario_nombre
            FROM ordenes_pago op
            LEFT JOIN proveedores p ON p.id = op.proveedor_id
            LEFT JOIN facturas_compra fc ON fc.id = op.factura_compra_id
            LEFT JOIN tesoreria_cuentas cb ON cb.id = op.caja_banco_id
            LEFT JOIN users u ON u.id = op.usuario_id
            WHERE op.id = ?
        ");
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Saldo disponible de una factura para nuevas ordenes de pago:
     * total factura menos ordenes en APROBADA o PAGADA.
     */
    public function saldoFactura(int $facturaId): float
    {
        $stmt = $this->db->prepare("
            SELECT CASE WHEN COALESCE(fc.clase_comprobante,'FACTURA') = 'FACTURA' THEN
                (fc.monto_total
                 - COALESCE((SELECT SUM(op.monto) FROM ordenes_pago op
                             WHERE op.factura_compra_id = fc.id AND op.estado IN ('APROBADA','PAGADA')), 0)
                 - COALESCE((SELECT SUM(CASE WHEN n.clase_comprobante = 'NOTA_CREDITO' THEN n.monto_total
                                             WHEN n.clase_comprobante = 'NOTA_DEBITO' THEN -n.monto_total
                                             ELSE 0 END)
                             FROM facturas_compra n
                             WHERE n.factura_original_id = fc.id AND n.estado = 'REGISTRADA'), 0)
                ) ELSE 0 END AS saldo
            FROM facturas_compra fc
            WHERE fc.id = ?
        ");
        $stmt->execute([$facturaId]);
        return (float)($stmt->fetchColumn() ?: 0);
    }

    /**
     * Saldo de la factura sin contar una orden de pago propia. Se usa al
     * pagar: el monto de la orden ya esta comprometido dentro de ese saldo,
     * asi que no puede chocar contra si misma.
     */
    public function saldoFacturaExcluyendo(int $facturaId, int $excluirOrdenId): float
    {
        $stmt = $this->db->prepare("
            SELECT CASE WHEN COALESCE(fc.clase_comprobante,'FACTURA') = 'FACTURA' THEN
                (fc.monto_total
                 - COALESCE((SELECT SUM(op.monto) FROM ordenes_pago op
                             WHERE op.factura_compra_id = fc.id
                               AND op.estado IN ('APROBADA','PAGADA')
                               AND op.id != ?), 0)
                 - COALESCE((SELECT SUM(CASE WHEN n.clase_comprobante = 'NOTA_CREDITO' THEN n.monto_total
                                             WHEN n.clase_comprobante = 'NOTA_DEBITO' THEN -n.monto_total
                                             ELSE 0 END)
                             FROM facturas_compra n
                             WHERE n.factura_original_id = fc.id AND n.estado = 'REGISTRADA'), 0)
                ) ELSE 0 END AS saldo
            FROM facturas_compra fc
            WHERE fc.id = ?
        ");
        $stmt->execute([$excluirOrdenId, $facturaId]);
        return (float)($stmt->fetchColumn() ?: 0);
    }

    /**
     * Facturas con saldo pendiente, para el formulario de nueva orden de pago.
     */
    public function facturasConSaldo(): array
    {
        return $this->db->query("
            SELECT fc.id,
                   fc.numero,
                   fc.tipo_fiscal,
                   fc.fecha_factura,
                   fc.monto_total,
                   fc.monto_base,
                   fc.monto_iva,
                   p.razon_social AS proveedor_nombre,
                   COALESCE((SELECT SUM(op.monto) FROM ordenes_pago op
                             WHERE op.factura_compra_id = fc.id AND op.estado IN ('APROBADA','PAGADA')), 0) AS comprometido,
                   (fc.monto_total
                    - COALESCE((SELECT SUM(op.monto) FROM ordenes_pago op
                                WHERE op.factura_compra_id = fc.id AND op.estado IN ('APROBADA','PAGADA')), 0)
                    - COALESCE((SELECT SUM(CASE WHEN n.clase_comprobante = 'NOTA_CREDITO' THEN n.monto_total
                                                WHEN n.clase_comprobante = 'NOTA_DEBITO' THEN -n.monto_total
                                                ELSE 0 END)
                                FROM facturas_compra n
                                WHERE n.factura_original_id = fc.id AND n.estado = 'REGISTRADA'), 0)
                   ) AS saldo
            FROM facturas_compra fc
            JOIN proveedores p ON p.id = fc.proveedor_id
            WHERE fc.estado = 'REGISTRADA'
              AND COALESCE(fc.clase_comprobante,'FACTURA') = 'FACTURA'
            HAVING saldo > 0.009
            ORDER BY fc.fecha_factura ASC, fc.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crea la orden de pago en BORRADOR con numerador ORDEN_PAGO.
     */
    public function crear(array $data, int $usuarioId): int
    {
        $facturaId = (int)($data['factura_compra_id'] ?? 0);
        $monto = (float)($data['monto'] ?? 0);
        $fecha = trim((string)($data['fecha'] ?? ''));
        $medioPago = strtoupper(trim((string)($data['medio_pago'] ?? 'TRANSFERENCIA')));

        if (!in_array($medioPago, ['EFECTIVO', 'TRANSFERENCIA', 'TARJETA_CREDITO', 'TARJETA_DEBITO', 'CHEQUE', 'OTRO'], true)) {
            $medioPago = 'TRANSFERENCIA';
        }

        if ($facturaId <= 0) {
            throw new Exception('Seleccione la factura a pagar.');
        }
        if ($monto <= 0) {
            throw new Exception('El monto debe ser mayor a cero.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new Exception('Ingrese la fecha de la orden de pago.');
        }

        $stmt = $this->db->prepare("
            SELECT fc.proveedor_id, fc.estado, fc.monto_total,
                   fc.moneda, fc.moneda_codigo, fc.cotizacion,
                   COALESCE(fc.clase_comprobante,'FACTURA') AS clase_comprobante
            FROM facturas_compra fc
            WHERE fc.id = ?
        ");
        $stmt->execute([$facturaId]);
        $factura = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$factura) {
            throw new Exception('La factura no existe.');
        }
        if ($factura['estado'] !== 'REGISTRADA') {
            throw new Exception('La factura está anulada.');
        }
        if (strtoupper((string)$factura['clase_comprobante']) !== 'FACTURA') {
            throw new Exception('Las notas de crédito/débito no se pagan mediante orden de pago: se imputan a la factura original.');
        }

        $saldo = $this->saldoFactura($facturaId);
        if ($monto > $saldo + 0.009) {
            throw new Exception('El monto ($ ' . number_format($monto, 2, ',', '.') . ') excede el saldo de la factura ($ ' . number_format($saldo, 2, ',', '.') . ').');
        }

        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $numero = $this->numerador->siguiente('ORDEN_PAGO');

            $monedaCodigo = strtoupper((string)($factura['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
            $cotizacion = (float)($factura['cotizacion'] ?? 1);
            if ($cotizacion <= 0) { $cotizacion = 1; }
            $montoArs = $monedaCodigo === 'USD' ? round($monto * $cotizacion, 2) : round($monto, 2);
            $montoUsd = $monedaCodigo === 'USD' ? round($monto, 2) : round($monto / $cotizacion, 2);

            $stmt = $this->db->prepare("
                INSERT INTO ordenes_pago
                    (numero, proveedor_id, factura_compra_id, monto, medio_pago, fecha,
                     estado, observaciones, usuario_id,
                     moneda_codigo, cotizacion, monto_ars, monto_usd, neto_pagado_ars, neto_pagado_usd)
                VALUES (?, ?, ?, ?, ?, ?, 'BORRADOR', ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $numero,
                (int)$factura['proveedor_id'],
                $facturaId,
                $monto,
                $medioPago,
                $fecha,
                trim((string)($data['observaciones'] ?? '')) ?: null,
                $usuarioId,
                $monedaCodigo, $cotizacion, $montoArs, $montoUsd, $montoArs, $montoUsd,
            ]);
            $ordenId = (int)$this->db->lastInsertId();

            if (!$inTransaction) {
                $this->db->commit();
            }
            return $ordenId;
        } catch (Exception $e) {
            if (!$inTransaction) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cambia el estado aplicando los efectos financieros.
     */
    public function cambiarEstado(int $id, string $estado, array $context = []): void
    {
        $estado = strtoupper(trim($estado));
        if (!isset(self::ESTADOS[$estado])) {
            throw new Exception('Estado de orden de pago inválido.');
        }

        $stmt = $this->db->prepare("SELECT * FROM ordenes_pago WHERE id = ? FOR UPDATE");
        $stmt->execute([$id]);
        $orden = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$orden) {
            throw new Exception('Orden de pago no encontrada.');
        }

        $estadoAnterior = strtoupper((string)$orden['estado']);
        if ($estadoAnterior === $estado) {
            return;
        }

        $permitidos = self::TRANSICIONES[$estadoAnterior] ?? [];
        if (!in_array($estado, $permitidos, true)) {
            throw new Exception('No se puede pasar de "' . (self::ESTADOS[$estadoAnterior] ?? $estadoAnterior) . '" a "' . (self::ESTADOS[$estado] ?? $estado) . '".');
        }

        $usuarioId = (int)($context['usuario_id'] ?? $_SESSION['user_id'] ?? 0);
        if ($usuarioId <= 0) {
            throw new Exception('No se pudo identificar al usuario.');
        }

        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }

        try {
            if ($estado === 'PAGADA') {
                $this->pagar($orden, $context, $usuarioId);
            } elseif ($estado === 'APROBADA') {
                $this->db->prepare("
                    UPDATE ordenes_pago
                    SET estado = 'APROBADA', aprobada_at = ?, aprobado_por = ?
                    WHERE id = ?
                ")->execute([date('Y-m-d H:i:s'), $usuarioId, $id]);
            } elseif ($estado === 'ANULADA') {
                if ($estadoAnterior === 'PAGADA') {
                    $this->revertirPago($orden, $usuarioId);
                }
                $this->db->prepare("UPDATE ordenes_pago SET estado = 'ANULADA' WHERE id = ?")
                    ->execute([$id]);
            }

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

    /**
     * Ejecuta el pago: asiento (Debe Proveedores / Haber Caja) + egreso de caja.
     */
    private function pagar(array $orden, array $context, int $usuarioId): void
    {
        $id = (int)$orden['id'];
        $cajaBancoId = (int)($context['caja_banco_id'] ?? 0);
        if ($cajaBancoId <= 0) {
            throw new Exception('Seleccione la caja o banco desde la que se paga.');
        }

        $caja = $this->cajaModel->findById($cajaBancoId);
        if (!$caja || empty($caja['activa'])) {
            throw new Exception('La caja o banco seleccionada no es válida.');
        }

        $fecha = trim((string)($context['fecha_pago'] ?? '')) ?: date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new Exception('La fecha de pago no es válida.');
        }

        // El saldo puede haber cambiado desde la creacion: la factura pudo
        // recibir otras ordenes de pago. El monto propio no se cuenta porque
        // ya esta comprometido dentro del saldo.
        $saldo = $this->saldoFacturaExcluyendo((int)$orden['factura_compra_id'], $id);
        if ((float)$orden['monto'] > $saldo + 0.009) {
            throw new Exception('El saldo de la factura ya no cubre esta orden de pago ($ ' . number_format($saldo, 2, ',', '.') . ').');
        }

        $procesadas = $this->procesarRetencionesPago($orden, $context, $fecha, $usuarioId);

        $resultado = $this->asientoAuto->ordenPagoPagada($orden, $cajaBancoId, $usuarioId, $fecha, $procesadas);

        $montoUsd = (float)($orden['monto_usd'] ?? 0);
        if ($montoUsd <= 0 && strtoupper((string)($orden['moneda_codigo'] ?? 'ARS')) !== 'USD') {
            $montoUsd = round((float)$orden['monto'] / max(0.000001, (float)($orden['cotizacion'] ?? 1)), 2);
        }
        $netoPagadoArs = round((float)($orden['monto_ars'] ?? $orden['monto']) - $procesadas['total_ars'], 2);
        $netoPagadoUsd = round($montoUsd - $procesadas['total_usd'], 2);

        $this->db->prepare("
            UPDATE ordenes_pago
            SET estado = 'PAGADA',
                fecha_pago = ?,
                caja_banco_id = ?,
                asiento_id = ?,
                movimiento_caja_id = ?,
                retenciones_total_ars = ?,
                retenciones_total_usd = ?,
                neto_pagado_ars = ?,
                neto_pagado_usd = ?
            WHERE id = ?
        ")->execute([
            $fecha . ' 00:00:00', $cajaBancoId, $resultado['asiento_id'], $resultado['movimiento_id'],
            $procesadas['total_ars'], $procesadas['total_usd'], $netoPagadoArs, $netoPagadoUsd, $id,
        ]);
    }

    /**
     * Procesa retenciones/percepciones practicadas al pagar una orden:
     * valida, calcula, inserta en `retenciones` y emite el certificado.
     *
     * @return array{items:array,total_ars:float,total_usd:float,ret_ars:float,ret_usd:float,perc_ars:float,perc_usd:float}
     */
    private function procesarRetencionesPago(array $orden, array $context, string $fecha, int $usuarioId): array
    {
        $resultado = [
            'items' => [], 'total_ars' => 0.0, 'total_usd' => 0.0,
            'ret_ars' => 0.0, 'ret_usd' => 0.0, 'perc_ars' => 0.0, 'perc_usd' => 0.0,
        ];
        $input = $context['retenciones'] ?? [];
        if (!is_array($input) || empty($input)) {
            return $resultado;
        }

        $ordenId = (int)$orden['id'];
        $proveedorId = (int)$orden['proveedor_id'];
        $moneda = strtoupper((string)($orden['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
        $cotizacion = (float)($orden['cotizacion'] ?? 1);
        if ($cotizacion <= 0) { $cotizacion = 1; }
        $montoOrden = (float)$orden['monto'];

        $preparadas = [];
        $totalMoneda = 0.0;
        foreach ($input as $r) {
            if (!is_array($r)) { continue; }
            $regimenId = (int)($r['regimen_id'] ?? 0);
            if ($regimenId <= 0) { continue; }
            $st = $this->db->prepare("SELECT * FROM regimenes_retencion WHERE id = ? AND activo = 1");
            $st->execute([$regimenId]);
            $reg = $st->fetch(PDO::FETCH_ASSOC);
            if (!$reg) {
                throw new Exception('Régimen de retención/percepción no encontrado o inactivo (#' . $regimenId . ').');
            }
            $base = (float)($r['base_imponible'] ?? 0);
            $ali = (isset($r['alicuota']) && $r['alicuota'] !== '') ? (float)$r['alicuota'] : (float)$reg['alicuota'];
            $minimo = (float)($reg['minimo_no_imponible'] ?? 0);
            $baseCalc = max(0, $base - $minimo);
            $importe = (isset($r['importe']) && $r['importe'] !== '') ? (float)$r['importe'] : 0.0;
            if ($importe <= 0) {
                $importe = round($baseCalc * max(0, $ali) / 100, 2);
            }
            if ($importe <= 0) { continue; }
            if ($base <= 0) {
                throw new Exception('Indique la base imponible de la retención/percepción del régimen ' . $reg['nombre'] . '.');
            }
            if ($ali < 0 || $ali > 100) {
                throw new Exception('Alícuota inválida para el régimen ' . $reg['nombre'] . '.');
            }
            $totalMoneda += $importe;
            if ($totalMoneda > $montoOrden + 0.009) {
                throw new Exception('La suma de retenciones/percepciones ($ ' . number_format($totalMoneda, 2, ',', '.') . ') supera el monto de la orden ($ ' . number_format($montoOrden, 2, ',', '.') . ').');
            }
            $tipo = strtoupper((string)$reg['tipo']) === 'PERCEPCION' ? 'PERCEPCION' : 'RETENCION';
            $importeArs = $moneda === 'USD' ? round($importe * $cotizacion, 2) : round($importe, 2);
            $importeUsd = $moneda === 'USD' ? round($importe, 2) : round($importe / $cotizacion, 2);
            $preparadas[] = [
                'regimen' => $reg,
                'tipo' => $tipo,
                'base' => $base,
                'alicuota' => $ali,
                'minimo' => $minimo,
                'importe' => $importe,
                'importe_ars' => $importeArs,
                'importe_usd' => $importeUsd,
                'jurisdiccion_id' => !empty($r['jurisdiccion_id']) ? (int)$r['jurisdiccion_id'] : (!empty($reg['jurisdiccion_id']) ? (int)$reg['jurisdiccion_id'] : null),
                'observaciones' => trim((string)($r['observaciones'] ?? '')) ?: null,
            ];
        }
        if (empty($preparadas)) {
            return $resultado;
        }

        $stRet = $this->db->prepare("
            INSERT INTO retenciones
                (pago_id, orden_pago_id, proveedor_id, cliente_id, regimen_id, tipo,
                 regimen_codigo, regimen_nombre, jurisdiccion_id, numero_certificado,
                 fecha, base_imponible, alicuota, importe, moneda_codigo, cotizacion,
                 importe_ars, importe_usd, estado, observaciones, usuario_id)
            VALUES (NULL, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'EMITIDA', ?, ?)
        ");
        $stCert = $this->db->prepare("
            INSERT INTO certificados_retencion
                (numero, numero_formateado, tipo, retencion_id, orden_pago_id, proveedor_id,
                 regimen_id, jurisdiccion_id, fecha, base_imponible, alicuota, importe,
                 moneda_codigo, cotizacion, importe_ars, importe_usd, estado, usuario_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'EMITIDO', ?)
        ");

        $items = [];
        foreach ($preparadas as $p) {
            $reg = $p['regimen'];
            $num = $this->numerador->siguienteConFormato('CERTIFICADO_RETENCION');
            $stRet->execute([
                $ordenId, $proveedorId, (int)$reg['id'], $p['tipo'],
                (string)$reg['codigo'], (string)$reg['nombre'], $p['jurisdiccion_id'],
                $num['formateado'], $fecha, $p['base'], $p['alicuota'], $p['importe'],
                $moneda, $cotizacion, $p['importe_ars'], $p['importe_usd'],
                $p['observaciones'], $usuarioId,
            ]);
            $retencionId = (int)$this->db->lastInsertId();
            $stCert->execute([
                $num['numero'], $num['formateado'], $p['tipo'], $retencionId, $ordenId, $proveedorId,
                (int)$reg['id'], $p['jurisdiccion_id'], $fecha, $p['base'], $p['alicuota'], $p['importe'],
                $moneda, $cotizacion, $p['importe_ars'], $p['importe_usd'], $usuarioId,
            ]);
            $certificadoId = (int)$this->db->lastInsertId();
            $p['retencion_id'] = $retencionId;
            $p['certificado_id'] = $certificadoId;
            $p['numero_certificado'] = $num['formateado'];
            $items[] = $p;

            $resultado['total_ars'] += $p['importe_ars'];
            $resultado['total_usd'] += $p['importe_usd'];
            if ($p['tipo'] === 'RETENCION') {
                $resultado['ret_ars'] += $p['importe_ars'];
                $resultado['ret_usd'] += $p['importe_usd'];
            } else {
                $resultado['perc_ars'] += $p['importe_ars'];
                $resultado['perc_usd'] += $p['importe_usd'];
            }
        }
        $resultado['items'] = $items;
        foreach (['total_ars','total_usd','ret_ars','ret_usd','perc_ars','perc_usd'] as $k) {
            $resultado[$k] = round($resultado[$k], 2);
        }
        return $resultado;
    }

    /**
     * Revierte el pago de una orden PAGADA: asiento inverso + ingreso de caja.
     */
    private function revertirPago(array $orden, int $usuarioId): void
    {
        $id = (int)$orden['id'];

        $asientoId = !empty($orden['asiento_id']) ? (int)$orden['asiento_id'] : 0;
        if ($asientoId <= 0) {
            $asiento = $this->asientoModel->findByOrigen('ORDENES_PAGO', 'PAGO', $id);
            $asientoId = $asiento ? (int)$asiento['id'] : 0;
        }
        if ($asientoId > 0) {
            $this->asientoModel->anular($asientoId, $usuarioId);
        }

        $movimiento = null;
        if (!empty($orden['movimiento_caja_id'])) {
            $movimiento = $this->cajaModel->findMovimiento((int)$orden['movimiento_caja_id']);
        }
        if (!$movimiento && !empty($orden['caja_banco_id'])) {
            $movimiento = $this->cajaModel->getMovimientosByReferencia('ORDENES_PAGO', 'PAGO', $id);
        }

        if ($movimiento) {
            $this->cajaModel->registrarMovimiento([
                'caja_banco_id'       => $movimiento['caja_banco_id'],
                'fecha'               => date('Y-m-d'),
                'tipo'                => 'INGRESO',
                'monto'               => (float)$movimiento['monto'],
                'descripcion'         => "Reverso orden de pago #{$orden['numero']}",
                'asiento_contable_id' => null,
                'referencia_modulo'   => 'ORDENES_PAGO',
                'referencia_tipo'     => 'REVERSO',
                'referencia_id'       => $id,
                'usuario_id'          => $usuarioId,
            ]);
        }

        $motivoAnulacion = 'Anulacion de orden de pago #' . ($orden['numero'] ?? $id);
        $this->db->prepare("
            UPDATE retenciones
            SET estado = 'ANULADA', anulado_at = NOW(), anulado_por = ?, motivo_anulacion = ?
            WHERE orden_pago_id = ? AND estado = 'EMITIDA'
        ")->execute([$usuarioId, $motivoAnulacion, $id]);
        $this->db->prepare("
            UPDATE certificados_retencion
            SET estado = 'ANULADO', motivo_anulacion = ?
            WHERE orden_pago_id = ? AND estado = 'EMITIDO'
        ")->execute([$motivoAnulacion, $id]);

        $this->db->prepare("
            UPDATE ordenes_pago
            SET fecha_pago = NULL,
                movimiento_caja_id = NULL,
                asiento_id = NULL,
                retenciones_total_ars = 0,
                retenciones_total_usd = 0,
                neto_pagado_ars = monto_ars,
                neto_pagado_usd = monto_usd
            WHERE id = ?
        ")->execute([$id]);
    }

    /**
     * Retenciones/percepciones registradas en una orden de pago.
     */
    public function retenciones(int $ordenId): array
    {
        $stmt = $this->db->prepare("
            SELECT r.*, rr.nombre AS regimen_nombre_actual, rr.codigo AS regimen_codigo_actual,
                   j.nombre AS jurisdiccion_nombre, c.id AS certificado_id,
                   c.numero_formateado AS certificado_numero, c.estado AS certificado_estado
            FROM retenciones r
            LEFT JOIN regimenes_retencion rr ON rr.id = r.regimen_id
            LEFT JOIN jurisdicciones j ON j.id = r.jurisdiccion_id
            LEFT JOIN certificados_retencion c ON c.retencion_id = r.id
            WHERE r.orden_pago_id = ?
            ORDER BY r.id
        ");
        $stmt->execute([$ordenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function regimenesRetencion(): array
    {
        try {
            return $this->db->query("
                SELECT r.*, j.nombre AS jurisdiccion_nombre, ta.nombre AS tributo_nombre
                FROM regimenes_retencion r
                LEFT JOIN jurisdicciones j ON j.id = r.jurisdiccion_id
                LEFT JOIN tributos_afip ta ON ta.id = r.tributo_afip_id
                WHERE r.activo = 1
                ORDER BY r.tipo, r.nombre
            ")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Resumen para las tarjetas del listado.
     */
    public function resumen(): array
    {
        $row = $this->db->query("
            SELECT
                SUM(CASE WHEN estado = 'BORRADOR' THEN 1 ELSE 0 END) AS borrador_cant,
                COALESCE(SUM(CASE WHEN estado = 'BORRADOR' THEN monto ELSE 0 END), 0) AS borrador_monto,
                SUM(CASE WHEN estado = 'APROBADA' THEN 1 ELSE 0 END) AS aprobadas_cant,
                COALESCE(SUM(CASE WHEN estado = 'APROBADA' THEN monto ELSE 0 END), 0) AS aprobadas_monto,
                SUM(CASE WHEN estado = 'PAGADA' AND MONTH(fecha_pago) = MONTH(CURDATE()) AND YEAR(fecha_pago) = YEAR(CURDATE()) THEN 1 ELSE 0 END) AS pagadas_mes_cant,
                COALESCE(SUM(CASE WHEN estado = 'PAGADA' AND MONTH(fecha_pago) = MONTH(CURDATE()) AND YEAR(fecha_pago) = YEAR(CURDATE()) THEN monto ELSE 0 END), 0) AS pagadas_mes_monto
            FROM ordenes_pago
        ")->fetch(PDO::FETCH_ASSOC);

        return [
            'borrador_cant'     => (int)($row['borrador_cant'] ?? 0),
            'borrador_monto'    => (float)($row['borrador_monto'] ?? 0),
            'aprobadas_cant'    => (int)($row['aprobadas_cant'] ?? 0),
            'aprobadas_monto'   => (float)($row['aprobadas_monto'] ?? 0),
            'pagadas_mes_cant'  => (int)($row['pagadas_mes_cant'] ?? 0),
            'pagadas_mes_monto' => (float)($row['pagadas_mes_monto'] ?? 0),
        ];
    }
}
