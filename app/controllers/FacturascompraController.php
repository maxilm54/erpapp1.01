<?php
require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/core/Csrf.php';
require_once BASE_PATH . '/app/models/Facturacompra.php';
require_once BASE_PATH . '/app/models/Ordenpago.php';
require_once BASE_PATH . '/app/helpers/Fiscal.php';

/**
 * Facturas de compra de proveedores: registro contra OC, listado y anulación.
 * El pago se hace por ordenes de pago, no desde acá.
 */
class FacturasCompraController extends Controller
{
    private FacturaCompra $facturaModel;

    public function __construct()
    {
        Auth::requireLogin();
        Auth::requireTenant();
        $this->facturaModel = new FacturaCompra();
    }

    public function index(): void
    {
        $filtros = [
            'estado'      => strtoupper(trim($_GET['estado'] ?? '')),
            'clase'       => strtoupper(trim($_GET['clase'] ?? '')),
            'proveedor_id'=> (int)($_GET['proveedor_id'] ?? 0),
            'texto'       => trim($_GET['texto'] ?? ''),
            'desde'       => trim($_GET['desde'] ?? ''),
            'hasta'       => trim($_GET['hasta'] ?? ''),
        ];

        if ($filtros['estado'] !== '' && !isset(FacturaCompra::ESTADOS[$filtros['estado']])) {
            $filtros['estado'] = '';
        }
        if (!in_array($filtros['clase'], ['', 'FACTURA', 'NOTA_CREDITO', 'NOTA_DEBITO'], true)) {
            $filtros['clase'] = '';
        }

        $this->view('facturas_compra/index', [
            'title'      => 'Facturas de Compra',
            'facturas'   => $this->facturaModel->all($filtros),
            'filtros'    => $filtros,
            'estados'    => FacturaCompra::ESTADOS,
            'proveedores'=> $this->facturaModel->proveedoresActivos(),
        ]);
    }

    public function create(): void
    {
        $ocId = (int)($_GET['oc'] ?? 0);
        $oc = null;
        $facturaOriginal = null;
        $claseInicial = 'FACTURA';
        $itemsOrigen = [];
        $originalId = (int)($_GET['original'] ?? 0);
        if ($originalId > 0) {
            $facturaOriginal = $this->facturaModel->find($originalId);
            if (!$facturaOriginal) {
                $_SESSION['error'] = 'Factura original no encontrada.';
                header('Location: ' . BASE_URL . '/facturascompra');
                exit;
            }
            if (($facturaOriginal['estado'] ?? '') !== 'REGISTRADA' || strtoupper((string)($facturaOriginal['clase_comprobante'] ?? 'FACTURA')) !== 'FACTURA') {
                $_SESSION['error'] = 'Solo se puede imputar una nota a una factura REGISTRADA.';
                header('Location: ' . BASE_URL . '/facturascompra/show/' . $originalId);
                exit;
            }
            $claseGet = strtoupper(trim((string)($_GET['clase'] ?? 'NOTA_CREDITO')));
            $claseInicial = in_array($claseGet, ['NOTA_CREDITO', 'NOTA_DEBITO'], true) ? $claseGet : 'NOTA_CREDITO';
            foreach ($this->facturaModel->detalle($originalId) as $d) {
                $itemsOrigen[] = [
                    'descripcion' => $d['descripcion'],
                    'cantidad' => $d['cantidad'],
                    'precio_unitario' => $d['precio_unitario'],
                    'alicuota_iva' => $d['alicuota_iva'],
                    'tratamiento_iva' => $d['tratamiento_iva'],
                ];
            }
            if (empty($itemsOrigen)) {
                $itemsOrigen[] = [
                    'descripcion' => 'Ajuste factura ' . ($facturaOriginal['numero'] ?? ''),
                    'cantidad' => 1,
                    'precio_unitario' => (float)($facturaOriginal['monto_base'] ?? 0),
                    'alicuota_iva' => (float)($facturaOriginal['monto_base'] ?? 0) > 0
                        ? round((float)$facturaOriginal['monto_iva'] / (float)$facturaOriginal['monto_base'] * 100, 2) : 0,
                    'tratamiento_iva' => 'GRAVADO',
                ];
            }
            // Proveedor y moneda fijados por la factura original.
            $stProv = Database::getInstance()->prepare("SELECT condicion_iva_id, cuit, tipo_documento, numero_documento FROM proveedores WHERE id = ?");
            $stProv->execute([(int)$facturaOriginal['proveedor_id']]);
            $provOrig = $stProv->fetch(PDO::FETCH_ASSOC) ?: [];
            $facturaOriginal['condicion_iva_id'] = $provOrig['condicion_iva_id'] ?? null;
            $facturaOriginal['credito_disponible'] = $this->facturaModel->creditoDisponible($originalId);
        }

        if ($ocId > 0 && !$facturaOriginal) {
            require_once BASE_PATH . '/app/models/Ordencompra.php';
            $ocModel = new OrdenCompra();
            $oc = $ocModel->findWithDetalle($ocId);
            if ($oc && !in_array($oc['estado'], ['APROBADA', 'PARCIAL', 'RECIBIDA'], true)) {
                $_SESSION['error'] = 'Solo se pueden facturar órdenes aprobadas o recibidas.';
                header('Location: ' . BASE_URL . '/ordenescompra/show/' . $ocId);
                exit;
            }
            if ($oc) {
                $stProv = Database::getInstance()->prepare("SELECT condicion_iva_id, cuit, tipo_documento, numero_documento FROM proveedores WHERE id = ?");
                $stProv->execute([(int)$oc['proveedor_id']]);
                $provOc = $stProv->fetch(PDO::FETCH_ASSOC) ?: [];
                $oc['condicion_iva_id'] = $provOc['condicion_iva_id'] ?? null;
                $oc['proveedor_cuit'] = $provOc['cuit'] ?? '';
            }
        }

        $this->view('facturas_compra/form', [
            'title'      => $facturaOriginal
                ? ($claseInicial === 'NOTA_CREDITO' ? 'Nueva Nota de Crédito de Compra' : 'Nueva Nota de Débito de Compra')
                : 'Nueva Factura de Compra',
            'factura'    => null,
            'oc'         => $oc,
            'facturaOriginal' => $facturaOriginal,
            'claseInicial' => $claseInicial,
            'itemsOrigen' => $itemsOrigen,
            'proveedores'=> $this->facturaModel->proveedoresActivos(),
            'ocs'        => $this->facturaModel->ocsDisponibles(),
            'monedas'    => $this->facturaModel->monedas(),
            'monedaDefault' => $this->facturaModel->monedaPorDefecto(),
            'impuestos'  => $this->facturaModel->impuestos(),
            'condicionesIva' => \Fiscal::CONDICIONES,
            'empresaFiscal' => function_exists('loadEmpresaFromDb') ? loadEmpresaFromDb() : [],
            'csrf'       => Csrf::generate(),
        ]);
    }

