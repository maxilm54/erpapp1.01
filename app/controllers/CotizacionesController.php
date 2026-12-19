<?php
require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/services/CotizacionService.php';
require_once BASE_PATH . '/app/models/AuditLog.php';

/**
 * Cotizaciones del dolar (MonedAPI).
 * - index: pantalla de configuracion + historial.
 * - actual: JSON para el badge del header y los formularios.
 * - update: guarda la fuente interna/fiscal y el lado.
 */
class CotizacionesController extends Controller
{
    private const FUENTES = ['BLUE', 'OFICIAL', 'BNA', 'CCL', 'BOLSA', 'TARJETA', 'CRIPTO', 'MAYORISTA', 'FUTURO'];
    private const LADOS = ['COMPRA', 'VENTA'];

    private function requireTenant(): void
    {
        Auth::requireLogin();
        Auth::requireTenant();
    }

    public function index(): void
    {
        $this->requireTenant();

        $service = new CotizacionService();
        $cfg = $service->config();

        $actuales = [];
        foreach (['BLUE', 'OFICIAL', 'BOLSA'] as $fuente) {
            try {
                $actuales[$fuente] = $service->actual($fuente, $cfg['lado']);
            } catch (Throwable $e) {
                $actuales[$fuente] = ['error' => $e->getMessage()];
            }
        }

        $historial = [];
        try {
            $historial = Database::getInstance()->query(
                "SELECT fecha, hora, fuente, lado, compra, venta, valor_usado, origen_dato, obtenido_at
                 FROM cotizaciones
                 ORDER BY fecha DESC, hora DESC
                 LIMIT 40"
            )->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            // Tabla aun no migrada.
        }

        $this->view('cotizaciones/index', [
            'title'      => 'Cotizaciones / Dolar',
            'config'     => $cfg,
            'actuales'   => $actuales,
            'historial'  => $historial,
            'fuentes'    => self::FUENTES,
            'lados'      => self::LADOS,
        ]);
    }

    /**
     * JSON con la cotizacion actual. Se usa en el header y en los formularios.
     */
    public function actual(): void
    {
        $this->requireTenant();
        header('Content-Type: application/json');

        $fuente = strtoupper(trim((string)($_GET['fuente'] ?? '')));
        $lado   = strtoupper(trim((string)($_GET['lado'] ?? '')));

        if ($fuente !== '' && !in_array($fuente, self::FUENTES, true)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Fuente de cotizacion invalida.']);
            return;
        }
        if ($lado !== '' && !in_array($lado, self::LADOS, true)) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Lado de cotizacion invalido.']);
            return;
        }

        try {
            $service = new CotizacionService();
            $c = $service->actual($fuente !== '' ? $fuente : null, $lado !== '' ? $lado : null);

            echo json_encode([
                'ok'          => true,
                'fuente'      => $c['fuente'],
                'lado'        => $c['lado'],
                'valor'       => (float)$c['valor'],
                'valor_txt'   => number_format((float)$c['valor'], 2, ',', '.'),
                'compra'      => $c['compra'] !== null ? (float)$c['compra'] : null,
                'venta'       => $c['venta'] !== null ? (float)$c['venta'] : null,
                'fecha'       => $c['fecha'],
                'hora'        => $c['hora'],
                'origen_dato' => $c['origen_dato'],
                'actualizado' => $c['actualizado_api_at'],
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(503);
            echo json_encode([
                'ok'    => false,
                'error' => 'No se pudo obtener la cotizacion. Intente nuevamente.',
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    public function update(): void
    {
        $this->requireTenant();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/cotizaciones');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF invalido. Intentalo de nuevo.';
            header('Location: ' . BASE_URL . '/cotizaciones');
            exit;
        }

        $fuenteInterna = strtoupper(trim((string)($_POST['fuente_interna'] ?? 'BLUE')));
        $fuenteFiscal  = strtoupper(trim((string)($_POST['fuente_fiscal'] ?? 'OFICIAL')));
        $lado          = strtoupper(trim((string)($_POST['lado'] ?? 'VENTA')));
        $refresco      = (int)($_POST['refresco_minutos'] ?? 15);
        $permitir      = !empty($_POST['permitir_override']) ? 1 : 0;

        if (!in_array($fuenteInterna, self::FUENTES, true) || !in_array($fuenteFiscal, self::FUENTES, true)) {
            $_SESSION['error'] = 'Fuente de cotizacion invalida.';
            header('Location: ' . BASE_URL . '/cotizaciones');
            exit;
        }
        if (!in_array($lado, self::LADOS, true)) {
            $_SESSION['error'] = 'Lado de cotizacion invalido.';
            header('Location: ' . BASE_URL . '/cotizaciones');
            exit;
        }
        $refresco = max(5, min(1440, $refresco));

        try {
            $db = Database::getInstance();
            $stmt = $db->prepare(
                "INSERT INTO configuracion_monetaria
                    (id, fuente_interna, fuente_fiscal, lado, refresco_minutos, permitir_override)
                 VALUES (1, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    fuente_interna = VALUES(fuente_interna),
                    fuente_fiscal = VALUES(fuente_fiscal),
                    lado = VALUES(lado),
                    refresco_minutos = VALUES(refresco_minutos),
                    permitir_override = VALUES(permitir_override)"
            );
            $stmt->execute([$fuenteInterna, $fuenteFiscal, $lado, $refresco, $permitir]);

            if (class_exists('AuditLog')) {
                AuditLog::registrar('COTIZACION_CONFIGURADA', [
                    'fuente_interna' => $fuenteInterna,
                    'fuente_fiscal'  => $fuenteFiscal,
                    'lado'           => $lado,
                ], 'warning', Auth::getTenantId(), (int)($_SESSION['user_id'] ?? 0));
            }

            $_SESSION['success'] = 'Configuracion de cotizacion guardada.';
        } catch (Throwable $e) {
            $_SESSION['error'] = 'No se pudo guardar la configuracion: ' . $e->getMessage();
        }

        header('Location: ' . BASE_URL . '/cotizaciones');
        exit;
    }
}
