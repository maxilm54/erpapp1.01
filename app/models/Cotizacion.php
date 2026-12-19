<?php
require_once BASE_PATH . '/app/core/Model.php';

/**
 * Cotizaciones del dolar guardadas por dia, fuente y lado.
 * La fuente es libre (BLUE, OFICIAL, BNA, BOLSA, ...); el lado es COMPRA/VENTA.
 */
class Cotizacion extends Model
{
    protected string $table = 'cotizaciones';

    public function findDelDia(string $fecha, string $fuente, string $lado = 'VENTA'): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM cotizaciones
             WHERE fecha = ? AND fuente = ? AND lado = ?
             LIMIT 1"
        );
        $stmt->execute([$fecha, strtoupper($fuente), strtoupper($lado)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function ultima(string $fuente, string $lado = 'VENTA'): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT *
             FROM cotizaciones
             WHERE fuente = ? AND lado = ?
             ORDER BY fecha DESC, hora DESC
             LIMIT 1"
        );
        $stmt->execute([strtoupper($fuente), strtoupper($lado)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function guardar(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO cotizaciones
                (fecha, hora, moneda_codigo, fuente, compra, venta, valor_usado, lado,
                 actualizado_api_at, origen_dato, payload_json, usuario_id)
             VALUES
                (:fecha, :hora, :moneda, :fuente, :compra, :venta, :valor, :lado,
                 :actualizado, :origen, :payload, :usuario)
             ON DUPLICATE KEY UPDATE
                hora = VALUES(hora),
                compra = VALUES(compra),
                venta = VALUES(venta),
                valor_usado = VALUES(valor_usado),
                actualizado_api_at = VALUES(actualizado_api_at),
                origen_dato = VALUES(origen_dato),
                payload_json = VALUES(payload_json),
                usuario_id = VALUES(usuario_id),
                obtenido_at = CURRENT_TIMESTAMP"
        );

        $stmt->execute([
            ':fecha'        => $data['fecha'],
            ':hora'         => $data['hora'],
            ':moneda'       => $data['moneda_codigo'] ?? 'USD',
            ':fuente'       => strtoupper($data['fuente']),
            ':compra'       => $data['compra'] ?? null,
            ':venta'        => $data['venta'] ?? null,
            ':valor'        => $data['valor_usado'],
            ':lado'         => strtoupper($data['lado'] ?? 'VENTA'),
            ':actualizado'  => $data['actualizado_api_at'] ?? null,
            ':origen'       => $data['origen_dato'] ?? 'API',
            ':payload'      => isset($data['payload_json']) ? json_encode($data['payload_json'], JSON_UNESCAPED_UNICODE) : null,
            ':usuario'      => $data['usuario_id'] ?? null,
        ]);

        return (int)$this->db->lastInsertId();
    }
}
