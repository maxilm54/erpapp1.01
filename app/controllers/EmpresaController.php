<?php
require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/Tenant.php';
require_once BASE_PATH.'/app/models/User.php';
require_once BASE_PATH.'/app/core/Csrf.php';
require_once BASE_PATH.'/app/helpers/PasswordPolicy.php';
require_once BASE_PATH.'/app/helpers/Fiscal.php';
require_once BASE_PATH.'/app/models/AuditLog.php';
require_once BASE_PATH.'/app/helpers/FiscalVenta.php';
require_once BASE_PATH.'/app/models/Configuracion.php';

/**
 * Controller para gestion de empresa por parte del tenant admin/usuario.
 * Solo usuarios dentro de un tenant pueden acceder.
 */
class EmpresaController extends Controller{

    private function requireEmpresaAdmin(): void{
        Auth::requireLogin();
        Auth::requireTenant();
        // El Router valida empresa.* y usuarios.* por permiso. Este metodo
        // solo asegura login + tenant.
    }

    /**
     * Roles que un ADMIN de tenant puede asignar. ADMIN queda afuera:
     * solo lo asigna el superadmin desde el panel.
     */
    private function rolesAsignables(): array
    {
        require_once BASE_PATH . '/app/models/Rol.php';
        try {
            $roles = (new Rol())->activos();
        } catch (Throwable $e) {
            $roles = [];
        }

        if (!$roles) {
            // Antes de aplicar la migracion 053, al menos los roles de sistema.
            return [
                'USUARIO' => 'Operario',
                'GERENTE_FINANCIERO' => 'Gerente Financiero',
                'VISITOR' => 'Visor',
            ];
        }

        $out = [];
        foreach ($roles as $rol) {
            $clave = strtoupper((string)$rol['clave']);
            if ($clave === 'ADMIN') {
                continue;
            }
            $out[$clave] = $rol['nombre'];
        }
        return $out;
    }

    private function rolClaveDeUsuario(int $userId, int $tenantId): ?string
    {
        $userModel = new User();
        foreach ($userModel->getTenantsForUser($userId) as $t) {
            if ((int)$t['id'] === $tenantId) {
                return $t['rol_clave'] ?: null;
            }
        }
        return null;
    }

