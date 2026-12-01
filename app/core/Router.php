<?php
class Router
{
    public function run(): void
    {
        $url = $_GET['url'] ?? '';
        $url = trim($url, '/');

        // Si no hay URL → decidir según sesión
        if ($url === '') {
            if (Auth::check()) {
                // SuperAdmin va al panel admin, otros al home del tenant
                if (Auth::isSuperAdmin()) {
                    $url = 'admin/index';
                } else {
                    $url = 'home/index';
                }
            } else {
                header('Location: ' . BASE_URL . '/auth/login');
                exit;
            }
        }

        $parts = explode('/', $url);
        $controllerName = ucfirst($parts[0]) . 'Controller';
        $methodRaw = $parts[1] ?? 'index';
        // Convertir guiones a camelCase: "migrations-run-all" → "migrationsRunAll"
        $method = preg_replace_callback('/-([a-z])/', function($m) { return strtoupper($m[1]); }, $methodRaw);
        $params = array_slice($parts, 2);

        $controllerFile = BASE_PATH . '/app/controllers/' . $controllerName . '.php';

        if (!file_exists($controllerFile)) {
            $_SESSION['error'] = 'El Menu Seleccionado No Existe.';
            error_log('El controlador no existe: ' . $controllerName);
            header('Location: ' . BASE_URL);
            exit();
        }

        // Rutas que NO requieren login
        $isAuthRoute = ($controllerName === 'AuthController');

        if (!$isAuthRoute) {
            // Todo lo demás requiere login
            Auth::requireLogin();

            // Conectar la BD del tenant ANTES de instanciar controladores
            // (porque los constructores crean modelos que llaman Database::getInstance())
            $tenantDb = Auth::getTenantDb();

            // Los errores PHP de este request van al log de la empresa,
            // incluso el mensaje de conexión del Router.
            if (Auth::hasTenant() && function_exists('configurarLogPhp')) {
                configurarLogPhp((int)Auth::getTenantId());
            }

            if (Auth::hasTenant() && !Database::isTenantConnectedTo($tenantDb)) {
                error_log("[Router] Conectando tenant: {$tenantDb}");
                Database::connectTenant(
                    $tenantDb,
                    Auth::getTenantHost()
                );

                // Sincronizar usuario al tenant si no se hizo en esta sesión
                $syncKey = 'synced_tenant_' . $tenantDb;
                if (!isset($_SESSION[$syncKey])) {
                    require_once BASE_PATH . '/app/models/User.php';
                    $syncUser = new User();
                    $syncUser->syncToTenant($_SESSION['user_id'], $tenantDb, Auth::getTenantHost());
                    $_SESSION[$syncKey] = true;
                }
            }

            // Crear/actualizar roles de sistema del tenant si faltan.
            if (Auth::hasTenant() && class_exists('Access')) {
                Access::init();
            }
        }

        require_once $controllerFile;

        $controller = new $controllerName();

        if (!$isAuthRoute) {
            // Rutas del panel admin - solo superadmin
            $isAdminRoute = ($controllerName === 'AdminController' || $controllerName === 'UsersController');

            if ($isAdminRoute) {
                // Admin routes: superadmin panel
                Auth::requireAdminPanel();
            } else {
                // Todas las demas rutas requieren tenant
                // SuperAdmin NO puede acceder a modulos del tenant
                Auth::requireTenant();
            }

            // CSRF global: todo POST de modulos pasa por aca. Los controladores
            // pueden seguir validando, pero esto cierra los que se olvidaron.
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $token = $_POST['csrf_token'] ?? $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

                if (!Csrf::validate($token)) {
                    $esAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
                        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

                    if ($esAjax) {
                        http_response_code(419);
                        header('Content-Type: application/json');
                        echo json_encode(['ok' => false, 'error' => 'Token CSRF inválido o vencido.']);
                        exit;
                    }

                    $_SESSION['error'] = 'Token CSRF inválido o vencido. Recargá la página e intentá de nuevo.';
                    header('Location: ' . BASE_URL . '/home');
                    exit;
                }
            }

            // El control de acceso real es por permisos (modulo.accion).
            // El menu solo oculta links; esto es lo que bloquea.
        }

        if (!method_exists($controller, $method)) {
            $_SESSION['error'] = 'El Menu Seleccionado No Funciona.';
            error_log('El metodo no funciona: ' . $method);
            header('Location: ' . BASE_URL);
            exit();
        }

        if (!$isAuthRoute && class_exists('Access')
            && !Access::permitidoParaRuta($controllerName, $method)) {
            require_once BASE_PATH . '/app/models/AuditLog.php';
            AuditLog::registrar(
                'PERMISO_DENEGADO',
                ['ruta' => $url, 'controlador' => $controllerName, 'metodo' => $method],
                'warning'
            );
            $_SESSION['error'] = 'No tenés permiso para esta sección.';
            header('Location: ' . BASE_URL . '/home');
            exit;
        }

        call_user_func_array([$controller, $method], $params);
    }
}
