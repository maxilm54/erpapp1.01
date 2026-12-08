<?php
require_once BASE_PATH . '/app/core/Model.php';

class User extends Model{

    /** @var array<string,bool> Cache de si la copia del tenant aun tiene password_hash. */
    private static array $tenantPasswordHashCache = [];

    public function __construct(){
        $this->db = Database::getMaster();
    }

    public function create(array $data):bool{
        $sql = "INSERT INTO users
                (nombre, email, password_hash, token_verificacion, rol)
                VALUES (:nombre, :email, :password, :token, :rol)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':nombre' => $data['nombre'],
            ':email' => $data['email'],
            ':password'=> password_hash($data['password'], PASSWORD_DEFAULT),
            ':token' => $data['token'],
            ':rol' => $data['rol'] ?? 'USUARIO'
        ]);
    }

    public function findByEmail(string $email){
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = :email AND activo = 1");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }

    public function verifyEmail(string $token): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users
             SET email_verificado = 1, token_verificacion = NULL
             WHERE token_verificacion = :token"
        );
        return $stmt->execute(['token' => $token]);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function updateRole(int $id, string $role): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET rol = :rol WHERE id = :id"
        );
        return $stmt->execute([':rol' => $role, ':id' => $id]);
    }

    public function getCurrentUser(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        return $this->findById($_SESSION['user_id']);
    }

    public function hasRole(string $role): bool
    {
        $user = $this->getCurrentUser();
        return $user && $user['rol'] === $role;
    }

    public function hasAnyRole(array $roles): bool
    {
        $user = $this->getCurrentUser();
        return $user && in_array($user['rol'], $roles);
    }

    public function getAllUsers():array{
        $stmt = $this->db->prepare("SELECT * FROM users");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Crea un usuario nuevo (ya verificado, creado por admin).
     */
    public function createUser(array $data): int{
        $sql = "INSERT INTO users (nombre, email, password_hash, email_verificado, activo, rol)
                VALUES (:nombre, :email, :password, 1, 1, :rol)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nombre'   => $data['nombre'],
            ':email'    => $data['email'],
            ':password' => password_hash($data['password'], PASSWORD_DEFAULT),
            ':rol'      => $data['rol'] ?? 'USUARIO'
        ]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Actualiza datos de un usuario.
     */
    public function updateUser(int $id, array $data): bool{
        $sql = "UPDATE users SET nombre = :nombre, email = :email, rol = :rol";
        $params = [
            ':nombre' => $data['nombre'],
            ':email'  => $data['email'],
            ':rol'    => $data['rol'] ?? 'USUARIO'
        ];

        if (!empty($data['password'])) {
            $sql .= ", password_hash = :password";
            $params[':password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        $sql .= " WHERE id = :id";
        $params[':id'] = $id;

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute($params);

        // La version de sesion se incrementa aparte para no romper el update
        // si la migracion 009 todavia no corrio.
        if ($ok && !empty($data['password'])) {
            try {
                $this->db->prepare(
                    "UPDATE users SET session_version = session_version + 1 WHERE id = :id"
                )->execute(['id' => $id]);
            } catch (Throwable $e) {
                // Migracion 009 pendiente: las sesiones se invalidan al desplegarla.
            }
        }

        return $ok;
    }

    public function deleteUser(int $id): bool{
        $stmt = $this->db->prepare("DELETE FROM user_tenant WHERE user_id = :id");
        $stmt->execute([':id' => $id]);
        $stmt = $this->db->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Activa o desactiva un usuario.
     */
    public function setActive(int $id, bool $active): bool{
        $stmt = $this->db->prepare("UPDATE users SET activo = :activo WHERE id = :id");
        return $stmt->execute([':activo' => $active ? 1 : 0, ':id' => $id]);
    }

    /**
     * Verifica si un email ya existe (excluyendo un ID opcional).
     */
    public function emailExists(string $email, int $excludeId = 0): bool{
        $sql = "SELECT COUNT(*) FROM users WHERE email = :email";
        $params = [':email' => $email];
        if ($excludeId > 0) {
            $sql .= " AND id != :id";
            $params[':id'] = $excludeId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Retorna los tenants asignados a un usuario.
     */
    public function getTenantsForUser(int $userId): array{
        try {
            $stmt = $this->db->prepare("
                SELECT t.id, t.nombre, t.dbname, t.host, ut.rol_clave
                FROM tenants t
                INNER JOIN user_tenant ut ON ut.tenant_id = t.id
                WHERE ut.user_id = :user_id AND t.activo = 1
                ORDER BY t.nombre
            ");
            $stmt->execute([':user_id' => $userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            // Compatibilidad durante el despliegue: si la migracion 007
            // todavia no corrio, no existe ut.rol_clave.
            $stmt = $this->db->prepare("
                SELECT t.id, t.nombre, t.dbname, t.host
                FROM tenants t
                INNER JOIN user_tenant ut ON ut.tenant_id = t.id
                WHERE ut.user_id = :user_id AND t.activo = 1
                ORDER BY t.nombre
            ");
            $stmt->execute([':user_id' => $userId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$row) {
                $row['rol_clave'] = null;
            }
            unset($row);
            return $rows;
        }
    }

    /**
     * Asigna un tenant a un usuario. Si se pasa rol_clave, ese es el rol
     * efectivo del usuario dentro de esa empresa.
     */
    public function assignTenant(int $userId, int $tenantId, ?string $rolClave = null): bool{
        try {
            $stmt = $this->db->prepare("
                INSERT INTO user_tenant (user_id, tenant_id, rol_clave)
                VALUES (:user_id, :tenant_id, :rol_clave)
                ON DUPLICATE KEY UPDATE rol_clave = COALESCE(VALUES(rol_clave), rol_clave)
            ");
            return $stmt->execute([
                ':user_id' => $userId,
                ':tenant_id' => $tenantId,
                ':rol_clave' => $rolClave !== null ? strtoupper($rolClave) : null,
            ]);
        } catch (Throwable $e) {
            // Fallback antes de la migracion 007.
            $stmt = $this->db->prepare("
                INSERT IGNORE INTO user_tenant (user_id, tenant_id)
                VALUES (:user_id, :tenant_id)
            ");
            return $stmt->execute([
                ':user_id' => $userId,
                ':tenant_id' => $tenantId,
            ]);
        }
    }

    /**
     * Remueve un tenant de un usuario.
     */
    public function removeTenant(int $userId, int $tenantId): bool{
        $stmt = $this->db->prepare("
            DELETE FROM user_tenant
            WHERE user_id = :user_id AND tenant_id = :tenant_id
        ");
        return $stmt->execute([':user_id' => $userId, ':tenant_id' => $tenantId]);
    }

    /**
     * Remueve todos los tenants de un usuario.
     */
    public function removeAllTenants(int $userId): bool{
        $stmt = $this->db->prepare("DELETE FROM user_tenant WHERE user_id = :user_id");
        return $stmt->execute([':user_id' => $userId]);
    }

    /**
     * La migracion master 010 agrega las columnas de MFA. Antes de aplicarla,
     * el SUPERADMIN debe poder entrar para correrla desde el panel.
     */
    public function mfaSchemaDisponible(): bool
    {
        try {
            $col = $this->db->query(
                "SELECT mfa_enabled, mfa_secret, mfa_last_used_step, mfa_enrolled_at FROM users LIMIT 1"
            );
            $tabla = $this->db->query(
                "SELECT user_id, code_hash, used_at FROM mfa_recovery_codes LIMIT 1"
            );
            if ($col !== false) {
                $col->closeCursor();
            }
            if ($tabla !== false) {
                $tabla->closeCursor();
            }
            return $col !== false && $tabla !== false;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Indica si el usuario debe cumplir MFA.
     *
     * - SUPERADMIN: siempre (su panel es global y no depende de una empresa).
     * - Resto: si al menos una empresa activa asignada tiene MFA habilitado.
     *   Si se pasa un tenantId, se evalua solo esa empresa (permite que un
     *   usuario entre sin segundo factor a empresas que lo tienen desactivado).
     * - Ante cualquier error (por ejemplo, migracion master 013 pendiente) se
     *   mantiene el comportamiento historico y se exige MFA.
     */
    public function mfaRequerido(int $userId, ?int $tenantId = null, ?string $rolGlobal = null): bool
    {
        if (strtoupper((string)$rolGlobal) === 'SUPERADMIN') {
            return true;
        }

        try {
            if ($tenantId !== null && $tenantId > 0) {
                $stmt = $this->db->prepare(
                    "SELECT mfa_habilitado FROM tenants WHERE id = :id"
                );
                $stmt->execute([':id' => $tenantId]);
                $valor = $stmt->fetchColumn();
                // Si no hay fila o el valor es NULL, se mantiene MFA exigido.
                return ($valor === false || $valor === null) ? true : (int)$valor === 1;
            }

            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM user_tenant ut
                INNER JOIN tenants t ON t.id = ut.tenant_id
                WHERE ut.user_id = :id
                  AND t.activo = 1
                  AND t.mfa_habilitado = 1
            ");
            $stmt->execute([':id' => $userId]);
            return (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            return true;
        }
    }

    /**
     * Activa MFA para un usuario y reemplaza sus codigos de recuperacion.
     * Todo en una transaccion: no puede quedar MFA activo sin codigos.
     */
    public function activarMfa(int $id, string $secret, int $step, array $codigos): bool
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                "UPDATE users
                 SET mfa_enabled = 1,
                     mfa_secret = :secret,
                     mfa_last_used_step = :step,
                     mfa_enrolled_at = NOW(),
                     session_version = session_version + 1
                 WHERE id = :id"
            );
            $stmt->execute([':secret' => $secret, ':step' => $step, ':id' => $id]);
            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException('No se actualizó el usuario al activar MFA.');
            }

            $this->db->prepare("DELETE FROM mfa_recovery_codes WHERE user_id = :id")
                ->execute([':id' => $id]);

            $ins = $this->db->prepare(
                "INSERT INTO mfa_recovery_codes (user_id, code_hash) VALUES (:id, :hash)"
            );
            foreach ($codigos as $codigo) {
                $ins->execute([
                    ':id' => $id,
                    ':hash' => password_hash(strtoupper((string)$codigo), PASSWORD_DEFAULT),
                ]);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[MFA] Error activando MFA: ' . $e->getMessage());
            return false;
        }
    }

    public function actualizarMfaStep(int $id, int $step): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE users SET mfa_last_used_step = :step WHERE id = :id"
        );
        $stmt->execute([':step' => $step, ':id' => $id]);
        return $stmt->rowCount() === 1;
    }

    /**
     * Desactiva MFA y borra los codigos de recuperacion. Invalida sesiones.
     */
    public function desactivarMfa(int $id): bool
    {
        try {
            $this->db->beginTransaction();
            $this->db->prepare(
                "UPDATE users
                 SET mfa_enabled = 0, mfa_secret = NULL, mfa_last_used_step = NULL,
                     mfa_enrolled_at = NULL, session_version = session_version + 1
                 WHERE id = :id"
            )->execute([':id' => $id]);
            $this->db->prepare("DELETE FROM mfa_recovery_codes WHERE user_id = :id")
                ->execute([':id' => $id]);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[MFA] Error desactivando MFA: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Consume un codigo de recuperacion de un solo uso.
     */
    public function verificarRecoveryCode(int $id, string $codigo): bool
    {
        $codigo = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($codigo)));
        if ($codigo === '') {
            return false;
        }

        $stmt = $this->db->prepare(
            "SELECT id, code_hash FROM mfa_recovery_codes
             WHERE user_id = :id AND used_at IS NULL"
        );
        $stmt->execute([':id' => $id]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (password_verify($codigo, $row['code_hash'])) {
                $up = $this->db->prepare(
                    "UPDATE mfa_recovery_codes SET used_at = NOW()
                     WHERE id = :id AND used_at IS NULL"
                );
                $up->execute([':id' => $row['id']]);
                return $up->rowCount() === 1;
            }
        }

        return false;
    }

    public function contarRecoveryCodes(int $id): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM mfa_recovery_codes WHERE user_id = :id AND used_at IS NULL"
        );
        $stmt->execute([':id' => $id]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Indica si la copia de users del tenant todavia tiene password_hash.
     * La 054 lo elimina; se cachea por base para no consultar en cada sync.
     */
    private function tenantTienePasswordHash(PDO $tenantDb, string $cacheKey): bool
    {
        if (array_key_exists($cacheKey, self::$tenantPasswordHashCache)) {
            return self::$tenantPasswordHashCache[$cacheKey];
        }

        try {
            $stmt = $tenantDb->query("SHOW COLUMNS FROM users LIKE 'password_hash'");
            $tiene = $stmt !== false && $stmt->fetch(PDO::FETCH_ASSOC) !== false;
        } catch (Throwable $e) {
            $tiene = false;
        }

        return self::$tenantPasswordHashCache[$cacheKey] = $tiene;
    }

    /**
     * Sincroniza el usuario desde master DB a la tabla users del tenant.
     * Usado para que las foreign keys en tablas del tenant (productos, etc.) funcionen.
     * No copia password_hash: la autenticacion vive solo en la BD master.
     */
    public function syncToTenant(int $userId, string $tenantDbname, string $host = 'localhost'): bool{
        $user = $this->findById($userId);
        if (!$user) return false;

        $config = require BASE_PATH . '/app/config/database.php';
        $dsn = "mysql:host={$host};dbname={$tenantDbname};charset=utf8mb4";
        $tenantDb = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '-03:00'", // hora argentina fija
        ]);

        $columnas = 'id, nombre, email, email_verificado, rol, activo, created_at, updated_at';
        $valores  = ':id, :nombre, :email, :email_verificado, :rol, :activo, :created_at, :updated_at';
        $update   = 'nombre = VALUES(nombre),
                     email = VALUES(email),
                     email_verificado = VALUES(email_verificado),
                     rol = VALUES(rol),
                     activo = VALUES(activo),
                     updated_at = VALUES(updated_at)';
        $params = [
            ':id'               => $user['id'],
            ':nombre'           => $user['nombre'],
            ':email'            => $user['email'],
            ':email_verificado' => $user['email_verificado'],
            ':rol'              => $user['rol'],
            ':activo'           => $user['activo'],
            ':created_at'       => $user['created_at'],
            ':updated_at'       => $user['updated_at'] ?? null,
        ];

        // Compatibilidad durante el despliegue: antes de la 054 la columna
        // sigue existiendo y es NOT NULL. Despues de la 054 no se envia nada.
        $cacheKey = $tenantDbname . '@' . $host;
        if ($this->tenantTienePasswordHash($tenantDb, $cacheKey)) {
            $columnas .= ', password_hash';
            $valores  .= ', :password_hash';
            $update   .= ', password_hash = VALUES(password_hash)';
            $params[':password_hash'] = $user['password_hash'];
        }

        $sql = "INSERT INTO users ({$columnas})
                VALUES ({$valores})
                ON DUPLICATE KEY UPDATE {$update}";

        $stmt = $tenantDb->prepare($sql);
        return $stmt->execute($params);
    }
}