    /**
     * OCs con saldo por facturar de un proveedor (AJAX del form multi-OC).
     */
    public function ocsProveedor(int $proveedorId): void
    {
        validarId($proveedorId, BASE_URL . '/facturascompra/create');
        header('Content-Type: application/json');
        echo json_encode($this->facturaModel->ocsDisponibles($proveedorId));
    }

    public function store(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/facturascompra');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token de seguridad inválido.';
            header('Location: ' . BASE_URL . '/facturascompra/create');
            exit;
        }

        try {
            // Validacion fiscal previa desde la UI: la empresa y el proveedor
            // deben tener condicion frente al IVA valida.
            $empresa = function_exists('loadEmpresaFromDb') ? loadEmpresaFromDb() : [];
            $condEmpresa = !empty($empresa['condicion_iva_id']) ? (int)$empresa['condicion_iva_id'] : 0;
            if (!isset(Fiscal::CONDICIONES[$condEmpresa])) {
                throw new Exception('Configure la condición frente al IVA de su empresa en Mi Empresa antes de registrar facturas de compra.');
            }
            $provId = (int)($_POST['proveedor_id'] ?? 0);
            $stmtProv = Database::getInstance()->prepare("SELECT id, condicion_iva_id, cuit, tipo_documento, numero_documento FROM proveedores WHERE id = ?");
            $stmtProv->execute([$provId]);
            $prov = $stmtProv->fetch(PDO::FETCH_ASSOC);
            if (!$prov) {
                throw new Exception('Seleccione un proveedor válido.');
            }
            if (empty($prov['condicion_iva_id']) || !isset(Fiscal::CONDICIONES[(int)$prov['condicion_iva_id']])) {
                throw new Exception('El proveedor seleccionado no tiene condición frente al IVA. Cárguela en Proveedores -> Editar.');
            }
            $id = $this->facturaModel->registrar($_POST, (int)$_SESSION['user_id']);
            $_SESSION['success'] = "Factura #{$id} registrada. Ya puede generarle una orden de pago.";
            header('Location: ' . BASE_URL . '/facturascompra/show/' . $id);
            exit;
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $volver = BASE_URL . '/facturascompra/create';
            if (!empty($_POST['factura_original_id'])) {
                $volver .= '?original=' . (int)$_POST['factura_original_id'] . '&clase=' . urlencode((string)($_POST['clase_comprobante'] ?? 'NOTA_CREDITO'));
            } elseif (!empty($_POST['orden_compra_id'])) {
                $volver .= '?oc=' . (int)$_POST['orden_compra_id'];
            }
            header('Location: ' . $volver);
            exit;
        }
    }

    public function show(int $id): void
    {
        validarId($id, BASE_URL . '/facturascompra');

        $factura = $this->facturaModel->find($id);
        if (!$factura) {
            $_SESSION['error'] = 'Factura no encontrada.';
            header('Location: ' . BASE_URL . '/facturascompra');
            exit;
        }

        $this->view('facturas_compra/show', [
            'title'       => "Factura #{$id}",
            'factura'     => $factura,
            'detalle'     => $this->facturaModel->detalle($id),
            'tributos'    => $this->facturaModel->tributos($id),
            'ocs'         => $this->facturaModel->ocsDeFactura($id),
            'ordenesPago' => $this->facturaModel->ordenesPago($id),
            'csrf'        => Csrf::generate(),
        ]);
    }

    public function anular(int $id): void
    {
        validarId($id, BASE_URL . '/facturascompra');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/facturascompra/show/' . $id);
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token de seguridad inválido.';
            header('Location: ' . BASE_URL . '/facturascompra/show/' . $id);
            exit;
        }

        try {
            $this->facturaModel->anular($id, (int)$_SESSION['user_id']);
            $_SESSION['success'] = "Factura #{$id} anulada. Asiento de compra revertido.";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/facturascompra/show/' . $id);
        exit;
    }
}
