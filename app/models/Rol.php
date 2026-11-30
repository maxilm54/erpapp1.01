<?php
require_once BASE_PATH . '/app/core/Model.php';

/**
 * Roles y permisos por tenant.
 *
 * La tabla roles/roles_permisos vive en la BD de cada empresa. Los roles de
 * sistema (ADMIN, USUARIO, GERENTE_FINANCIERO, VISITOR) se crean solos la
 * primera vez que se usa el tenant (asegurarSistema).
 *
 * ADMIN no guarda permisos: Access le da todo de forma implicita.
 */
class Rol extends Model
{
    /** Roles de sistema y su nombre visible. */
    public const SISTEMA = [
        'ADMIN' => 'Administrador',
        'USUARIO' => 'Operario',
        'GERENTE_FINANCIERO' => 'Gerente Financiero',
        'VISITOR' => 'Visor',
    ];

    public function all(): array
    {
        $stmt = $this->db->query(
            "SELECT * FROM roles ORDER BY es_sistema DESC, nombre ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function activos(): array
    {
        $stmt = $this->db->query(
            "SELECT * FROM roles WHERE activo = 1 ORDER BY es_sistema DESC, nombre ASC"
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM roles WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findByClave(string $clave): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM roles WHERE clave = :clave");
        $stmt->execute(['clave' => strtoupper($clave)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function permisos(int $rolId): array
    {
        $stmt = $this->db->prepare(
            "SELECT permiso FROM roles_permisos WHERE rol_id = :id ORDER BY permiso"
        );
        $stmt->execute(['id' => $rolId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function guardarPermisos(int $rolId, array $permisos): void
    {
        $permisos = array_values(array_unique(array_filter(array_map(
            fn($p) => trim((string)$p),
            $permisos
        ))));

        $this->db->beginTransaction();
        try {
            $del = $this->db->prepare("DELETE FROM roles_permisos WHERE rol_id = :id");
            $del->execute(['id' => $rolId]);

            if ($permisos) {
                $ins = $this->db->prepare(
                    "INSERT IGNORE INTO roles_permisos (rol_id, permiso) VALUES (:id, :permiso)"
                );
                foreach ($permisos as $permiso) {
                    $ins->execute(['id' => $rolId, 'permiso' => $permiso]);
                }
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function crear(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO roles (clave, nombre, es_sistema, activo)
             VALUES (:clave, :nombre, :es_sistema, :activo)"
        );
        $stmt->execute([
            'clave' => strtoupper(trim((string)$data['clave'])),
            'nombre' => trim((string)$data['nombre']),
            'es_sistema' => !empty($data['es_sistema']) ? 1 : 0,
            'activo' => isset($data['activo']) ? (int)$data['activo'] : 1,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function actualizar(int $id, array $data): bool
    {
        $sets = [];
        $params = ['id' => $id];

        if (array_key_exists('nombre', $data)) {
            $sets[] = 'nombre = :nombre';
            $params['nombre'] = trim((string)$data['nombre']);
        }
        if (array_key_exists('activo', $data)) {
            $sets[] = 'activo = :activo';
            $params['activo'] = (int)$data['activo'];
        }

        if (!$sets) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE roles SET " . implode(', ', $sets) . " WHERE id = :id"
        );
        return $stmt->execute($params);
    }

    /**
     * Solo elimina roles custom (es_sistema = 0). El controller valida que no
     * tenga usuarios asignados.
     */
    public function eliminar(int $id): bool
    {
        $stmt = $this->db->prepare(
            "DELETE FROM roles WHERE id = :id AND es_sistema = 0"
        );
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Cuenta las asignaciones de este rol en la empresa actual (master).
     */
    public function usuariosAsignados(string $clave): int
    {
        if (!class_exists('Auth') || !Auth::getTenantId()) {
            return 0;
        }

        try {
            $db = Database::getMaster();
            $stmt = $db->prepare(
                "SELECT COUNT(*) FROM user_tenant
                 WHERE tenant_id = :tenant AND rol_clave = :clave"
            );
            $stmt->execute([
                'tenant' => (int)Auth::getTenantId(),
                'clave' => strtoupper($clave),
            ]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * Crea los roles de sistema que falten y sus permisos por defecto.
     * Idempotente. Se llama desde Access::init() en cada request con tenant.
     */
    public function asegurarSistema(): void
    {
        static $done = [];
        $dbKey = Database::getCurrentDbName() ?: 'default';
        if (!empty($done[$dbKey])) {
            return;
        }
        $done[$dbKey] = true;

        try {
            $existentes = $this->db->query("SELECT clave FROM roles")
                ->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            // La migracion 053 todavia no corrio. Access usa los defaults.
            return;
        }

        $existentes = array_map('strtoupper', $existentes);
        $config = $this->catalogo();

        foreach (self::SISTEMA as $clave => $nombre) {
            if (in_array($clave, $existentes, true)) {
                continue;
            }

            try {
                $rolId = $this->crear([
                    'clave' => $clave,
                    'nombre' => $nombre,
                    'es_sistema' => 1,
                    'activo' => 1,
                ]);

                // ADMIN tiene todo implicito; no guardamos permisos.
                if ($clave !== 'ADMIN' && !empty($config['defaults'][$clave])) {
                    $permisos = [];
                    foreach ($config['defaults'][$clave] as $modulo => $acciones) {
                        foreach ((array)$acciones as $accion) {
                            $permisos[] = $modulo . '.' . $accion;
                        }
                    }
                    $this->guardarPermisos($rolId, $permisos);
                }
            } catch (Throwable $e) {
                error_log('[Rol::asegurarSistema] ' . $e->getMessage());
            }
        }
    }

    private function catalogo(): array
    {
        static $config = null;
        if ($config === null) {
            $config = require BASE_PATH . '/app/config/permisos.php';
        }
        return $config;
    }
}
