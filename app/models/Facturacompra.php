<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/models/Cuentacorrienteempresa.php';
require_once BASE_PATH . '/app/models/AsientoContable.php';
require_once BASE_PATH . '/app/helpers/AsientoAutomatico.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';
require_once BASE_PATH . '/app/helpers/Fiscal.php';
require_once BASE_PATH . '/app/services/LibroIvaService.php';
require_once BASE_PATH . '/app/models/Moneda.php';

/**
 * Facturas de compra de proveedores.
 *
 * Registra la factura que llega del proveedor, normalmente contra una OC
 * ya aprobada (o sin OC para servicios). Al registrarse genera el asiento
 * de compra (Debe gasto + IVA / Haber Proveedores 2100) y queda pendiente
 * de pago a traves de ordenes de pago.
 *
 * La deuda de la factura = monto_total - suma de ordenes de pago
 * en estado APROBADA o PAGADA.
 */
class FacturaCompra extends Model
{
    public const ESTADOS = [
        'REGISTRADA' => 'Registrada',
        'ANULADA'    => 'Anulada',
    ];

    private AsientoAutomatico $asientoAuto;
    private AsientoContable $asientoModel;
    private CuentaCorrienteEmpresa $ccEmpresa;

    public function __construct()
    {
        parent::__construct();
        $this->asientoAuto = new AsientoAutomatico();
        $this->asientoModel = new AsientoContable();
        $this->ccEmpresa = new CuentaCorrienteEmpresa();
    }

    /**
     * Expresion SQL del saldo de una factura (alias fc), descontando pagos
     * comprometidos y notas de credito/debito imputadas a esa factura.
     */
    private static function saldoSql(string $alias = 'fc'): string
    {
        return "CASE WHEN COALESCE({$alias}.clase_comprobante,'FACTURA') = 'FACTURA' THEN
            ({$alias}.monto_total
             - COALESCE((SELECT SUM(opx.monto) FROM ordenes_pago opx
                         WHERE opx.factura_compra_id = {$alias}.id AND opx.estado IN ('APROBADA','PAGADA')), 0)
             - COALESCE((SELECT SUM(CASE WHEN nx.clase_comprobante = 'NOTA_CREDITO' THEN nx.monto_total
                                         WHEN nx.clase_comprobante = 'NOTA_DEBITO' THEN -nx.monto_total
                                         ELSE 0 END)
                         FROM facturas_compra nx
                         WHERE nx.factura_original_id = {$alias}.id AND nx.estado = 'REGISTRADA'), 0)
            ) ELSE 0 END";
    }

    private static function pagadoComprometidoSql(string $alias = 'fc'): string
    {
        return "CASE WHEN COALESCE({$alias}.clase_comprobante,'FACTURA') = 'FACTURA' THEN
            COALESCE((SELECT SUM(opx.monto) FROM ordenes_pago opx
                      WHERE opx.factura_compra_id = {$alias}.id AND opx.estado IN ('APROBADA','PAGADA')), 0)
            ELSE 0 END";
    }

