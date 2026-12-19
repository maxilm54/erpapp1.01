<?php
require_once BASE_PATH . '/app/core/Model.php';

class Impuesto extends Model{

    public function getAll(): array{
        $stmt = $this->db->query("SELECT * FROM impuestos ORDER BY orden ASC, porcentaje DESC, nombre ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getActivos(): array{
        $stmt = $this->db->query("SELECT * FROM impuestos WHERE activo = 1 ORDER BY orden ASC, porcentaje DESC, nombre ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array{
        $stmt = $this->db->prepare("SELECT * FROM impuestos WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function create(array $data): int{
        $stmt = $this->db->prepare("
            INSERT INTO impuestos
                (nombre, codigo, porcentaje, tipo, ambito, modo,
                 aplica_venta, aplica_compra, codigo_afip, codigo_afip_iva,
                 jurisdiccion_id, base_minima, sobre, activo, orden)
            VALUES
                (:nombre, :codigo, :porcentaje, :tipo, :ambito, :modo,
                 :aplica_venta, :aplica_compra, :codigo_afip, :codigo_afip_iva,
                 :jurisdiccion_id, :base_minima, :sobre, :activo, :orden)
        ");
        $stmt->execute([
            ':nombre'          => $data['nombre'],
            ':codigo'          => $data['codigo'],
            ':porcentaje'      => $data['porcentaje'] ?? 0,
            ':tipo'            => $data['tipo'] ?? 'IVA',
            ':ambito'          => $data['ambito'] ?? 'NACIONAL',
            ':modo'            => $data['modo'] ?? 'AGREGAR',
            ':aplica_venta'    => isset($data['aplica_venta']) ? (int)$data['aplica_venta'] : 1,
            ':aplica_compra'   => isset($data['aplica_compra']) ? (int)$data['aplica_compra'] : 1,
            ':codigo_afip'     => ($data['codigo_afip'] ?? null) !== '' ? ($data['codigo_afip'] ?? null) : null,
            ':codigo_afip_iva' => ($data['codigo_afip_iva'] ?? null) !== '' ? ($data['codigo_afip_iva'] ?? null) : null,
            ':jurisdiccion_id' => ($data['jurisdiccion_id'] ?? null) !== '' ? ($data['jurisdiccion_id'] ?? null) : null,
            ':base_minima'     => $data['base_minima'] ?? 0,
            ':sobre'           => $data['sobre'] ?? 'NETO',
            ':activo'          => $data['activo'] ?? 1,
            ':orden'           => $data['orden'] ?? 0,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool{
        $actual = $this->findById($id);
        if (!$actual) return false;
        $d = array_merge($actual, $data);
        $codigoAfip = ($d['codigo_afip'] ?? null);
        $codigoAfipIva = ($d['codigo_afip_iva'] ?? null);
        $jurisdiccionId = ($d['jurisdiccion_id'] ?? null);
        $stmt = $this->db->prepare("
            UPDATE impuestos SET
                nombre = :nombre,
                codigo = :codigo,
                porcentaje = :porcentaje,
                tipo = :tipo,
                ambito = :ambito,
                modo = :modo,
                aplica_venta = :aplica_venta,
                aplica_compra = :aplica_compra,
                codigo_afip = :codigo_afip,
                codigo_afip_iva = :codigo_afip_iva,
                jurisdiccion_id = :jurisdiccion_id,
                base_minima = :base_minima,
                sobre = :sobre,
                activo = :activo,
                orden = :orden
            WHERE id = :id
        ");
        return $stmt->execute([
            ':id'              => $id,
            ':nombre'          => $d['nombre'],
            ':codigo'          => $d['codigo'],
            ':porcentaje'      => $d['porcentaje'],
            ':tipo'            => $d['tipo'],
            ':ambito'          => $d['ambito'],
            ':modo'            => $d['modo'],
            ':aplica_venta'    => (int)($d['aplica_venta'] ?? 1),
            ':aplica_compra'   => (int)($d['aplica_compra'] ?? 1),
            ':codigo_afip'     => $codigoAfip !== '' && $codigoAfip !== null ? (int)$codigoAfip : null,
            ':codigo_afip_iva' => $codigoAfipIva !== '' && $codigoAfipIva !== null ? (int)$codigoAfipIva : null,
            ':jurisdiccion_id' => $jurisdiccionId !== '' && $jurisdiccionId !== null ? (int)$jurisdiccionId : null,
            ':base_minima'     => $d['base_minima'] ?? 0,
            ':sobre'           => $d['sobre'] ?? 'NETO',
            ':activo'          => (int)($d['activo'] ?? 1),
            ':orden'           => (int)($d['orden'] ?? 0),
        ]);
    }

    public function toggle(int $id): bool{
        $stmt = $this->db->prepare("UPDATE impuestos SET activo = CASE WHEN activo = 1 THEN 0 ELSE 1 END WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Calcula el desglose de IVA dado un monto total que incluye IVA.
     */
    public function calcularDesglose(float $montoTotal, int $impuestoId): array{
        $impuesto = $this->findById($impuestoId);
        if (!$impuesto || $impuesto['porcentaje'] == 0) {
            return [
                'monto_base'     => $montoTotal,
                'monto_impuesto' => 0,
                'monto_total'    => $montoTotal,
                'porcentaje'     => 0,
            ];
        }

        $base = $montoTotal / (1 + $impuesto['porcentaje'] / 100);
        $iva = $montoTotal - $base;

        return [
            'monto_base'     => round($base, 2),
            'monto_impuesto' => round($iva, 2),
            'monto_total'    => $montoTotal,
            'porcentaje'     => (float)$impuesto['porcentaje'],
        ];
    }

    /**
     * Calcula el monto total dado una base + impuesto.
     */
    public function calcularTotal(float $montoBase, int $impuestoId): array{
        $impuesto = $this->findById($impuestoId);
        if (!$impuesto || $impuesto['porcentaje'] == 0) {
            return [
                'monto_base'     => $montoBase,
                'monto_impuesto' => 0,
                'monto_total'    => $montoBase,
                'porcentaje'     => 0,
            ];
        }

        $iva = $montoBase * $impuesto['porcentaje'] / 100;

        return [
            'monto_base'     => $montoBase,
            'monto_impuesto' => round($iva, 2),
            'monto_total'    => round($montoBase + $iva, 2),
            'porcentaje'     => (float)$impuesto['porcentaje'],
        ];
    }
}
