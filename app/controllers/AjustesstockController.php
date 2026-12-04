<?php
require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/models/Ajustestock.php';
require_once BASE_PATH . '/app/models/Deposito.php';
require_once BASE_PATH . '/app/models/Producto.php';
require_once BASE_PATH . '/app/models/Materiaprima.php';
require_once BASE_PATH . '/app/models/Lote.php';
class AjustesstockController extends Controller
{
    private AjusteStock $model;

    public function __construct()
    {
        $this->model = new AjusteStock();
    }
    //llama al metod para mostrar todos ls movimientos de stocks, de MP y de Prd
    public function index()
    {
        $filtros = [
            'buscar'       => trim((string)($_GET['buscar'] ?? '')),
            'origen'       => trim((string)($_GET['origen'] ?? '')),
            'tipo'         => trim((string)($_GET['tipo'] ?? '')),
            'fecha_desde'  => trim((string)($_GET['fecha_desde'] ?? '')),
            'fecha_hasta'  => trim((string)($_GET['fecha_hasta'] ?? '')),
        ];

        $this->view('ajustes_stock/index', [
            'ajustes'  => $this->model->all($filtros),
            'filtros'  => $filtros,
            'origenes' => $this->model->origenes(),
            'tipos'    => $this->model->tipos(),
        ]);
    }

    public function producto()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token CSRF inválido o vencido. Recargá la página e intentá de nuevo.';
                header('Location: ' . BASE_URL . '/ajustesstock/producto');
                exit;
            }
            try {
                $motivo = isset($_POST['motivo']) ? trim($_POST['motivo']) : '';
                if ($motivo === '') {
                    error_log('AjusteStockController Error: motivo de ajuste vacío.'.__FILE__.':'.__LINE__);
                    throw new Exception('El Ajuste no fue realizado. Debe indicar un motivo del ajuste');
                }
                $depositoId = !empty($_POST['deposito_id']) ? (int)$_POST['deposito_id'] : null;
                if ($depositoId && (new Deposito())->esReservadoNp($depositoId)) {
                    throw new Exception('El depósito de productos reservados por NP se gestiona automáticamente y no admite ajustes manuales.');
                }
                $loteId = $this->resolverLoteAjuste('producto', (int)$_POST['producto_id']);
                $this->model->ajustarProducto(
                    (int)$_POST['producto_id'],
                    (float)$_POST['cantidad'],
                    htmlspecialchars($motivo),
                    (int)$_SESSION['user_id'],
                    htmlspecialchars($_POST['tipo']),
                    htmlspecialchars($_POST['observaciones']),
                    $depositoId,
                    $loteId
                );
                error_log('AjusteStockController: Producto ID ' . (int)$_POST['producto_id'] . ', Cantidad ' . (float)$_POST['cantidad'] . ', Tipo ' . htmlspecialchars($_POST['tipo']) . ', Usuario ID ' . (int)$_SESSION['user_id'].', Motivo ' . htmlspecialchars($motivo) . ', Observaciones ' . htmlspecialchars($_POST['observaciones']) . ' - Ajuste realizado exitosamente.'.__FILE__.':'.__LINE__);
                //$_SESSION['success'] = 'Ajuste de producto realizado exitosamente.';
                header('Location: ' . BASE_URL . '/ajustesstock');
                exit;

            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
                header('Location: ' . BASE_URL . '/ajustesstock');
                exit;
            }
        }

        $this->view('ajustes_stock/form_producto', [
            'depositos' => (new Deposito())->allSeleccionables()
        ]);
    }
    //llama a la vista materia prima ajuste y espera el post para ajustar salida o entrada
    public function materiaPrima()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token CSRF inválido o vencido. Recargá la página e intentá de nuevo.';
                header('Location: ' . BASE_URL . '/ajustesstock/materiaprima');
                exit;
            }
            try {
                $motivo = isset($_POST['motivo']) ? trim($_POST['motivo']) : '';
                if ($motivo === '') {
                    error_log('AjusteStockController Error: motivo de ajuste vacío.'.__FILE__.':'.__LINE__);
                    throw new Exception('El Ajuste no fue realizado. Debe indicar un motivo del ajuste');
                }
                $depositoId = !empty($_POST['deposito_id']) ? (int)$_POST['deposito_id'] : null;
                if ($depositoId && (new Deposito())->esReservadoNp($depositoId)) {
                    throw new Exception('El depósito de productos reservados por NP se gestiona automáticamente y no admite ajustes manuales.');
                }
                $loteId = $this->resolverLoteAjuste('materia_prima', (int)$_POST['materia_prima_id']);
                $this->model->ajustarMateriaPrima(
                    (int)$_POST['materia_prima_id'],
                    (float)$_POST['cantidad'],
                    htmlspecialchars($motivo),
                    (int)$_SESSION['user_id'],
                    htmlspecialchars($_POST['tipo']),
                    htmlspecialchars($_POST['observaciones']),
                    $depositoId,
                    $loteId
                );
                error_log('AjusteStockController: Materia Prima ID ' . (int)$_POST['materia_prima_id'] . ', Cantidad ' . (float)$_POST['cantidad'] . ', Tipo ' . htmlspecialchars($_POST['tipo']) . ', Usuario ID ' . (int)$_SESSION['user_id'].', Motivo ' . htmlspecialchars($motivo) . ', Observaciones ' . htmlspecialchars($_POST['observaciones']) . ' - Ajuste realizado exitosamente.'.__FILE__.':'.__LINE__);
                //$_SESSION['success'] = 'Ajuste de materia prima realizado exitosamente.';
                header('Location: ' . BASE_URL . '/ajustesstock');
                exit;

            } catch (Exception $e) {
                $_SESSION['error'] = $e->getMessage();
                header('Location: ' . BASE_URL . '/ajustesstock/materiaprima');
                exit;
            }
        }

        $this->view('ajustes_stock/form_materia_prima', [
            'depositos' => (new Deposito())->allSeleccionables()
        ]);
    }

    /**
     * Resuelve el lote del ajuste y bloquea los ajustes de articulos con
     * numero de serie (deben moverse por recepcion/remito/produccion).
     */
    private function resolverLoteAjuste(string $tipo, int $itemId): ?int
    {
        $item = $tipo === 'producto'
            ? (new Producto())->find($itemId)
            : (new MateriaPrima())->find($itemId);

        if (!$item) {
            throw new Exception('El artículo del ajuste no existe.');
        }

        if (!empty($item['usa_serie'])) {
            throw new Exception(
                'Los artículos con N° de serie no se ajustan desde este formulario: '
                . 'use recepción, remito o producción para mantener la trazabilidad individual.'
            );
        }

        $loteId = !empty($_POST['lote_id']) ? (int)$_POST['lote_id'] : null;
        $codigoLote = trim((string)($_POST['codigo_lote'] ?? ''));

        if ($loteId === null && $codigoLote !== '') {
            $datos = ['codigo_lote' => $codigoLote];
            if ($tipo === 'producto') {
                $datos['producto_id'] = $itemId;
            } else {
                $datos['materia_prima_id'] = $itemId;
            }
            $loteId = (new Lote())->findOrCreate($datos) ?: null;
        }

        if (!empty($item['usa_lote']) && $loteId === null) {
            throw new Exception('El artículo controla lote: debe indicar el código de lote del ajuste.');
        }

        return $loteId;
    }
}