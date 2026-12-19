<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/helpers/Fiscal.php';
require_once BASE_PATH . '/app/services/LibroIvaService.php';

/**
 * Comprobante fiscal ARCA (factura / nota de credito / nota de debito).
 *
 * Emite el comprobante localmente con:
 *  - determinacion de letra/codigo segun condicion del emisor y receptor,
 *  - snapshots fiscales de emisor y receptor,
 *  - detalle con tratamiento y alicuota IVA,
 *  - desglose de IVA por alicuota y tributos,
 *  - numeracion correlativa por punto de venta y tipo,
 *  - validacion de periodo fiscal abierto,
 *  - trazabilidad con remito/NP de origen.
 *
 * El CAE/CAEA se registra despues con registrarCae() (por WSFEv1 o carga
 * manual controlada). Mientras no hay CAE, el comprobante queda PENDIENTE y
 * no entra en el Libro IVA (que solo toma EMITIDOS).
 */
class ComprobanteFiscal extends Model
{
    protected string $table = 'comprobantes_fiscales';

    public function __construct()
    {
        parent::__construct();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT cf.*, tc.codigo_afip AS tipo_codigo_afip, tc.letra AS tipo_letra,
                   tc.nombre AS tipo_nombre, tc.discrimina_iva, tc.requiere_cae,
                   COALESCE(cf.razon_social_receptor, cl.razon_social, cf.doc_numero_receptor) AS cliente,
                   COALESCE(cf.doc_numero_receptor, cl.cuit) AS cliente_cuit,
                   COALESCE(cf.domicilio_receptor, cl.direccion) AS cliente_direccion,
                   cf.condicion_iva_receptor_id AS cliente_condicion_iva,
                   j.nombre AS jurisdiccion_nombre,
                   asi.letra AS asociado_letra, asi.punto_venta AS asociado_pv,
                   asi.numero AS asociado_numero, asi.fecha AS asociado_fecha,
                   u.nombre AS usuario_nombre
            FROM comprobantes_fiscales cf
            LEFT JOIN tipos_comprobante tc ON tc.id = cf.tipo_comprobante_id
            LEFT JOIN clientes cl ON cl.id = cf.cliente_id
            LEFT JOIN jurisdicciones j ON j.id = cf.jurisdiccion_id
            LEFT JOIN comprobantes_fiscales asi ON asi.id = cf.comprobante_asociado_id
            LEFT JOIN users u ON u.id = cf.usuario_id
            WHERE cf.id = ?
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            if (empty($row['tipo_nombre'])) {
                $row['tipo_nombre'] = Fiscal::nombreTipoComprobante((string)($row['clase'] ?? 'FACTURA'), (string)($row['letra'] ?? 'X'));
            }
            $row['tipo_codigo_afip'] = $row['tipo_codigo_afip'] ?? $row['codigo_afip'];
            $row['condicion_iva_emisor'] = Fiscal::nombreCondicion((int)($row['condicion_iva_emisor_id'] ?? 0));
            $row['condicion_iva_receptor'] = Fiscal::nombreCondicion((int)($row['condicion_iva_receptor_id'] ?? 0));
        }
        return $row ?: null;
    }

    public function detalle(int $id): array
    {
        $stmt = $this->db->prepare("
            SELECT d.*, p.nombre AS producto_nombre, mp.nombre AS materia_prima_nombre
            FROM comprobantes_fiscales_detalle d
            LEFT JOIN productos p ON p.id = d.producto_id
            LEFT JOIN materias_primas mp ON mp.id = d.materia_prima_id
            WHERE d.comprobante_fiscal_id = ?
            ORDER BY d.id
        ");
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function tributos(int $id): array
    {
        $stmt = $this->db->prepare("
            SELECT ct.*, ta.nombre AS tributo_nombre, j.nombre AS jurisdiccion_nombre
            FROM comprobante_tributos ct
            LEFT JOIN tributos_afip ta ON ta.id = ct.tributo_afip_id
            LEFT JOIN jurisdicciones j ON j.id = ct.jurisdiccion_id
            WHERE ct.comprobante_modulo = 'COMPROBANTE_FISCAL'
              AND ct.comprobante_id = ?
            ORDER BY ct.id
        ");
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listar(array $filtros = []): array
    {
        $where = [];
        $params = [];
        if (!empty($filtros['estado'])) {
            $where[] = 'cf.estado = ?';
            $params[] = strtoupper((string)$filtros['estado']);
        }
        if (!empty($filtros['clase'])) {
            $where[] = 'cf.clase = ?';
            $params[] = strtoupper((string)$filtros['clase']);
        }
        if (!empty($filtros['letra'])) {
            $where[] = 'cf.letra = ?';
            $params[] = strtoupper((string)$filtros['letra']);
        }
        if (!empty($filtros['cliente_id'])) {
            $where[] = 'cf.cliente_id = ?';
            $params[] = (int)$filtros['cliente_id'];
        }
        if (!empty($filtros['desde']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filtros['desde'])) {
            $where[] = 'cf.fecha >= ?';
            $params[] = (string)$filtros['desde'];
        }
        if (!empty($filtros['hasta']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$filtros['hasta'])) {
            $where[] = 'cf.fecha <= ?';
            $params[] = (string)$filtros['hasta'];
        }
        if (!empty($filtros['texto'])) {
            $like = '%' . trim((string)$filtros['texto']) . '%';
            $where[] = '(cf.razon_social_receptor LIKE ? OR cf.doc_numero_receptor LIKE ? OR cf.numero LIKE ? OR cf.cae LIKE ? OR CAST(cf.numero AS CHAR) LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        $sql = "
            SELECT cf.*, tc.nombre AS tipo_nombre, tc.codigo_afip AS tipo_codigo_afip,
                   COALESCE(cf.razon_social_receptor, cl.razon_social, cf.doc_numero_receptor) AS cliente,
                   u.nombre AS usuario_nombre
            FROM comprobantes_fiscales cf
            LEFT JOIN tipos_comprobante tc ON tc.id = cf.tipo_comprobante_id
            LEFT JOIN clientes cl ON cl.id = cf.cliente_id
            LEFT JOIN users u ON u.id = cf.usuario_id
        ";
        if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
        $sql .= ' ORDER BY cf.fecha DESC, cf.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function puntosVenta(bool $soloActivos = true): array
    {
        $sql = "SELECT * FROM puntos_venta";
        if ($soloActivos) { $sql .= " WHERE activo = 1"; }
        $sql .= " ORDER BY numero";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function notasAsociadas(int $comprobanteId): array
    {
        $stmt = $this->db->prepare("
            SELECT cf.*, tc.nombre AS tipo_nombre
            FROM comprobantes_fiscales cf
            LEFT JOIN tipos_comprobante tc ON tc.id = cf.tipo_comprobante_id
            WHERE cf.comprobante_asociado_id = ? AND cf.estado IN ('EMITIDO','PENDIENTE')
            ORDER BY cf.fecha, cf.id
        ");
        $stmt->execute([$comprobanteId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saldoNotaCreditable(int $facturaId, ?string $moneda = null): float
    {
        $stmt = $this->db->prepare("
            SELECT total_ars, moneda_codigo FROM comprobantes_fiscales WHERE id = ? AND estado = 'EMITIDO'
        ");
        $stmt->execute([$facturaId]);
        $orig = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$orig) {
            return 0.0;
        }
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(cf.total_ars), 0)
            FROM comprobantes_fiscales cf
            JOIN tipos_comprobante tc ON tc.id = cf.tipo_comprobante_id
            WHERE cf.comprobante_asociado_id = ?
              AND cf.estado IN ('EMITIDO','PENDIENTE')
              AND tc.clase = 'NOTA_CREDITO'
        ");
        $stmt->execute([$facturaId]);
        $usado = (float)$stmt->fetchColumn();
        if ($moneda !== null && strtoupper($moneda) !== strtoupper((string)$orig['moneda_codigo'])) {
            // Se compara en ARS; el llamador informa el total en ARS.
            return max(0.0, (float)$orig['total_ars'] - $usado);
        }
        return max(0.0, (float)$orig['total_ars'] - $usado);
    }

    private function empresaActual(array $data): array
    {
        if (!empty($data['empresa_override']) && is_array($data['empresa_override'])) {
            return $data['empresa_override'];
        }
        if (function_exists('loadEmpresaFromDb')) {
            $e = loadEmpresaFromDb();
            if (!empty($e['nombre'])) {
                return $e;
            }
        }
        return function_exists('config') ? (array)config('empresa') : [];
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
     * Emite un comprobante fiscal de venta (Factura A/B/C o NC/ND).
     * Queda en estado PENDIENTE hasta registrar CAE/CAEA.
     */
    public function emitirVenta(array $data, int $usuarioId): int
    {
        $clienteId = (int)($data['cliente_id'] ?? 0);
        $fecha = trim((string)($data['fecha'] ?? date('Y-m-d')));
        $clase = strtoupper(trim((string)($data['clase'] ?? 'FACTURA')));
        $concepto = (int)($data['concepto'] ?? 1);
        $puntoVenta = (int)($data['punto_venta'] ?? 0);
        $moneda = strtoupper(trim((string)($data['moneda_codigo'] ?? 'ARS')));
        $cotizacion = (float)($data['cotizacion'] ?? 1);
        $items = $data['items'] ?? [];
        $tributosInput = $data['tributos'] ?? [];

        if (!in_array($clase, ['FACTURA', 'NOTA_CREDITO', 'NOTA_DEBITO'], true)) {
            throw new RuntimeException('Clase de comprobante no soportada. Use FACTURA, NOTA_CREDITO o NOTA_DEBITO.');
        }
        if (!in_array($concepto, [1, 2, 3], true)) {
            throw new RuntimeException('Concepto invalido. Use 1 Productos, 2 Servicios o 3 Productos y Servicios.');
        }
        if (!$this->fechaValida($fecha)) {
            throw new RuntimeException('La fecha del comprobante no es valida.');
        }
        if ($puntoVenta <= 0 || $puntoVenta > 99999) {
            throw new RuntimeException('Seleccione un punto de venta valido.');
        }
        if (!in_array($moneda, ['ARS', 'USD'], true)) {
            throw new RuntimeException('Moneda no soportada para facturacion local. Use ARS o USD.');
        }
        if ($moneda === 'USD' && $cotizacion <= 0) {
            throw new RuntimeException('Para facturar en USD ingrese una cotizacion mayor a cero.');
        }
        if ($moneda === 'ARS') {
            $cotizacion = 1.0;
        }
        if (empty($items) || !is_array($items)) {
            throw new RuntimeException('El comprobante debe tener al menos una linea de detalle.');
        }
        if ($concepto !== 1) {
            $sd = trim((string)($data['servicio_desde'] ?? ''));
            $sh = trim((string)($data['servicio_hasta'] ?? ''));
            if (!$this->fechaValida($sd) || !$this->fechaValida($sh)) {
                throw new RuntimeException('Para servicios o ambos debe informar el periodo de servicio desde y hasta.');
            }
            if ($sh < $sd) {
                throw new RuntimeException('La fecha hasta del servicio no puede ser anterior a la fecha desde.');
            }
            $vp = trim((string)($data['vencimiento_pago'] ?? ''));
            if ($vp !== '' && !$this->fechaValida($vp)) {
                throw new RuntimeException('La fecha de vencimiento de pago no es valida.');
            }
            if ($concepto === 2 && $vp === '') {
                throw new RuntimeException('Para servicios debe informar la fecha de vencimiento de pago.');
            }
        }

        // Periodo fiscal abierto.
        $libro = new LibroIvaService($this->db);
        $libro->verificarPeriodoAbierto($fecha);

        $empresa = $this->empresaActual($data);
        Fiscal::validarEmpresaParaFacturar($empresa);
        $condEmisor = (int)$empresa['condicion_iva_id'];

        $stmt = $this->db->prepare("SELECT * FROM clientes WHERE id = ? AND activo = 1");
        $stmt->execute([$clienteId]);
        $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$cliente) {
            throw new RuntimeException('Cliente no encontrado o inactivo.');
        }
        $condRaw = (int)($cliente['condicion_iva_id'] ?? 0);
        if ($condRaw <= 0) {
            if ($clienteId === 9999 || (empty($cliente['cuit']) && empty($cliente['numero_documento']))) {
                $condReceptor = Fiscal::COND_CONSUMIDOR_FINAL;
            } else {
                throw new RuntimeException('El cliente no tiene condicion frente al IVA configurada. Complete su ficha fiscal antes de facturar.');
            }
        } else {
            if (!isset(Fiscal::CONDICIONES[$condRaw])) {
                throw new RuntimeException('La condicion frente al IVA del cliente no es valida.');
            }
            $condReceptor = $condRaw;
        }
        $docTipoCliente = !empty($cliente['tipo_documento']) ? (int)$cliente['tipo_documento'] : null;
        $docNumCliente = (string)($cliente['numero_documento'] ?? $cliente['cuit'] ?? '');
        if ($docTipoCliente === null) {
            $docTipoCliente = Fiscal::normalizarNumero($docNumCliente) !== '' ? 80 : 99;
        }

        $comprobanteAsociado = null;
        $letra = null;
        if ($clase === 'FACTURA') {
            $letra = Fiscal::letraVenta($condEmisor, $condReceptor);
            if ($letra === null) {
                throw new RuntimeException('No se pudo determinar la letra de la factura. Verifique la condicion frente al IVA de la empresa y del cliente.');
            }
            if ($letra === 'E') {
                throw new RuntimeException('La factura de exportacion (E) requiere el circuito de exportacion y WSFEX.');
            }
        } else {
            $asocId = (int)($data['comprobante_asociado_id'] ?? 0);
            if ($asocId <= 0) {
                throw new RuntimeException('Una nota de credito/debito debe asociarse a un comprobante original.');
            }
            $stmt = $this->db->prepare("SELECT * FROM comprobantes_fiscales WHERE id = ? AND estado = 'EMITIDO'");
            $stmt->execute([$asocId]);
            $comprobanteAsociado = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$comprobanteAsociado) {
                throw new RuntimeException('El comprobante asociado no existe o no esta autorizado (EMITIDO).');
            }
            if ((int)$comprobanteAsociado['cliente_id'] !== $clienteId) {
                throw new RuntimeException('El comprobante asociado pertenece a otro cliente.');
            }
            $letra = strtoupper((string)$comprobanteAsociado['letra']);
            if (!in_array($letra, ['A', 'B', 'C'], true)) {
                throw new RuntimeException('La letra del comprobante asociado no admite nota de credito/debito.');
            }
        }

        if ($clase === 'FACTURA' && ($data['origen_modulo'] ?? '') === 'REMITO_SALIDA' && (int)($data['origen_id'] ?? 0) > 0) {
            $stDupRem = $this->db->prepare("
                SELECT id FROM comprobantes_fiscales
                WHERE origen_modulo = 'REMITO_SALIDA' AND origen_id = ?
                  AND clase = 'FACTURA' AND estado IN ('PENDIENTE','EMITIDO')
                LIMIT 1
            ");
            $stDupRem->execute([(int)$data['origen_id']]);
            $dupRem = $stDupRem->fetchColumn();
            if ($dupRem) {
                throw new RuntimeException('El remito ya tiene un comprobante fiscal asociado (#' . (int)$dupRem . ').');
            }
        }

        if (!Fiscal::receptorValidoParaLetra($letra, $condReceptor)) {
            throw new RuntimeException(sprintf(
                'La condicion del cliente (%s) no corresponde a comprobantes %s.',
                Fiscal::nombreCondicion($condReceptor), $letra
            ));
        }

        // Validar punto de venta (el bloqueo FOR UPDATE se toma dentro de la transaccion).
        $stmt = $this->db->prepare("SELECT * FROM puntos_venta WHERE numero = ? AND activo = 1");
        $stmt->execute([$puntoVenta]);
        $pv = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$pv) {
            throw new RuntimeException('El punto de venta ' . $puntoVenta . ' no existe o esta inactivo. Configuralo en Facturacion -> Puntos de venta.');
        }

        $codigoAfip = Fiscal::codigoAfipTipo($clase, $letra);
        if ($codigoAfip === null) {
            throw new RuntimeException('No hay codigo ARCA para ' . $clase . ' letra ' . $letra . '.');
        }
        $stmt = $this->db->prepare("SELECT * FROM tipos_comprobante WHERE codigo_afip = ? AND letra = ? AND activo = 1 LIMIT 1");
        $stmt->execute([$codigoAfip, $letra]);
        $tipoCbte = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$tipoCbte) {
            throw new RuntimeException('El tipo de comprobante ' . $codigoAfip . '/' . $letra . ' no esta en el catalogo tipos_comprobante.');
        }

        $alicuotasValidas = [0.0, 2.5, 5.0, 10.5, 21.0, 27.0];
        $detalle = [];
        $sum = [
            'neto_gravado' => 0.0, 'neto_no_gravado' => 0.0, 'exento' => 0.0,
            'iva_21' => 0.0, 'iva_105' => 0.0, 'iva_27' => 0.0, 'iva_5' => 0.0, 'iva_25' => 0.0,
            'percepciones' => 0.0, 'total' => 0.0,
            'total_ars' => 0.0, 'total_usd' => 0.0,
            'neto_gravado_ars' => 0.0, 'no_gravado_ars' => 0.0, 'exento_ars' => 0.0, 'iva_ars' => 0.0,
        ];

        foreach ($items as $idx => $item) {
            if (!is_array($item)) { continue; }
            $descripcion = trim((string)($item['descripcion'] ?? ''));
            $cantidad = (float)($item['cantidad'] ?? 0);
            $precio = (float)($item['precio_unitario'] ?? ($item['precio'] ?? 0));
            $descPct = max(0, min(100, (float)($item['descuento_pct'] ?? 0)));
            $alicuota = round((float)($item['alicuota_iva'] ?? 0), 2);
            $tratamiento = strtoupper(trim((string)($item['tratamiento_iva'] ?? 'GRAVADO')));
            if (!isset(Fiscal::TRATAMIENTOS_IVA[$tratamiento])) {
                $tratamiento = 'GRAVADO';
            }
            if ($descripcion === '') {
                throw new RuntimeException('La linea ' . ($idx + 1) . ' no tiene descripcion.');
            }
            if ($cantidad <= 0) {
                throw new RuntimeException('La linea ' . ($idx + 1) . ' debe tener cantidad mayor a cero.');
            }
            if ($precio < 0) {
                throw new RuntimeException('La linea ' . ($idx + 1) . ' no puede tener precio negativo.');
            }

            $bruto = round($cantidad * $precio, 2);
            if ($descPct > 0) {
                $bruto = round($bruto * (1 - $descPct / 100), 2);
            }

            if ($letra === 'C') {
                // Monotributo/Exento no discrimina IVA ni genera debito fiscal.
                $tratamientoFinal = 'NO_GRAVADO';
                $alicuotaFinal = 0.0;
            } else {
                if ($tratamiento === 'EXPORTACION') {
                    throw new RuntimeException('La linea ' . ($idx + 1) . ' es de exportacion; use el circuito de factura E.');
                }
                $tratamientoFinal = $tratamiento;
                $alicuotaFinal = $tratamientoFinal === 'GRAVADO' ? $alicuota : 0.0;
            }
            if ($tratamientoFinal === 'GRAVADO' && Fiscal::codigoAlicuotaAfip($alicuotaFinal) === null) {
                throw new RuntimeException('La alicuota IVA ' . $alicuotaFinal . '% de la linea ' . ($idx + 1) . ' no es una alicuota ARCA valida (0, 2.5, 5, 10.5, 21, 27).');
            }

            $iva = 0.0;
            $baseGravada = 0.0;
            $baseNoGravada = 0.0;
            $baseExenta = 0.0;
            if ($tratamientoFinal === 'GRAVADO') {
                $baseGravada = $bruto;
                $iva = round($bruto * $alicuotaFinal / 100, 2);
            } elseif ($tratamientoFinal === 'EXENTO') {
                $baseExenta = $bruto;
            } else {
                $baseNoGravada = $bruto;
            }
            $totalLinea = round($bruto + $iva, 2);

            // Conversiones duales por linea.
            $netoArs = $moneda === 'USD' ? round($bruto * $cotizacion, 2) : round($bruto, 2);
            $netoUsd = $moneda === 'USD' ? round($bruto, 2) : round($bruto / $cotizacion, 2);
            $ivaArs = $moneda === 'USD' ? round($iva * $cotizacion, 2) : round($iva, 2);
            $ivaUsd = $moneda === 'USD' ? round($iva, 2) : round($iva / $cotizacion, 2);
            $totalArs = round($netoArs + $ivaArs, 2);
            $totalUsd = round($netoUsd + $ivaUsd, 2);

            $sum['neto_gravado'] += $baseGravada;
            $sum['neto_no_gravado'] += $baseNoGravada;
            $sum['exento'] += $baseExenta;
            $sum['total'] += $totalLinea;
            $sum['total_ars'] += $totalArs;
            $sum['total_usd'] += $totalUsd;
            $sum['neto_gravado_ars'] += $moneda === 'USD' ? round($baseGravada * $cotizacion, 2) : round($baseGravada, 2);
            $sum['no_gravado_ars'] += $moneda === 'USD' ? round($baseNoGravada * $cotizacion, 2) : round($baseNoGravada, 2);
            $sum['exento_ars'] += $moneda === 'USD' ? round($baseExenta * $cotizacion, 2) : round($baseExenta, 2);
            $sum['iva_ars'] += $ivaArs;

            $claveAli = number_format($alicuotaFinal, 2, '.', '');
            if ($baseGravada > 0) {
                $campoIva = match ($claveAli) {
                    '21.00' => 'iva_21', '10.50' => 'iva_105', '27.00' => 'iva_27',
                    '5.00' => 'iva_5', '2.50' => 'iva_25', default => null,
                };
                if ($campoIva !== null) {
                    $sum[$campoIva] += $iva;
                }
            }

            $detalle[] = [
                'producto_id' => !empty($item['producto_id']) ? (int)$item['producto_id'] : null,
                'materia_prima_id' => !empty($item['materia_prima_id']) ? (int)$item['materia_prima_id'] : null,
                'unidad_medida' => trim((string)($item['unidad_medida'] ?? '')) ?: null,
                'descripcion' => $descripcion,
                'cantidad' => $cantidad,
                'precio_unitario' => $precio,
                'descuento_pct' => $descPct,
                'alicuota_iva' => $alicuotaFinal,
                'tratamiento_iva' => $tratamientoFinal,
                'neto' => round($bruto, 2),
                'iva' => $iva,
                'total' => $totalLinea,
                'neto_ars' => $netoArs,
                'iva_ars' => $ivaArs,
                'total_ars' => $totalArs,
                'neto_usd' => $netoUsd,
                'iva_usd' => $ivaUsd,
                'total_usd' => $totalUsd,
            ];
        }
        if (empty($detalle)) {
            throw new RuntimeException('No hay lineas validas para emitir.');
        }

        // Tributos / percepciones.
        $tributos = [];
        foreach ($tributosInput as $t) {
            if (!is_array($t)) { continue; }
            $modo = strtoupper(trim((string)($t['modo'] ?? 'AGREGAR')));
            if (!in_array($modo, ['AGREGAR', 'INCLUIDO'], true)) {
                $modo = 'AGREGAR';
            }
            // Los impuestos INCLUIDO son informativos: ya estan dentro del precio.
            if ($modo === 'INCLUIDO') { continue; }
            $tipo = strtoupper(trim((string)($t['tipo'] ?? 'PERCEPCION_IVA')));
            if (!in_array($tipo, ['PERCEPCION_IVA', 'PERCEPCION_IIBB', 'IIBB', 'IMPUESTO_INTERNO', 'MUNICIPAL', 'OTRO'], true)) {
                $tipo = 'OTRO';
            }
            $ali = (float)($t['alicuota'] ?? 0);
            $base = (float)($t['base_imponible'] ?? 0);
            $importe = isset($t['importe']) && $t['importe'] !== '' ? (float)$t['importe'] : 0.0;
            if (isset($t['importe_ars']) || isset($t['importe_usd'])) {
                if ($moneda === 'USD') {
                    $importe = (float)($t['importe_usd'] ?? 0);
                    if ($ali > 0) { $base = round($importe * 100 / $ali, 2); }
                    elseif ($cotizacion > 0) { $base = (float)($t['base_imponible'] ?? 0) / $cotizacion; }
                } else {
                    $importe = (float)($t['importe_ars'] ?? $importe);
                    $base = (float)($t['base_imponible'] ?? 0);
                }
            }
            if ($importe <= 0 && $base > 0 && $ali > 0) {
                $importe = round($base * $ali / 100, 2);
            }
            if ($importe <= 0) { continue; }
            $importeArs = $moneda === 'USD' ? round($importe * $cotizacion, 2) : round($importe, 2);
            $importeUsd = $moneda === 'USD' ? round($importe, 2) : round($importe / $cotizacion, 2);
            $sum['percepciones'] += $importe;
            $sum['total'] += $importe;
            $sum['total_ars'] += $importeArs;
            $sum['total_usd'] += $importeUsd;
            $ambito = strtoupper(trim((string)($t['ambito'] ?? 'NACIONAL')));
            if (!in_array($ambito, ['NACIONAL','PROVINCIAL','MUNICIPAL','OTRO'], true)) $ambito = 'NACIONAL';
            $sobre = strtoupper(trim((string)($t['sobre'] ?? 'NETO')));
            if (!in_array($sobre, ['NETO','TOTAL','GRAVADO'], true)) $sobre = 'NETO';
            $tributos[] = [
                'tipo' => $tipo,
                'tributo_afip_id' => !empty($t['tributo_afip_id']) ? (int)$t['tributo_afip_id'] : null,
                'impuesto_id' => !empty($t['impuesto_id']) ? (int)$t['impuesto_id'] : null,
                'jurisdiccion_id' => !empty($t['jurisdiccion_id']) ? (int)$t['jurisdiccion_id'] : null,
                'regimen_id' => !empty($t['regimen_id']) ? (int)$t['regimen_id'] : null,
                'descripcion' => trim((string)($t['descripcion'] ?? 'Percepcion')) ?: 'Percepcion',
                'base_imponible' => $base,
                'alicuota' => $ali,
                'importe' => $importe,
                'importe_ars' => $importeArs,
                'importe_usd' => $importeUsd,
                'modo' => 'AGREGAR',
                'ambito' => $ambito,
                'sobre' => $sobre,
                'base_minima' => (float)($t['base_minima'] ?? 0),
            ];
        }
        $sum['total'] = round($sum['total'], 2);
        $sum['total_ars'] = round($sum['total_ars'], 2);
        $sum['total_usd'] = round($sum['total_usd'], 2);
        if ($sum['total'] <= 0) {
            throw new RuntimeException('El total del comprobante debe ser mayor a cero.');
        }

        // Validacion del receptor con el total ya calculado.
        [$docTipo, $docNum, $condReceptor] = Fiscal::validarReceptorVenta(
            $letra, $condReceptor, $docTipoCliente, $docNumCliente, $sum['total'], 'cliente'
        );

        // Nota de credito no puede superar el saldo del comprobante original.
        if ($clase === 'NOTA_CREDITO' && $comprobanteAsociado) {
            $disponible = $this->saldoNotaCreditable((int)$comprobanteAsociado['id']);
            if ($sum['total_ars'] > $disponible + 0.02) {
                throw new RuntimeException(sprintf(
                    'La nota de credito (%s ARS) supera el saldo disponible del comprobante original (%s ARS).',
                    number_format($sum['total_ars'], 2, '.', ','),
                    number_format($disponible, 2, '.', ',')
                ));
            }
        }

        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) { $this->db->beginTransaction(); }
        try {
            // Bloquear el punto de venta para que la numeracion sea correlativa y segura.
            $stPvLock = $this->db->prepare("SELECT * FROM puntos_venta WHERE numero = ? AND activo = 1 FOR UPDATE");
            $stPvLock->execute([$puntoVenta]);
            if (!$stPvLock->fetch(PDO::FETCH_ASSOC)) {
                throw new RuntimeException('El punto de venta ' . $puntoVenta . ' no existe o esta inactivo.');
            }

            // Correlatividad por punto de venta + tipo de comprobante.
            $stmt = $this->db->prepare("
                SELECT COALESCE(MAX(numero), 0) + 1
                FROM comprobantes_fiscales
                WHERE punto_venta = ? AND tipo_comprobante_id = ?
            ");
            $stmt->execute([$puntoVenta, (int)$tipoCbte['id']]);
            $numero = (int)$stmt->fetchColumn();
            if ($numero <= 0) { $numero = 1; }

            $snapshotEmisor = [
                'razon_social_emisor' => $empresa['nombre'] ?? '',
                'cuit_emisor' => Fiscal::normalizarNumero((string)($empresa['cuit'] ?? '')),
                'domicilio_emisor' => trim((string)($empresa['domicilio_fiscal'] ?? '')) ?: trim((string)($empresa['direccion'] ?? '')),
                'condicion_iva_emisor_id' => $condEmisor,
            ];
            $snapshotReceptor = [
                'razon_social_receptor' => $cliente['razon_social'] ?? '',
                'domicilio_receptor' => trim((string)($cliente['direccion'] ?? '')),
                'ingresos_brutos_receptor' => trim((string)($cliente['ingresos_brutos'] ?? '')) ?: null,
                'condicion_iva_receptor_id' => $condReceptor,
                'doc_tipo_receptor' => $docTipo,
                'doc_numero_receptor' => $docNum,
            ];

            $estadoInicial = !empty($data['estado_inicial']) && in_array($data['estado_inicial'], ['PENDIENTE', 'EMITIDO'], true)
                ? $data['estado_inicial']
                : 'PENDIENTE';

            $stmt = $this->db->prepare("
                INSERT INTO comprobantes_fiscales
                    (tipo_comprobante_id, letra, codigo_afip, clase, concepto,
                     punto_venta, numero, fecha, servicio_desde, servicio_hasta, vencimiento_pago,
                     cliente_id, condicion_iva_receptor_id, doc_tipo_receptor, doc_numero_receptor,
                     jurisdiccion_id,
                     razon_social_emisor, cuit_emisor, domicilio_emisor, condicion_iva_emisor_id,
                     razon_social_receptor, domicilio_receptor, ingresos_brutos_receptor,
                     origen_modulo, origen_id, motivo, observaciones,
                     moneda_codigo, cotizacion,
                     neto_gravado, neto_no_gravado, exento,
                     iva_21, iva_105, iva_27, iva_5, iva_25,
                     percepciones, total, total_ars, total_usd,
                     cae, cae_vencimiento, estado,
                     comprobante_asociado_id, usuario_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                (int)$tipoCbte['id'], $letra, $codigoAfip, $clase, $concepto,
                $puntoVenta, $numero, $fecha,
                $concepto !== 1 ? trim((string)($data['servicio_desde'] ?? '')) ?: null : null,
                $concepto !== 1 ? trim((string)($data['servicio_hasta'] ?? '')) ?: null : null,
                trim((string)($data['vencimiento_pago'] ?? '')) ?: null,
                $clienteId, $condReceptor, $docTipo, $docNum,
                !empty($data['jurisdiccion_id']) ? (int)$data['jurisdiccion_id'] : (!empty($cliente['jurisdiccion_iibb']) ? (int)$cliente['jurisdiccion_iibb'] : null),
                $snapshotEmisor['razon_social_emisor'],
                $snapshotEmisor['cuit_emisor'],
                $snapshotEmisor['domicilio_emisor'],
                $snapshotEmisor['condicion_iva_emisor_id'],
                $snapshotReceptor['razon_social_receptor'],
                $snapshotReceptor['domicilio_receptor'],
                $snapshotReceptor['ingresos_brutos_receptor'],
                trim((string)($data['origen_modulo'] ?? '')) ?: null,
                !empty($data['origen_id']) ? (int)$data['origen_id'] : null,
                trim((string)($data['motivo'] ?? '')) ?: null,
                trim((string)($data['observaciones'] ?? '')) ?: null,
                $moneda, $cotizacion,
                round($sum['neto_gravado'], 2), round($sum['neto_no_gravado'], 2), round($sum['exento'], 2),
                round($sum['iva_21'], 2), round($sum['iva_105'], 2), round($sum['iva_27'], 2),
                round($sum['iva_5'], 2), round($sum['iva_25'], 2),
                round($sum['percepciones'], 2), round($sum['total'], 2),
                round($sum['total_ars'], 2), round($sum['total_usd'], 2),
                null, null, $estadoInicial,
                $comprobanteAsociado ? (int)$comprobanteAsociado['id'] : null,
                $usuarioId,
            ]);
            $id = (int)$this->db->lastInsertId();

            $stmtDet = $this->db->prepare("
                INSERT INTO comprobantes_fiscales_detalle
                    (comprobante_fiscal_id, producto_id, materia_prima_id, unidad_medida,
                     descripcion, cantidad, precio_unitario, descuento_pct,
                     alicuota_iva, tratamiento_iva,
                     neto_ars, iva_ars, total_ars, neto_usd, iva_usd, total_usd,
                     moneda_codigo, cotizacion, precio_unitario_ars, precio_unitario_usd,
                     importe_ars, importe_usd)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($detalle as $d) {
                $precioArs = $moneda === 'USD' ? round((float)$d['precio_unitario'] * $cotizacion, 6) : round((float)$d['precio_unitario'], 6);
                $precioUsd = $moneda === 'USD' ? round((float)$d['precio_unitario'], 6) : round((float)$d['precio_unitario'] / $cotizacion, 6);
                $stmtDet->execute([
                    $id, $d['producto_id'], $d['materia_prima_id'], $d['unidad_medida'],
                    $d['descripcion'], $d['cantidad'], $d['precio_unitario'], $d['descuento_pct'],
                    $d['alicuota_iva'], $d['tratamiento_iva'],
                    $d['neto_ars'], $d['iva_ars'], $d['total_ars'],
                    $d['neto_usd'], $d['iva_usd'], $d['total_usd'],
                    $moneda, $cotizacion, $precioArs, $precioUsd,
                    $d['neto_ars'], $d['neto_usd'],
                ]);
            }

            $stmtTrib = $this->db->prepare("
                INSERT INTO comprobante_tributos
                    (comprobante_modulo, comprobante_id, tipo, tributo_afip_id, impuesto_id,
                     jurisdiccion_id, regimen_id, descripcion, base_imponible, alicuota, importe,
                     moneda_codigo, cotizacion, importe_ars, importe_usd,
                     modo, ambito, sobre, base_minima)
                VALUES ('COMPROBANTE_FISCAL', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($tributos as $t) {
                $stmtTrib->execute([
                    $id, $t['tipo'], $t['tributo_afip_id'], $t['impuesto_id'],
                    $t['jurisdiccion_id'], $t['regimen_id'], $t['descripcion'],
                    $t['base_imponible'], $t['alicuota'], $t['importe'],
                    $moneda, $cotizacion, $t['importe_ars'], $t['importe_usd'],
                    $t['modo'] ?? 'AGREGAR', $t['ambito'] ?? 'NACIONAL',
                    $t['sobre'] ?? 'NETO', $t['base_minima'] ?? 0,
                ]);
            }

            if (!$inTransaction) { $this->db->commit(); }
        } catch (Throwable $e) {
            if (!$inTransaction && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }

        if (class_exists('AuditLog')) {
            AuditLog::registrar('COMPROBANTE_FISCAL_EMITIDO', [
                'comprobante_id' => $id,
                'tipo' => $clase,
                'letra' => $letra,
                'punto_venta' => $puntoVenta,
                'numero' => $numero,
                'cliente_id' => $clienteId,
                'total' => $sum['total_ars'],
                'estado' => $estadoInicial,
            ], 'warning', null, $usuarioId);
        }
        return $id;
    }

    /**
     * Registra el CAE/CAEA (por WSFEv1 o carga controlada) y pasa a EMITIDO.
     */
    public function registrarCae(int $id, string $cae, string $vencimiento, int $usuarioId, ?array $respuesta = null): void
    {
        $cae = Fiscal::normalizarNumero($cae);
        if (strlen($cae) !== 14) {
            throw new RuntimeException('El CAE debe tener 14 digitos.');
        }
        if (!$this->fechaValida($vencimiento)) {
            throw new RuntimeException('La fecha de vencimiento del CAE no es valida.');
        }
        $st = $this->db->prepare("SELECT * FROM comprobantes_fiscales WHERE id = ? FOR UPDATE");
        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) { $this->db->beginTransaction(); }
        try {
            $st->execute([$id]);
            $cb = $st->fetch(PDO::FETCH_ASSOC);
            if (!$cb) {
                throw new RuntimeException('Comprobante no encontrado.');
            }
            if ($cb['estado'] === 'EMITIDO' && !empty($cb['cae'])) {
                throw new RuntimeException('El comprobante ya tiene CAE registrado.');
            }
            if (!in_array($cb['estado'], ['PENDIENTE', 'RECHAZADO', 'BORRADOR'], true)) {
                throw new RuntimeException('El comprobante no admite registro de CAE en su estado actual (' . $cb['estado'] . ').');
            }
            $stmt = $this->db->prepare("
                UPDATE comprobantes_fiscales
                SET cae = ?, cae_vencimiento = ?, estado = 'EMITIDO', response_json = COALESCE(?, response_json)
                WHERE id = ?
            ");
            $stmt->execute([
                $cae, $vencimiento,
                $respuesta !== null ? json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                $id,
            ]);
            if (!$inTransaction) { $this->db->commit(); }
        } catch (Throwable $e) {
            if (!$inTransaction && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
        if (class_exists('AuditLog')) {
            AuditLog::registrar('COMPROBANTE_FISCAL_CAE', [
                'comprobante_id' => $id, 'cae' => $cae, 'vencimiento' => $vencimiento,
            ], 'warning', null, $usuarioId);
        }
    }

    /**
     * Guarda el error de una comunicacion fallida sin cambiar el estado
     * PENDIENTE (sirve para reintentar sin perder el comprobante).
     */
    public function registrarErrorArca(int $id, string $motivo, ?array $respuesta = null): void
    {
        $this->db->prepare("
            UPDATE comprobantes_fiscales
            SET response_json = ?
            WHERE id = ? AND estado IN ('PENDIENTE','RECHAZADO')
        ")->execute([
            json_encode(['error' => $motivo, 'respuesta' => $respuesta], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $id,
        ]);
    }

    public function marcarRechazado(int $id, string $motivo, ?array $respuesta = null): void
    {
        $this->db->prepare("
            UPDATE comprobantes_fiscales
            SET estado = 'RECHAZADO', response_json = COALESCE(?, response_json)
            WHERE id = ? AND estado IN ('PENDIENTE','BORRADOR')
        ")->execute([
            json_encode(['motivo' => $motivo, 'respuesta' => $respuesta], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $id,
        ]);
    }
}
