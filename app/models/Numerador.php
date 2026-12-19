<?php
require_once BASE_PATH . '/app/core/Model.php';

class Numerador extends Model
{
    public function __construct(){
        $this->db = Database::getInstance();
    }

    /**
     * Devuelve el siguiente numero y sus datos de formato en una sola
     * operacion (FOR UPDATE), para que el comprobante guarde el snapshot.
     *
     * @return array{numero:int,punto_venta:int,prefijo:string,formateado:string}
     */
    public function siguienteConFormato(string $tipo): array
    {
        $tipo = strtoupper(trim($tipo));
        $stmt = $this->db->prepare("
            SELECT ultimo_numero, incremento, prefijo, punto_venta
            FROM numeradores WHERE tipo = ? FOR UPDATE
        ");
        $stmt->execute([$tipo]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new Exception("No existe un numerador configurado para el tipo '{$tipo}'.");
        }

        $incremento = max(1, (int)($row['incremento'] ?? 1));
        $num = (int)($row['ultimo_numero'] ?? 0) + $incremento;
        $puntoVenta = max(0, (int)($row['punto_venta'] ?? 0));
        $prefijo = (string)($row['prefijo'] ?? '');

        $this->db->prepare("
            UPDATE numeradores SET ultimo_numero = ? WHERE tipo = ?
        ")->execute([$num, $tipo]);

        return [
            'numero' => $num,
            'punto_venta' => $puntoVenta,
            'prefijo' => $prefijo,
            'formateado' => self::formatearNumero($num, $puntoVenta, $prefijo),
        ];
    }

    public function siguiente(string $tipo): int
    {
        return (int)$this->siguienteConFormato($tipo)['numero'];
    }

    /**
     * Formato unico de comprobantes: prefijo + PtoVenta(5) - Numero(8).
     * Ejemplo: R-00001-00000023
     */
    public static function formatearNumero(int $numero, int $puntoVenta = 0, string $prefijo = ''): string
    {
        $punto = str_pad((string)max(0, $puntoVenta), 5, '0', STR_PAD_LEFT);
        $num = str_pad((string)max(0, $numero), 8, '0', STR_PAD_LEFT);
        return trim($prefijo) . $punto . '-' . $num;
    }

    /**
     * Formatea un numero ya guardado usando la configuracion actual del
     * numerador. Si se pasan punto de venta/prefijo, se usan esos.
     */
    public function formatear(string $tipo, int $numero, ?int $puntoVenta = null, ?string $prefijo = null): string
    {
        if ($puntoVenta === null || $prefijo === null) {
            $row = $this->findByTipo($tipo);
            if ($row) {
                $puntoVenta = $puntoVenta ?? (int)($row['punto_venta'] ?? 0);
                $prefijo = $prefijo ?? (string)($row['prefijo'] ?? '');
            }
        }
        return self::formatearNumero($numero, (int)($puntoVenta ?? 0), (string)($prefijo ?? ''));
    }

    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM numeradores ORDER BY tipo ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM numeradores WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function findByTipo(string $tipo): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM numeradores WHERE tipo = :tipo");
        $stmt->execute([':tipo' => $tipo]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare("
            INSERT INTO numeradores (tipo, ultimo_numero, incremento, prefijo, punto_venta)
            VALUES (:tipo, :ultimo_numero, :incremento, :prefijo, :punto_venta)
        ");
        $stmt->execute([
            ':tipo'           => strtoupper(trim($data['tipo'])),
            ':ultimo_numero'  => (int)($data['ultimo_numero'] ?? 0),
            ':incremento'     => (int)($data['incremento'] ?? 1),
            ':prefijo'        => trim($data['prefijo'] ?? '') ?: null,
            ':punto_venta'    => max(0, (int)($data['punto_venta'] ?? 0)),
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE numeradores SET
                tipo = :tipo,
                ultimo_numero = :ultimo_numero,
                incremento = :incremento,
                prefijo = :prefijo,
                punto_venta = :punto_venta
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id'              => $id,
            ':tipo'            => strtoupper(trim($data['tipo'])),
            ':ultimo_numero'   => (int)($data['ultimo_numero'] ?? 0),
            ':incremento'      => (int)($data['incremento'] ?? 1),
            ':prefijo'         => trim($data['prefijo'] ?? '') ?: null,
            ':punto_venta'     => max(0, (int)($data['punto_venta'] ?? 0)),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM numeradores WHERE id = :id");
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function tipoExists(string $tipo, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM numeradores WHERE tipo = :tipo";
        $params = [':tipo' => strtoupper(trim($tipo))];

        if ($excludeId !== null) {
            $sql .= " AND id != :id";
            $params[':id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Ejemplo: obtener el proximo numero con prefijo formateado
     */
    public function siguienteFormateado(string $tipo): string
    {
        return (string)$this->siguienteConFormato($tipo)['formateado'];
    }
}
