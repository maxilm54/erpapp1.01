<?php
require_once BASE_PATH . '/app/core/Model.php';

/**
 * Catalogo de monedas del tenant.
 * La columna estable es `codigo_iso` (ARS/USD/EUR); `id_moned` varia por tenant
 * y no debe hardcodearse.
 */
class Moneda extends Model
{
    protected string $table = 'monedas';

    public function all(): array
    {
        return $this->db->query(
            "SELECT id_moned, nombre, simbolo, codigo_iso, afip_codigo, decimales, activo
             FROM monedas
             WHERE activo = 1
             ORDER BY codigo_iso"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByCodigo(string $codigo): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id_moned, nombre, simbolo, codigo_iso, afip_codigo, decimales, activo
             FROM monedas
             WHERE codigo_iso = ?
             LIMIT 1"
        );
        $stmt->execute([strtoupper($codigo)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function idPorCodigo(string $codigo): ?int
    {
        $row = $this->findByCodigo($codigo);
        return $row ? (int)$row['id_moned'] : null;
    }

    public function codigoPorId(int $id): ?string
    {
        $stmt = $this->db->prepare("SELECT codigo_iso FROM monedas WHERE id_moned = ? LIMIT 1");
        $stmt->execute([$id]);
        $codigo = $stmt->fetchColumn();
        return $codigo !== false ? (string)$codigo : null;
    }

    /**
     * Traduce el id legacy (ordenes_compra_detalle.moneda / facturas_compra.moneda)
     * a codigo ISO. Si no encuentra el id, devuelve ARS.
     */
    public function codigoDesdeIdLegacy($id): string
    {
        if ($id === null || $id === '') {
            return 'ARS';
        }
        return $this->codigoPorId((int)$id) ?? 'ARS';
    }
}
