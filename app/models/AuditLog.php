<?php
require_once BASE_PATH . '/app/core/Model.php';

/**
 * Auditoria centralizada en la BD master.
 * No guardar en detalle passwords, tokens, codigos MFA ni secretos.
 */
class AuditLog extends Model
{
    public function __construct()
    {
        $this->db = Database::getMaster();
    }

    public static function registrar(
        string $evento,
        array $detalle = [],
        string $severidad = 'info',
        ?int $tenantId = null,
        ?int $userId = null
    ): void {
        try {
            $evento = strtoupper(substr(preg_replace('/[^A-Z0-9_\-]/i', '_', $evento) ?: 'EVENTO', 0, 80));
            $severidad = in_array($severidad, ['info', 'warning', 'critical'], true) ? $severidad : 'info';
            if ($userId === null && isset($_SESSION['user_id'])) {
                $userId = (int)$_SESSION['user_id'];
            }
            if ($tenantId === null && class_exists('Auth') && Auth::hasTenant()) {
                $tenantId = (int)Auth::getTenantId();
            }

            $detalleJson = null;
            if ($detalle !== []) {
                $detalleJson = json_encode(
                    $detalle,
                    JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
                );
            }

            $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            $model = new self();
            $stmt = $model->db->prepare(
                "INSERT INTO audit_log
                 (tenant_id, user_id, evento, severidad, ip, user_agent, detalle)
                 VALUES (:tenant, :user, :evento, :severidad, :ip, :ua, :detalle)"
            );
            $stmt->execute([
                ':tenant' => $tenantId,
                ':user' => $userId,
                ':evento' => $evento,
                ':severidad' => $severidad,
                ':ip' => $ip !== '' ? substr($ip, 0, 45) : null,
                ':ua' => $ua !== '' ? substr($ua, 0, 255) : null,
                ':detalle' => $detalleJson,
            ]);

            if ($severidad === 'critical') {
                self::alertar($evento, $detalle, $userId, $tenantId);
            }
        } catch (Throwable $e) {
            error_log('[Audit] No se pudo registrar ' . $evento . ': ' . $e->getMessage());
        }
    }

    private static function alertar(string $evento, array $detalle, ?int $userId, ?int $tenantId): void
    {
        if (!function_exists('env') || !env('AUDIT_ALERTS', true)) {
            return;
        }
        $to = (string)env('ALERT_EMAIL', defined('SMTP_FROM') ? SMTP_FROM : '');
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        try {
            require_once BASE_PATH . '/app/helpers/MailHelper.php';
            $lineas = [
                'Evento: ' . $evento,
                'Severidad: critical',
                'Usuario: ' . ($userId ?? 'N/D'),
                'Tenant: ' . ($tenantId ?? 'N/D'),
                'IP: ' . (string)($_SERVER['REMOTE_ADDR'] ?? 'N/D'),
                'Fecha: ' . date('d/m/Y H:i:s'),
            ];
            foreach ($detalle as $k => $v) {
                if (is_scalar($v) || $v === null) {
                    $lineas[] = $k . ': ' . (string)$v;
                }
            }
            $html = '<h3>Alerta de seguridad</h3><pre style="font-family:monospace;white-space:pre-wrap;">'
                . htmlspecialchars(implode("\n", $lineas), ENT_QUOTES, 'UTF-8') . '</pre>';
            MailHelper::send($to, 'Alerta de seguridad ERP: ' . $evento, $html);
        } catch (Throwable $e) {
            error_log('[Audit] No se pudo enviar alerta: ' . $e->getMessage());
        }
    }

    public function recientes(array $filtros = [], int $limite = 300): array
    {
        $limite = max(1, min(1000, $limite));
        $where = [];
        $params = [];

        $sev = strtolower((string)($filtros['severidad'] ?? ''));
        if (in_array($sev, ['info', 'warning', 'critical'], true)) {
            $where[] = 'severidad = :severidad';
            $params[':severidad'] = $sev;
        }

        $evento = trim((string)($filtros['evento'] ?? ''));
        if ($evento !== '') {
            $where[] = 'evento LIKE :evento';
            $params[':evento'] = '%' . strtoupper($evento) . '%';
        }

        $tenant = (int)($filtros['tenant_id'] ?? 0);
        if ($tenant > 0) {
            $where[] = 'tenant_id = :tenant';
            $params[':tenant'] = $tenant;
        }

        $desde = trim((string)($filtros['desde'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $desde)) {
            $where[] = 'created_at >= :desde';
            $params[':desde'] = $desde . ' 00:00:00';
        }
        $hasta = trim((string)($filtros['hasta'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta)) {
            $where[] = 'created_at <= :hasta';
            $params[':hasta'] = $hasta . ' 23:59:59';
        }

        $sql = "SELECT * FROM audit_log";
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . $limite;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function contarPorSeveridad(): array
    {
        $rows = $this->db->query(
            "SELECT severidad, COUNT(*) AS total FROM audit_log GROUP BY severidad"
        )->fetchAll(PDO::FETCH_ASSOC);
        $out = ['info' => 0, 'warning' => 0, 'critical' => 0];
        foreach ($rows as $row) {
            $out[$row['severidad']] = (int)$row['total'];
        }
        return $out;
    }
}
