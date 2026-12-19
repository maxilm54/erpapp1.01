<?php
require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/Proveedor.php';
require_once BASE_PATH.'/app/helpers/Fiscal.php';

class ProveedoresController extends Controller{
    private Proveedor $proveedor;

    public function __construct(){
        $this->proveedor = new Proveedor();
    }

    public function index(){
        $this->view('proveedores/index',['title'=>'Proveedores','items'=>$this->proveedor->all()]);
    }

    /**
     * AJAX: consulta padron fiscal por CUIT (IDFiscal) para autocompletar el ABM.
     */
    public function consultarCuit(): void {
        Auth::requireLogin();
        Auth::requireTenant();
        header('Content-Type: application/json; charset=utf-8');
        if (!Access::puede('proveedores.ver') && !Access::puede('proveedores.crear') && !Access::puede('proveedores.editar')) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Sin permiso para consultar el padrón.']);
            exit;
        }
        $cuit = trim((string)($_GET['cuit'] ?? ''));
        $forzar = !empty($_GET['forzar']);
        require_once BASE_PATH . '/app/services/IdFiscalService.php';
        try {
            $svc = new IdFiscalService();
            $res = $svc->consultarCuit($cuit, $forzar);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    private function catalogosFiscales(): array {
        $condiciones = Fiscal::CONDICIONES;
        $tiposDoc = Fiscal::TIPOS_DOCUMENTO;
        $jurisdicciones = [];
        try {
            $db = Database::getInstance();
            $rows = $db->query("SELECT id, nombre FROM jurisdicciones ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $jurisdicciones[(int)$r['id']] = $r['nombre'];
            }
        } catch (Throwable $e) {
            $jurisdicciones = [];
        }
        return [$condiciones, $tiposDoc, $jurisdicciones];
    }

    /**
     * Datos del formulario sin codificar. Se guardan tal cual y se escapan
     * recien al mostrarlos con e().
     */
    private function datosDesdePost(): array {
        $tipoDoc = !empty($_POST['tipo_documento']) ? (int)$_POST['tipo_documento'] : 80;
        $numero = Fiscal::normalizarNumero((string)($_POST['numero_documento'] ?? $_POST['cuit'] ?? ''));
        return [
            'razon_social' => trim((string)($_POST['razon_social'] ?? '')),
            'cuit' => $numero !== '' ? $numero : null,
            'numero_documento' => $numero,
            'tipo_documento' => $tipoDoc,
            'condicion_iva_id' => !empty($_POST['condicion_iva_id']) ? (int)$_POST['condicion_iva_id'] : null,
            'ingresos_brutos' => trim((string)($_POST['ingresos_brutos'] ?? '')),
            'jurisdiccion_iibb' => !empty($_POST['jurisdiccion_iibb']) ? (int)$_POST['jurisdiccion_iibb'] : null,
            'agente_percepcion' => !empty($_POST['agente_percepcion']) ? 1 : 0,
            'agente_retencion' => !empty($_POST['agente_retencion']) ? 1 : 0,
            'email' => trim((string)($_POST['email'] ?? '')),
            'telefono' => trim((string)($_POST['telefono'] ?? '')),
            'contacto' => trim((string)($_POST['contacto'] ?? '')),
            'rubro' => trim((string)($_POST['rubro'] ?? '')),
            'localidad' => trim((string)($_POST['localidad'] ?? '')),
            'direccion' => trim((string)($_POST['direccion'] ?? '')),
            'observaciones_gral' => trim((string)($_POST['observaciones_gral'] ?? '')),
        ];
    }

    private function validarDatos(array $data, string $volver): void {
        if ($data['razon_social'] === '') {
            $_SESSION['error'] = 'La razón social es obligatoria.';
            header('Location: ' . $volver);
            exit;
        }
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $_SESSION['error'] = 'El email no es válido.';
            header('Location: ' . $volver);
            exit;
        }
        if (!isset(Fiscal::CONDICIONES[(int)$data['condicion_iva_id']])) {
            $_SESSION['error'] = 'Seleccione la condición frente al IVA del proveedor.';
            header('Location: ' . $volver);
            exit;
        }
        if (!isset(Fiscal::TIPOS_DOCUMENTO[(int)$data['tipo_documento']])) {
            $_SESSION['error'] = 'Seleccione un tipo de documento válido.';
            header('Location: ' . $volver);
            exit;
        }
        if ($data['tipo_documento'] === 99) {
            if ((int)$data['condicion_iva_id'] !== Fiscal::COND_CONSUMIDOR_FINAL) {
                $_SESSION['error'] = 'Un proveedor debe tener CUIT/CUIL/DNI identificado.';
                header('Location: ' . $volver);
                exit;
            }
        } else {
            if ($data['numero_documento'] === '') {
                $_SESSION['error'] = 'Ingrese el número de documento/CUIT del proveedor.';
                header('Location: ' . $volver);
                exit;
            }
            if (!Fiscal::validarDocumento((int)$data['tipo_documento'], $data['numero_documento'])) {
                $_SESSION['error'] = 'El número de documento/CUIT no es válido (verifique dígito verificador).';
                header('Location: ' . $volver);
                exit;
            }
        }
    }

    public function create(){
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                error_log('CSRF error validacion de token ProveedoresController::create'.__FILE__.':'.__LINE__);
                header('Location: ' . BASE_URL . '/proveedores/create');
                exit;
            }
            $data = $this->datosDesdePost();
            $this->validarDatos($data, BASE_URL . '/proveedores/create');
            $this->proveedor->save($data);
            header('Location: '.BASE_URL.'/proveedores');
            exit;
        }

        [$condiciones, $tiposDoc, $jurisdicciones] = $this->catalogosFiscales();
        $this->view('proveedores/form',[
            'title'=>'Nuevo Proveedor',
            'condicionesIva' => $condiciones,
            'tiposDocumento' => $tiposDoc,
            'jurisdicciones' => $jurisdicciones,
        ]);
    }

    public function edit($id)
    {
        validarId($id, BASE_URL . '/proveedores');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                error_log('CSRF error validacion de token ProveedoresController::edit'.__FILE__.':'.__LINE__);
                header('Location: ' . BASE_URL . '/proveedores/edit/' . $id);
                exit;
            }
            $data = $this->datosDesdePost();
            $this->validarDatos($data, BASE_URL . '/proveedores/edit/' . $id);
            $this->proveedor->update((int)$id, $data);
            header('Location: '.BASE_URL.'/proveedores');
            exit;
        }

        [$condiciones, $tiposDoc, $jurisdicciones] = $this->catalogosFiscales();
        $this->view('proveedores/form', [
            'title'=>'Editar Proveedor',
            'proveedor'=>$this->proveedor->find((int)$id),
            'condicionesIva' => $condiciones,
            'tiposDocumento' => $tiposDoc,
            'jurisdicciones' => $jurisdicciones,
        ]);
    }
}
