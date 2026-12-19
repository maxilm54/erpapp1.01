<?php
require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/core/Csrf.php';
require_once BASE_PATH . '/app/models/ComprobanteFiscal.php';
require_once BASE_PATH . '/app/models/Cliente.php';
require_once BASE_PATH . '/app/models/Notapedido.php';
require_once BASE_PATH . '/app/models/Remitosalida.php';
require_once BASE_PATH . '/app/services/LibroIvaService.php';
require_once BASE_PATH . '/app/services/IvaSimpleService.php';
require_once BASE_PATH . '/app/services/PdfService.php';
require_once BASE_PATH . '/app/helpers/Fiscal.php';

/**
 * Facturacion fiscal ARCA: comprobantes, libros IVA y configuracion.
 */
class FiscalController extends Controller
{
    private ComprobanteFiscal $model;
    private LibroIvaService $libro;
    private PDO $db;

    public function __construct()
    {
        $this->model = new ComprobanteFiscal();
        $this->libro = new LibroIvaService();
        $this->db = Database::getInstance();
    }

    private function requireTenant(): void
    {
        Auth::requireLogin();
        Auth::requireTenant();
    }

    public function index(): void
    {
        $this->requireTenant();
        $filtros = [
            'estado' => trim((string)($_GET['estado'] ?? '')),
            'clase' => trim((string)($_GET['clase'] ?? '')),
            'letra' => trim((string)($_GET['letra'] ?? '')),
            'desde' => trim((string)($_GET['desde'] ?? '')),
            'hasta' => trim((string)($_GET['hasta'] ?? '')),
            'texto' => trim((string)($_GET['texto'] ?? '')),
        ];
        $this->view('fiscal/index', [
            'title' => 'Comprobantes fiscales',
            'comprobantes' => $this->model->listar($filtros),
            'filtros' => $filtros,
        ]);
    }

