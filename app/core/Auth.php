<?php
require_once BASE_PATH . '/app/core/Role.php';
require_once BASE_PATH . '/app/models/User.php';

class Auth{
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
     * Establece el tenant en sesión y conecta la BD.
     */
    public static function setTenant(int $tenantId, string $dbname, string $nombre, string $host = 'localhost'): void
    {
        $_SESSION['tenant_id']       = $tenantId;
        $_SESSION['tenant_dbname']   = $dbname;
        $_SESSION['tenant_nombre']   = $nombre;
        $_SESSION['tenant_host']     = $host;
        $_SESSION['_tenant_connected'] = $dbname;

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
        unset($_SESSION['_tenant_connected']);

        Database::disconnectTenant();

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
        $user = self::getCurrentUser();
        return $user && strtoupper($user['rol']) === 'SUPERADMIN';
    }

    /**
     * Verifica si el usuario es admin dentro del tenant (gestiona empresa).
     */
    public static function isTenantAdmin(): bool
    {
        $user = self::getCurrentUser();
        return $user && strtoupper($user['rol']) === 'ADMIN';
    }

    /**
     * Verifica si el usuario puede gestionar su empresa (ADMIN o USUARIO).
     */
    public static function isEmpresaAdmin(): bool
    {
        $user = self::getCurrentUser();
        return $user && in_array(strtoupper($user['rol']), ['ADMIN', 'USUARIO']);
    }

    /**
     * Verifica si el usuario es de solo lectura.
     */
    public static function isVisitor(): bool
    {
        $user = self::getCurrentUser();
        return $user && strtoupper((string)$user['rol']) === 'VISITOR';
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }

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

        // Si hay un tenant en sesion, verificar que el usuario siga asignado
        // y que la empresa siga activa. Sin esto, sacar al usuario de la
        // empresa (user_tenant) no corta la sesion hasta que haga logout.
        if (self::hasTenant()) {
            $userModel = new User();
            $permitidos = array_map(
                'intval',
                array_column($userModel->getTenantsForUser((int)$user['id']), 'id')
            );
            if (!in_array((int)self::getTenantId(), $permitidos, true)) {
                self::clearTenant();
                $_SESSION['error'] = 'Tu acceso a esta empresa fue revocado. Elegí otra empresa o contactá al administrador.';
                header('Location: ' . BASE_URL . '/auth/select-tenant');
                exit;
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
        $userModel = new User();
        $user = $userModel->getCurrentUser();

        if (!$user || strtoupper($user['rol']) !== strtoupper($role)) {
            $_SESSION['error'] = 'No tienes permiso para acceder a esta sección.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }
    }

    public static function requireAnyRole(array $roles): void
    {
        self::requireTenant();
        $userModel = new User();
        $user = $userModel->getCurrentUser();

        if (!$user || !in_array(strtoupper($user['rol']), array_map('strtoupper', $roles))) {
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
        $user = self::getCurrentUser();
        return $user && strtoupper($user['rol']) === strtoupper($role);
    }

    public static function hasAnyRole(array $roles): bool
    {
        $user = self::getCurrentUser();
        return $user && in_array(strtoupper($user['rol']), array_map('strtoupper', $roles));
    }

    /**
     * Verifica si el usuario puede acceder a comprobantes.
     */
    public static function canSeeSdcomp(): bool
    {
        $user = self::getCurrentUser();
        return $user && Role::canSeeSdcompCheck($user['rol']);
    }
}
