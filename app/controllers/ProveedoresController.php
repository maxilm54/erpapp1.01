<?php
require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/Proveedor.php';

class ProveedoresController extends Controller{
    private Proveedor $proveedor;

    public function __construct(){
        $this->proveedor = new Proveedor();
    }

    public function index(){
        $this->view('proveedores/index',['title'=>'Proveedores','items'=>$this->proveedor->all()]);
    }

    /**
     * Datos del formulario sin codificar. Se guardan tal cual y se escapan
     * recien al mostrarlos con e().
     */
    private function datosDesdePost(): array {
        return [
            'razon_social' => trim((string)($_POST['razon_social'] ?? '')),
            'cuit' => trim((string)($_POST['cuit'] ?? '')),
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

        $this->view('proveedores/form',['title'=>'Nuevo Proveedor']);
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

        $this->view('proveedores/form', [
            'title'=>'Editar Proveedor',
            'proveedor'=>$this->proveedor->find((int)$id)
        ]);
    }
}
