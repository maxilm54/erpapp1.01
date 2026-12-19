<?php
require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/models/Cliente.php';
require_once BASE_PATH . '/app/helpers/Fiscal.php';

class ClientesController extends Controller{
    private Cliente $cliente;
    public function __construct(){
        $this->cliente=new Cliente();
    }

    public function index():void{
        $this->view('clientes/index',['title'=>'Clientes','clientes'=>$this->cliente->all()]);
    }

    /**
     * AJAX: consulta padron fiscal por CUIT (IDFiscal) para autocompletar el ABM.
     */
    public function consultarCuit(): void {
        Auth::requireLogin();
        Auth::requireTenant();
        header('Content-Type: application/json; charset=utf-8');
        if (!Access::puede('clientes.ver') && !Access::puede('clientes.crear') && !Access::puede('clientes.editar')) {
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
     * recien al mostrarlos con e() (no se guarda HTML escapado en la BD).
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
            'localidad' => trim((string)($_POST['localidad'] ?? '')),
            'direccion' => trim((string)($_POST['direccion'] ?? '')),
            'contacto' => trim((string)($_POST['contacto'] ?? '')),
            'es_distribuidor' => (($_POST['es_distribuidor'] ?? 'No') === 'Si') ? 'Si' : 'No',
            'nomenclador' => strtoupper(trim((string)($_POST['nomenclador'] ?? ''))),
            'observaciones_gral' => trim((string)($_POST['observaciones_gral'] ?? '')),
            'obs_financieras' => trim((string)($_POST['obs_financieras'] ?? '')),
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
            $_SESSION['error'] = 'Seleccione la condición frente al IVA del cliente.';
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
                $_SESSION['error'] = 'Solo un consumidor final puede quedar sin documento identificatorio.';
                header('Location: ' . $volver);
                exit;
            }
        } else {
            if ($data['numero_documento'] === '') {
                $_SESSION['error'] = 'Ingrese el número de documento/CUIT del cliente.';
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

    public function create():void{
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                error_log('CSRF error validacion de token ClientesController::create'.__FILE__.':'.__LINE__);
                header('Location: ' . BASE_URL . '/clientes/create');
                exit;
            }
            $data = $this->datosDesdePost();
            $this->validarDatos($data, BASE_URL . '/clientes/create');
            $this->cliente->create($data);
            header('Location: ' . BASE_URL . '/clientes');
            exit;
        }

        [$condiciones, $tiposDoc, $jurisdicciones] = $this->catalogosFiscales();
        $this->view('clientes/form', [
            'title' => 'Nuevo Cliente',
            'condicionesIva' => $condiciones,
            'tiposDocumento' => $tiposDoc,
            'jurisdicciones' => $jurisdicciones,
        ]);
    }

    public function edit(int $id): void
    {
        validarId($id, BASE_URL . '/clientes');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $_SESSION['error'] = 'Token CSRF inválido. Inténtalo de nuevo.';
                error_log('CSRF error validacion de token ClientesController::edit'.__FILE__.':'.__LINE__);
                header('Location: ' . BASE_URL . '/clientes/edit/' . $id);
                exit;
            }
            $data = $this->datosDesdePost();
            $this->validarDatos($data, BASE_URL . '/clientes/edit/' . $id);
            $this->cliente->update($id, $data);
            header('Location: ' . BASE_URL . '/clientes');
            exit;
        }

        [$condiciones, $tiposDoc, $jurisdicciones] = $this->catalogosFiscales();
        $cliente = $this->cliente->find($id);
        $this->view('clientes/form', [
            'title' => 'Editar Cliente',
            'cliente' => $cliente,
            'condicionesIva' => $condiciones,
            'tiposDocumento' => $tiposDoc,
            'jurisdicciones' => $jurisdicciones,
        ]);
    }

     public function delete(int $id): void
    {
        validarId($id, BASE_URL . '/clientes');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Solicitud inválida.';
            header('Location: ' . BASE_URL . '/clientes');
            exit;
        }
        $this->cliente->delete($id);
        header('Location: ' . BASE_URL . '/clientes');
    }
    public function activar(int $id): void
    {
        validarId($id, BASE_URL . '/clientes');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Solicitud inválida.';
            header('Location: ' . BASE_URL . '/clientes');
            exit;
        }
        $this->cliente->activar($id);
        header('Location: ' . BASE_URL . '/clientes');
    }

    public function show(int $id): void
    {
        validarId($id, BASE_URL . '/clientes');
        $this->view('clientes/show', [
            'title' => 'Detalle del Cliente',
            'cliente' => $this->cliente->find($id)
        ]);
    }

}
