<?php
/**
 * Reset de MFA para un usuario (uso exclusivo por consola del servidor).
 *
 * Uso:
 *   php app/helpers/mfa_reset.php --email=usuario@dominio.com --yes
 *
 * Desactiva MFA, borra los codigos de recuperacion e invalida las sesiones
 * existentes. Se usa cuando un usuario pierde el dispositivo y no tiene
 * codigos de recuperacion. En el siguiente login se le exige configurar MFA
 * de nuevo.
 */
if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__, 2));
}
require_once BASE_PATH . '/app/config/config.php';
require_once BASE_PATH . '/app/core/Database.php';
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/models/User.php';
require_once BASE_PATH . '/app/models/AuditLog.php';

$email = '';
$confirm = false;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--email=')) {
        $email = trim(substr($arg, 8));
    } elseif ($arg === '--yes') {
        $confirm = true;
    }
}

if ($email === '' || !$confirm) {
    fwrite(STDERR, "Uso: php app/helpers/mfa_reset.php --email=usuario@dominio.com --yes\n");
    exit(1);
}

$userModel = new User();
$user = $userModel->findByEmail($email);
if (!$user) {
    fwrite(STDERR, "No existe un usuario activo con ese email.\n");
    exit(1);
}

if ($userModel->desactivarMfa((int)$user['id'])) {
    AuditLog::registrar('MFA_RESET_CLI', ['email' => $email], 'critical', null, (int)$user['id']);
    echo "MFA desactivado para {$email}. Las sesiones viejas quedaron invalidadas.\n";
    exit(0);
}

fwrite(STDERR, "No se pudo desactivar MFA.\n");
exit(1);
