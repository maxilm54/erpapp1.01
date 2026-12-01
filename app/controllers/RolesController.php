<?php
require_once BASE_PATH . '/app/core/Controller.php';
require_once BASE_PATH . '/app/models/Rol.php';
require_once BASE_PATH . '/app/models/AuditLog.php';

/**
 * Administracion de roles y permisos del tenant.
 * Solo el rol ADMIN puede entrar (usuarios/roles estan reservados).
 */
class RolesController extends Controller
{
    private Rol $roles;

    public function __construct()
    {
        $this->roles = new Rol();
    }

    private function requireAdmin(): void
    {
        Auth::requireLogin();
        Auth::requireTenant();
        Access::requiere('roles.ver');

        try {
            $this->roles->all();
        } catch (Throwable $e) {
            $_SESSION['error'] = 'Faltan las tablas de roles. Aplicá la migración 053 en Admin → Migraciones.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }
    }

    public function index(): void
    {
        $this->requireAdmin();

        $roles = $this->roles->all();
        foreach ($roles as &$rol) {
            $rol['usuarios'] = $this->roles->usuariosAsignados((string)$rol['clave']);
        }
        unset($rol);

        $this->view('roles/index', [
            'title' => 'Roles y permisos',
            'roles' => $roles,
        ]);
    }

    public function create(): void
    {
        $this->requireAdmin();

        $clonar = trim((string)($_GET['clonar'] ?? ''));
        $permisos = [];

        if ($clonar !== '') {
            $base = $this->roles->findByClave($clonar);
            if ($base) {
                $permisos = strtoupper($clonar) === 'ADMIN'
                    ? $this->todosLosPermisos()
                    : $this->roles->permisos((int)$base['id']);
            }
        }

        $this->view('roles/form', [
            'title' => 'Nuevo rol',
            'rol' => null,
            'permisos' => $permisos,
            'roles' => $this->roles->all(),
            'catalogo' => Access::catalogo(),
        ]);
    }

    public function store(): void
    {
        $this->requireAdmin();
        $this->requirePostCsrf(BASE_URL . '/roles');

        $nombre = trim((string)($_POST['nombre'] ?? ''));
        $clave = strtoupper(trim((string)($_POST['clave'] ?? '')));

        if ($clave === '') {
            $clave = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', $nombre));
        }
        $clave = trim($clave, '_');

        if ($nombre === '' || !preg_match('/^[A-Z0-9_]{2,50}$/', $clave)) {
            $_SESSION['error'] = 'Nombre y clave son obligatorios. La clave permite letras, números y guión bajo.';
            header('Location: ' . BASE_URL . '/roles/create');
            exit;
        }

        if (in_array($clave, array_keys(Rol::SISTEMA), true) || $this->roles->findByClave($clave)) {
            $_SESSION['error'] = 'Ya existe un rol con esa clave.';
            header('Location: ' . BASE_URL . '/roles/create');
            exit;
        }

        $rolId = $this->roles->crear([
            'clave' => $clave,
            'nombre' => $nombre,
            'es_sistema' => 0,
            'activo' => 1,
        ]);

        $this->roles->guardarPermisos($rolId, $this->permisosDesdePost($clave));

        AuditLog::registrar('ROL_CREADO', ['rol_id' => $rolId, 'clave' => $clave], 'critical', null, (int)$_SESSION['user_id']);
        $_SESSION['success'] = 'Rol creado correctamente.';
        header('Location: ' . BASE_URL . '/roles');
        exit;
    }

    public function edit(int $id): void
    {
        $this->requireAdmin();

        $rol = $this->roles->find($id);
        if (!$rol) {
            $_SESSION['error'] = 'Rol no encontrado.';
            header('Location: ' . BASE_URL . '/roles');
            exit;
        }

        $permisos = strtoupper((string)$rol['clave']) === 'ADMIN'
            ? $this->todosLosPermisos()
            : $this->roles->permisos($id);

        $this->view('roles/form', [
            'title' => 'Editar rol: ' . $rol['nombre'],
            'rol' => $rol,
            'permisos' => $permisos,
            'roles' => $this->roles->all(),
            'catalogo' => Access::catalogo(),
        ]);
    }

    public function update(int $id): void
    {
        $this->requireAdmin();
        $this->requirePostCsrf(BASE_URL . '/roles');

        $rol = $this->roles->find($id);
        if (!$rol) {
            $_SESSION['error'] = 'Rol no encontrado.';
            header('Location: ' . BASE_URL . '/roles');
            exit;
        }

        $clave = strtoupper((string)$rol['clave']);
        if ($clave === 'ADMIN') {
            $_SESSION['error'] = 'El rol Administrador es inmutable: siempre tiene todos los permisos.';
            header('Location: ' . BASE_URL . '/roles');
            exit;
        }

        $nombre = trim((string)($_POST['nombre'] ?? ''));
        if ($nombre === '') {
            $_SESSION['error'] = 'El nombre es obligatorio.';
            header('Location: ' . BASE_URL . '/roles/edit/' . $id);
            exit;
        }

        $this->roles->actualizar($id, ['nombre' => $nombre]);
        $this->roles->guardarPermisos($id, $this->permisosDesdePost($clave));

        AuditLog::registrar('ROL_ACTUALIZADO', ['rol_id' => (int)$id, 'clave' => $clave], 'critical', null, (int)$_SESSION['user_id']);
        $_SESSION['success'] = 'Rol actualizado correctamente.';
        header('Location: ' . BASE_URL . '/roles');
        exit;
    }

    public function delete(int $id): void
    {
        $this->requireAdmin();
        $this->requirePostCsrf(BASE_URL . '/roles');

        $rol = $this->roles->find($id);
        if (!$rol) {
            $_SESSION['error'] = 'Rol no encontrado.';
            header('Location: ' . BASE_URL . '/roles');
            exit;
        }

        if ((int)$rol['es_sistema'] === 1) {
            $_SESSION['error'] = 'Los roles de sistema no se pueden eliminar.';
            header('Location: ' . BASE_URL . '/roles');
            exit;
        }

        if ($this->roles->usuariosAsignados((string)$rol['clave']) > 0) {
            $_SESSION['error'] = 'No se puede eliminar: hay usuarios asignados a este rol.';
            header('Location: ' . BASE_URL . '/roles');
            exit;
        }

        $this->roles->eliminar($id);
        AuditLog::registrar('ROL_ELIMINADO', ['rol_id' => (int)$id], 'critical', null, (int)$_SESSION['user_id']);
        $_SESSION['success'] = 'Rol eliminado.';
        header('Location: ' . BASE_URL . '/roles');
        exit;
    }

    /**
     * Valida y normaliza los permisos enviados por el formulario.
     */
    private function permisosDesdePost(string $claveRol): array
    {
        $catalogo = Access::catalogo();
        $validos = [];
        $modulosConAccion = [];

        foreach ($catalogo['modulos'] as $modulo => $def) {
            foreach (array_keys($def['acciones']) as $accion) {
                $validos[$modulo . '.' . $accion] = true;
            }
        }

        $permisos = [];
        foreach ((array)($_POST['permisos'] ?? []) as $permiso) {
            $permiso = (string)$permiso;
            if (!isset($validos[$permiso])) {
                continue;
            }
            [$modulo, $accion] = explode('.', $permiso, 2);

            // Usuarios y roles son exclusivos del ADMIN.
            if (strtoupper($claveRol) !== 'ADMIN'
                && ($modulo === 'usuarios' || $modulo === 'roles')) {
                continue;
            }

            $permisos[$permiso] = true;
            if ($accion !== 'ver') {
                $modulosConAccion[$modulo] = true;
            }
        }

        // Si puede crear/editar/etc., necesita ver el modulo para el menu.
        foreach (array_keys($modulosConAccion) as $modulo) {
            $permisos[$modulo . '.ver'] = true;
        }

        return array_keys($permisos);
    }

    private function todosLosPermisos(): array
    {
        $catalogo = Access::catalogo();
        $permisos = [];
        foreach ($catalogo['modulos'] as $modulo => $def) {
            foreach (array_keys($def['acciones']) as $accion) {
                $permisos[] = $modulo . '.' . $accion;
            }
        }
        return $permisos;
    }
}
