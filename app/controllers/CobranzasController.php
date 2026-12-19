<?php
require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/models/Cobranza.php';
require_once BASE_PATH . '/app/models/CuentaCorrienteCliente.php';
require_once BASE_PATH . '/app/models/Cliente.php';
require_once BASE_PATH . '/app/models/CajaBanco.php';
require_once BASE_PATH . '/app/models/Cheque.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';
require_once BASE_PATH . '/app/services/PdfService.php';

/**
 * Modulo de Cobranzas: una operacion puede incluir varios pagos/cheques y
 * aplicarse a una o varias deudas (remitos). El excedente queda a favor.
 */
class CobranzasController extends Controller
{
    private Cobranza $cobranzaModel;

    public function __construct()
    {
        $this->cobranzaModel = new Cobranza();
    }

    private function requireTenant(): void
    {
        Auth::requireLogin();
        Auth::requireTenant();
    }

    public function index(): void
    {
        $this->requireTenant();

        $this->view('cobranzas/index', [
            'title' => 'Cobranzas',
            'cobranzas' => $this->cobranzaModel->all(),
        ]);
    }

    public function create(): void
    {
        $this->requireTenant();

        $regimenes = [];
        try {
            $regimenes = Database::getInstance()->query(
                "SELECT id, nombre, tipo FROM regimenes_retencion WHERE activo = 1 ORDER BY nombre"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $regimenes = [];
        }

        $this->view('cobranzas/create', [
            'title' => 'Nueva Cobranza',
            'clientes' => (new Cliente())->allactive(),
            'cajas' => (new CajaBanco())->getActivas(),
            'regimenes' => $regimenes,
            'cotizacionActual' => DocumentoBimonetario::cotizacion(),
            'clienteSeleccionadoId' => (int)($_GET['cliente_id'] ?? 0),
            'remitoSeleccionadoId' => (int)($_GET['remito_id'] ?? 0),
        ]);
    }

    /**
     * JSON con las deudas pendientes de un cliente.
     */
    public function deudas(int $clienteId): void
    {
        $this->requireTenant();
        header('Content-Type: application/json');

        try {
            $deudas = $this->cobranzaModel->deudasCliente($clienteId);
            $totales = $this->cobranzaModel->totalesDeudasCliente($clienteId);
            $cc = new \CuentaCorrienteCliente();
            $favorArs = max(0, -$cc->saldoCliente($clienteId));
            $favorUsd = max(0, -$cc->saldoClienteUsd($clienteId));
            echo json_encode([
                'ok' => true,
                'deudas' => $deudas,
                'totales' => $totales,
                'saldo_favor_ars' => round($favorArs, 2),
                'saldo_favor_usd' => round($favorUsd, 2),
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['ok' => false, 'error' => 'No se pudieron cargar las deudas.'], JSON_UNESCAPED_UNICODE);
        }
    }

    public function store(): void
    {
        $this->requireTenant();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/cobranzas/create');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF invalido.';
            header('Location: ' . BASE_URL . '/cobranzas/create');
            exit;
        }

        try {
            $clienteId = (int)($_POST['cliente_id'] ?? 0);
            $clienteNombre = trim((string)($_POST['cliente_nombre'] ?? ''));

            $deudas = [];
            foreach (($_POST['deudas'] ?? []) as $key => $monto) {
                $monto = round((float)$monto, 2);
                if ($monto <= 0) continue;
                // key = remitoId|MONEDA
                $partes = explode('|', (string)$key);
                $remitoId = (int)($partes[0] ?? 0);
                $moneda = strtoupper((string)($partes[1] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
                if ($remitoId <= 0) continue;
                $deudas[] = [
                    'remito_id' => $remitoId,
                    'moneda_codigo' => $moneda,
                    'monto' => $monto,
                    'cotizacion' => $_POST['cotizacion'] ?? null,
                ];
            }

            $pagos = [];
            foreach (($_POST['pagos'] ?? []) as $pago) {
                $monto = round((float)($pago['monto'] ?? 0), 2);
                if ($monto <= 0) continue;
                $medio = trim((string)($pago['medio_pago'] ?? 'EFECTIVO'));
                $moneda = strtoupper((string)($pago['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';

                $cheque = null;
                if (strtoupper($medio) === 'CHEQUE') {
                    $cheque = [
                        'tipo' => $pago['cheque_tipo'] ?? 'FISICO',
                        'numero' => $pago['cheque_numero'] ?? '',
                        'banco' => $pago['cheque_banco'] ?? '',
                        'sucursal' => $pago['cheque_sucursal'] ?? '',
                        'titular' => $pago['cheque_titular'] ?? '',
                        'cuit' => $pago['cheque_cuit'] ?? '',
                        'fecha_emision' => $pago['cheque_fecha_emision'] ?? null,
                        'fecha_vencimiento' => $pago['cheque_fecha_vencimiento'] ?? '',
                        'observaciones' => $pago['observaciones'] ?? '',
                    ];
                }

                $pagos[] = [
                    'medio_pago' => $medio,
                    'moneda_codigo' => $moneda,
                    'monto' => $monto,
                    'cotizacion' => $pago['cotizacion'] ?? ($_POST['cotizacion'] ?? null),
                    'caja_banco_id' => !empty($pago['caja_banco_id']) ? (int)$pago['caja_banco_id'] : null,
                    'observaciones' => $pago['observaciones'] ?? '',
                    'cheque' => $cheque,
                ];
            }

            $retenciones = [];
            foreach (($_POST['retenciones'] ?? []) as $ret) {
                $importe = round((float)($ret['importe'] ?? 0), 2);
                $regimenId = (int)($ret['regimen_id'] ?? 0);
                if ($importe <= 0 || $regimenId <= 0) {
                    continue;
                }
                $retenciones[] = [
                    'regimen_id' => $regimenId,
                    'jurisdiccion_id' => !empty($ret['jurisdiccion_id']) ? (int)$ret['jurisdiccion_id'] : null,
                    'numero_certificado' => $ret['numero_certificado'] ?? null,
                    'base_imponible' => $ret['base_imponible'] ?? $importe,
                    'alicuota' => $ret['alicuota'] ?? 0,
                    'importe' => $importe,
                    'moneda_codigo' => $ret['moneda_codigo'] ?? 'ARS',
                    'cotizacion' => $ret['cotizacion'] ?? ($_POST['cotizacion'] ?? null),
                ];
            }

            $id = $this->cobranzaModel->registrar([
                'cliente_id' => $clienteId,
                'cliente_nombre' => $clienteNombre !== '' ? $clienteNombre : null,
                'fecha' => $_POST['fecha'] ?? date('Y-m-d'),
                'cotizacion' => $_POST['cotizacion'] ?? null,
                'observaciones' => $_POST['observaciones'] ?? '',
                'usuario_id' => (int)($_SESSION['user_id'] ?? 0),
            ], $deudas, $pagos, $retenciones);

            $_SESSION['success'] = 'Cobranza #' . $id . ' registrada correctamente.';
            header('Location: ' . BASE_URL . '/cobranzas/show/' . $id);
            exit;
        } catch (Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
            header('Location: ' . BASE_URL . '/cobranzas/create');
            exit;
        }
    }

    public function show(int $id): void
    {
        $this->requireTenant();
        validarId($id, BASE_URL . '/cobranzas');

        $cobranza = $this->cobranzaModel->find($id);
        if (!$cobranza) {
            $_SESSION['error'] = 'Cobranza no encontrada.';
            header('Location: ' . BASE_URL . '/cobranzas');
            exit;
        }

        $this->view('cobranzas/show', [
            'title' => 'Cobranza #' . $id,
            'cobranza' => $cobranza,
        ]);
    }

    public function pdf(int $id): void
    {
        $this->requireTenant();
        validarId($id, BASE_URL . '/cobranzas');

        try {
            $path = (new PdfService())->generarCobranzaPdf($id);
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($path) . '"');
            readfile($path);
            exit;
        } catch (Throwable $e) {
            $_SESSION['error'] = 'No se pudo generar el PDF: ' . $e->getMessage();
            header('Location: ' . BASE_URL . '/cobranzas/show/' . $id);
            exit;
        }
    }

    public function anular(int $id): void
    {
        $this->requireTenant();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/cobranzas/show/' . $id);
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF invalido.';
            header('Location: ' . BASE_URL . '/cobranzas/show/' . $id);
            exit;
        }

        try {
            $this->cobranzaModel->anular($id, (int)($_SESSION['user_id'] ?? 0), (string)($_POST['motivo'] ?? ''));
            $_SESSION['success'] = 'Cobranza anulada correctamente.';
        } catch (Throwable $e) {
            $_SESSION['error'] = $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/cobranzas/show/' . $id);
        exit;
    }
}