    /**
     * Ver datos de la empresa del usuario actual.
     */
    public function index(): void{
        $this->requireEmpresaAdmin();

        $tenantId = Auth::getTenantId();
        $tenantModel = new Tenant();
        $tenant = $tenantModel->findById($tenantId);

        if (!$tenant) {
            $_SESSION['error'] = 'Empresa no encontrada.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }

        $puedeVerUsuarios = Access::puede('usuarios.ver');
        $tenantUsers = $puedeVerUsuarios ? $tenantModel->getUsers($tenantId) : [];

        $this->view('empresa/index', [
            'title' => 'Mi Empresa',
            'tenant' => $tenant,
            'tenantUsers' => $tenantUsers,
            'puedeVerUsuarios' => $puedeVerUsuarios,
            'puedeEditarEmpresa' => Access::puede('empresa.editar'),
        ]);
    }

    /**
     * Editar datos de la empresa del usuario actual.
     */
    public function edit(): void{
        $this->requireEmpresaAdmin();

        $tenantId = Auth::getTenantId();
        $tenantModel = new Tenant();
        $tenant = $tenantModel->findById($tenantId);

        if (!$tenant) {
            $_SESSION['error'] = 'Empresa no encontrada.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }

        $empresaConfig = $tenantModel->getEmpresaConfig($tenantId);

        $condicionesIva = [];
        $provincias = [];
        try {
            $db = Database::getInstance();
            $condicionesIva = $db->query("SELECT id, nombre FROM condiciones_iva WHERE activo = 1 ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
            $provincias = $db->query("SELECT id, nombre FROM jurisdicciones ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            // Migraciones fiscales aun no aplicadas.
        }

        $impuestosVenta = [];
        $impuestosVentaDefault = [];
        try {
            $impuestosVenta = FiscalVenta::impuestosDisponibles(true);
            $impuestosVentaDefault = FiscalVenta::idsDefaultVenta();
        } catch (Throwable $e) {
            $impuestosVenta = [];
            $impuestosVentaDefault = [];
        }

        $this->view('empresa/edit', [
            'title' => 'Editar Mi Empresa',
            'tenant' => $tenant,
            'empresaConfig' => $empresaConfig,
            'condicionesIva' => $condicionesIva,
            'provincias' => $provincias,
            'impuestosVenta' => $impuestosVenta,
            'impuestosVentaDefault' => $impuestosVentaDefault,
            'csrf' => Csrf::generate()
        ]);
    }

    /**
     * Actualizar datos de la empresa del usuario actual.
     */
    public function update(): void{
        $this->requireEmpresaAdmin();

        $tenantId = Auth::getTenantId();
        $tenantModel = new Tenant();
        $tenant = $tenantModel->findById($tenantId);

        if (!$tenant) {
            $_SESSION['error'] = 'Empresa no encontrada.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . '/empresa');
            exit;
        }

        if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'CSRF invalido.';
            header('Location: ' . BASE_URL . '/empresa/edit');
            exit;
        }

        $ambiente = strtoupper(trim((string)($_POST['ambiente_arca'] ?? 'HOMOLOGACION')));
        if (!in_array($ambiente, ['HOMOLOGACION', 'PRODUCCION'], true)) {
            $ambiente = 'HOMOLOGACION';
        }

        $inicioActividades = trim((string)($_POST['inicio_actividades'] ?? ''));
        if ($inicioActividades !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $inicioActividades)) {
            $inicioActividades = null;
        }

        $cuitNormalizado = Fiscal::normalizarNumero((string)($_POST['cuit'] ?? ''));
        $condicionIva = !empty($_POST['condicion_iva_id']) ? (int)$_POST['condicion_iva_id'] : null;
        if ($cuitNormalizado !== '' && !Fiscal::validarCuit($cuitNormalizado)) {
            $_SESSION['error'] = 'El CUIT de la empresa no es válido (verifique los 11 dígitos y el dígito verificador).';
            header('Location: ' . BASE_URL . '/empresa/edit');
            exit;
        }
        if ($condicionIva !== null && !isset(Fiscal::CONDICIONES[$condicionIva])) {
            $_SESSION['error'] = 'La condición frente al IVA seleccionada no es válida.';
            header('Location: ' . BASE_URL . '/empresa/edit');
            exit;
        }

        $data = [
            'cuit'       => $cuitNormalizado !== '' ? $cuitNormalizado : null,
            'email'      => trim($_POST['email'] ?? ''),
            'telefono'   => trim($_POST['telefono'] ?? ''),
            'direccion'  => trim($_POST['direccion'] ?? ''),
            'responsable' => trim($_POST['responsable'] ?? ''),
            'condicion_iva_id'   => $condicionIva,
            'ingresos_brutos'    => trim((string)($_POST['ingresos_brutos'] ?? '')),
            'inicio_actividades' => $inicioActividades !== '' ? $inicioActividades : null,
            'provincia_id'       => isset($_POST['provincia_id']) && $_POST['provincia_id'] !== '' ? (int)$_POST['provincia_id'] : null,
            'domicilio_fiscal'   => trim((string)($_POST['domicilio_fiscal'] ?? '')),
            'codigo_postal'      => trim((string)($_POST['codigo_postal'] ?? '')),
            'ambiente_arca'      => $ambiente,
        ];

        // Handle logo upload
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = empresaUploadPath('img_config');
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0775, true);
            }

            $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($ext, $allowed)) {
                $_SESSION['error'] = 'Formato de logo no valido. Use JPG, PNG, GIF o WebP.';
                header('Location: ' . BASE_URL . '/empresa/edit');
                exit;
            }

