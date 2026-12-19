<?php
require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/models/PrecioCompra.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';

/**
 * Precios de compra de productos y materias primas.
 * Cada item puede tener moneda, IVA y proveedor prioritario opcional.
 */
class PrecioscompraController extends Controller
{
    private PrecioCompra $precio;

    public function __construct()
    {
        $this->precio = new PrecioCompra();
    }

    private function requireTenant(): void
    {
        Auth::requireLogin();
        Auth::requireTenant();
    }

    public function index(): void
    {
        $this->requireTenant();

        $buscar = trim((string)($_GET['q'] ?? ''));

        $this->view('precios_compra/index', [
            'title' => 'Precios de compra',
            'productos' => $this->precio->listarProductos($buscar),
            'materias' => $this->precio->listarMateriasPrimas($buscar),
            'proveedores' => $this->precio->proveedores(),
            'buscar' => $buscar,
            'cotizacionActual' => DocumentoBimonetario::cotizacion(),
            'csrf' => Csrf::generate(),
        ]);
    }

    public function guardarProductos(): void
    {
        $this->requireTenant();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/precioscompra');
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF invalido.';
            header('Location: ' . BASE_URL . '/precioscompra');
            exit;
        }

        $usuarioId = (int)($_SESSION['user_id'] ?? 0);
        $guardados = 0;
        foreach (($_POST['productos'] ?? []) as $productoId => $data) {
            $productoId = (int)$productoId;
            if ($productoId <= 0 || !is_array($data)) {
                continue;
            }
            try {
                if ($this->precio->guardarProducto($productoId, $data, $usuarioId)) {
                    $guardados++;
                }
            } catch (Throwable $e) {
                error_log('[Precios compra producto] ' . $e->getMessage());
            }
        }

        $_SESSION['success'] = 'Precios de compra de productos actualizados: ' . $guardados . '.';
        header('Location: ' . BASE_URL . '/precioscompra');
        exit;
    }

    public function guardarMaterias(): void
    {
        $this->requireTenant();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/precioscompra');
            exit;
        }
        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Token CSRF invalido.';
            header('Location: ' . BASE_URL . '/precioscompra');
            exit;
        }

        $guardados = 0;
        foreach (($_POST['materias'] ?? []) as $materiaId => $data) {
            $materiaId = (int)$materiaId;
            if ($materiaId <= 0 || !is_array($data)) {
                continue;
            }
            try {
                if ($this->precio->guardarMateriaPrima($materiaId, $data)) {
                    $guardados++;
                }
            } catch (Throwable $e) {
                error_log('[Precios compra MP] ' . $e->getMessage());
            }
        }

        $_SESSION['success'] = 'Precios de compra de materias primas actualizados: ' . $guardados . '.';
        header('Location: ' . BASE_URL . '/precioscompra');
        exit;
    }
}
