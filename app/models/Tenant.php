<?php
require_once BASE_PATH . '/app/core/Model.php';

class Tenant extends Model{

    public function __construct(){
        $this->db = Database::getMaster();
    }

    public function getAll(): array{
        $stmt = $this->db->prepare("SELECT * FROM tenants ORDER BY nombre");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActives(): array{
        $stmt = $this->db->prepare("SELECT * FROM tenants WHERE activo = 1 ORDER BY nombre");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array{
        $stmt = $this->db->prepare("SELECT * FROM tenants WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    /** @var bool|null Cache de si la migracion master 013 ya agrego mfa_habilitado. */
    private static ?bool $columnaMfa = null;

    /** @var bool|null Cache de si la migracion master 014 agrego los datos fiscales. */
    private static ?bool $columnaFiscal = null;

    /**
     * Indica si la tabla tenants ya tiene mfa_habilitado (migracion master 013).
     * Antes de aplicarla se asume el comportamiento historico: MFA exigido.
     */
    public function tieneColumnaMfa(): bool
    {
        if (self::$columnaMfa !== null) {
            return self::$columnaMfa;
        }

        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM tenants LIKE 'mfa_habilitado'");
            self::$columnaMfa = $stmt !== false && $stmt->fetch(PDO::FETCH_ASSOC) !== false;
        } catch (Throwable $e) {
            self::$columnaMfa = false;
        }

        return self::$columnaMfa;
    }

    /**
     * Indica si la tabla tenants ya tiene las columnas fiscales (migracion 014).
     */
    public function tieneColumnasFiscales(): bool
    {
        if (self::$columnaFiscal !== null) {
            return self::$columnaFiscal;
        }

        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM tenants LIKE 'condicion_iva_id'");
            self::$columnaFiscal = $stmt !== false && $stmt->fetch(PDO::FETCH_ASSOC) !== false;
        } catch (Throwable $e) {
            self::$columnaFiscal = false;
        }

        return self::$columnaFiscal;
    }

    /**
     * Indica si la empresa exige verificacion en dos pasos a sus usuarios.
     * Devuelve true si la migracion 013 todavia no corrio (comportamiento previo).
     */
    public function mfaHabilitado(int $tenantId): bool
    {
        if ($tenantId <= 0 || !$this->tieneColumnaMfa()) {
            return true;
        }

        try {
            $stmt = $this->db->prepare(
                "SELECT mfa_habilitado FROM tenants WHERE id = :id"
            );
            $stmt->execute([':id' => $tenantId]);
            $valor = $stmt->fetchColumn();
            return ($valor === false || $valor === null) ? true : (int)$valor === 1;
        } catch (Throwable $e) {
            return true;
        }
    }

    /**
     * Activa o desactiva la exigencia de MFA para una empresa.
     */
    public function setMfaHabilitado(int $tenantId, bool $habilitado): bool
    {
        if (!$this->tieneColumnaMfa()) {
            return false;
        }

        $stmt = $this->db->prepare(
            "UPDATE tenants SET mfa_habilitado = :mfa WHERE id = :id"
        );
        return $stmt->execute([
            ':mfa' => $habilitado ? 1 : 0,
            ':id' => $tenantId,
        ]);
    }

    public function create(array $data): int{
        // La columna mfa_habilitado la agrega la migracion master 013.
        // Antes de aplicarla se usa el default historico: MFA exigido.
        $tieneMfa = $this->tieneColumnaMfa();
        $columnas = 'nombre, dbname, host, activo, cuit, email, telefono, direccion, logo';
        $valores  = ':nombre, :dbname, :host, :activo, :cuit, :email, :telefono, :direccion, :logo';
        if ($tieneMfa) {
            $columnas .= ', mfa_habilitado';
            $valores  .= ', :mfa_habilitado';
        }

        $stmt = $this->db->prepare("
            INSERT INTO tenants ({$columnas})
            VALUES ({$valores})
        ");
        $params = [
            ':nombre'     => $data['nombre'],
            ':dbname'     => $data['dbname'],
            ':host'       => $data['host'] ?? 'localhost',
            ':activo'     => $data['activo'] ?? 1,
            ':cuit'       => $data['cuit'] ?? null,
            ':email'      => $data['email'] ?? null,
            ':telefono'   => $data['telefono'] ?? null,
            ':direccion'  => $data['direccion'] ?? null,
            ':logo'       => $data['logo'] ?? null,
        ];
        if ($tieneMfa) {
            $params[':mfa_habilitado'] = array_key_exists('mfa_habilitado', $data)
                ? (int)(bool)$data['mfa_habilitado']
                : 1;
        }
        $stmt->execute($params);
        $tenantId = (int)$this->db->lastInsertId();

        // Crear directorios privados de la empresa
        $this->crearDirectorios($tenantId);

        return $tenantId;
    }

    public function update(int $id, array $data): bool{
        $sql = "UPDATE tenants SET";
        $sets = [];
        $params = [':id' => $id];

        // Solo actualizar campos que vienen en $data
        $allFields = [
            'nombre', 'host', 'activo', 'dbname', 'cuit', 'email', 'telefono', 'direccion', 'logo',
            'condicion_iva_id', 'ingresos_brutos', 'inicio_actividades', 'provincia_id',
            'domicilio_fiscal', 'codigo_postal', 'ambiente_arca',
        ];
        $fiscales = ['condicion_iva_id', 'ingresos_brutos', 'inicio_actividades', 'provincia_id', 'domicilio_fiscal', 'codigo_postal', 'ambiente_arca'];
        $tieneFiscales = $this->tieneColumnasFiscales();
        foreach ($allFields as $field) {
            if (in_array($field, $fiscales, true) && !$tieneFiscales) {
                continue;
            }
            if (array_key_exists($field, $data)) {
                $sets[] = "{$field} = :{$field}";
                $params[":{$field}"] = $data[$field] ?? null;
            }
        }

        if (array_key_exists('mfa_habilitado', $data) && $this->tieneColumnaMfa()) {
            $sets[] = 'mfa_habilitado = :mfa_habilitado';
            $params[':mfa_habilitado'] = (int)(bool)$data['mfa_habilitado'];
        }

        if (empty($sets)) {
            return false;
        }

        $sql .= ' ' . implode(', ', $sets) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id): bool{
        $stmt = $this->db->prepare("DELETE FROM tenants WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Retorna la configuración de empresa del tenant.
     */
    public function getEmpresaConfig(int $tenantId): array{
        $tenant = $this->findById($tenantId);
        if (!$tenant) {
            return $this->getEmpresaDefaults();
        }

        $logoUrl = null;
        if (!empty($tenant['logo'])) {
            $logoUrl = BASE_URL . '/uploads/img_config/empresa_' . $tenantId . '/' . $tenant['logo'];
        }

        return [
            'nombre'             => $tenant['nombre'] ?? 'Empresa',
            'cuit'               => $tenant['cuit'] ?? '',
            'email'              => $tenant['email'] ?? '',
            'telefono'           => $tenant['telefono'] ?? '',
            'direccion'          => $tenant['direccion'] ?? '',
            'logo'               => $logoUrl,
            'logo_file'          => $tenant['logo'] ?? null,
            'condicion_iva_id'   => $tenant['condicion_iva_id'] ?? null,
            'ingresos_brutos'    => $tenant['ingresos_brutos'] ?? '',
            'inicio_actividades' => $tenant['inicio_actividades'] ?? null,
            'provincia_id'       => $tenant['provincia_id'] ?? null,
            'domicilio_fiscal'   => $tenant['domicilio_fiscal'] ?? '',
            'codigo_postal'      => $tenant['codigo_postal'] ?? '',
            'ambiente_arca'      => $tenant['ambiente_arca'] ?? 'HOMOLOGACION',
        ];
    }

    /**
     * Valores por defecto cuando no hay tenant seleccionado.
     */
    public function getEmpresaDefaults(): array{
        return [
            'nombre'             => 'Empresa',
            'cuit'               => '',
            'email'              => '',
            'telefono'           => '',
            'direccion'          => '',
            'logo'               => null,
            'logo_file'          => null,
            'condicion_iva_id'   => null,
            'ingresos_brutos'    => '',
            'inicio_actividades' => null,
            'provincia_id'       => null,
            'domicilio_fiscal'   => '',
            'codigo_postal'      => '',
            'ambiente_arca'      => 'HOMOLOGACION',
        ];
    }

    /**
     * Crea la estructura de directorios privados para una empresa.
     */
    public function crearDirectorios(int $tenantId): void{
        $dirs = [
            BASE_PATH . "/public/uploads/img_config/empresa_{$tenantId}",
            BASE_PATH . "/public/uploads/productos/empresa_{$tenantId}",
            BASE_PATH . "/public/uploads/materiasprimas/empresa_{$tenantId}",
            BASE_PATH . "/storage/empresa_{$tenantId}/remitos",
            BASE_PATH . "/storage/empresa_{$tenantId}/pagos",
            BASE_PATH . "/storage/empresa_{$tenantId}/ctacte",
            BASE_PATH . "/storage/empresa_{$tenantId}/logs",
        ];
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
        }
    }

    /**
     * Retorna la ruta de almacenamiento para una empresa.
     */
    public function getStoragePath(int $tenantId, string $tipo): string{
        $base = BASE_PATH . "/storage/empresa_{$tenantId}/{$tipo}";
        if (!is_dir($base)) {
            mkdir($base, 0775, true);
        }
        return $base;
    }

    /**
     * Retorna la ruta de uploads para una empresa.
     */
    public function getUploadPath(int $tenantId, string $tipo): string{
        $base = BASE_PATH . "/public/uploads/{$tipo}/empresa_{$tenantId}";
        if (!is_dir($base)) {
            mkdir($base, 0775, true);
        }
        return $base;
    }

    /**
     * Crea una nueva BD para un tenant clonando el esquema template.
     */
    public function createDatabase(string $dbname): bool{
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $dbname)) {
            throw new InvalidArgumentException('Nombre de base de datos invalido.');
        }

        $host = 'localhost';
        $config = require BASE_PATH . '/app/config/database.php';

        $existia = false;
        try {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?"
            );
            $stmt->execute([$dbname]);
            $existia = (int)$stmt->fetchColumn() > 0;
        } catch (Throwable $e) {
            // Si no se puede consultar, seguimos con el CREATE IF NOT EXISTS.
        }

        if ($existia) {
            $stmtTablas = $this->db->prepare(
                "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?"
            );
            $stmtTablas->execute([$dbname]);
            if ((int)$stmtTablas->fetchColumn() > 0) {
                throw new RuntimeException(
                    "La base de datos '{$dbname}' ya existe y no esta vacia. Elija otro nombre."
                );
            }
        }

        $this->db->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

        $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
        $newDb = new PDO($dsn, $config['user'], $config['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '-03:00'", // hora argentina fija
        ]);

        $schemaFile = BASE_PATH . '/app/helpers/squemadb/tenant_schema.sql';
        if (!file_exists($schemaFile)) {
            throw new RuntimeException("Archivo de esquema no encontrado: {$schemaFile}");
        }

        $sql = file_get_contents($schemaFile);
        $statements = self::parseSqlStatements($sql);

        try {
            foreach ($statements as $statement) {
                $trimmed = trim($statement);
                if ($trimmed === '') {
                    continue;
                }
                $newDb->exec($statement);
            }
        } catch (PDOException $e) {
            error_log("Error ejecutando el schema del tenant {$dbname}: " . $e->getMessage()
                . " | SQL: " . substr($statement, 0, 300));

            // Si la base la creamos nosotros, no dejamos un tenant a medio crear.
            if (!$existia) {
                try {
                    $this->db->exec("DROP DATABASE IF EXISTS `{$dbname}`");
                } catch (Throwable $dropError) {
                    error_log("No se pudo borrar la BD fallida {$dbname}: " . $dropError->getMessage());
                }
            }

            throw new RuntimeException('No se pudo crear la base de datos del tenant: ' . $e->getMessage(), 0, $e);
        }

        return true;
    }

    public function getUsers(int $tenantId): array{
        try {
            $stmt = $this->db->prepare("
                SELECT u.id, u.nombre, u.email, u.rol, u.activo, ut.rol_clave
                FROM users u
                INNER JOIN user_tenant ut ON ut.user_id = u.id
                WHERE ut.tenant_id = :tenant_id
                ORDER BY u.nombre
            ");
            $stmt->execute([':tenant_id' => $tenantId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $stmt = $this->db->prepare("
                SELECT u.id, u.nombre, u.email, u.rol, u.activo
                FROM users u
                INNER JOIN user_tenant ut ON ut.user_id = u.id
                WHERE ut.tenant_id = :tenant_id
                ORDER BY u.nombre
            ");
            $stmt->execute([':tenant_id' => $tenantId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as &$row) {
                $row['rol_clave'] = null;
            }
            unset($row);
            return $rows;
        }
    }

    public function getTenantsForUser(int $userId): array{
        $stmt = $this->db->prepare("
            SELECT t.*
            FROM tenants t
            INNER JOIN user_tenant ut ON ut.tenant_id = t.id
            WHERE ut.user_id = :user_id
            ORDER BY t.nombre
        ");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function assignUser(int $tenantId, int $userId): bool{
        $stmt = $this->db->prepare("
            INSERT IGNORE INTO user_tenant (user_id, tenant_id)
            VALUES (:user_id, :tenant_id)
        ");
        return $stmt->execute([':user_id' => $userId, ':tenant_id' => $tenantId]);
    }

    public function removeUser(int $tenantId, int $userId): bool{
        $stmt = $this->db->prepare("
            DELETE FROM user_tenant
            WHERE user_id = :user_id AND tenant_id = :tenant_id
        ");
        return $stmt->execute([':user_id' => $userId, ':tenant_id' => $tenantId]);
    }

    /**
     * Divide el SQL en statements respetando strings, identificadores y
     * bloques BEGIN/END (triggers). No interpreta `--` dentro de una linea;
     * el schema generado agrupa los comentarios con el statement siguiente,
     * que es valido para MySQL/MariaDB.
     */
    private static function parseSqlStatements(string $sql): array{
        $statements = [];
        $current = '';
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $blockDepth = 0;
        $len = strlen($sql);

        for ($i = 0; $i < $len; $i++) {
            $char = $sql[$i];

            if (!$inDouble && !$inBacktick && $char === "'") {
                if ($inSingle && $i + 1 < $len && $sql[$i + 1] === "'") {
                    $current .= "''";
                    $i++;
                    continue;
                }
                $inSingle = !$inSingle;
                $current .= $char;
                continue;
            }

            if (!$inSingle && !$inBacktick && $char === '"') {
                $inDouble = !$inDouble;
                $current .= $char;
                continue;
            }

            if (!$inSingle && !$inDouble && $char === '`') {
                $inBacktick = !$inBacktick;
                $current .= $char;
                continue;
            }

            if (!$inSingle && !$inDouble && !$inBacktick) {
                $rest = substr($sql, $i);

                if (preg_match('/^BEGIN\b/i', $rest)) {
                    $blockDepth++;
                    $current .= 'BEGIN';
                    $i += 4;
                    continue;
                }

                if ($blockDepth > 0 && preg_match('/^END\b/i', $rest)) {
                    $blockDepth--;
                    $current .= 'END';
                    $i += 2;
                    continue;
                }

                if ($char === ';' && $blockDepth === 0) {
                    $trimmed = trim($current);
                    if ($trimmed !== '') {
                        $statements[] = $trimmed;
                    }
                    $current = '';
                    continue;
                }
            }

            $current .= $char;
        }

        $trimmed = trim($current);
        if ($trimmed !== '') {
            $statements[] = $trimmed;
        }

        return $statements;
    }
}
