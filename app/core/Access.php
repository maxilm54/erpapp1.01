<?php
/**
 * Autorizacion por permisos (modulo.accion) y rol efectivo del tenant.
 *
 * El rol efectivo sale de user_tenant.rol_clave (por empresa); si no existe,
 * cae al rol global de users.rol. ADMIN tiene todos los permisos de forma
 * implicita. Los permisos de usuarios/roles quedan reservados a ADMIN.
 */
class Access
{
    private static ?array $catalogo = null;
    private static ?array $permisos = null;
    private static ?string $rol = null;

    public static function init(): void
    {
        if (!class_exists('Auth') || !Auth::hasTenant()) {
            return;
        }

        require_once BASE_PATH . '/app/models/Rol.php';
        (new Rol())->asegurarSistema();
    }

    public static function reset(): void
    {
        self::$rol = null;
        self::$permisos = null;
    }

    public static function catalogo(): array
    {
        if (self::$catalogo === null) {
            self::$catalogo = require BASE_PATH . '/app/config/permisos.php';
        }
        return self::$catalogo;
    }

    public static function rol(): string
    {
        if (self::$rol === null) {
            self::$rol = class_exists('Auth') ? Auth::getRolEfectivo() : '';
        }
        return self::$rol;
    }

    public static function esSuperAdmin(): bool
    {
        return self::rol() === 'SUPERADMIN';
    }

    public static function esAdmin(): bool
    {
        return self::rol() === 'ADMIN';
    }

    public static function puede(string $permiso): bool
    {
        if (self::esSuperAdmin() || self::esAdmin()) {
            return true;
        }

        // Usuarios y roles son exclusivos del ADMIN del tenant.
        if (str_starts_with($permiso, 'usuarios.') || str_starts_with($permiso, 'roles.')) {
            return false;
        }

        return in_array($permiso, self::permisosRol(), true);
    }

    public static function permisosRol(): array
    {
        if (self::$permisos !== null) {
            return self::$permisos;
        }

        self::$permisos = [];
        $rol = self::rol();

        if ($rol === '' || $rol === 'SUPERADMIN' || $rol === 'ADMIN') {
            return self::$permisos;
        }

        // Buscar en la BD del tenant.
        try {
            $db = Database::getInstance();
            $stmt = $db->prepare(
                "SELECT rp.permiso
                 FROM roles_permisos rp
                 INNER JOIN roles r ON r.id = rp.rol_id
                 WHERE r.clave = :clave AND r.activo = 1"
            );
            $stmt->execute(['clave' => $rol]);
            self::$permisos = $stmt->fetchAll(PDO::FETCH_COLUMN);
            return self::$permisos;
        } catch (Throwable $e) {
            // Si la migracion 053 no corrio, seguir con los defaults del catalogo.
        }

        $catalogo = self::catalogo();
        $permisos = [];
        foreach (($catalogo['defaults'][$rol] ?? []) as $modulo => $acciones) {
            foreach ((array)$acciones as $accion) {
                $permisos[] = $modulo . '.' . $accion;
            }
        }
        self::$permisos = $permisos;
        return $permisos;
    }

    /**
     * Traduce Controlador/metodo a un permiso modulo.accion.
     * Devuelve null para rutas que no requieren permiso (home, perfil, auth,
     * panel superadmin).
     */
    public static function permisoDeRuta(string $controller, string $method): ?string
    {
        $sinPermiso = [
            'AuthController', 'HomeController', 'PerfilController',
            'AdminController', 'UsersController',
        ];
        if (in_array($controller, $sinPermiso, true)) {
            return null;
        }

        $catalogo = self::catalogo();
        $modulo = $catalogo['controladores_metodos'][$controller][$method]
            ?? $catalogo['controladores'][$controller]
            ?? null;

        if ($modulo === null) {
            $modulo = strtolower(str_replace('Controller', '', $controller));
            error_log("[Access] Controlador sin mapeo de permisos: {$controller}");
        }

        $accion = self::accionDeMetodo($method, $controller);
        return $modulo . '.' . $accion;
    }

