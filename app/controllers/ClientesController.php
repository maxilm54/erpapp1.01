<?php
require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/models/Cliente.php';

class ClientesController extends Controller{
    private Cliente $cliente;
    public function __construct(){
        $this->cliente=new Cliente();
    }

    public function index():void{
        $this->view('clientes/index',['title'=>'Clientes','clientes'=>$this->cliente->all()]);
    }

    /**
     * Datos del formulario sin codificar. Se guardan tal cual y se escapan
     * recien al mostrarlos con e() (no se guarda HTML escapado en la BD).
     */
    private function datosDesdePost(): array {
        return [
            'razon_social' => trim((string)($_POST['razon_social'] ?? '')),
            'cuit' => trim((string)($_POST['cuit'] ?? '')),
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

        $this->view('clientes/form', [
            'title' => 'Nuevo Cliente'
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

        $this->view('clientes/form', [
            'title' => 'Editar Cliente',
            'cliente' => $this->cliente->find($id)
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
