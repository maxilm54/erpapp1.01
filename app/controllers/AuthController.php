<?php
require_once BASE_PATH.'/app/core/Controller.php';
require_once BASE_PATH.'/app/models/User.php';
require_once BASE_PATH.'/app/models/LoginAttempt.php';
require_once BASE_PATH.'/app/core/Csrf.php';
require_once BASE_PATH.'/app/helpers/MailHelper.php';
require_once BASE_PATH.'/app/helpers/Totp.php';
require_once BASE_PATH.'/app/models/AuditLog.php';
require_once BASE_PATH.'/app/core/Role.php';

class AuthController extends Controller{
    public function register(): void{
        // El registro publico esta deshabilitado por defecto (Fase 0).
        // Para habilitarlo, agregar ALLOW_PUBLIC_REGISTRATION=true al .env.
        if (!env('ALLOW_PUBLIC_REGISTRATION', false)) {
            $_SESSION['error'] = 'El registro público está deshabilitado. Contactá al administrador.';
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf'] ?? '')) {
                die('CSRF inválido');
            }

            $token = bin2hex(random_bytes(32));
            $userModel = new User();

            $userModel->create([
                'nombre' => $_POST['nombre'],
                'email' => $_POST['email'],
                'password' => $_POST['password'],
                'token' => $token,
                'role' => 'USUARIO'
            ]);

            $link = BASE_URL . "/auth/verify/$token";

            MailHelper::send(
                $_POST['email'],
                'Confirmar cuenta Triba-APP',
                "<p>Click para verificar:</p><a href='$link'>$link</a>"
            );

            echo "Revisá tu email para verificar la cuenta.";
            return;
        }

