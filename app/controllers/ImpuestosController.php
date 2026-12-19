<?php
require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/Impuesto.php';
require_once BASE_PATH.'/app/core/Csrf.php';

class ImpuestosController extends Controller{

    private Impuesto $model;

    public function __construct(){
        $this->model = new Impuesto();
    }

    /**
     * Listado de impuestos.
     */
    public function index(): void{
        Auth::requireLogin();
        Auth::requireTenant();

        $impuestos = $this->model->getAll();

        $this->view('impuestos/index', [
            'title'     => 'Impuestos y tributos',
            'impuestos' => $impuestos,
            'csrf'      => Csrf::generate(),
        ]);
    }

    /**
     * Guardar impuesto (crear o editar).
     */
    public function save(): void{
        Auth::requireLogin();
        Auth::requireTenant();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/contabilidad/impuestos');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'CSRF inválido.';
            header('Location: ' . BASE_URL . '/contabilidad/impuestos');
            exit;
        }

        $id       = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $nombre   = trim($_POST['nombre'] ?? '');
        $codigo   = strtoupper(trim($_POST['codigo'] ?? ''));
        $porcentaje = (float)($_POST['porcentaje'] ?? 0);

        if (empty($nombre) || empty($codigo)) {
            $_SESSION['error'] = 'Nombre y código son obligatorios.';
            header('Location: ' . BASE_URL . '/contabilidad/impuestos');
            exit;
        }

        $tipos = ['IVA','PERCEPCION_IVA','PERCEPCION_IIBB','IIBB','IMPUESTO_INTERNO','MUNICIPAL','OTRO'];
        $ambitos = ['NACIONAL','PROVINCIAL','MUNICIPAL','OTRO'];
        $modos = ['AGREGAR','INCLUIDO'];
        $sobres = ['NETO','TOTAL','GRAVADO'];

        $tipo = strtoupper(trim($_POST['tipo'] ?? 'IVA'));
        if (!in_array($tipo, $tipos, true)) $tipo = 'OTRO';
        $ambito = strtoupper(trim($_POST['ambito'] ?? 'NACIONAL'));
        if (!in_array($ambito, $ambitos, true)) $ambito = 'NACIONAL';
        $modo = strtoupper(trim($_POST['modo'] ?? 'AGREGAR'));
        if (!in_array($modo, $modos, true)) $modo = 'AGREGAR';
        $sobre = strtoupper(trim($_POST['sobre'] ?? 'NETO'));
        if (!in_array($sobre, $sobres, true)) $sobre = 'NETO';

        $codigoAfip = trim((string)($_POST['codigo_afip'] ?? ''));
        $codigoAfipIva = trim((string)($_POST['codigo_afip_iva'] ?? ''));
        $jurisdiccionId = trim((string)($_POST['jurisdiccion_id'] ?? ''));
        $baseMinima = (float)($_POST['base_minima'] ?? 0);
        $orden = (int)($_POST['orden'] ?? 0);
        $activoActual = $id ? (int)($this->model->findById($id)['activo'] ?? 1) : 1;

        $data = [
            'nombre'          => $nombre,
            'codigo'          => $codigo,
            'porcentaje'      => max(0, min(100, $porcentaje)),
            'tipo'            => $tipo,
            'ambito'          => $ambito,
            'modo'            => $modo,
            'aplica_venta'    => isset($_POST['aplica_venta']) ? 1 : 0,
            'aplica_compra'   => isset($_POST['aplica_compra']) ? 1 : 0,
            'codigo_afip'     => $codigoAfip === '' ? null : (int)$codigoAfip,
            'codigo_afip_iva' => $codigoAfipIva === '' ? null : (int)$codigoAfipIva,
            'jurisdiccion_id' => $jurisdiccionId === '' ? null : (int)$jurisdiccionId,
            'base_minima'     => max(0, $baseMinima),
            'sobre'           => $sobre,
            'activo'          => $id ? $activoActual : 1,
            'orden'           => $orden,
        ];

        if ($id) {
            $this->model->update($id, $data);
            $_SESSION['success'] = "Impuesto #{$id} actualizado.";
        } else {
            $this->model->create($data);
            $_SESSION['success'] = "Impuesto creado.";
        }

        header('Location: ' . BASE_URL . '/contabilidad/impuestos');
        exit;
    }

    /**
     * Activar/desactivar impuesto.
     */
    public function toggle(int $id): void{
        Auth::requireLogin();
        Auth::requireTenant();
        $this->requirePostCsrf(BASE_URL . '/contabilidad/impuestos');

        $this->model->toggle($id);
        $_SESSION['success'] = "Impuesto #{$id} actualizado.";
        header('Location: ' . BASE_URL . '/contabilidad/impuestos');
        exit;
    }
}