    /**
     * Formulario de emision. Origenes: remito_id, nota_pedido_id,
     * comprobante_asociado_id (NC/ND) o carga manual.
     */
    public function create(): void
    {
        $this->requireTenant();
        $empresa = loadEmpresaFromDb();
        $faltantes = Fiscal::faltantesEmpresa($empresa);

        $puntosVenta = $this->model->puntosVenta(true);
        $clientes = (new Cliente())->allactive();
        $condicionesIva = Fiscal::CONDICIONES;
        $tiposDocumento = Fiscal::TIPOS_DOCUMENTO;

        $origen = null;
        $items = [];
        $clienteId = 0;
        $moneda = 'ARS';
        $cotizacion = 1;
        $claseInicial = 'FACTURA';
        $comprobanteAsociado = null;
        $asociadoErr = null;

        $remitoId = (int)($_GET['remito_id'] ?? 0);
        $npId = (int)($_GET['nota_pedido_id'] ?? 0);
        $asocId = (int)($_GET['comprobante_asociado_id'] ?? 0);
        $claseGet = strtoupper((string)($_GET['clase'] ?? 'FACTURA'));

        try {
            if ($remitoId > 0) {
                $stmt = $this->db->prepare("SELECT * FROM remitos_salida WHERE id = ?");
                $stmt->execute([$remitoId]);
                $rem = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$rem) { throw new RuntimeException('Remito no encontrado.'); }
                $clienteId = (int)($rem['cliente_id'] ?? 0);
                if ($clienteId <= 0) {
                    // Remito manual sin cliente_id: usar cliente ocasional.
                    $clienteId = 9999;
                }
                $dup = $this->db->prepare("
                    SELECT id FROM comprobantes_fiscales
                    WHERE origen_modulo = 'REMITO_SALIDA' AND origen_id = ?
                      AND clase = 'FACTURA' AND estado IN ('PENDIENTE','EMITIDO')
                    LIMIT 1
                ");
                $dup->execute([$remitoId]);
                $yaFacturado = $dup->fetchColumn();
                if ($yaFacturado) {
                    $_SESSION['warning'] = 'El remito ya tiene un comprobante fiscal asociado (#' . (int)$yaFacturado . '). Si necesita ajustar emita una nota de credito.';
                    header('Location: ' . BASE_URL . '/fiscal/show/' . (int)$yaFacturado);
                    exit;
                }
                $moneda = strtoupper((string)($rem['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
                $cotizacion = (float)($rem['cotizacion'] ?? 1) ?: 1;
                $items = $this->itemsDesdeRemito($remitoId, $moneda, $cotizacion);
                $origen = ['modulo' => 'REMITO_SALIDA', 'id' => $remitoId, 'label' => 'Remito de Salida #' . $remitoId];
            } elseif ($npId > 0) {
                $np = (new NotaPedido())->findWithDetalle($npId);
                if (!$np) { throw new RuntimeException('Nota de pedido no encontrada.'); }
                $clienteId = (int)$np['cliente_id'];
                $moneda = strtoupper((string)($np['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
                $cotizacion = (float)($np['cotizacion'] ?? 1) ?: 1;
                $items = $this->itemsDesdeNp($np);
                $origen = ['modulo' => 'NOTA_PEDIDO', 'id' => $npId, 'label' => 'Nota de Pedido #' . $npId];
            } elseif ($asocId > 0) {
                $orig = $this->model->find($asocId);
                if (!$orig) { throw new RuntimeException('Comprobante original no encontrado.'); }
                if ($orig['estado'] !== 'EMITIDO') { throw new RuntimeException('Solo se puede asociar a un comprobante EMITIDO.'); }
                $comprobanteAsociado = $orig;
                $clienteId = (int)$orig['cliente_id'];
                $moneda = strtoupper((string)$orig['moneda_codigo']) === 'USD' ? 'USD' : 'ARS';
                $cotizacion = (float)$orig['cotizacion'] ?: 1;
                $claseInicial = in_array($claseGet, ['NOTA_CREDITO', 'NOTA_DEBITO'], true) ? $claseGet : 'NOTA_CREDITO';
                foreach ($this->model->detalle($asocId) as $d) {
                    $items[] = [
                        'descripcion' => $d['descripcion'],
                        'cantidad' => (float)$d['cantidad'],
                        'precio_unitario' => (float)$d['precio_unitario'],
                        'alicuota_iva' => (float)$d['alicuota_iva'],
                        'tratamiento_iva' => $d['tratamiento_iva'] ?: 'GRAVADO',
                        'producto_id' => $d['producto_id'],
                        'materia_prima_id' => $d['materia_prima_id'],
                        'unidad_medida' => $d['unidad_medida'],
                    ];
                }
            }
        } catch (Throwable $e) {
            $asociadoErr = $e->getMessage();
        }

        $cliente = null;
        if ($clienteId > 0) {
            $stCli = $this->db->prepare("SELECT * FROM clientes WHERE id = ?");
            $stCli->execute([$clienteId]);
            $cliente = $stCli->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        $jurisdicciones = [];
        try {
            foreach ($this->db->query("SELECT id, nombre FROM jurisdicciones ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $j) {
                $jurisdicciones[(int)$j['id']] = $j['nombre'];
            }
        } catch (Throwable $e) {
            $jurisdicciones = [];
        }

        $this->view('fiscal/form', [
            'title' => 'Emitir comprobante fiscal',
            'empresa' => $empresa,
            'faltantesEmpresa' => $faltantes,
            'puntosVenta' => $puntosVenta,
            'clientes' => $clientes,
            'condicionesIva' => $condicionesIva,
            'tiposDocumento' => $tiposDocumento,
            'origen' => $origen,
            'items' => $items,
            'clienteId' => $clienteId,
            'cliente' => $cliente,
            'jurisdicciones' => $jurisdicciones,
            'moneda' => $moneda,
            'cotizacion' => $cotizacion,
            'claseInicial' => $claseInicial,
            'comprobanteAsociado' => $comprobanteAsociado,
            'asociadoErr' => $asociadoErr,
            'csrf' => Csrf::generate(),
        ]);
    }

    private function itemsDesdeRemito(int $remitoId, string $monedaDoc, float $cotDoc): array
    {
        $stmt = $this->db->prepare("
            SELECT d.*, COALESCE(p.nombre, mp.nombre, d.descripcion) AS nombre,
                   COALESCE(d.tratamiento_iva, p.tratamiento_iva, mp.tratamiento_iva, 'GRAVADO') AS tratamiento_iva,
                   COALESCE(p.unidad_medida, mp.id_unidadmedida, '') AS unidad_medida_src
            FROM remitos_salida_detalle d
            LEFT JOIN productos p ON p.id = d.producto_id
            LEFT JOIN materias_primas mp ON mp.id = d.materia_prima_id
            WHERE d.remito_id = ?
            ORDER BY d.id
        ");
        $stmt->execute([$remitoId]);
        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $d) {
            $lineMoneda = strtoupper((string)($d['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
            $lineCot = (float)($d['cotizacion'] ?? 1) ?: 1;
            $precio = (float)$d['precio_unitario'];
            $precioArs = $lineMoneda === 'USD' ? $precio * $lineCot : $precio;
            $precioUsd = $lineMoneda === 'USD' ? $precio : ($lineCot > 0 ? $precio / $lineCot : $precio);
            $items[] = [
                'descripcion' => (string)($d['nombre'] ?: $d['descripcion']),
                'cantidad' => (float)$d['cantidad'],
                'precio_unitario' => $monedaDoc === 'ARS' ? $precioArs
                    : ($lineMoneda === 'USD' ? $precio : ($cotDoc > 0 ? $precio / $cotDoc : $precio)),
                'alicuota_iva' => (float)($d['alicuota_iva'] ?? 0),
                'tratamiento_iva' => $d['tratamiento_iva'] ?: 'GRAVADO',
                'producto_id' => $d['producto_id'],
                'materia_prima_id' => $d['materia_prima_id'],
                'unidad_medida' => $d['unidad_medida_src'] ?? null,
            ];
        }
        return $items;
    }

    private function itemsDesdeNp(array $np): array
    {
        $monedaDoc = strtoupper((string)($np['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
        $cotDoc = (float)($np['cotizacion'] ?? 1) ?: 1;
        $stmt = $this->db->prepare("
            SELECT d.*, COALESCE(p.nombre, mp.nombre, d.descripcion) AS nombre,
                   COALESCE(d.tratamiento_iva, p.tratamiento_iva, mp.tratamiento_iva, 'GRAVADO') AS tratamiento_iva,
                   COALESCE(p.unidad_medida, mp.id_unidadmedida, '') AS unidad_medida_src
            FROM notas_pedido_detalle d
            LEFT JOIN productos p ON p.id = d.producto_id
            LEFT JOIN materias_primas mp ON mp.id = d.materia_prima_id
            WHERE d.nota_pedido_id = ?
            ORDER BY d.id
        ");
        $stmt->execute([(int)$np['id']]);
        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $d) {
            $lineMoneda = strtoupper((string)($d['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
            $lineCot = (float)($d['cotizacion'] ?? 1) ?: 1;
            $precio = (float)$d['precio'];
            $precioArs = $lineMoneda === 'USD' ? $precio * $lineCot : $precio;
            $precioUsd = $lineMoneda === 'USD' ? $precio : ($lineCot > 0 ? $precio / $lineCot : $precio);
            $items[] = [
                'descripcion' => (string)($d['nombre'] ?: $d['descripcion']),
                'cantidad' => (float)$d['cantidad'],
                'precio_unitario' => $monedaDoc === 'ARS' ? $precioArs
                    : ($lineMoneda === 'USD' ? $precio : ($cotDoc > 0 ? $precio / $cotDoc : $precio)),
                'alicuota_iva' => (float)($d['alicuota_iva'] ?? 0),
                'tratamiento_iva' => $d['tratamiento_iva'] ?: 'GRAVADO',
                'producto_id' => $d['producto_id'],
                'materia_prima_id' => $d['materia_prima_id'],
                'unidad_medida' => $d['unidad_medida_src'] ?? null,
            ];
        }
        return $items;
    }

    public function store(): void
    {
        $this->requireTenant();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/fiscal');
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF invalido.';
            header('Location: ' . BASE_URL . '/fiscal/create');
            exit;
        }

        $origenModulo = strtoupper(trim((string)($_POST['origen_modulo'] ?? '')));
        $origenId = (int)($_POST['origen_id'] ?? 0);
        $clienteId = (int)($_POST['cliente_id'] ?? 0);
        $clase = strtoupper(trim((string)($_POST['clase'] ?? 'FACTURA')));
        $moneda = strtoupper(trim((string)($_POST['moneda_codigo'] ?? 'ARS'))) === 'USD' ? 'USD' : 'ARS';
        $cotizacion = (float)($_POST['cotizacion'] ?? 1);

        try {
            if ($origenModulo === 'REMITO_SALIDA' && $origenId > 0) {
                $st = $this->db->prepare("SELECT * FROM remitos_salida WHERE id = ?");
                $st->execute([$origenId]);
                $rem = $st->fetch(PDO::FETCH_ASSOC);
                if (!$rem) { throw new RuntimeException('Remito no encontrado.'); }
                $clienteId = (int)($rem['cliente_id'] ?? 0) ?: 9999;
                $moneda = strtoupper((string)($rem['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
                $cotizacion = (float)($rem['cotizacion'] ?? 1) ?: 1;
                $items = $this->itemsDesdeRemito($origenId, $moneda, $cotizacion);
            } elseif ($origenModulo === 'NOTA_PEDIDO' && $origenId > 0) {
                $np = (new NotaPedido())->findWithDetalle($origenId);
                if (!$np) { throw new RuntimeException('Nota de pedido no encontrada.'); }
                $clienteId = (int)$np['cliente_id'];
                $moneda = strtoupper((string)($np['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
                $cotizacion = (float)($np['cotizacion'] ?? 1) ?: 1;
                $items = $this->itemsDesdeNp($np);
            } else {
                $items = [];
                foreach (($_POST['items'] ?? []) as $item) {
                    if (!is_array($item)) { continue; }
                    if (trim((string)($item['descripcion'] ?? '')) === '' && (float)($item['cantidad'] ?? 0) <= 0) { continue; }
                    $items[] = [
                        'descripcion' => trim((string)($item['descripcion'] ?? '')),
                        'cantidad' => (float)($item['cantidad'] ?? 0),
                        'precio_unitario' => (float)($item['precio_unitario'] ?? 0),
                        'alicuota_iva' => (float)($item['alicuota_iva'] ?? 0),
                        'tratamiento_iva' => strtoupper(trim((string)($item['tratamiento_iva'] ?? 'GRAVADO'))),
                        'descuento_pct' => (float)($item['descuento_pct'] ?? 0),
                    ];
                }
            }

            $tributosOrigen = [];
            $tributosOrigenCargados = false;
            if ($origenModulo !== '' && $origenId > 0) {
                require_once BASE_PATH . '/app/helpers/FiscalVenta.php';
                $rowsOrigen = FiscalVenta::tributosDeDocumento($origenModulo, $origenId);
                $tributosOrigenCargados = !empty($rowsOrigen);
                foreach ($rowsOrigen as $row) {
                    if (strtoupper(trim((string)($row['modo'] ?? 'AGREGAR'))) === 'INCLUIDO') {
                        continue;
                    }
                    $ali = (float)($row['alicuota'] ?? 0);
                    $importe = $moneda === 'USD'
                        ? (float)($row['importe_usd'] ?? 0)
                        : (float)($row['importe_ars'] ?? $row['importe'] ?? 0);
                    if ($importe <= 0) {
                        continue;
                    }
                    $base = $moneda === 'USD'
                        ? ($ali > 0 ? round($importe * 100 / $ali, 2) : (float)($row['base_imponible'] ?? 0) / max($cotizacion, 0.000001))
                        : (float)($row['base_imponible'] ?? 0);
                    $tributosOrigen[] = [
                        'tipo' => (string)($row['tipo'] ?? 'OTRO'),
                        'tributo_afip_id' => !empty($row['tributo_afip_id']) ? (int)$row['tributo_afip_id'] : null,
                        'impuesto_id' => !empty($row['impuesto_id']) ? (int)$row['impuesto_id'] : null,
                        'jurisdiccion_id' => !empty($row['jurisdiccion_id']) ? (int)$row['jurisdiccion_id'] : null,
                        'regimen_id' => !empty($row['regimen_id']) ? (int)$row['regimen_id'] : null,
                        'descripcion' => (string)($row['descripcion'] ?? ''),
                        'base_imponible' => $base,
                        'alicuota' => $ali,
                        'importe' => $importe,
                        'modo' => 'AGREGAR',
                        'ambito' => (string)($row['ambito'] ?? 'NACIONAL'),
                        'sobre' => (string)($row['sobre'] ?? 'NETO'),
                        'base_minima' => (float)($row['base_minima'] ?? 0),
                    ];
                }
            }

            $data = [
                'cliente_id' => $clienteId,
                'fecha' => trim((string)($_POST['fecha'] ?? date('Y-m-d'))),
                'clase' => $clase,
                'concepto' => (int)($_POST['concepto'] ?? 1),
                'punto_venta' => (int)($_POST['punto_venta'] ?? 0),
                'servicio_desde' => trim((string)($_POST['servicio_desde'] ?? '')),
                'servicio_hasta' => trim((string)($_POST['servicio_hasta'] ?? '')),
                'vencimiento_pago' => trim((string)($_POST['vencimiento_pago'] ?? '')),
                'moneda_codigo' => $moneda,
                'cotizacion' => $cotizacion,
                'observaciones' => trim((string)($_POST['observaciones'] ?? '')),
                'motivo' => trim((string)($_POST['motivo'] ?? '')),
                'origen_modulo' => $origenModulo !== '' ? $origenModulo : null,
                'origen_id' => $origenId > 0 ? $origenId : null,
                'comprobante_asociado_id' => (int)($_POST['comprobante_asociado_id'] ?? 0) ?: null,
                'items' => $items,
                'tributos' => $tributosOrigenCargados ? $tributosOrigen : $this->tributosDesdePost($_POST),
            ];
            $id = $this->model->emitirVenta($data, (int)($_SESSION['user_id'] ?? 0));

            // Si ARCA esta configurado se intenta obtener el CAE en el acto.
            $mensajeCae = 'El comprobante quedo PENDIENTE de CAE.';
            try {
                require_once BASE_PATH . '/app/services/ArcaService.php';
                $arca = new ArcaService();
                if ($arca->configurado()) {
                    $res = $arca->solicitarCae($id);
                    if (!empty($res['cae'])) {
                        $this->model->registrarCae($id, (string)$res['cae'], (string)$res['vencimiento'], (int)$_SESSION['user_id'], $res);
                        $mensajeCae = 'CAE ' . $res['cae'] . ' registrado.';
                    }
                }
            } catch (Throwable $e) {
                $this->model->registrarErrorArca($id, $e->getMessage());
                $_SESSION['warning'] = 'El comprobante no obtuvo CAE: ' . $e->getMessage();
            }

            $_SESSION['success'] = 'Comprobante fiscal emitido. ' . $mensajeCae;
            header('Location: ' . BASE_URL . '/fiscal/show/' . $id);
            exit;
        } catch (Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
            $volver = BASE_URL . '/fiscal/create';
            if ($origenModulo === 'REMITO_SALIDA' && $origenId > 0) $volver .= '?remito_id=' . $origenId;
            elseif ($origenModulo === 'NOTA_PEDIDO' && $origenId > 0) $volver .= '?nota_pedido_id=' . $origenId;
            elseif (!empty($_POST['comprobante_asociado_id'])) $volver .= '?comprobante_asociado_id=' . (int)$_POST['comprobante_asociado_id'] . '&clase=' . urlencode($clase);
            header('Location: ' . $volver);
            exit;
        }
    }

    private function tributosDesdePost(array $post): array
    {
        $out = [];
        foreach (($post['tributos'] ?? []) as $t) {
            if (!is_array($t)) { continue; }
            if ((float)($t['importe'] ?? 0) <= 0 && (float)($t['base_imponible'] ?? 0) <= 0) { continue; }
            $modo = strtoupper(trim((string)($t['modo'] ?? 'AGREGAR')));
            if (!in_array($modo, ['AGREGAR', 'INCLUIDO'], true)) $modo = 'AGREGAR';
            $ambito = strtoupper(trim((string)($t['ambito'] ?? 'NACIONAL')));
            if (!in_array($ambito, ['NACIONAL','PROVINCIAL','MUNICIPAL','OTRO'], true)) $ambito = 'NACIONAL';
            $sobre = strtoupper(trim((string)($t['sobre'] ?? 'NETO')));
            if (!in_array($sobre, ['NETO','TOTAL','GRAVADO'], true)) $sobre = 'NETO';
            $out[] = [
                'tipo' => strtoupper(trim((string)($t['tipo'] ?? 'PERCEPCION_IVA'))),
                'tributo_afip_id' => !empty($t['tributo_afip_id']) ? (int)$t['tributo_afip_id'] : null,
                'impuesto_id' => !empty($t['impuesto_id']) ? (int)$t['impuesto_id'] : null,
                'jurisdiccion_id' => !empty($t['jurisdiccion_id']) ? (int)$t['jurisdiccion_id'] : null,
                'regimen_id' => !empty($t['regimen_id']) ? (int)$t['regimen_id'] : null,
                'descripcion' => trim((string)($t['descripcion'] ?? 'Percepcion')),
                'base_imponible' => (float)($t['base_imponible'] ?? 0),
                'alicuota' => (float)($t['alicuota'] ?? 0),
                'importe' => (float)($t['importe'] ?? 0),
                'modo' => $modo,
                'ambito' => $ambito,
                'sobre' => $sobre,
                'base_minima' => (float)($t['base_minima'] ?? 0),
            ];
        }
        return $out;
    }

    public function show(int $id): void
    {
        $this->requireTenant();
        validarId($id, BASE_URL . '/fiscal');
        $comprobante = $this->model->find($id);
        if (!$comprobante) {
            $_SESSION['error'] = 'Comprobante no encontrado.';
            header('Location: ' . BASE_URL . '/fiscal');
            exit;
        }
        $this->view('fiscal/show', [
            'title' => 'Comprobante fiscal #' . $id,
            'comprobante' => $comprobante,
            'detalle' => $this->model->detalle($id),
            'tributos' => $this->model->tributos($id),
            'notas' => $this->model->notasAsociadas($id),
            'saldoNotaCredito' => $comprobante['clase'] === 'FACTURA' ? $this->model->saldoNotaCreditable($id) : 0,
            'csrf' => Csrf::generate(),
        ]);
    }

    public function pdf(int $id): void
    {
        $this->requireTenant();
        validarId($id, BASE_URL . '/fiscal');
        $comprobante = $this->model->find($id);
        if (!$comprobante) {
            die('Comprobante no encontrado');
        }
        try {
            $path = (new PdfService())->generarComprobanteFiscalPdf($id);
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($path) . '"');
            readfile($path);
            exit;
        } catch (Throwable $e) {
            $_SESSION['error'] = 'No se pudo generar el PDF: ' . $e->getMessage();
            header('Location: ' . BASE_URL . '/fiscal/show/' . $id);
            exit;
        }
    }

    public function registrarCae(int $id): void
    {
        $this->requireTenant();
        validarId($id, BASE_URL . '/fiscal');
        $this->requirePostCsrf(BASE_URL . '/fiscal/show/' . $id);
        try {
            $this->model->registrarCae(
                $id,
                (string)($_POST['cae'] ?? ''),
                (string)($_POST['cae_vencimiento'] ?? ''),
                (int)($_SESSION['user_id'] ?? 0)
            );
            $_SESSION['success'] = 'CAE registrado. Comprobante autorizado (EMITIDO).';
        } catch (Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        header('Location: ' . BASE_URL . '/fiscal/show/' . $id);
        exit;
    }

    public function solicitarCae(int $id): void
    {
        $this->requireTenant();
        validarId($id, BASE_URL . '/fiscal');
        $this->requirePostCsrf(BASE_URL . '/fiscal/show/' . $id);
        try {
            require_once BASE_PATH . '/app/services/ArcaService.php';
            $arca = new ArcaService();
            $res = $arca->solicitarCae($id);
            if (!empty($res['cae'])) {
                $this->model->registrarCae($id, (string)$res['cae'], (string)$res['vencimiento'], (int)($_SESSION['user_id'] ?? 0), $res);
                $_SESSION['success'] = 'CAE ' . $res['cae'] . ' registrado.';
            } else {
                $this->model->marcarRechazado($id, (string)($res['motivo'] ?? 'ARCA no devolvio CAE'), $res);
                $_SESSION['error'] = 'ARCA rechazo el comprobante: ' . ($res['motivo'] ?? 'sin detalle');
            }
        } catch (Throwable $e) {
            $_SESSION['error'] = 'No se pudo solicitar el CAE: ' . $e->getMessage();
        }
        header('Location: ' . BASE_URL . '/fiscal/show/' . $id);
        exit;
    }

    public function libroVentas(): void
    {
        $this->requireTenant();
        [$desde, $hasta, $periodo] = $this->rangoDesdeGet();
        $ventas = $this->libro->ventas($desde, $hasta);
        $resumen = $this->libro->resumen($desde, $hasta);
        $this->libro->asegurarPeriodo($periodo);
        $this->view('fiscal/libro_ventas', [
            'title' => 'Libro IVA Ventas',
            'desde' => $desde,
            'hasta' => $hasta,
            'periodo' => $periodo,
            'ventas' => $ventas,
            'resumen' => $resumen,
            'estadoPeriodo' => $this->libro->estadoPeriodo($periodo),
            'cierres' => $this->libro->cierresPeriodo($periodo),
            'csrf' => Csrf::generate(),
        ]);
    }

    public function libroCompras(): void
    {
        $this->requireTenant();
        [$desde, $hasta, $periodo] = $this->rangoDesdeGet();
        $compras = $this->libro->compras($desde, $hasta);
        $resumen = $this->libro->resumen($desde, $hasta);
        $this->libro->asegurarPeriodo($periodo);
        $this->view('fiscal/libro_compras', [
            'title' => 'Libro IVA Compras',
            'desde' => $desde,
            'hasta' => $hasta,
            'periodo' => $periodo,
            'compras' => $compras,
            'resumen' => $resumen,
            'estadoPeriodo' => $this->libro->estadoPeriodo($periodo),
            'cierres' => $this->libro->cierresPeriodo($periodo),
            'csrf' => Csrf::generate(),
        ]);
    }

    private function rangoDesdeGet(): array
    {
        $periodo = trim((string)($_GET['periodo'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}$/', $periodo)) {
            [$desde, $hasta] = LibroIvaService::rangoPeriodo($periodo);
            return [$desde, $hasta, $periodo];
        }
        $desde = trim((string)($_GET['desde'] ?? date('Y-m-01')));
        $hasta = trim((string)($_GET['hasta'] ?? date('Y-m-t')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) { $desde = date('Y-m-01'); }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) { $hasta = date('Y-m-t'); }
        $periodo = substr($desde, 0, 7) === substr($hasta, 0, 7) ? substr($desde, 0, 7) : substr($desde, 0, 7);
        return [$desde, $hasta, $periodo];
    }

    public function cerrarPeriodo(): void
    {
        $this->requireTenant();
        $this->requirePostCsrf(BASE_URL . '/fiscal/libro-ventas');
        $periodo = trim((string)($_POST['periodo'] ?? ''));
        $volver = ($_POST['volver'] ?? '') === 'compras' ? '/fiscal/libro-compras' : '/fiscal/libro-ventas';
        try {
            $res = $this->libro->cerrarPeriodo($periodo, (int)($_SESSION['user_id'] ?? 0), trim((string)($_POST['observaciones'] ?? '')));
            if (class_exists('AuditLog')) {
                AuditLog::registrar('LIBRO_IVA_CERRADO', [
                    'periodo' => $periodo, 'version' => $res['version'], 'hash' => $res['hash'],
                ], 'warning');
            }
            $_SESSION['success'] = "Libro IVA del periodo {$periodo} cerrado (version {$res['version']}).";
        } catch (Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        header('Location: ' . BASE_URL . $volver . '?periodo=' . urlencode($periodo));
        exit;
    }

    public function reabrirPeriodo(): void
    {
        $this->requireTenant();
        $this->requirePostCsrf(BASE_URL . '/fiscal/libro-ventas');
        $periodo = trim((string)($_POST['periodo'] ?? ''));
        $volver = ($_POST['volver'] ?? '') === 'compras' ? '/fiscal/libro-compras' : '/fiscal/libro-ventas';
        try {
            $this->libro->reabrirPeriodo($periodo, (int)($_SESSION['user_id'] ?? 0), trim((string)($_POST['motivo'] ?? '')));
            if (class_exists('AuditLog')) {
                AuditLog::registrar('LIBRO_IVA_REABIERTO', [
                    'periodo' => $periodo, 'motivo' => trim((string)($_POST['motivo'] ?? '')),
                ], 'warning');
            }
            $_SESSION['success'] = "Periodo {$periodo} reabierto. Registre la rectificativa y vuelva a cerrar.";
        } catch (Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        header('Location: ' . BASE_URL . $volver . '?periodo=' . urlencode($periodo));
        exit;
    }

    public function exportarLibro(): void
    {
        $this->requireTenant();
        $tipo = strtolower(trim((string)($_GET['tipo'] ?? 'ventas'))) === 'compras' ? 'compras' : 'ventas';
        [$desde, $hasta, $periodo] = $this->rangoDesdeGet();
        $rows = $tipo === 'compras' ? $this->libro->compras($desde, $hasta) : $this->libro->ventas($desde, $hasta);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="libro_iva_' . $tipo . '_' . $periodo . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        if ($tipo === 'ventas') {
            fputcsv($out, ['Fecha','Tipo','Letra','PtoVta','Numero','CAE','VtoCAE','DocTipo','DocNro','RazonSocial','CondicionIVA','Moneda','Cotizacion','NetoGravado','NoGravado','Exento','IVA21','IVA105','IVA27','IVA5','IVA25','IVATotal','Percepciones','TotalARS'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['fecha'], $r['clase'], $r['letra'], $r['punto_venta'], $r['numero'],
                    $r['cae'] ?? '', $r['cae_vencimiento'] ?? '',
                    $r['doc_tipo_receptor'] ?? '', $r['doc_numero_receptor'] ?? '',
                    $r['razon_social'] ?? '', Fiscal::nombreCondicion((int)($r['condicion_iva_receptor_id'] ?? 0)),
                    $r['moneda_codigo'] ?? 'ARS', $r['cotizacion'] ?? 1,
                    $r['neto_gravado'], $r['neto_no_gravado'], $r['exento'],
                    $r['iva_21'], $r['iva_105'], $r['iva_27'], $r['iva_5'], $r['iva_25'],
                    $r['iva_total'], $r['percepciones'], $r['total_ars'],
                ], ';');
            }
        } else {
            fputcsv($out, ['FechaFactura','FechaRegistracion','Tipo','Letra','PtoVta','Numero','CAE','ProveedorCUIT','RazonSocial','CondicionIVA','Moneda','Cotizacion','NetoGravado','NoGravado','Exento','IVATotal','Percepciones','TotalARS'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r['fecha_factura'], $r['fecha_registracion'] ?? '', $r['clase_comprobante'] ?? 'FACTURA', $r['letra'] ?? '',
                    $r['punto_venta'] ?? '', $r['numero_comprobante'] ?? '', $r['cae'] ?? '',
                    $r['proveedor_cuit'] ?? '', $r['razon_social'] ?? '',
                    Fiscal::nombreCondicion((int)($r['condicion_iva_emisor'] ?? 0)),
                    $r['moneda_codigo'] ?? 'ARS', $r['cotizacion'] ?? 1,
                    $r['neto_gravado'], $r['neto_no_gravado'], $r['exento'],
                    $r['iva_total'], $r['percepciones'], $r['total_ars'],
                ], ';');
            }
        }
        fclose($out);
        exit;
    }

    public function configuracion(): void
    {
        $this->requireTenant();
        $empresa = loadEmpresaFromDb();
        $puntos = $this->model->puntosVenta(false);
        try {
            $cred = $this->db->query("SELECT * FROM arca_credenciales WHERE id = 1")->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            $cred = null;
        }
        $regimenes = [];
        try {
            $regimenes = $this->db->query("
                SELECT r.*, j.nombre AS jurisdiccion_nombre, ta.nombre AS tributo_nombre
                FROM regimenes_retencion r
                LEFT JOIN jurisdicciones j ON j.id = r.jurisdiccion_id
                LEFT JOIN tributos_afip ta ON ta.id = r.tributo_afip_id
                ORDER BY r.tipo, r.nombre
            ")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $regimenes = [];
        }
        $jurisdicciones = [];
        try {
            foreach ($this->db->query("SELECT id, nombre FROM jurisdicciones ORDER BY id")->fetchAll(PDO::FETCH_ASSOC) as $j) {
                $jurisdicciones[(int)$j['id']] = $j['nombre'];
            }
        } catch (Throwable $e) {
            $jurisdicciones = [];
        }
        $this->view('fiscal/configuracion', [
            'title' => 'Configuracion fiscal ARCA',
            'empresa' => $empresa,
            'faltantes' => Fiscal::faltantesEmpresa($empresa),
            'puntosVenta' => $puntos,
            'credenciales' => $cred,
            'regimenes' => $regimenes,
            'jurisdicciones' => $jurisdicciones,
            'csrf' => Csrf::generate(),
        ]);
    }

    public function ivaSimple(): void
    {
        $this->requireTenant();
        $periodo = trim((string)($_GET['periodo'] ?? date('Y-m')));
        if (!preg_match('/^\d{4}-\d{2}$/', $periodo)) {
            $periodo = date('Y-m');
        }
        $svc = new IvaSimpleService($this->db);
        $data = $svc->generar($periodo);
        $this->view('fiscal/iva_simple', [
            'title' => 'IVA Simple / F.2051 - Apertura de otros conceptos',
            'periodo' => $periodo,
            'data' => $data,
            'actividad' => $svc->actividadEmpresa(),
            'tipoOpVenta' => $svc->tipoOperacionVenta(),
            'conceptoCompra' => $svc->conceptoCompra(),
            'csrf' => Csrf::generate(),
        ]);
    }

    public function ivaSimpleConfig(): void
    {
        $this->requireTenant();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Solicitud inválida.';
            header('Location: ' . BASE_URL . '/fiscal/iva-simple');
            exit;
        }
        try {
            $svc = new IvaSimpleService($this->db);
            $svc->guardarConfiguracion(
                (string)($_POST['actividad'] ?? ''),
                (int)($_POST['tipo_op_venta'] ?? 1),
                (int)($_POST['concepto_compra'] ?? 1)
            );
            $_SESSION['success'] = 'Configuración de IVA Simple guardada.';
        } catch (Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $periodo = trim((string)($_POST['periodo'] ?? date('Y-m')));
        header('Location: ' . BASE_URL . '/fiscal/iva-simple?periodo=' . urlencode($periodo));
        exit;
    }

    public function exportarIvaSimple(): void
    {
        $this->requireTenant();
        $periodo = trim((string)($_GET['periodo'] ?? date('Y-m')));
        if (!preg_match('/^\d{4}-\d{2}$/', $periodo)) {
            $_SESSION['error'] = 'Período inválido.';
            header('Location: ' . BASE_URL . '/fiscal/iva-simple');
            exit;
        }
        $formato = strtolower(trim((string)($_GET['formato'] ?? 'ventas')));
        try {
            $svc = new IvaSimpleService($this->db);
            $data = $svc->generar($periodo);
            if (!isset($data['archivos'][$formato])) {
                throw new RuntimeException('Formato de exportación inválido.');
            }
            $archivo = $data['archivos'][$formato];
            $contenido = $archivo['contenido'];
            header('Content-Type: text/csv; charset=ISO-8859-1');
            header('Content-Disposition: attachment; filename="' . $formato . '_' . $periodo . '.csv"');
            header('Content-Length: ' . strlen($contenido));
            echo $contenido;
            exit;
        } catch (Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: ' . BASE_URL . '/fiscal/iva-simple?periodo=' . urlencode($periodo));
            exit;
        }
    }

    public function regimenSave(): void
    {
        $this->requireTenant();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Solicitud invalida.';
            header('Location: ' . BASE_URL . '/fiscal/configuracion');
            exit;
        }
        try {
            $id = (int)($_POST['id'] ?? 0);
            $codigo = strtoupper(trim((string)($_POST['codigo'] ?? '')));
            $nombre = trim((string)($_POST['nombre'] ?? ''));
            $tipo = strtoupper(trim((string)($_POST['tipo'] ?? 'OTRO')));
            if (!in_array($tipo, ['GANANCIAS', 'IVA', 'IIBB', 'SUSS', 'PERCEPCION', 'OTRO'], true)) {
                $tipo = 'OTRO';
            }
            $alicuota = max(0, min(100, (float)($_POST['alicuota'] ?? 0)));
            $minimo = max(0, (float)($_POST['minimo_no_imponible'] ?? 0));
            $baseCalculo = strtoupper(trim((string)($_POST['base_calculo'] ?? 'NETO')));
            if (!in_array($baseCalculo, ['NETO', 'TOTAL', 'GRAVADO', 'IVA'], true)) { $baseCalculo = 'NETO'; }
            $tributoId = !empty($_POST['tributo_afip_id']) ? (int)$_POST['tributo_afip_id'] : null;
            $jurisdiccionId = !empty($_POST['jurisdiccion_id']) ? (int)$_POST['jurisdiccion_id'] : null;
            $activo = !empty($_POST['activo']) ? 1 : 0;
            if ($codigo === '' || $nombre === '' || !preg_match('/^[A-Z0-9_]+$/', $codigo)) {
                throw new RuntimeException('Código (mayúsculas/números/_) y nombre son obligatorios.');
            }
            if ($id > 0) {
                $this->db->prepare("
                    UPDATE regimenes_retencion
                    SET codigo = ?, nombre = ?, tipo = ?, tributo_afip_id = ?, jurisdiccion_id = ?,
                        alicuota = ?, minimo_no_imponible = ?, base_calculo = ?, activo = ?
                    WHERE id = ?
                ")->execute([$codigo, $nombre, $tipo, $tributoId, $jurisdiccionId, $alicuota, $minimo, $baseCalculo, $activo, $id]);
                $_SESSION['success'] = 'Régimen actualizado.';
            } else {
                $this->db->prepare("
                    INSERT INTO regimenes_retencion
                        (codigo, nombre, tipo, tributo_afip_id, jurisdiccion_id, alicuota, minimo_no_imponible, base_calculo, activo)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([$codigo, $nombre, $tipo, $tributoId, $jurisdiccionId, $alicuota, $minimo, $baseCalculo, $activo]);
                $_SESSION['success'] = 'Régimen creado.';
            }
        } catch (Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        header('Location: ' . BASE_URL . '/fiscal/configuracion');
        exit;
    }

    public function regimenToggle(int $id): void
    {
        $this->requireTenant();
        $this->requirePostCsrf(BASE_URL . '/fiscal/configuracion');
        $this->db->prepare("UPDATE regimenes_retencion SET activo = IF(activo = 1, 0, 1) WHERE id = ?")->execute([$id]);
        $_SESSION['success'] = 'Estado del régimen actualizado.';
        header('Location: ' . BASE_URL . '/fiscal/configuracion');
        exit;
    }

    public function certificados(): void
    {
        $this->requireTenant();
        $desde = trim((string)($_GET['desde'] ?? ''));
        $hasta = trim((string)($_GET['hasta'] ?? ''));
        $estado = strtoupper(trim((string)($_GET['estado'] ?? '')));
        $where = [];
        $params = [];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) { $where[] = 'c.fecha >= ?'; $params[] = $desde; }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) { $where[] = 'c.fecha <= ?'; $params[] = $hasta; }
        if (in_array($estado, ['EMITIDO', 'ANULADO'], true)) { $where[] = 'c.estado = ?'; $params[] = $estado; }
        $sql = "
            SELECT c.*, p.razon_social AS proveedor_nombre, p.cuit AS proveedor_cuit,
                   rr.nombre AS regimen_nombre, j.nombre AS jurisdiccion_nombre,
                   op.numero AS orden_numero, fc.tipo_fiscal AS factura_tipo, fc.numero AS factura_numero
            FROM certificados_retencion c
            JOIN proveedores p ON p.id = c.proveedor_id
            JOIN regimenes_retencion rr ON rr.id = c.regimen_id
            LEFT JOIN jurisdicciones j ON j.id = c.jurisdiccion_id
            JOIN ordenes_pago op ON op.id = c.orden_pago_id
            LEFT JOIN facturas_compra fc ON fc.id = op.factura_compra_id
        ";
        if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
        $sql .= ' ORDER BY c.fecha DESC, c.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $this->view('fiscal/certificados', [
            'title' => 'Certificados de retención y percepción',
            'certificados' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'desde' => $desde,
            'hasta' => $hasta,
            'estado' => $estado,
        ]);
    }

    public function certificadoPdf(int $id): void
    {
        $this->requireTenant();
        validarId($id, BASE_URL . '/fiscal/certificados');
        try {
            require_once BASE_PATH . '/app/services/PdfService.php';
            $path = (new PdfService())->generarCertificadoRetencionPdf($id);
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($path) . '"');
            readfile($path);
            exit;
        } catch (Throwable $e) {
            $_SESSION['error'] = 'No se pudo generar el certificado: ' . $e->getMessage();
            header('Location: ' . BASE_URL . '/fiscal/certificados');
            exit;
        }
    }

    public function puntoVentaSave(): void
    {
        $this->requireTenant();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/fiscal/configuracion');
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF invalido.';
            header('Location: ' . BASE_URL . '/fiscal/configuracion');
            exit;
        }
        $id = (int)($_POST['id'] ?? 0);
        $numero = (int)($_POST['numero'] ?? 0);
        $descripcion = trim((string)($_POST['descripcion'] ?? ''));
        $tipo = strtoupper(trim((string)($_POST['tipo'] ?? 'ELECTRONICO')));
        if (!in_array($tipo, ['WEB', 'CONTROLADOR_FISCAL', 'ELECTRONICO'], true)) { $tipo = 'ELECTRONICO'; }
        if ($numero <= 0 || $numero > 99999) {
            $_SESSION['error'] = 'El punto de venta debe estar entre 1 y 99999.';
            header('Location: ' . BASE_URL . '/fiscal/configuracion');
            exit;
        }
        try {
            if ($id > 0) {
                $this->db->prepare("UPDATE puntos_venta SET numero = ?, descripcion = ?, tipo = ? WHERE id = ?")
                    ->execute([$numero, $descripcion ?: null, $tipo, $id]);
                $_SESSION['success'] = 'Punto de venta actualizado.';
            } else {
                $st = $this->db->prepare("SELECT COUNT(*) FROM puntos_venta WHERE numero = ?");
                $st->execute([$numero]);
                if ((int)$st->fetchColumn() > 0) {
                    throw new RuntimeException('Ya existe un punto de venta con ese numero.');
                }
                $this->db->prepare("INSERT INTO puntos_venta (numero, descripcion, tipo, activo) VALUES (?, ?, ?, 1)")
                    ->execute([$numero, $descripcion ?: null, $tipo]);
                $_SESSION['success'] = 'Punto de venta creado.';
            }
        } catch (Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        header('Location: ' . BASE_URL . '/fiscal/configuracion');
        exit;
    }

    public function puntoVentaToggle(int $id): void
    {
        $this->requireTenant();
        $this->requirePostCsrf(BASE_URL . '/fiscal/configuracion');
        $st = $this->db->prepare("UPDATE puntos_venta SET activo = IF(activo = 1, 0, 1) WHERE id = ?");
        $st->execute([$id]);
        $_SESSION['success'] = 'Estado del punto de venta actualizado.';
        header('Location: ' . BASE_URL . '/fiscal/configuracion');
        exit;
    }

    public function arcaSave(): void
    {
        $this->requireTenant();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/fiscal/configuracion');
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF invalido.';
            header('Location: ' . BASE_URL . '/fiscal/configuracion');
            exit;
        }
        try {
            $ambiente = strtoupper(trim((string)($_POST['ambiente'] ?? 'HOMOLOGACION')));
            if (!in_array($ambiente, ['HOMOLOGACION', 'PRODUCCION'], true)) { $ambiente = 'HOMOLOGACION'; }
            $cuit = Fiscal::normalizarNumero((string)($_POST['cuit'] ?? ''));
            if (!Fiscal::validarCuit($cuit)) {
                throw new RuntimeException('El CUIT para ARCA no es valido.');
            }
            $dir = empresaStoragePath('arca');
            $certPath = $this->guardarArchivoArca('certificado', $dir, ['crt', 'pem', 'cer'], 'certificado');
            $keyPath = $this->guardarArchivoArca('clave', $dir, ['key', 'pem'], 'clave');

            $st = $this->db->prepare("SELECT * FROM arca_credenciales WHERE id = 1");
            $st->execute();
            $actual = $st->fetch(PDO::FETCH_ASSOC) ?: [];
            $certPath = $certPath ?: ($actual['certificado_path'] ?? null);
            $keyPath = $keyPath ?: ($actual['clave_path'] ?? null);
            if (!$certPath || !$keyPath) {
                throw new RuntimeException('Cargue el certificado (.crt/.pem) y la clave privada (.key/.pem).');
            }
            $activo = !empty($_POST['activo']) ? 1 : 0;
            if (empty($actual)) {
                $this->db->prepare("
                    INSERT INTO arca_credenciales (id, ambiente, cuit, certificado_path, clave_path, activo)
                    VALUES (1, ?, ?, ?, ?, ?)
                ")->execute([$ambiente, $cuit, $certPath, $keyPath, $activo]);
            } else {
                $this->db->prepare("
                    UPDATE arca_credenciales
                    SET ambiente = ?, cuit = ?, certificado_path = ?, clave_path = ?, activo = ?,
                        token = NULL, sign = NULL, token_expira = NULL
                    WHERE id = 1
                ")->execute([$ambiente, $cuit, $certPath, $keyPath, $activo]);
            }
            $_SESSION['success'] = 'Credenciales ARCA guardadas en storage privado.';
        } catch (Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        header('Location: ' . BASE_URL . '/fiscal/configuracion');
        exit;
    }

    private function guardarArchivoArca(string $campo, string $dir, array $extPermitidas, string $prefijo): ?string
    {
        if (empty($_FILES[$campo]['name']) || ($_FILES[$campo]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $ext = strtolower(pathinfo((string)$_FILES[$campo]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $extPermitidas, true)) {
            throw new RuntimeException('Extension no permitida para ' . $prefijo . '.');
        }
        $dest = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $prefijo . '_' . date('YmdHis') . '.' . $ext;
        if (!move_uploaded_file($_FILES[$campo]['tmp_name'], $dest)) {
            throw new RuntimeException('No se pudo guardar el archivo de ' . $prefijo . '.');
        }
        @chmod($dest, 0600);
        return $dest;
    }
}