        $this->view('auth/register', [
            'title' => 'Registro',
            'csrf' => Csrf::generate()
        ]);
    }

    public function verify(string $token): void{
        $userModel = new User();
        $userModel->verifyEmail($token);
        echo "Cuenta verificada. Ya podés iniciar sesión.";
    }

    public function login(): void{
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if(!Csrf::validate($_POST['csrf_token'])){
                error_log('Intento de inicio de sesion con CSRF inválido');
                $_SESSION['error'] = 'CSRF inválido. Por favor, intenta de nuevo.';
                header('Location: ' . BASE_URL . '/auth/login');
                exit;
            }

            $email    = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $ip       = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            $intentos = new LoginAttempt();

            try {
                if ($intentos->contarFallos($email, $ip) >= 5) {
                    error_log('Login bloqueado por demasiados intentos desde ' . $ip);
                    AuditLog::registrar('LOGIN_BLOQUEADO', ['email' => $email], 'warning');
                    $_SESSION['error'] = 'Demasiados intentos fallidos. Esperá 15 minutos e intentá de nuevo.';
                    header('Location: ' . BASE_URL . '/auth/login');
                    exit;
                }
            } catch (Throwable $e) {
                // Migracion 008 pendiente: no bloquear el login.
            }

            $userModel = new User();
            $user = $userModel->findByEmail($email);

            if (!$user || !$user['email_verificado']
                || !password_verify($password, $user['password_hash'])
                || (int)($user['activo'] ?? 0) !== 1) {
                try {
                    $intentos->registrar($email, $ip, false);
                } catch (Throwable $e) {
                    // Sin tabla de intentos: el login sigue funcionando.
                }
                error_log('Login fallido desde ' . $ip);
                AuditLog::registrar('LOGIN_FALLIDO', ['email' => $email], 'warning');
                $_SESSION['error'] = 'Credenciales inválidas.';
                header('Location: ' . BASE_URL . '/auth/login');
                exit;
            }

            try {
                $intentos->limpiar($email, $ip);
            } catch (Throwable $e) {
            }

            // Si ninguna empresa del usuario exige MFA (y no es SUPERADMIN),
            // el login se completa solo con password. Es el interruptor que
            // el panel global administra por empresa mientras sus usuarios
            // aprenden a usar la verificacion en dos pasos.
            if (!$userModel->mfaRequerido((int)$user['id'], null, (string)($user['rol'] ?? ''))) {
                Auth::clearTenant();
                AuditLog::registrar(
                    'LOGIN_SIN_MFA',
                    ['motivo' => 'MFA desactivado para la empresa'],
                    'info',
                    null,
                    (int)$user['id']
                );
                $this->completarLogin($user, null, false);
                return;
            }

            // Login valido. Ningun usuario queda autenticado hasta completar MFA.
            // El SUPERADMIN puede entrar sin MFA solo para aplicar la migracion
            // master si el schema todavia no la tiene (bootstrap).
            if (!$userModel->mfaSchemaDisponible()) {
                if (strtoupper((string)$user['rol']) === 'SUPERADMIN') {
                    AuditLog::registrar('MFA_SCHEMA_FALTANTE', [], 'critical', null, (int)$user['id']);
                    $_SESSION['warning'] = 'MFA no está configurado en la base: falta la migración master 010. Aplicala desde Admin → Migraciones.';
                    $this->completarLogin($user);
                }

                AuditLog::registrar(
                    'LOGIN_MFA_NO_DISPONIBLE',
                    ['email' => $email],
                    'warning',
                    null,
                    (int)$user['id']
                );
                $_SESSION['error'] = 'No se puede iniciar sesión: la verificación en dos pasos no está disponible. Contactá al administrador.';
                header('Location: ' . BASE_URL . '/auth/login');
                exit;
            }

            session_regenerate_id(true);
            Auth::clearTenant();
            $this->limpiarMfaPendiente();
            unset($_SESSION['mfa_recovery_codes_mostrar'], $_SESSION['mfa_verified']);
            $_SESSION['mfa_pending_user_id'] = (int)$user['id'];
            $_SESSION['mfa_pending_email'] = (string)$user['email'];
            $_SESSION['mfa_pending_started'] = time();
            $_SESSION['last_activity'] = time();
            unset($_SESSION['user_id'], $_SESSION['user_nombre'], $_SESSION['user_rol']);

            if ((int)($user['mfa_enabled'] ?? 0) === 1 && !empty($user['mfa_secret'])) {
                header('Location: ' . BASE_URL . '/auth/mfa');
            } else {
                header('Location: ' . BASE_URL . '/auth/mfa-setup');
            }
            exit;
        }

        $this->login2('auth/login', [
            'title' => 'Login'
        ]);
    }

    /**
     * Selector de tenant — solo se muestra si el usuario tiene más de 1 tenant.
     */
    public function selectTenant(): void{
        Auth::requireLogin();

        $userModel = new User();
        $tenants = $userModel->getTenantsForUser($_SESSION['user_id']);

        // Si solo tiene 1 tenant, redirigir automáticamente
        if (count($tenants) === 1) {
            $t = $tenants[0];
            Auth::setTenant($t['id'], $t['dbname'], $t['nombre'], $t['host'], $t['rol_clave'] ?? null);
            header('Location: ' . BASE_URL);
            exit;
        }

        // Si tiene 0 tenants, al login
        if (count($tenants) === 0) {
            $_SESSION['error'] = 'No tienes acceso a ningún módulo.';
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }

        // POST: seleccionar tenant
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if(!Csrf::validate($_POST['csrf_token'])){
                $_SESSION['error'] = 'CSRF inválido.';
                header('Location: ' . BASE_URL . '/auth/select-tenant');
                exit;
            }

            $tenantId = (int)($_POST['tenant_id'] ?? 0);

            foreach ($tenants as $t) {
                if ((int)$t['id'] === $tenantId) {
                    Auth::setTenant($t['id'], $t['dbname'], $t['nombre'], $t['host'], $t['rol_clave'] ?? null);
                    header('Location: ' . BASE_URL);
                    exit;
                }
            }

            $_SESSION['error'] = 'Tenant inválido.';
            header('Location: ' . BASE_URL . '/auth/select-tenant');
            exit;
        }

        $this->login2('auth/select-tenant', [
            'title' => 'Seleccionar Empresa',
            'tenants' => $tenants,
            'csrf' => Csrf::generate()
        ]);
    }

    /**
     * Cambiar de tenant (para usuarios con acceso a múltiples tenants).
     */
    public function switchTenant(int $tenantId): void{
        Auth::requireLogin();

        $userModel = new User();
        $tenants = $userModel->getTenantsForUser($_SESSION['user_id']);

        foreach ($tenants as $t) {
            if ((int)$t['id'] === $tenantId) {
                Auth::setTenant($t['id'], $t['dbname'], $t['nombre'], $t['host'], $t['rol_clave'] ?? null);
                header('Location: ' . BASE_URL);
                exit;
            }
        }

        $_SESSION['error'] = 'No tienes acceso a ese tenant.';
        header('Location: ' . BASE_URL);
        exit;
    }

    /**
     * Limpia el estado temporal de MFA (no borra los codigos de recuperacion
     * que se estan mostrando una unica vez).
     */
    private function limpiarMfaPendiente(): void
    {
        unset(
            $_SESSION['mfa_pending_user_id'],
            $_SESSION['mfa_pending_email'],
            $_SESSION['mfa_pending_started'],
            $_SESSION['mfa_setup_secret'],
            $_SESSION['mfa_fail_count']
        );
    }

    private function usuarioMfaPendiente(): ?array
    {
        $id = (int)($_SESSION['mfa_pending_user_id'] ?? 0);
        $inicio = (int)($_SESSION['mfa_pending_started'] ?? 0);

        if ($id <= 0 || $inicio <= 0 || (time() - $inicio) > 300) {
            $this->limpiarMfaPendiente();
            return null;
        }

        $user = (new User())->findById($id);
        if (!$user || (int)($user['activo'] ?? 0) !== 1) {
            $this->limpiarMfaPendiente();
            return null;
        }

        return $user;
    }

    /**
     * Cierra el login: crea la sesion autenticada y redirige.
     */
    private function completarLogin(array $user, ?string $redirect = null, bool $mfaVerificado = true): void
    {
        if (isset($user['activo']) && (int)$user['activo'] !== 1) {
            $this->limpiarMfaPendiente();
            $_SESSION['error'] = 'La cuenta fue desactivada. Contactá al administrador.';
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_nombre'] = $user['nombre'];
        $_SESSION['user_rol'] = $user['rol'];
        $_SESSION['session_version'] = (int)($user['session_version'] ?? 1);
        if ($mfaVerificado) {
            $_SESSION['mfa_verified'] = 1;
        } else {
            // Login sin segundo factor (empresa con MFA desactivado). Si luego
            // el superadmin lo activa, requireLogin vuelve a pedir el login.
            unset($_SESSION['mfa_verified']);
        }
        $_SESSION['last_activity'] = time();
        $_SESSION['ver_notificaciones'] = true;
        $this->limpiarMfaPendiente();

        AuditLog::registrar('LOGIN_OK', ['rol' => (string)$user['rol']], 'info', null, (int)$user['id']);

        if ($redirect !== null) {
            header('Location: ' . $redirect);
            exit;
        }

        $this->redirigirInicio($user);
    }

    /**
     * Destino natural despues de autenticar y completar MFA.
     */
    private function redirigirInicio(array $user): void
    {
        if (strtoupper((string)$user['rol']) === 'SUPERADMIN') {
            header('Location: ' . BASE_URL . '/admin');
            exit;
        }

        $tenants = (new User())->getTenantsForUser((int)$user['id']);
        if (count($tenants) === 0) {
            $_SESSION['error'] = 'Tu cuenta no tiene acceso a ningún módulo. Contacta al administrador.';
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }
        if (count($tenants) === 1) {
            $t = $tenants[0];
            Auth::setTenant($t['id'], $t['dbname'], $t['nombre'], $t['host'], $t['rol_clave'] ?? null);
            header('Location: ' . BASE_URL);
            exit;
        }
        header('Location: ' . BASE_URL . '/auth/select-tenant');
        exit;
    }

    /**
     * Continuar al destino natural despues de mostrar los codigos de recuperacion.
     */
    public function continuar(): void
    {
        Auth::requireLogin();
        $user = Auth::getCurrentUser();
        if (!$user) {
            $_SESSION['error'] = 'Tu sesión expiró. Volvé a iniciar sesión.';
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }
        $this->redirigirInicio($user);
    }

    private function falloMfa(string $mensaje, string $volver): void
    {
        $intentos = (int)($_SESSION['mfa_fail_count'] ?? 0) + 1;
        $_SESSION['mfa_fail_count'] = $intentos;
        $_SESSION['error'] = $mensaje;

        if ($intentos >= 5) {
            AuditLog::registrar('MFA_BLOQUEADO', [], 'critical', null, (int)($_SESSION['mfa_pending_user_id'] ?? 0));
            $this->limpiarMfaPendiente();
            $_SESSION['error'] = 'Demasiados intentos de verificación. Volvé a iniciar sesión.';
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }

        header('Location: ' . $volver);
        exit;
    }

    /**
     * Segundo factor TOTP para cualquier usuario.
     */
    public function mfa(): void
    {
        $user = $this->usuarioMfaPendiente();
        if (!$user) {
            $_SESSION['error'] = 'La verificación expiró. Volvé a iniciar sesión.';
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }

        if ((int)($user['mfa_enabled'] ?? 0) !== 1 || empty($user['mfa_secret'])) {
            header('Location: ' . BASE_URL . '/auth/mfa-setup');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $this->falloMfa('Token de seguridad inválido.', BASE_URL . '/auth/mfa');
            }

            $code = (string)($_POST['code'] ?? '');
            $recovery = (string)($_POST['recovery_code'] ?? '');
            $userModel = new User();
            $id = (int)$user['id'];
            $ok = false;
            $step = null;

            if (trim($recovery) !== '') {
                $ok = $userModel->verificarRecoveryCode($id, $recovery);
            } else {
                $step = Totp::verificar((string)$user['mfa_secret'], $code, 1);
                if ($step !== null && $step > (int)($user['mfa_last_used_step'] ?? 0)) {
                    $ok = $userModel->actualizarMfaStep($id, $step);
                }
            }

            if (!$ok) {
                try {
                    (new LoginAttempt())->registrar(
                        (string)$user['email'],
                        (string)($_SERVER['REMOTE_ADDR'] ?? ''),
                        false
                    );
                } catch (Throwable $e) {
                }
                AuditLog::registrar(
                    'MFA_FALLIDO',
                    ['metodo' => trim($recovery) !== '' ? 'RECOVERY' : 'TOTP'],
                    'warning',
                    null,
                    (int)$user['id']
                );
                $this->falloMfa('Código inválido o vencido. Intentá de nuevo.', BASE_URL . '/auth/mfa');
            }

            $metodoMfa = trim($recovery) !== '' ? 'RECOVERY' : 'TOTP';
            AuditLog::registrar(
                $metodoMfa === 'RECOVERY' ? 'MFA_RECOVERY_USADA' : 'MFA_LOGIN_OK',
                ['metodo' => $metodoMfa],
                $metodoMfa === 'RECOVERY' ? 'warning' : 'info',
                null,
                (int)$user['id']
            );
            $_SESSION['mfa_fail_count'] = 0;
            $fresh = $userModel->findById($id);
            if (!$fresh || (int)($fresh['activo'] ?? 0) !== 1) {
                $this->limpiarMfaPendiente();
                $_SESSION['error'] = 'La cuenta cambió durante la verificación. Volvé a iniciar sesión.';
                header('Location: ' . BASE_URL . '/auth/login');
                exit;
            }
            $this->completarLogin($fresh);
        }

        $this->login2('auth/mfa', [
            'title' => 'Verificación en dos pasos',
            'email' => (string)$user['email'],
            'csrf' => Csrf::generate(),
        ]);
    }

    /**
     * Alta obligatoria de MFA para un usuario que todavía no la configuró.
     */
    public function mfaSetup(): void
    {
        $user = $this->usuarioMfaPendiente();
        if (!$user) {
            $_SESSION['error'] = 'La configuración expiró. Volvé a iniciar sesión.';
            header('Location: ' . BASE_URL . '/auth/login');
            exit;
        }

        if ((int)($user['mfa_enabled'] ?? 0) === 1 && !empty($user['mfa_secret'])) {
            header('Location: ' . BASE_URL . '/auth/mfa');
            exit;
        }

        $secret = (string)($_SESSION['mfa_setup_secret'] ?? '');
        if ($secret === '') {
            $secret = Totp::generarSecreto();
            $_SESSION['mfa_setup_secret'] = $secret;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validate($_POST['csrf_token'] ?? '')) {
                $this->falloMfa('Token de seguridad inválido.', BASE_URL . '/auth/mfa-setup');
            }

            $step = Totp::verificar($secret, (string)($_POST['code'] ?? ''), 1);
            if ($step === null) {
                AuditLog::registrar('MFA_SETUP_FALLIDO', [], 'warning', null, (int)$user['id']);
                $this->falloMfa('Código inválido. Verificá la hora del dispositivo e intentá de nuevo.', BASE_URL . '/auth/mfa-setup');
            }

            $codes = [];
            for ($i = 0; $i < 8; $i++) {
                $codes[] = strtoupper(bin2hex(random_bytes(5)));
            }

            $userModel = new User();
            if (!$userModel->activarMfa((int)$user['id'], $secret, $step, $codes)) {
                $this->falloMfa('No se pudo activar MFA. Intentá de nuevo.', BASE_URL . '/auth/mfa-setup');
            }

            AuditLog::registrar(
                'MFA_ACTIVADO',
                ['recovery_codes' => count($codes)],
                'warning',
                null,
                (int)$user['id']
            );
            $_SESSION['mfa_recovery_codes_mostrar'] = $codes;
            $fresh = $userModel->findById((int)$user['id']);
            if (!$fresh || (int)($fresh['activo'] ?? 0) !== 1) {
                $this->limpiarMfaPendiente();
                $_SESSION['error'] = 'La cuenta cambió durante la configuración. Volvé a iniciar sesión.';
                header('Location: ' . BASE_URL . '/auth/login');
                exit;
            }
            $this->completarLogin($fresh, BASE_URL . '/auth/mfa-recovery');
        }

        $this->login2('auth/mfa_setup', [
            'title' => 'Configurar verificación en dos pasos',
            'email' => (string)$user['email'],
            'secret' => $secret,
            'secretGrupos' => trim(chunk_split($secret, 4, ' ')),
            'uri' => Totp::uri($secret, (string)$user['email']),
            'csrf' => Csrf::generate(),
        ]);
    }

    /**
     * Muestra una única vez los códigos de recuperación recién generados.
     */
    public function mfaRecovery(): void
    {
        Auth::requireLogin();

        $codes = $_SESSION['mfa_recovery_codes_mostrar'] ?? [];
        unset($_SESSION['mfa_recovery_codes_mostrar']);

        if (empty($codes) || !is_array($codes)) {
            header('Location: ' . BASE_URL . '/auth/continuar');
            exit;
        }

        $this->login2('auth/mfa_recovery', [
            'title' => 'Códigos de recuperación',
            'codigos' => $codes,
        ]);
    }

    public function logout(): void{
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf_token'] ?? '')) {
            header('Location: ' . BASE_URL . '/home');
            exit;
        }

        AuditLog::registrar('LOGOUT', [], 'info');
        Auth::clearTenant();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        header('Location: ' . BASE_URL);
    }
}