            $mime = '';
            if (class_exists('finfo')) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = strtolower((string)$finfo->file($_FILES['logo']['tmp_name']));
            } elseif (function_exists('mime_content_type')) {
                $mime = strtolower((string)@mime_content_type($_FILES['logo']['tmp_name']));
            }

            $mimesPorExt = [
                'jpg'  => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                'gif'  => 'image/gif',
                'webp' => 'image/webp',
            ];
            if ($mime === '' || ($mimesPorExt[$ext] ?? '') !== $mime) {
                $_SESSION['error'] = 'El contenido del logo no es una imagen válida.';
                header('Location: ' . BASE_URL . '/empresa/edit');
                exit;
            }

            if (@getimagesize($_FILES['logo']['tmp_name']) === false) {
                $_SESSION['error'] = 'El archivo no es una imagen válida.';
                header('Location: ' . BASE_URL . '/empresa/edit');
                exit;
            }

            $filename = 'logo.' . $ext;
            $dest = $uploadDir . '/' . $filename;

            if (!move_uploaded_file($_FILES['logo']['tmp_name'], $dest)) {
                $_SESSION['error'] = 'Error al subir el logo.';
                header('Location: ' . BASE_URL . '/empresa/edit');
                exit;
            }

            $data['logo'] = $filename;
        }

        $tenantModel->update($tenantId, $data);

        if (isset($_POST['impuestos_venta_default_present'])) {
            $ids = FiscalVenta::normalizarIds($_POST['impuestos_venta_default'] ?? []);
            $disponibles = array_map(static fn($row) => (int)$row['id'], FiscalVenta::impuestosDisponibles(true));
            $ids = array_values(array_intersect($ids, $disponibles));
            (new Configuracion())->set('impuestos_venta_default', implode(',', $ids));
        }

        // Crear directorios si no existen
        $tenantModel->crearDirectorios($tenantId);

        AuditLog::registrar('EMPRESA_ACTUALIZADA', ['tenant_id' => (int)$tenantId], 'warning', (int)$tenantId, (int)$_SESSION['user_id']);
        $_SESSION['success'] = 'Empresa actualizada correctamente.';
        header('Location: ' . BASE_URL . '/empresa');
        exit;
    }

    /**
     * Ver y gestionar usuarios de la empresa del usuario actual.
     */
    public function users(): void{
        $this->requireEmpresaAdmin();

        $tenantId = Auth::getTenantId();
        $tenantModel = new Tenant();
        $tenant = $tenantModel->findById($tenantId);

        if (!$tenant) {
            $_SESSION['error'] = 'Empresa no encontrada.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }

        $tenantUsers = $tenantModel->getUsers($tenantId);

        $this->view('empresa/users', [
            'title' => 'Usuarios de mi Empresa',
            'tenant' => $tenant,
            'tenantUsers' => $tenantUsers,
            'roles' => $this->rolesAsignables(),
        ]);
    }

    /**
     * Crear un nuevo usuario y asignarlo automaticamente a la empresa del usuario actual.
     */
    public function createUser(): void{
        $this->requireEmpresaAdmin();

        $tenantId = Auth::getTenantId();
        $tenantModel = new Tenant();
        $tenant = $tenantModel->findById($tenantId);

        if (!$tenant) {
            $_SESSION['error'] = 'Empresa no encontrada.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }

        $rolesDisponibles = $this->rolesAsignables();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'CSRF invalido.';
                header('Location: ' . BASE_URL . '/empresa/create-user');
                exit;
            }

            $nombre   = trim($_POST['nombre'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $rolClave = strtoupper(trim((string)($_POST['rol_clave'] ?? 'USUARIO')));

            if (empty($nombre) || empty($email) || empty($password)) {
                $_SESSION['error'] = 'Nombre, email y contrasena son obligatorios.';
                header('Location: ' . BASE_URL . '/empresa/create-user');
                exit;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['error'] = 'El email no es valido.';
                header('Location: ' . BASE_URL . '/empresa/create-user');
                exit;
            }

            $errorPassword = PasswordPolicy::validar($password);
            if ($errorPassword !== null) {
                $_SESSION['error'] = $errorPassword;
                header('Location: ' . BASE_URL . '/empresa/create-user');
                exit;
            }

            if (!isset($rolesDisponibles[$rolClave])) {
                $_SESSION['error'] = 'Rol inválido. Recordá que el rol Administrador solo lo asigna el proveedor.';
                header('Location: ' . BASE_URL . '/empresa/create-user');
                exit;
            }

            $rolGlobal = in_array($rolClave, ['USUARIO', 'GERENTE_FINANCIERO', 'VISITOR'], true)
                ? $rolClave
                : 'USUARIO';

            $userModel = new User();

            if ($userModel->emailExists($email)) {
                $_SESSION['error'] = 'Ya existe un usuario con ese email.';
                header('Location: ' . BASE_URL . '/empresa/create-user');
                exit;
            }

            $userId = $userModel->createUser([
                'nombre'   => $nombre,
                'email'    => $email,
                'password' => $password,
                'rol'      => $rolGlobal
            ]);

            // Asignar automaticamente a la empresa actual, con su rol.
            $userModel->assignTenant($userId, $tenantId, $rolClave);

            // Sincronizar el usuario al tenant para foreign keys
            $tenantHost = $tenant['host'] ?? 'localhost';
            $userModel->syncToTenant($userId, $tenant['dbname'], $tenantHost);

            AuditLog::registrar('USUARIO_EMPRESA_CREADO', ['usuario_id' => $userId, 'email' => $email, 'tenant_id' => (int)$tenantId], 'warning', (int)$tenantId, (int)$_SESSION['user_id']);
            $_SESSION['success'] = "Usuario '{$nombre}' creado y asignado a {$tenant['nombre']}.";
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        $this->view('empresa/user_form', [
            'title'   => 'Nuevo Usuario - ' . $tenant['nombre'],
            'tenant'  => $tenant,
            'user'    => null,
            'roles'   => $rolesDisponibles,
            'rolClave' => 'USUARIO',
            'csrf'    => Csrf::generate()
        ]);
    }

    /**
     * Activar o inactivar un usuario de la empresa (POST + CSRF).
     * Inactivar es la forma correcta de dar de baja: no borra el usuario
     * maestro ni sus asignaciones, y Auth::requireLogin lo expulsa en el
     * siguiente request.
     */
    public function toggleUser(int $userId): void{
        $this->requireEmpresaAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Solicitud inválida.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        $tenantId = (int)Auth::getTenantId();

        if ($userId === (int)($_SESSION['user_id'] ?? 0)) {
            $_SESSION['error'] = 'No podés inactivar tu propio usuario.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        $userModel = new User();
        $user = $userModel->findById($userId);
        if (!$user) {
            $_SESSION['error'] = 'Usuario no encontrado.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        if (strtoupper((string)$user['rol']) === 'SUPERADMIN') {
            $_SESSION['error'] = 'No podés modificar a un SuperAdmin.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        if (strtoupper((string)($this->rolClaveDeUsuario($userId, $tenantId) ?? '')) === 'ADMIN') {
            $_SESSION['error'] = 'El rol Administrador solo lo gestiona el proveedor.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        $tenantIds = array_map('intval', array_column($userModel->getTenantsForUser($userId), 'id'));
        if (!in_array($tenantId, $tenantIds, true)) {
            $_SESSION['error'] = 'Este usuario no pertenece a tu empresa.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        $nuevoEstado = (int)($user['activo'] ?? 0) === 1 ? 0 : 1;
        $userModel->setActive($userId, $nuevoEstado === 1);

        // Propagar el estado a la copia del usuario en cada empresa.
        foreach ($userModel->getTenantsForUser($userId) as $t) {
            $userModel->syncToTenant($userId, $t['dbname'], $t['host'] ?? 'localhost');
        }

        AuditLog::registrar('USUARIO_EMPRESA_ESTADO', ['usuario_id' => $userId, 'activo' => $nuevoEstado], 'warning', (int)$tenantId, (int)$_SESSION['user_id']);
        $_SESSION['success'] = $nuevoEstado === 1 ? 'Usuario activado.' : 'Usuario inactivado.';
        header('Location: ' . BASE_URL . '/empresa/users');
        exit;
    }

    /**
     * Eliminar (desasignar) un usuario de la empresa del usuario actual.
     */
    public function removeUser(int $userId): void{
        $this->requireEmpresaAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Solicitud inválida.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        $tenantId = Auth::getTenantId();

        if ($userId === (int)($_SESSION['user_id'] ?? 0)) {
            $_SESSION['error'] = 'No puedes eliminarte a ti mismo.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        $userModel = new User();
        $target = $userModel->findById($userId);
        if ($target && strtoupper((string)$target['rol']) === 'SUPERADMIN') {
            $_SESSION['error'] = 'No podés modificar a un SuperAdmin.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }
        if (strtoupper((string)($this->rolClaveDeUsuario($userId, (int)$tenantId) ?? '')) === 'ADMIN') {
            $_SESSION['error'] = 'El rol Administrador solo lo gestiona el proveedor.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        $userModel->removeTenant($userId, (int)$tenantId);

        AuditLog::registrar('USUARIO_EMPRESA_REMOVIDO', ['usuario_id' => $userId, 'tenant_id' => (int)$tenantId], 'warning', (int)$tenantId, (int)$_SESSION['user_id']);
        $_SESSION['success'] = 'Usuario removido de la empresa.';
        header('Location: ' . BASE_URL . '/empresa/users');
        exit;
    }

    /**
     * Editar un usuario de la empresa del usuario actual.
     */
    public function editUser(int $userId): void{
        $this->requireEmpresaAdmin();

        $tenantId = Auth::getTenantId();
        $tenantModel = new Tenant();
        $tenant = $tenantModel->findById($tenantId);

        if (!$tenant) {
            $_SESSION['error'] = 'Empresa no encontrada.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }

        $rolesDisponibles = $this->rolesAsignables();

        $userModel = new User();
        $user = $userModel->findById($userId);

        if (!$user) {
            $_SESSION['error'] = 'Usuario no encontrado.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        if (strtoupper((string)$user['rol']) === 'SUPERADMIN') {
            $_SESSION['error'] = 'No podés modificar a un SuperAdmin.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        if (strtoupper((string)($this->rolClaveDeUsuario($userId, (int)$tenantId) ?? '')) === 'ADMIN') {
            $_SESSION['error'] = 'El rol Administrador solo lo gestiona el proveedor.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        // Verificar que el usuario pertenece a esta empresa
        $userTenants = $userModel->getTenantsForUser($userId);
        $tenantIds = array_column($userTenants, 'id');
        if (!in_array($tenantId, $tenantIds)) {
            $_SESSION['error'] = 'Este usuario no pertenece a tu empresa.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'])) {
                $_SESSION['error'] = 'CSRF invalido.';
                header('Location: ' . BASE_URL . "/empresa/edit-user/{$userId}");
                exit;
            }

            $nombre   = trim($_POST['nombre'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $rolClave = strtoupper(trim((string)($_POST['rol_clave'] ?? 'USUARIO')));

            if (empty($nombre) || empty($email)) {
                $_SESSION['error'] = 'Nombre y email son obligatorios.';
                header('Location: ' . BASE_URL . "/empresa/edit-user/{$userId}");
                exit;
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['error'] = 'El email no es valido.';
                header('Location: ' . BASE_URL . "/empresa/edit-user/{$userId}");
                exit;
            }

            if (!isset($rolesDisponibles[$rolClave])) {
                $_SESSION['error'] = 'Rol inválido. Recordá que el rol Administrador solo lo asigna el proveedor.';
                header('Location: ' . BASE_URL . "/empresa/edit-user/{$userId}");
                exit;
            }

            $rolGlobal = in_array($rolClave, ['USUARIO', 'GERENTE_FINANCIERO', 'VISITOR'], true)
                ? $rolClave
                : 'USUARIO';

            if (!empty($password)) {
                $errorPassword = PasswordPolicy::validar($password);
                if ($errorPassword !== null) {
                    $_SESSION['error'] = $errorPassword;
                    header('Location: ' . BASE_URL . "/empresa/edit-user/{$userId}");
                    exit;
                }
            }

            $userModel->updateUser($userId, [
                'nombre'   => $nombre,
                'email'    => $email,
                'password' => $password,
                'rol'      => $rolGlobal
            ]);

            $userModel->assignTenant($userId, (int)$tenantId, $rolClave);

            AuditLog::registrar('USUARIO_EMPRESA_ACTUALIZADO', ['usuario_id' => $userId, 'tenant_id' => (int)$tenantId, 'rol' => $rolClave], 'warning', (int)$tenantId, (int)$_SESSION['user_id']);
            $_SESSION['success'] = 'Usuario actualizado.';
            header('Location: ' . BASE_URL . '/empresa/users');
            exit;
        }

        $this->view('empresa/user_form', [
            'title'   => 'Editar Usuario - ' . $tenant['nombre'],
            'tenant'  => $tenant,
            'user'    => $user,
            'roles'   => $rolesDisponibles,
            'rolClave' => $this->rolClaveDeUsuario($userId, (int)$tenantId) ?? 'USUARIO',
            'csrf'    => Csrf::generate()
        ]);
    }
}
