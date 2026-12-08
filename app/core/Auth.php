<?php
require_once BASE_PATH . '/app/core/Role.php';
require_once BASE_PATH . '/app/models/User.php';

class Auth{
    private static ?string $rolEfectivo = null;

    public static function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /**
     * Verifica que el usuario tenga un tenant seleccionado.
     */
    public static function hasTenant(): bool
    {
        return isset($_SESSION['tenant_id']) && isset($_SESSION['tenant_dbname']);
    }

    /**
     * Retorna el ID del tenant actual.
     */
    public static function getTenantId(): ?int
    {
        return $_SESSION['tenant_id'] ?? null;
    }

    /**
     * Retorna el nombre de la BD del tenant actual.
     */
    public static function getTenantDb(): ?string
    {
        return $_SESSION['tenant_dbname'] ?? null;
    }

    /**
     * Retorna el nombre del tenant actual.
     */
    public static function getTenantName(): ?string
    {
        return $_SESSION['tenant_nombre'] ?? null;
    }

    /**
     * Retorna el host del tenant actual.
     */
    public static function getTenantHost(): ?string
    {
        return $_SESSION['tenant_host'] ?? 'localhost';
    }

    /**
     * Rol efectivo del request: el rol del usuario dentro de la empresa
     * actual (user_tenant.rol_clave), o el rol global como fallback.
     */
    public static function getRolEfectivo(): string
    {
        if (self::$rolEfectivo !== null) {
            return self::$rolEfectivo;
        }

        $user = self::getCurrentUser();
        if (!$user) {
            return self::$rolEfectivo = '';
        }

        $global = strtoupper((string)$user['rol']);
        if ($global === 'SUPERADMIN') {
            return self::$rolEfectivo = 'SUPERADMIN';
        }

        if (self::hasTenant()) {
            $rol = $_SESSION['tenant_rol'] ?? null;
            if ($rol) {
                return self::$rolEfectivo = strtoupper((string)$rol);
            }

            $userModel = new User();
            foreach ($userModel->getTenantsForUser((int)$user['id']) as $t) {
                if ((int)$t['id'] === (int)self::getTenantId()) {
                    $rol = strtoupper((string)($t['rol_clave'] ?: $global));
                    $_SESSION['tenant_rol'] = $rol;
                    return self::$rolEfectivo = $rol;
                }
            }
        }

        return self::$rolEfectivo = $global;
    }

    public static function resetRolEfectivo(): void
    {
        self::$rolEfectivo = null;
        if (class_exists('Access')) {
            Access::reset();
        }
    }

    /**
     * Establece el tenant en sesión y conecta la BD.
     */
    public static function setTenant(int $tenantId, string $dbname, string $nombre, string $host = 'localhost', ?string $rolClave = null): void
    {
        $_SESSION['tenant_id']       = $tenantId;
        $_SESSION['tenant_dbname']   = $dbname;
        $_SESSION['tenant_nombre']   = $nombre;
        $_SESSION['tenant_host']     = $host;
        $_SESSION['_tenant_connected'] = $dbname;

        if ($rolClave === null && self::check()) {
            try {
                $stmt = Database::getMaster()->prepare(
                    "SELECT rol_clave FROM user_tenant WHERE user_id = :user AND tenant_id = :tenant"
                );
                $stmt->execute([
                    'user' => (int)$_SESSION['user_id'],
                    'tenant' => $tenantId,
                ]);
                $rolClave = $stmt->fetchColumn() ?: null;
            } catch (Throwable $e) {
                $rolClave = null;
            }
        }

        $_SESSION['tenant_rol'] = strtoupper((string)($rolClave ?: ($_SESSION['user_rol'] ?? 'USUARIO')));
        $_SESSION['last_activity'] = time();
        self::resetRolEfectivo();

        if (function_exists('configurarLogPhp')) {
            configurarLogPhp($tenantId);
        }

        Database::connectTenant($dbname, $host);

        // Sincronizar el usuario actual al tenant (para foreign keys)
        if (self::check()) {
            require_once BASE_PATH . '/app/models/User.php';
            $userModel = new User();
            $userModel->syncToTenant($_SESSION['user_id'], $dbname, $host);
        }
    }