    /**
     * Listado con filtros: estado, proveedor_id, texto (numero), clase y fechas.
     */
    public function all(array $filtros = []): array
    {
        $where = [];
        $params = [];

        $estado = strtoupper(trim((string)($filtros['estado'] ?? '')));
        if ($estado !== '' && isset(self::ESTADOS[$estado])) {
            $where[] = 'fc.estado = ?';
            $params[] = $estado;
        }

        $clase = strtoupper(trim((string)($filtros['clase'] ?? '')));
        if (in_array($clase, ['FACTURA', 'NOTA_CREDITO', 'NOTA_DEBITO'], true)) {
            $where[] = "COALESCE(fc.clase_comprobante,'FACTURA') = ?";
            $params[] = $clase;
        }

        $proveedorId = (int)($filtros['proveedor_id'] ?? 0);
        if ($proveedorId > 0) {
            $where[] = 'fc.proveedor_id = ?';
            $params[] = $proveedorId;
        }

        $texto = trim((string)($filtros['texto'] ?? ''));
        if ($texto !== '') {
            $like = '%' . $texto . '%';
            $where[] = '(fc.numero LIKE ? OR p.razon_social LIKE ?)';
            $params[] = $like;
            $params[] = $like;
        }

        $desde = trim((string)($filtros['desde'] ?? ''));
        if ($desde !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $where[] = 'fc.fecha_factura >= ?';
            $params[] = $desde;
        }

        $hasta = trim((string)($filtros['hasta'] ?? ''));
        if ($hasta !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
            $where[] = 'fc.fecha_factura <= ?';
            $params[] = $hasta;
        }

        $sql = "
            SELECT fc.*,
                   p.razon_social AS proveedor_nombre,
                   mon.simbolo AS moneda_simbolo,
                   " . self::pagadoComprometidoSql('fc') . " AS pagado_comprometido,
                   " . self::saldoSql('fc') . " AS saldo,
                   orig.numero AS factura_original_numero,
                   orig.tipo_fiscal AS factura_original_tipo
            FROM facturas_compra fc
            LEFT JOIN proveedores p ON p.id = fc.proveedor_id
            LEFT JOIN monedas mon ON mon.id_moned = fc.moneda
            LEFT JOIN facturas_compra orig ON orig.id = fc.factura_original_id
        ";
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY fc.fecha_factura DESC, fc.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT fc.*,
                   p.razon_social AS proveedor_nombre,
                   p.cuit AS proveedor_cuit,
                   oc.id AS oc_id,
                   mon.simbolo AS moneda_simbolo,
                   mon.nombre AS moneda_nombre,
                   u.nombre AS usuario_nombre,
                   " . self::pagadoComprometidoSql('fc') . " AS pagado_comprometido,
                   " . self::saldoSql('fc') . " AS saldo,
                   orig.numero AS factura_original_numero,
                   orig.tipo_fiscal AS factura_original_tipo,
                   orig.fecha_factura AS factura_original_fecha,
                   orig.total_ars AS factura_original_total_ars
            FROM facturas_compra fc
            LEFT JOIN proveedores p ON p.id = fc.proveedor_id
            LEFT JOIN ordenes_compra oc ON oc.id = fc.orden_compra_id
            LEFT JOIN monedas mon ON mon.id_moned = fc.moneda
            LEFT JOIN users u ON u.id = fc.usuario_id
            LEFT JOIN facturas_compra orig ON orig.id = fc.factura_original_id
            WHERE fc.id = ?
        ");
        $stmt->execute([$id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /**
     * Facturas activas de una orden de compra (via tabla de relacion,
     * soporta facturas que cubren varias OCs).
     */
    public function porOC(int $ocId): array
    {
        $stmt = $this->db->prepare("
            SELECT fc.*,
                   fco.monto_asignado,
                   " . self::pagadoComprometidoSql('fc') . " AS pagado_comprometido,
                   " . self::saldoSql('fc') . " AS saldo
            FROM facturas_compra fc
            JOIN facturas_compra_ocs fco ON fco.factura_id = fc.id AND fco.oc_id = ?
            WHERE COALESCE(fc.clase_comprobante,'FACTURA') = 'FACTURA'
            ORDER BY fc.fecha_factura ASC, fc.id ASC
        ");
        $stmt->execute([$ocId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * OCs cubiertas por una factura, con el monto asignado a cada una.
     */
    public function ocsDeFactura(int $facturaId): array
    {
        $stmt = $this->db->prepare("
            SELECT fco.oc_id, fco.monto_asignado,
                   oc.estado AS oc_estado,
                   COALESCE(ocd.total_oc, 0) AS total_oc
            FROM facturas_compra_ocs fco
            JOIN ordenes_compra oc ON oc.id = fco.oc_id
            LEFT JOIN (
                SELECT orden_compra_id, SUM(cantidad * precio_unitario) AS total_oc
                FROM ordenes_compra_detalle
                GROUP BY orden_compra_id
            ) ocd ON ocd.orden_compra_id = oc.id
            WHERE fco.factura_id = ?
            ORDER BY fco.oc_id
        ");
        $stmt->execute([$facturaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Total facturado (facturas REGISTRADA) sobre una OC, sumando los
     * montos asignados de cada factura. Es el control para no facturar
     * de mas: si ya cubre el total de la OC, no se admite otra factura.
     */
    public function facturadoOC(int $ocId): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(fco.monto_asignado), 0)
            FROM facturas_compra_ocs fco
            JOIN facturas_compra fc ON fc.id = fco.factura_id
            WHERE fco.oc_id = ? AND fc.estado = 'REGISTRADA'
              AND COALESCE(fc.clase_comprobante,'FACTURA') = 'FACTURA'
        ");
        $stmt->execute([$ocId]);
        return (float)($stmt->fetchColumn() ?: 0);
    }

    /**
     * Total de una OC en la moneda indicada (las lineas de otra moneda
     * no cuentan para el control de cobertura).
     */
    public function totalOcEnMoneda(int $ocId, int $moneda): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(cantidad * precio_unitario), 0)
            FROM ordenes_compra_detalle
            WHERE orden_compra_id = ? AND moneda = ?
        ");
        $stmt->execute([$ocId, $moneda]);
        return (float)($stmt->fetchColumn() ?: 0);
    }

    /**
     * Valida que el numero de factura no este registrado para el proveedor
     * (entre facturas no anuladas).
     */
    public function numeroExistente(int $proveedorId, string $numero, ?int $excludeId = null, ?string $numeroComprobante = null): bool
    {
        $sql = "SELECT COUNT(*) FROM facturas_compra
                WHERE proveedor_id = ? AND estado = 'REGISTRADA'
                  AND (numero = ? OR numero_comprobante = ?)";
        $params = [$proveedorId, $numero, $numeroComprobante !== null && $numeroComprobante !== '' ? $numeroComprobante : $numero];
        if ($excludeId) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Duplicado fiscal por proveedor + clase + letra + punto de venta + numero.
     */
    public function comprobanteExistente(int $proveedorId, string $clase, ?string $letra, int $puntoVenta, string $numeroCbte, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM facturas_compra
                WHERE proveedor_id = ? AND estado = 'REGISTRADA'
                  AND COALESCE(clase_comprobante,'FACTURA') = ?
                  AND COALESCE(letra,'') = COALESCE(?,'')
                  AND punto_venta = ? AND numero_comprobante = ?";
        $params = [$proveedorId, $clase, $letra, $puntoVenta, $numeroCbte];
        if ($excludeId) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function fechaValida(string $fecha): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            return false;
        }
        [$a, $m, $d] = array_map('intval', explode('-', $fecha));
        return checkdate($m, $d, $a);
    }

    /**
     * Registra la factura y genera el asiento de compra dentro de una
     * transaccion. No toca caja: el pago se hace por orden de pago.
     *
     * Valida coherencia fiscal ARCA:
     *  - letra recibida compatible con condicion del proveedor y de la empresa,
     *  - factura C sin IVA discriminado,
     *  - CUIT/CAE/periodo fiscal,
     *  - desglose de IVA por linea y percepciones.
     */
    public function registrar(array $data, int $usuarioId): int
    {
        $proveedorId = (int)($data['proveedor_id'] ?? 0);
        $ocId = !empty($data['orden_compra_id']) ? (int)$data['orden_compra_id'] : null;
        $numeroRaw = trim((string)($data['numero'] ?? ''));
        $tipoFiscal = strtoupper(trim((string)($data['tipo_fiscal'] ?? '')));
        $clase = strtoupper(trim((string)($data['clase_comprobante'] ?? 'FACTURA')));
        if (!in_array($clase, ['FACTURA', 'NOTA_CREDITO', 'NOTA_DEBITO'], true)) {
            throw new Exception('Clase de comprobante de compra invalida.');
        }
        $esNota = $clase !== 'FACTURA';
        $facturaOriginalId = (int)($data['factura_original_id'] ?? 0);
        if ($esNota && $facturaOriginalId <= 0) {
            throw new Exception('Una nota de credito/debito de compra debe imputarse a una factura original.');
        }
        $fechaFactura = trim((string)($data['fecha_factura'] ?? ''));
        $fechaVencimiento = trim((string)($data['fecha_vencimiento'] ?? ''));
        $moneda = (int)($data['moneda'] ?? 1);

        if ($proveedorId <= 0) {
            throw new Exception('Seleccione el proveedor de la factura.');
        }
        if ($numeroRaw === '') {
            throw new Exception('Ingrese el número de la factura.');
        }
        if (!$this->fechaValida($fechaFactura)) {
            throw new Exception('Ingrese la fecha de la factura.');
        }
        if ($fechaVencimiento !== '' && !$this->fechaValida($fechaVencimiento)) {
            throw new Exception('La fecha de vencimiento no es válida.');
        }

        // Parseo de punto de venta / numero de comprobante.
        $puntoVenta = (int)($data['punto_venta'] ?? 0);
        $numeroCbte = $numeroRaw;
        if (preg_match('/^(\d{1,5})\s*-\s*(\d{1,8})$/', $numeroRaw, $m)) {
            if ($puntoVenta <= 0) {
                $puntoVenta = (int)$m[1];
            }
            $numeroCbte = (int)$m[2];
        } elseif (ctype_digit($numeroRaw)) {
            $numeroCbte = (int)$numeroRaw;
        }

        $proveedor = null;
        $stmt = $this->db->prepare("SELECT * FROM proveedores WHERE id = ? AND activo = 1");
        $stmt->execute([$proveedorId]);
        $proveedor = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if (!$proveedor) {
            throw new Exception('Proveedor no encontrado o inactivo.');
        }

        $facturaOriginal = null;
        if ($esNota) {
            if ($proveedorId <= 0) {
                $proveedorId = (int)($data['proveedor_id'] ?? 0);
            }
            $stOrig = $this->db->prepare("SELECT * FROM facturas_compra WHERE id = ? AND estado = 'REGISTRADA' FOR UPDATE");
            $inTxOrig = $this->db->inTransaction();
            if ($inTxOrig) {
                $stOrig->execute([$facturaOriginalId]);
            } else {
                $stOrig = $this->db->prepare("SELECT * FROM facturas_compra WHERE id = ? AND estado = 'REGISTRADA'");
                $stOrig->execute([$facturaOriginalId]);
            }
            $facturaOriginal = $stOrig->fetch(PDO::FETCH_ASSOC) ?: null;
            if (!$facturaOriginal) {
                throw new Exception('La factura original no existe o no esta vigente.');
            }
            if (strtoupper((string)($facturaOriginal['clase_comprobante'] ?? 'FACTURA')) !== 'FACTURA') {
                throw new Exception('Solo se pueden imputar notas a una factura de compra.');
            }
            if ((int)$facturaOriginal['proveedor_id'] !== $proveedorId) {
                throw new Exception('La factura original pertenece a otro proveedor.');
            }
            $letraOrig = strtoupper((string)($facturaOriginal['letra'] ?? ''));
            if ($tipoFiscal !== '' && $letraOrig !== '' && $tipoFiscal !== $letraOrig) {
                throw new Exception('La letra de la nota (' . $tipoFiscal . ') debe coincidir con la de la factura original (' . $letraOrig . ').');
            }
            $tipoFiscal = $letraOrig !== '' ? $letraOrig : $tipoFiscal;
            $ocId = null;
        }

        $letra = in_array($tipoFiscal, ['A', 'B', 'C', 'M', 'E'], true) ? $tipoFiscal : null;
        $esFiscal = $letra !== null;
        $condEmisor = !empty($proveedor['condicion_iva_id']) ? (int)$proveedor['condicion_iva_id'] : null;
        if ($esFiscal && $condEmisor === null) {
            // Compatibilidad con proveedores cargados antes de la 067: se infiere por letra.
            $condEmisor = in_array($letra, ['A', 'B', 'M'], true) ? Fiscal::COND_RI
                : ($letra === 'C' ? Fiscal::COND_MONOTRIBUTO : Fiscal::COND_CLIENTE_EXTERIOR);
        }
        $empresa = (!empty($data['empresa_override']) && is_array($data['empresa_override']))
            ? $data['empresa_override']
            : (function_exists('loadEmpresaFromDb') ? loadEmpresaFromDb() : []);
        $condEmpresa = !empty($empresa['condicion_iva_id']) ? (int)$empresa['condicion_iva_id'] : null;

        if ($esFiscal) {
            if ($puntoVenta <= 0 || $puntoVenta > 99999) {
                throw new Exception('Ingrese el punto de venta de la factura (1 a 99999).');
            }
            if (!ctype_digit((string)$numeroCbte) || (int)$numeroCbte <= 0) {
                throw new Exception('Ingrese el número de comprobante numérico del proveedor.');
            }
            if ($condEmpresa !== null && $condEmpresa > 0) {
                if (!Fiscal::receptorValidoParaLetra($letra, $condEmpresa)) {
                    throw new Exception(sprintf(
                        'Su empresa tiene condición %s: no puede recibir comprobantes letra %s.',
                        Fiscal::nombreCondicion($condEmpresa), $letra
                    ));
                }
                $letraEsperada = Fiscal::letraCompraEsperada($condEmisor, $condEmpresa);
                if ($letraEsperada !== null && $letraEsperada !== $letra) {
                    throw new Exception(sprintf(
                        'El proveedor (%s) debe emitir Factura %s a su empresa (%s). No corresponde una factura %s.',
                        Fiscal::nombreCondicion($condEmisor), $letraEsperada,
                        Fiscal::nombreCondicion($condEmpresa), $letra
                    ));
                }
            }
            if ($letra === 'E') {
                throw new Exception('La factura de exportación/importación (E) requiere el circuito específico y no se registra como compra local.');
            }
            $cuitProv = Fiscal::normalizarNumero((string)($proveedor['numero_documento'] ?? $proveedor['cuit'] ?? ''));
            $tipoDocProv = !empty($proveedor['tipo_documento']) ? (int)$proveedor['tipo_documento'] : 80;
            if ($tipoDocProv === 80 || $tipoDocProv === 86) {
                if ($cuitProv === '' || !Fiscal::validarCuit($cuitProv)) {
                    throw new Exception('El CUIT/CUIL del proveedor no es válido. Corríjalo en Proveedores antes de registrar la factura.');
                }
            }
            $libro = new LibroIvaService($this->db);
            $libro->verificarPeriodoAbierto($fechaFactura);

            $caeInput = trim((string)($data['cae'] ?? ''));
            $caeVtoInput = trim((string)($data['cae_vencimiento'] ?? ''));
            if ($caeInput !== '' && strlen(Fiscal::normalizarNumero($caeInput)) !== 14) {
                throw new Exception('El CAE informado debe tener 14 dígitos.');
            }
            if ($caeVtoInput !== '' && !$this->fechaValida($caeVtoInput)) {
                throw new Exception('La fecha de vencimiento del CAE no es válida.');
            }
        }

        // Moneda y cotizacion.
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM monedas WHERE id_moned = ?");
        $stmt->execute([$moneda]);
        if (!(int)$stmt->fetchColumn()) {
            throw new Exception('La moneda seleccionada no existe.');
        }
        $monedaModel = new Moneda();
        $monedaCodigo = $monedaModel->codigoDesdeIdLegacy($moneda);
        $cotFactura = (float)($data['cotizacion'] ?? 0);
        if ($cotFactura <= 0) {
            $cot = DocumentoBimonetario::cotizacion($data['cotizacion'] ?? null);
            $cotFactura = (float)$cot['valor'];
        }
        if ($cotFactura <= 0) { $cotFactura = 1; }
        $conv = static function (float $monto) use ($monedaCodigo, $cotFactura): array {
            $ars = $monedaCodigo === 'USD' ? round($monto * $cotFactura, 2) : round($monto, 2);
            $usd = $monedaCodigo === 'USD' ? round($monto, 2) : round($monto / $cotFactura, 2);
            return [$ars, $usd];
        };

        // Lineas de detalle (si vienen del formulario) o fallback a totales legacy.
        $alicuotasValidas = [0.0, 2.5, 5.0, 10.5, 21.0, 27.0];
        $items = isset($data['items']) && is_array($data['items']) ? $data['items'] : [];
        $lineas = [];
        $totBase = 0.0; $totBaseArs = 0.0; $totBaseUsd = 0.0;
        $totIva = 0.0; $totIvaArs = 0.0; $totIvaUsd = 0.0;
        $totNoGrav = 0.0; $totNoGravArs = 0.0;
        $totExento = 0.0; $totExentoArs = 0.0;

        if (!empty($items)) {
            foreach ($items as $idx => $item) {
                if (!is_array($item)) { continue; }
                $desc = trim((string)($item['descripcion'] ?? ''));
                $cant = (float)($item['cantidad'] ?? 0);
                $precio = (float)($item['precio_unitario'] ?? ($item['precio'] ?? 0));
                $descPct = max(0, min(100, (float)($item['descuento_pct'] ?? 0)));
                $ali = round((float)($item['alicuota_iva'] ?? 0), 2);
                $trat = strtoupper(trim((string)($item['tratamiento_iva'] ?? 'GRAVADO')));
                if (!isset(Fiscal::TRATAMIENTOS_IVA[$trat])) { $trat = 'GRAVADO'; }
                if ($desc === '') {
                    throw new Exception('La línea ' . ($idx + 1) . ' de la factura no tiene descripción.');
                }
                if ($cant <= 0) {
                    throw new Exception('La línea ' . ($idx + 1) . ' debe tener cantidad mayor a cero.');
                }
                if ($precio < 0) {
                    throw new Exception('La línea ' . ($idx + 1) . ' no puede tener precio negativo.');
                }
                if ($letra === 'C') {
                    // Monotributista: no gravado; Exento: exento. Nunca genera credito fiscal.
                    $trat = in_array((int)$condEmisor, [Fiscal::COND_EXENTO, Fiscal::COND_LIBERADO_19640], true)
                        ? 'EXENTO' : 'NO_GRAVADO';
                    $ali = 0.0;
                }
                if ($trat === 'GRAVADO' && Fiscal::codigoAlicuotaAfip($ali) === null) {
                    throw new Exception('Alicuota IVA inválida en la línea ' . ($idx + 1) . ': ' . $ali . '% (use 0, 2.5, 5, 10.5, 21 o 27).');
                }

                $neto = round($cant * $precio, 2);
                if ($descPct > 0) { $neto = round($neto * (1 - $descPct / 100), 2); }
                $iva = 0.0;
                if ($trat === 'GRAVADO' && $letra !== 'C') {
                    $iva = round($neto * $ali / 100, 2);
                }
                $totalLinea = round($neto + $iva, 2);
                [$netoArs, $netoUsd] = $conv($neto);
                [$ivaArs, $ivaUsd] = $conv($iva);
                [$totalArs, $totalUsd] = $conv($totalLinea);

                $totBase += $neto; $totBaseArs += $netoArs; $totBaseUsd += $netoUsd;
                $totIva += $iva; $totIvaArs += $ivaArs; $totIvaUsd += $ivaUsd;
                if ($trat === 'EXENTO') { $totExento += $neto; $totExentoArs += $netoArs; }
                elseif ($trat === 'NO_GRAVADO') { $totNoGrav += $neto; $totNoGravArs += $netoArs; }

                $lineas[] = [
                    'descripcion' => $desc,
                    'cantidad' => $cant,
                    'precio_unitario' => $precio,
                    'alicuota_iva' => $ali,
                    'tratamiento_iva' => $trat,
                    'neto' => $neto, 'iva' => $iva, 'total' => $totalLinea,
                    'neto_ars' => $netoArs, 'iva_ars' => $ivaArs, 'total_ars' => $totalArs,
                    'neto_usd' => $netoUsd, 'iva_usd' => $ivaUsd, 'total_usd' => $totalUsd,
                ];
            }
            if (empty($lineas)) {
                throw new Exception('Agregue al menos una línea a la factura de compra.');
            }
        } else {
            // Compatibilidad con el flujo anterior (montos en cabecera).
            $montoBase = (float)($data['monto_base'] ?? 0);
            $montoIva = (float)($data['monto_iva'] ?? 0);
            $montoTotalInput = (float)($data['monto_total'] ?? ($montoBase + $montoIva));
            $ali = 0.0;
            if (!empty($data['impuesto_id'])) {
                $stImp = $this->db->prepare("SELECT porcentaje FROM impuestos WHERE id = ?");
                $stImp->execute([(int)$data['impuesto_id']]);
                $ali = (float)($stImp->fetchColumn() ?: 0);
            } elseif ($montoBase > 0 && $montoIva > 0) {
                $ali = round($montoIva / $montoBase * 100, 2);
            }
            if ($letra === 'C' && $montoIva > 0.009) {
                throw new Exception('Una factura C (monotributista/exento) no discrimina IVA.');
            }
            if ($montoBase <= 0 && $montoIva <= 0) {
                throw new Exception('El monto de la factura debe ser mayor a cero.');
            }
            if (abs(($montoBase + $montoIva) - $montoTotalInput) >= 0.02) {
                throw new Exception('El total no coincide con el neto más IVA.');
            }
            $trat = $letra === 'C'
                ? (in_array((int)$condEmisor, [Fiscal::COND_EXENTO, Fiscal::COND_LIBERADO_19640], true) ? 'EXENTO' : 'NO_GRAVADO')
                : 'GRAVADO';
            [$netoArs, $netoUsd] = $conv($montoBase);
            [$ivaArs, $ivaUsd] = $conv($montoIva);
            $totBase = $montoBase; $totBaseArs = $netoArs; $totBaseUsd = $netoUsd;
            $totIva = $montoIva; $totIvaArs = $ivaArs; $totIvaUsd = $ivaUsd;
            if ($trat === 'EXENTO') { $totExento += $montoBase; $totExentoArs += $netoArs; }
            elseif ($trat === 'NO_GRAVADO') { $totNoGrav += $montoBase; $totNoGravArs += $netoArs; }
            if ($montoBase > 0) {
                $lineas[] = [
                    'descripcion' => trim((string)($data['descripcion'] ?? 'Compra')) ?: 'Compra',
                    'cantidad' => 1, 'precio_unitario' => $montoBase,
                    'alicuota_iva' => $ali, 'tratamiento_iva' => $trat,
                    'neto' => $montoBase, 'iva' => $montoIva, 'total' => round($montoBase + $montoIva, 2),
                    'neto_ars' => $netoArs, 'iva_ars' => $ivaArs, 'total_ars' => round($netoArs + $ivaArs, 2),
                    'neto_usd' => $netoUsd, 'iva_usd' => $ivaUsd, 'total_usd' => round($netoUsd + $ivaUsd, 2),
                ];
            }
        }

        // Percepciones informadas (en moneda del comprobante).
        $percIva = max(0, (float)($data['percepcion_iva'] ?? 0));
        $percIibb = max(0, (float)($data['percepcion_iibb'] ?? 0));
        [$percIvaArs, $percIvaUsd] = $conv($percIva);
        [$percIibbArs, $percIibbUsd] = $conv($percIibb);
        $totBaseArs = round($totBaseArs, 2); $totBaseUsd = round($totBaseUsd, 2);
        $totIvaArs = round($totIvaArs, 2); $totIvaUsd = round($totIvaUsd, 2);
        $totNoGravArs = round($totNoGravArs, 2);
        $totExentoArs = round($totExentoArs, 2);
        $totPercArs = round($percIvaArs + $percIibbArs, 2);
        $totPercUsd = round($percIvaUsd + $percIibbUsd, 2);
        $montoBase = round($totBase, 2);
        $montoIva = round($totIva, 2);
        $montoTotal = round($montoBase + $montoIva + $percIva + $percIibb, 2);
        if ($montoTotal <= 0) {
            throw new Exception('El total de la factura debe ser mayor a cero.');
        }
        $montoTotalArs = round($totBaseArs + $totIvaArs + $totPercArs, 2);
        $montoTotalUsd = round($totBaseUsd + $totIvaUsd + $totPercUsd, 2);

        if ($esNota && $facturaOriginal) {
            $origMoneda = strtoupper((string)($facturaOriginal['moneda_codigo'] ?? 'ARS'));
            if ($monedaCodigo !== $origMoneda) {
                throw new Exception('La moneda de la nota (' . $monedaCodigo . ') debe coincidir con la factura original (' . $origMoneda . ').');
            }
            if ($clase === 'NOTA_CREDITO') {
                $disponible = $this->creditoDisponible((int)$facturaOriginal['id']);
                if ($montoTotal > $disponible + 0.02) {
                    throw new Exception(sprintf(
                        'La nota de credito (%s) supera el monto disponible de la factura original (%s).',
                        number_format($montoTotal, 2, ',', '.'),
                        number_format($disponible, 2, ',', '.')
                    ));
                }
            }
        }

        $codigoAfip = $esFiscal ? Fiscal::codigoAfipTipo($clase, $letra) : null;
        $tipoComprobanteId = null;
        if ($codigoAfip !== null) {
            $stTc = $this->db->prepare("SELECT id FROM tipos_comprobante WHERE codigo_afip = ? AND letra = ? LIMIT 1");
            $stTc->execute([$codigoAfip, $letra]);
            $tipoComprobanteId = $stTc->fetchColumn() ?: null;
        }

        $duplicado = $esFiscal
            ? $this->comprobanteExistente($proveedorId, $clase, $letra, $puntoVenta, (string)$numeroCbte)
            : $this->numeroExistente($proveedorId, $numeroRaw, null, (string)$numeroCbte);
        if ($duplicado) {
            throw new Exception('Ya existe un comprobante con ese tipo, letra, punto de venta y número para este proveedor.');
        }
        // Control adicional por CUIT emisor + tipo/letra + clase + punto de venta + numero.
        if ($esFiscal && !empty($proveedor['cuit'])) {
            $stDup = $this->db->prepare("
                SELECT COUNT(*) FROM facturas_compra fc
                JOIN proveedores p ON p.id = fc.proveedor_id
                WHERE fc.estado = 'REGISTRADA'
                  AND REPLACE(COALESCE(p.cuit,''), '-', '') = ?
                  AND COALESCE(fc.clase_comprobante,'FACTURA') = ?
                  AND fc.letra = ? AND fc.punto_venta = ? AND fc.numero_comprobante = ?
            ");
            $stDup->execute([Fiscal::normalizarNumero((string)$proveedor['cuit']), $clase, $letra, $puntoVenta, (string)$numeroCbte]);
            if ((int)$stDup->fetchColumn() > 0) {
                throw new Exception('Ya existe un comprobante registrado con el mismo CUIT, clase, letra, punto de venta y número.');
            }
        }

        $docTipoReceptor = !empty($empresa['cuit']) ? 80 : null;
        $docNumReceptor = !empty($empresa['cuit']) ? Fiscal::normalizarNumero((string)$empresa['cuit']) : null;
        $condReceptorSnap = $condEmpresa;
        $docTipoEmisor = !empty($proveedor['tipo_documento']) ? (int)$proveedor['tipo_documento'] : (!empty($proveedor['cuit']) ? 80 : null);
        $docNumEmisor = Fiscal::normalizarNumero((string)($proveedor['numero_documento'] ?? $proveedor['cuit'] ?? '')) ?: null;
        $caeInput = trim((string)($data['cae'] ?? ''));
        $caeVtoInput = trim((string)($data['cae_vencimiento'] ?? ''));

        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }
        try {
            // La columna legacy guarda la primera OC (compatibilidad)
            $ocsAsignadas = [];
            if (!$esNota && !empty($data['ocs']) && is_array($data['ocs'])) {
                foreach ($data['ocs'] as $ocAsigId => $montoAsignado) {
                    $ocAsigId = (int)$ocAsigId;
                    $montoAsignado = (float)$montoAsignado;
                    if ($ocAsigId <= 0 || $montoAsignado <= 0) { continue; }
                    $stmt = $this->db->prepare("SELECT proveedor_id, estado FROM ordenes_compra WHERE id = ?");
                    $stmt->execute([$ocAsigId]);
                    $ocAsig = $stmt->fetch(PDO::FETCH_ASSOC);
                    if (!$ocAsig) { throw new Exception("La OC #{$ocAsigId} no existe."); }
                    if ((int)$ocAsig['proveedor_id'] !== $proveedorId) { throw new Exception("La OC #{$ocAsigId} pertenece a otro proveedor."); }
                    if (!in_array($ocAsig['estado'], ['APROBADA', 'PARCIAL', 'RECIBIDA'], true)) {
                        throw new Exception("La OC #{$ocAsigId} no está aprobada ni recibida.");
                    }
                    $totalOc = $this->totalOcEnMoneda($ocAsigId, $moneda);
                    $facturado = $this->facturadoOC($ocAsigId);
                    if ($facturado + $montoAsignado > $totalOc + 0.02) {
                        $resto = max(0, $totalOc - $facturado);
                        throw new Exception(sprintf(
                            'La OC #%d ya está cubierta por otras facturas (facturado %.2f de %.2f). Solo quedarían %.2f por facturar en esa moneda.',
                            $ocAsigId, $facturado, $totalOc, $resto
                        ));
                    }
                    $ocsAsignadas[$ocAsigId] = $montoAsignado;
                }
                if (array_sum($ocsAsignadas) > $montoTotal + 0.02) {
                    throw new Exception('La suma asignada a las OCs supera el total de la factura.');
                }
            } elseif (!$esNota && $ocId !== null) {
                $stmt = $this->db->prepare("SELECT proveedor_id, estado FROM ordenes_compra WHERE id = ?");
                $stmt->execute([$ocId]);
                $ocRow = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$ocRow) { throw new Exception('La orden de compra no existe.'); }
                if ((int)$ocRow['proveedor_id'] !== $proveedorId) { throw new Exception('La OC pertenece a otro proveedor.'); }
                if (!in_array($ocRow['estado'], ['APROBADA', 'PARCIAL', 'RECIBIDA'], true)) {
                    throw new Exception('Solo se pueden facturar órdenes aprobadas o recibidas.');
                }
                $totalOc = $this->totalOcEnMoneda($ocId, $moneda);
                $facturado = $this->facturadoOC($ocId);
                if ($facturado + $montoTotal > $totalOc + 0.02) {
                    $resto = max(0, $totalOc - $facturado);
                    throw new Exception(sprintf(
                        'La OC #%d ya está cubierta por otras facturas (facturado %.2f de %.2f). Solo quedarían %.2f por facturar en esa moneda.',
                        $ocId, $facturado, $totalOc, $resto
                    ));
                }
                $ocsAsignadas = [$ocId => $montoTotal];
            }

            if (empty($ocId) && !empty($ocsAsignadas)) {
                $ocId = (int)array_key_first($ocsAsignadas);
            }
            $columnasFc = [
                'proveedor_id', 'orden_compra_id', 'factura_original_id', 'tipo_fiscal', 'clase_comprobante',
                'motivo_ajuste', 'numero',
                'fecha_factura', 'fecha_registracion', 'fecha_vencimiento', 'moneda',
                'monto_base', 'monto_iva', 'monto_total', 'estado', 'observaciones', 'usuario_id',
                'moneda_codigo', 'cotizacion', 'monto_base_ars', 'monto_base_usd',
                'monto_iva_ars', 'monto_iva_usd', 'monto_total_ars', 'monto_total_usd',
                'total_ars', 'total_usd', 'letra', 'codigo_afip', 'numero_comprobante',
                'punto_venta', 'tipo_comprobante_id', 'cae', 'cae_vencimiento',
                'condicion_iva_emisor_id', 'tipo_documento_emisor', 'numero_documento_emisor',
                'condicion_iva_receptor_id', 'doc_tipo_receptor', 'doc_numero_receptor', 'estado_fiscal',
                'neto_no_gravado_ars', 'exento_ars', 'neto_no_gravado_usd', 'exento_usd',
                'percepcion_iva_ars', 'percepcion_iibb_ars', 'percepcion_iva_usd', 'percepcion_iibb_usd',
                'total_neto_ars', 'total_neto_usd', 'total_iva_ars', 'total_iva_usd',
                'total_percepciones_ars', 'total_percepciones_usd',
            ];
            $valoresFc = [
                $proveedorId, $ocId, $facturaOriginal ? (int)$facturaOriginal['id'] : null,
                $tipoFiscal !== '' ? $tipoFiscal : null, $clase,
                trim((string)($data['motivo_ajuste'] ?? '')) ?: null, $numeroRaw,
                $fechaFactura, date('Y-m-d'), $fechaVencimiento !== '' ? $fechaVencimiento : null, $moneda,
                $montoBase, $montoIva, $montoTotal, 'REGISTRADA',
                trim((string)($data['observaciones'] ?? '')) ?: null, $usuarioId,
                $monedaCodigo, $cotFactura, $totBaseArs, $totBaseUsd,
                $totIvaArs, $totIvaUsd, $montoTotalArs, $montoTotalUsd,
                $montoTotalArs, $montoTotalUsd, $letra, $codigoAfip, (string)$numeroCbte,
                $puntoVenta, $tipoComprobanteId,
                $caeInput !== '' ? Fiscal::normalizarNumero($caeInput) : null,
                $caeVtoInput !== '' ? $caeVtoInput : null,
                $condEmisor, $docTipoEmisor, $docNumEmisor,
                $condReceptorSnap, $docTipoReceptor, $docNumReceptor,
                $esFiscal ? ($caeInput !== '' ? 'EMITIDO' : 'PENDIENTE') : 'NO_FISCAL',
                $totNoGravArs, $totExentoArs, 0, 0,
                $percIvaArs, $percIibbArs, $percIvaUsd, $percIibbUsd,
                $totBaseArs, $totBaseUsd, $totIvaArs, $totIvaUsd,
                $totPercArs, $totPercUsd,
            ];
            if (count($columnasFc) !== count($valoresFc)) {
                throw new Exception('Error interno: columnas y valores de factura no coinciden.');
            }
            $sqlInsertFc = "INSERT INTO facturas_compra (" . implode(', ', $columnasFc) . ") VALUES ("
                . implode(', ', array_fill(0, count($columnasFc), '?')) . ")";
            $stmt = $this->db->prepare($sqlInsertFc);
            $stmt->execute($valoresFc);
            $facturaId = (int)$this->db->lastInsertId();

            $stmtLinea = $this->db->prepare("
                INSERT INTO facturas_compra_detalle
                    (factura_compra_id, descripcion, cantidad, precio_unitario, alicuota_iva, tratamiento_iva,
                     neto_ars, iva_ars, total_ars, neto_usd, iva_usd, total_usd, moneda_codigo, cotizacion)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($lineas as $l) {
                $stmtLinea->execute([
                    $facturaId, $l['descripcion'], $l['cantidad'], $l['precio_unitario'],
                    $l['alicuota_iva'], $l['tratamiento_iva'],
                    $l['neto_ars'], $l['iva_ars'], $l['total_ars'],
                    $l['neto_usd'], $l['iva_usd'], $l['total_usd'],
                    $monedaCodigo, $cotFactura,
                ]);
            }

            // Percepciones como tributos del comprobante.
            $stmtTrib = $this->db->prepare("
                INSERT INTO comprobante_tributos
                    (comprobante_modulo, comprobante_id, tipo, tributo_afip_id, descripcion,
                     base_imponible, alicuota, importe, moneda_codigo, cotizacion, importe_ars, importe_usd)
                VALUES ('FACTURA_COMPRA', ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?)
            ");
            if ($percIva > 0) {
                $stmtTrib->execute([
                    $facturaId, 'PERCEPCION_IVA', 6, 'Percepcion de IVA',
                    $montoBase, $percIva, $monedaCodigo, $cotFactura, $percIvaArs, $percIvaUsd,
                ]);
            }
            if ($percIibb > 0) {
                $stmtTrib->execute([
                    $facturaId, 'PERCEPCION_IIBB', 7, 'Percepcion de IIBB',
                    $montoBase, $percIibb, $monedaCodigo, $cotFactura, $percIibbArs, $percIibbUsd,
                ]);
            }

            // Relacion factura <-> OCs con el monto asignado a cada una
            $stmtRel = $this->db->prepare("
                INSERT INTO facturas_compra_ocs
                    (factura_id, oc_id, monto_asignado, moneda_codigo, cotizacion, monto_asignado_ars, monto_asignado_usd)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($ocsAsignadas as $ocAsigId => $montoAsignado) {
                $asignadoArs = $monedaCodigo === 'USD' ? round($montoAsignado * $cotFactura, 2) : round($montoAsignado, 2);
                $asignadoUsd = $monedaCodigo === 'USD' ? round($montoAsignado, 2) : round($montoAsignado / $cotFactura, 2);
                $stmtRel->execute([
                    $facturaId, (int)$ocAsigId, $montoAsignado,
                    $monedaCodigo, $cotFactura, $asignadoArs, $asignadoUsd,
                ]);
            }

            $datosAsiento = [
                'id'           => $facturaId,
                'numero'       => $numeroRaw,
                'tipo_fiscal'  => $tipoFiscal,
                'monto_base'   => $totBaseArs,
                'monto_iva'    => $totIvaArs,
                'percepciones' => $totPercArs,
                'monto_total'  => $montoTotalArs,
                'fecha_factura' => $fechaFactura,
                'proveedor_id' => $proveedorId,
                'factura_original_id' => $facturaOriginal ? (int)$facturaOriginal['id'] : null,
            ];
            if ($clase === 'NOTA_CREDITO') {
                $asientoId = $this->asientoAuto->facturaCompraNotaCredito($datosAsiento, $usuarioId);
            } elseif ($clase === 'NOTA_DEBITO') {
                $asientoId = $this->asientoAuto->facturaCompraNotaDebito($datosAsiento, $usuarioId);
            } else {
                $asientoId = $this->asientoAuto->facturaCompraRegistrada($datosAsiento, $usuarioId);
            }

            $this->db->prepare("UPDATE facturas_compra SET asiento_id = ? WHERE id = ?")
                ->execute([$asientoId, $facturaId]);

            if (!$inTransaction) {
                $this->db->commit();
            }
            if (class_exists('AuditLog')) {
                AuditLog::registrar('FACTURA_COMPRA_REGISTRADA', [
                    'factura_id' => $facturaId, 'proveedor_id' => $proveedorId,
                    'letra' => $letra, 'punto_venta' => $puntoVenta, 'numero' => $numeroCbte,
                    'total_ars' => $montoTotalArs,
                ], 'info', null, $usuarioId);
            }
            return $facturaId;
        } catch (Throwable $e) {
            if (!$inTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Anula la factura: revierte el asiento y marca ANULADA.
     * Se bloquea si tiene ordenes de pago activas.
     */
    public function anular(int $id, int $usuarioId): void
    {
        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare("SELECT * FROM facturas_compra WHERE id = ? FOR UPDATE");
            $stmt->execute([$id]);
            $factura = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$factura) {
                throw new Exception('Factura no encontrada.');
            }
            if ($factura['estado'] !== 'REGISTRADA') {
                throw new Exception('La factura ya está anulada.');
            }
            $libro = new LibroIvaService($this->db);
            $libro->verificarPeriodoAbierto((string)$factura['fecha_factura']);

            $stmt = $this->db->prepare("
                SELECT COUNT(*) FROM ordenes_pago
                WHERE factura_compra_id = ? AND estado IN ('BORRADOR','APROBADA','PAGADA')
            ");
            $stmt->execute([$id]);
            if ((int)$stmt->fetchColumn() > 0) {
                throw new Exception('La factura tiene órdenes de pago activas. Anúlelas primero.');
            }

            if (!empty($factura['asiento_id'])) {
                $this->asientoModel->anular((int)$factura['asiento_id'], $usuarioId);
            }

            $this->db->prepare("UPDATE facturas_compra SET estado = 'ANULADA' WHERE id = ?")
                ->execute([$id]);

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

    public function detalle(int $facturaId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM facturas_compra_detalle
            WHERE factura_compra_id = ?
            ORDER BY id
        ");
        $stmt->execute([$facturaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function tributos(int $facturaId): array
    {
        $stmt = $this->db->prepare("
            SELECT ct.*, ta.nombre AS tributo_nombre
            FROM comprobante_tributos ct
            LEFT JOIN tributos_afip ta ON ta.id = ct.tributo_afip_id
            WHERE ct.comprobante_modulo = 'FACTURA_COMPRA' AND ct.comprobante_id = ?
            ORDER BY ct.id
        ");
        $stmt->execute([$facturaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Saldo pendiente de una factura: total menos ordenes de pago
     * comprometidas (APROBADA o PAGADA).
     */
    public function saldo(int $facturaId): float
    {
        $stmt = $this->db->prepare("
            SELECT " . self::saldoSql('fc') . " AS saldo
            FROM facturas_compra fc
            WHERE fc.id = ?
        ");
        $stmt->execute([$facturaId]);
        return (float)($stmt->fetchColumn() ?: 0);
    }

    /**
     * Monto disponible para una nueva nota de credito sobre una factura:
     * total original - NC registradas + ND registradas.
     */
    public function creditoDisponible(int $facturaId): float
    {
        $stmt = $this->db->prepare("
            SELECT fc.monto_total - COALESCE((
                SELECT SUM(CASE WHEN n.clase_comprobante = 'NOTA_CREDITO' THEN n.monto_total
                                WHEN n.clase_comprobante = 'NOTA_DEBITO' THEN -n.monto_total
                                ELSE 0 END)
                FROM facturas_compra n
                WHERE n.factura_original_id = fc.id AND n.estado = 'REGISTRADA'
            ), 0) AS disponible
            FROM facturas_compra fc
            WHERE fc.id = ? AND fc.estado = 'REGISTRADA'
        ");
        $stmt->execute([$facturaId]);
        return max(0.0, (float)($stmt->fetchColumn() ?: 0));
    }

    /**
     * Ordenes de pago asociadas a una factura.
     */
    public function ordenesPago(int $facturaId): array
    {
        $stmt = $this->db->prepare("
            SELECT op.*, cb.nombre AS caja_nombre, u.nombre AS usuario_nombre
            FROM ordenes_pago op
            LEFT JOIN tesoreria_cuentas cb ON cb.id = op.caja_banco_id
            LEFT JOIN users u ON u.id = op.usuario_id
            WHERE op.factura_compra_id = ?
            ORDER BY op.numero DESC
        ");
        $stmt->execute([$facturaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Proveedores activos para el formulario.
     */
    public function proveedoresActivos(): array
    {
        return $this->db->query("
            SELECT id, razon_social, cuit, tipo_documento, numero_documento, condicion_iva_id
            FROM proveedores WHERE activo = 1 ORDER BY razon_social
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * OCs disponibles para facturar: aprobadas o recibidas, con proveedor
     * asignado, mostrando total, facturado y saldo (via tabla de relacion).
     * Si $proveedorId > 0, solo las de ese proveedor (para el form multi-OC).
     * Excluye las OCs ya cubiertas por facturas activas (saldo <= 0.02).
     */
    public function ocsDisponibles(?int $proveedorId = null): array
    {
        $sql = "
            SELECT oc.id,
                   oc.estado,
                   oc.proveedor_id,
                   p.razon_social AS proveedor_nombre,
                   COALESCE(ocd.total_oc, 0) AS total_oc,
                   COALESCE(fact.total_facturado, 0) AS total_facturado,
                   COALESCE(ocd.total_oc, 0) - COALESCE(fact.total_facturado, 0) AS saldo_oc
            FROM ordenes_compra oc
            JOIN proveedores p ON p.id = oc.proveedor_id AND p.activo = 1
            LEFT JOIN (
                SELECT orden_compra_id, SUM(cantidad * precio_unitario) AS total_oc
                FROM ordenes_compra_detalle
                GROUP BY orden_compra_id
            ) ocd ON ocd.orden_compra_id = oc.id
            LEFT JOIN (
                SELECT fco.oc_id, SUM(fco.monto_asignado) AS total_facturado
                FROM facturas_compra_ocs fco
                JOIN facturas_compra fc ON fc.id = fco.factura_id
                WHERE fc.estado = 'REGISTRADA'
                  AND COALESCE(fc.clase_comprobante,'FACTURA') = 'FACTURA'
                GROUP BY fco.oc_id
            ) fact ON fact.oc_id = oc.id
            WHERE oc.estado IN ('APROBADA','PARCIAL','RECIBIDA')
              AND oc.proveedor_id > 0
        ";
        $params = [];
        if ($proveedorId !== null && $proveedorId > 0) {
            $sql .= ' AND oc.proveedor_id = ?';
            $params[] = $proveedorId;
        }
        $sql .= " ORDER BY oc.id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Monedas activas para el selector.
     */
    public function monedas(): array
    {
        return $this->db->query("
            SELECT id_moned, nombre, simbolo FROM monedas ORDER BY id_moned
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Alicuotas de IVA activas (tabla impuestos) para el selector del form.
     * Se ordenan por porcentaje: 0% primero para que "Sin IVA" quede arriba.
     */
    public function impuestos(): array
    {
        return $this->db->query("
            SELECT id, nombre, codigo, porcentaje
            FROM impuestos
            WHERE activo = 1
            ORDER BY porcentaje ASC, nombre ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Moneda por defecto para la factura: la que usa el simbolo $ (peso).
     * Los ids de moneda varian por tenant, asi que se resuelve por dato.
     */
    public function monedaPorDefecto(): int
    {
        $id = (int)($this->db->query("
            SELECT id_moned FROM monedas WHERE simbolo = '$' ORDER BY id_moned LIMIT 1
        ")->fetchColumn() ?: 0);
        if ($id > 0) {
            return $id;
        }
        return (int)($this->db->query("SELECT id_moned FROM monedas ORDER BY id_moned LIMIT 1")->fetchColumn() ?: 0);
    }
}
