<?php
require_once BASE_PATH . '/app/core/Model.php';

/**
 * Intentos de login en la BD master, para rate limiting.
 * Si la tabla no existe (migracion 008 pendiente), el controller ignora los
 * errores y el login sigue funcionando.
 */
class LoginAttempt extends Model
{
    public function __construct()
    {
        $this->db = Database::getMaster();
    }

    public function contarFallos(string $email, string $ip, int $minutos = 15): int
    {
        $desde = date('Y-m-d H:i:s', time() - max(1, $minutos) * 60);

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM login_attempts
             WHERE email = :email AND ip = :ip AND exitoso = 0 AND created_at >= :desde"
        );
        $stmt->execute([
            'email' => mb_substr($email, 0, 150),
            'ip' => mb_substr($ip, 0, 45),
            'desde' => $desde,
        ]);
        return (int)$stmt->fetchColumn();
    }

    public function registrar(string $email, string $ip, bool $exitoso): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO login_attempts (email, ip, exitoso) VALUES (:email, :ip, :exitoso)"
        );
        $stmt->execute([
            'email' => mb_substr($email, 0, 150),
            'ip' => mb_substr($ip, 0, 45),
            'exitoso' => $exitoso ? 1 : 0,
        ]);
    }

    public function limpiar(string $email, string $ip): void
    {
        $stmt = $this->db->prepare(
            "DELETE FROM login_attempts WHERE email = :email AND ip = :ip AND exitoso = 0"
        );
        $stmt->execute([
            'email' => mb_substr($email, 0, 150),
            'ip' => mb_substr($ip, 0, 45),
        ]);
    }

    public function limpiarViejos(int $dias = 30): void
    {
        $desde = date('Y-m-d H:i:s', time() - max(1, $dias) * 86400);
        $stmt = $this->db->prepare("DELETE FROM login_attempts WHERE created_at < :desde");
        $stmt->execute(['desde' => $desde]);
    }
}