    /**
     * Limpia el tenant de la sesión y desconecta la BD.
     */
    public static function clearTenant(): void
    {
        unset($_SESSION['tenant_id']);
        unset($_SESSION['tenant_dbname']);
        unset($_SESSION['tenant_nombre']);
        unset($_SESSION['tenant_host']);
        unset($_SESSION['tenant_rol']);
        unset($_SESSION['_tenant_connected']);

        Database::disconnectTenant();
        self::resetRolEfectivo();

        // Volver al log global (fuera del storage de la empresa).
        if (function_exists('configurarLogPhp')) {
            configurarLogPhp();
        }
    }

    /**
     * Verifica si el usuario es superadmin (acceso al panel admin global).
     */
    public static function isSuperAdmin(): bool
    {
        return self::getRolEfectivo() === 'SUPERADMIN';
    }

    /**
     * Verifica si el usuario es admin dentro del tenant (gestiona empresa).
     */
    public static function isTenantAdmin(): bool
    {
        return self::getRolEfectivo() === 'ADMIN';
    }

    /**
     * Verifica si el usuario puede gestionar su empresa (ADMIN o USUARIO).
     * Para roles custom usar Access::puede().
     */
    public static function isEmpresaAdmin(): bool
    {
        return in_array(self::getRolEfectivo(), ['ADMIN', 'USUARIO'], true);
    }

    /**
     * Verifica si el usuario es de solo lectura.
     */
    public static function isVisitor(): bool
    {
        return self::getRolEfectivo() === 'VISITOR';
    }

    private static function esAjax(): bool
    {
        return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }

        // Expirar por inactividad (30 min por defecto, configurable).
        $timeout = defined('SESSION_IDLE_TIMEOUT') ? (int)SESSION_IDLE_TIMEOUT : 1800;
        if (isset($_SESSION['last_activity'])
            && (time() - (int)$_SESSION['last_activity']) > $timeout) {
            self::clearTenant();
            unset(
                $_SESSION['user_id'],
                $_SESSION['user_nombre'],
                $_SESSION['user_rol'],
                $_SESSION['tenant_rol'],
                $_SESSION['last_activity']
            );
            $_SESSION['error'] = 'Tu sesión expiró por inactividad. Volvé a iniciar sesión.';

            if (self::esAjax()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['ok' => false, 'error' => 'Sesión expirada']);
                exit;
            }

            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }
        $_SESSION['last_activity'] = time();

        // Revalidar en cada request: si desactivaron al usuario, la sesion
        // muere aunque el ID siga en la cookie.
        $user = self::getCurrentUser();
        if (!$user || (int)($user['activo'] ?? 0) !== 1) {
            self::clearTenant();
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_destroy();
            }
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }

        // El segundo factor se exige si el usuario es SUPERADMIN o si su
        // empresa actual (o alguna de sus empresas, cuando todavia no eligio)
        // tiene MFA habilitado. Una empresa puede tenerlo desactivado desde el
        // panel global mientras sus usuarios aprenden a usarlo.
        $userModel = new User();
        $mfaRequerido = $userModel->mfaRequerido(
            (int)$user['id'],
            self::hasTenant() ? (int)self::getTenantId() : null,
            (string)($user['rol'] ?? '')
        );
        if ($mfaRequerido && empty($_SESSION['mfa_verified'])) {
            self::clearTenant();
            unset($_SESSION['user_id'], $_SESSION['user_nombre'], $_SESSION['user_rol'], $_SESSION['tenant_rol'], $_SESSION['last_activity']);
            $_SESSION['error'] = 'Volvé a iniciar sesión y completá la verificación en dos pasos.';

            if (self::esAjax()) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['ok' => false, 'error' => 'MFA requerido']);
                exit;
            }

            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }

        // Si cambio la contraseña, la version de sesion se incrementa y las
        // sesiones viejas (otros navegadores) quedan invalidadas.
        $sessionVersion = (int)($user['session_version'] ?? 1);
        if (isset($_SESSION['session_version'])) {
            if ((int)$_SESSION['session_version'] !== $sessionVersion) {
                self::clearTenant();
                unset($_SESSION['user_id'], $_SESSION['user_nombre'], $_SESSION['user_rol'], $_SESSION['tenant_rol'], $_SESSION['last_activity']);
                $_SESSION['error'] = 'Tu contraseña cambió. Volvé a iniciar sesión.';

                if (self::esAjax()) {
                    http_response_code(401);
                    header('Content-Type: application/json');
                    echo json_encode(['ok' => false, 'error' => 'Sesión expirada']);
                    exit;
                }

                header('Location: ' . BASE_URL . '/auth/login');
                exit;
            }
        } else {
            $_SESSION['session_version'] = $sessionVersion;
        }

        // Si hay un tenant en sesion, verificar que el usuario siga asignado
        // y que la empresa siga activa. Sin esto, sacar al usuario de la
        // empresa (user_tenant) no corta la sesion hasta que haga logout.
        if (self::hasTenant()) {
            $userModel = new User();
            $tenants = $userModel->getTenantsForUser((int)$user['id']);
            $permitidos = array_map('intval', array_column($tenants, 'id'));

            if (!in_array((int)self::getTenantId(), $permitidos, true)) {
                self::clearTenant();
                $_SESSION['error'] = 'Tu acceso a esta empresa fue revocado. Elegí otra empresa o contactá al administrador.';
                header('Location: ' . BASE_URL . '/auth/select-tenant');
                exit;
            }

            // Refrescar el rol efectivo por si el admin lo cambio.
            foreach ($tenants as $t) {
                if ((int)$t['id'] === (int)self::getTenantId()) {
                    $rol = strtoupper((string)($t['rol_clave'] ?: $user['rol']));
                    if (($_SESSION['tenant_rol'] ?? null) !== $rol) {
                        $_SESSION['tenant_rol'] = $rol;
                        self::resetRolEfectivo();
                    }
                    break;
                }
            }
        }
    }

    /**
     * Requiere que haya un tenant seleccionado.
     * SuperAdmin NO puede entrar a tenants - va al panel admin.
     */
    public static function requireTenant(): void
    {
        self::requireLogin();

        // SuperAdmin nunca entra a un tenant
        if (self::isSuperAdmin()) {
            header('Location: ' . BASE_URL . '/admin');
            exit;
        }

        if (!self::hasTenant()) {
            $_SESSION['error'] = 'No tienes acceso a ningún módulo. Contacta al administrador.';
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }
    }

    /**
     * Requiere que el usuario sea superadmin y NO tenga tenant seleccionado.
     * Para el panel de administración global.
     */
    public static function requireAdminPanel(): void
    {
        self::requireLogin();

        if (!self::isSuperAdmin()) {
            $_SESSION['error'] = 'No tienes permisos de administrador.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }

        // Si tiene tenant seleccionado, limpiarlo
        if (self::hasTenant()) {
            self::clearTenant();
        }
    }

    public static function requireRole(string $role): void
    {
        self::requireTenant();
        if (self::getRolEfectivo() !== strtoupper($role)) {
            $_SESSION['error'] = 'No tienes permiso para acceder a esta sección.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }
    }

    public static function requireAnyRole(array $roles): void
    {
        self::requireTenant();
        if (!in_array(self::getRolEfectivo(), array_map('strtoupper', $roles), true)) {
            $_SESSION['error'] = 'No tienes permiso para acceder a esta sección.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }
    }

    public static function getCurrentUser(): ?array
    {
        if (!self::check()) {
            return null;
        }
        $userModel = new User();
        return $userModel->findById($_SESSION['user_id']);
    }

    public static function hasRole(string $role): bool
    {
        return self::getRolEfectivo() === strtoupper($role);
    }

    public static function hasAnyRole(array $roles): bool
    {
        return in_array(self::getRolEfectivo(), array_map('strtoupper', $roles), true);
    }

    /**
     * Verifica si el usuario puede acceder a comprobantes.
     */
    public static function canSeeSdcomp(): bool
    {
        if (class_exists('Access')) {
            return Access::puede('sdcomp.ver');
        }
        return in_array(self::getRolEfectivo(), ['ADMIN', 'GERENTE_FINANCIERO'], true);
    }
}