    public static function accionDeMetodo(string $method, string $controller = ''): string
    {
        $m = strtolower($method);
        $catalogo = self::catalogo();

        // Cheques: el estado destino define la accion.
        if ($controller === 'ChequesController' && $m === 'cambiarestado') {
            $estado = strtoupper((string)($_POST['estado'] ?? $_POST['accion'] ?? ''));
            return match ($estado) {
                'DEPOSITADO' => 'depositar',
                'COBRADO' => 'cobrar',
                'ENDOSADO' => 'endosar',
                'RECHAZADO' => 'rechazar',
                'ANULADO' => 'anular',
                default => 'editar',
            };
        }

        // "pago" es GET en ctacte y POST en sdcomp.
        if ($controller === 'CtacteController' && $m === 'pago') {
            return 'ver';
        }
        if ($controller === 'SdcompController' && $m === 'pago') {
            return 'pagar';
        }

        // Excepciones por controlador para acciones que no siguen el nombre
        // generico del metodo (configuracion, empresa, contabilidad, etc.).
        $overrides = [
            'ConfiguracionesController' => [
                'guardar' => 'editar', 'campoagregar' => 'editar',
                'campoeditar' => 'editar', 'campoeliminar' => 'editar',
            ],
            'EmailController' => [
                'saveconfig' => 'editar', 'savetemplate' => 'editar',
                'clonetemplate' => 'editar', 'resettemplate' => 'editar',
                'deletetemplate' => 'editar', 'testsmtp' => 'editar',
                'config' => 'ver', 'templates' => 'ver', 'templateform' => 'ver',
                'historial' => 'ver',
            ],
            'ContabilidadController' => [
                'asientocreate' => 'crear', 'cajacreate' => 'crear',
                'cajasave' => 'editar', 'cuentasave' => 'editar',
                'impuestosave' => 'editar', 'conciliacionstore' => 'crear',
                'movimientomanualstore' => 'mover', 'transferenciastore' => 'mover',
                'movimientoanular' => 'anular', 'transferenciaanular' => 'anular',
            ],
            'ImpuestosController' => ['save' => 'editar', 'toggle' => 'editar'],
            'AjustesstockController' => [
                'producto' => 'crear', 'materiaprima' => 'crear',
            ],
            'EmpresaController' => [
                'index' => 'ver', 'edit' => 'editar', 'update' => 'editar',
                'users' => 'ver', 'createuser' => 'crear', 'edituser' => 'editar',
                'removeuser' => 'eliminar', 'toggleuser' => 'eliminar',
            ],
            'RolesController' => [
                'index' => 'ver', 'create' => 'crear', 'store' => 'crear',
                'edit' => 'editar', 'update' => 'editar', 'delete' => 'eliminar',
            ],
            'NumeradoresController' => [
                'index' => 'ver', 'create' => 'crear', 'edit' => 'editar', 'delete' => 'eliminar',
            ],
            'RemitossalidaController' => [
                'storemanual' => 'crear', 'createmanual' => 'crear',
                'confirmarentrega' => 'confirmar', 'revertirentrega' => 'editar',
            ],
        ];

        if (isset($overrides[$controller][$m])) {
            return $overrides[$controller][$m];
        }

        return $catalogo['acciones_metodo'][$m] ?? 'editar';
    }

    public static function permitidoParaRuta(string $controller, string $method): bool
    {
        $permiso = self::permisoDeRuta($controller, $method);
        if ($permiso === null) {
            return true;
        }
        return self::puede($permiso);
    }

    public static function requiere(string $permiso): void
    {
        if (!self::puede($permiso)) {
            $_SESSION['error'] = 'No tenés permiso para esta sección.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }
    }

    public static function moduloVisible(string $modulo): bool
    {
        return self::puede($modulo . '.ver');
    }
}
