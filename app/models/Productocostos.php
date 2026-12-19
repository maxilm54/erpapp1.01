<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';

class Productocostos extends Model
{
    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getByProducto(int $productoId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM productos_costos WHERE producto_id = :pid");
        $stmt->execute([':pid' => $productoId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function createOrUpdate(int $productoId, array $data): bool
    {
        $existing = $this->getByProducto($productoId);

        $precioCompra = max(0, (float)($data['precio_compra'] ?? 0));
        $costoFijo = max(0, (float)($data['costo_fijo'] ?? 0));
        $costoVariablePct = max(0, (float)($data['costo_variable_pct'] ?? 0));
        $margenPct = max(0, (float)($data['margen_ganancia_pct'] ?? 0));
        $cot = (float)DocumentoBimonetario::cotizacion()['valor'];
        if ($cot <= 0) { $cot = 1; }
        $moneda = strtoupper((string)($existing['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
        $precioArs = $moneda === 'USD' ? round($precioCompra * $cot, 2) : round($precioCompra, 2);
        $precioUsd = $moneda === 'USD' ? round($precioCompra, 2) : round($precioCompra / $cot, 2);
        $fijoArs = $moneda === 'USD' ? round($costoFijo * $cot, 2) : round($costoFijo, 2);
        $fijoUsd = $moneda === 'USD' ? round($costoFijo, 2) : round($costoFijo / $cot, 2);

        if ($existing) {
            $stmt = $this->db->prepare("
                UPDATE productos_costos SET
                    precio_compra = :precio_compra,
                    costo_fijo = :costo_fijo,
                    costo_variable_pct = :costo_variable_pct,
                    margen_ganancia_pct = :margen_ganancia_pct,
                    moneda_codigo = :moneda,
                    cotizacion = :cotizacion,
                    precio_compra_ars = :precio_compra_ars,
                    precio_compra_usd = :precio_compra_usd,
                    costo_fijo_ars = :costo_fijo_ars,
                    costo_fijo_usd = :costo_fijo_usd,
                    updated_at = NOW()
                WHERE producto_id = :producto_id
            ");
            return $stmt->execute([
                ':precio_compra'       => $precioCompra,
                ':costo_fijo'          => $costoFijo,
                ':costo_variable_pct'  => $costoVariablePct,
                ':margen_ganancia_pct' => $margenPct,
                ':moneda'              => $moneda,
                ':cotizacion'          => $cot,
                ':precio_compra_ars'   => $precioArs,
                ':precio_compra_usd'   => $precioUsd,
                ':costo_fijo_ars'      => $fijoArs,
                ':costo_fijo_usd'      => $fijoUsd,
                ':producto_id'         => $productoId,
            ]);
        }

        $stmt = $this->db->prepare("
            INSERT INTO productos_costos
            (producto_id, precio_compra, costo_fijo, costo_variable_pct, margen_ganancia_pct,
             moneda_codigo, cotizacion, precio_compra_ars, precio_compra_usd, costo_fijo_ars, costo_fijo_usd)
            VALUES (:producto_id, :precio_compra, :costo_fijo, :costo_variable_pct, :margen_ganancia_pct,
                    'ARS', :cotizacion, :precio_compra_ars, :precio_compra_usd, :costo_fijo_ars, :costo_fijo_usd)
        ");
        return $stmt->execute([
            ':producto_id'         => $productoId,
            ':precio_compra'       => $precioCompra,
            ':costo_fijo'          => $costoFijo,
            ':costo_variable_pct'  => $costoVariablePct,
            ':margen_ganancia_pct' => $margenPct,
            ':cotizacion'          => $cot,
            ':precio_compra_ars'   => $precioArs,
            ':precio_compra_usd'   => $precioUsd,
            ':costo_fijo_ars'      => $fijoArs,
            ':costo_fijo_usd'      => $fijoUsd,
        ]);
    }

    public function delete(int $productoId): bool
    {
        $stmt = $this->db->prepare("DELETE FROM productos_costos WHERE producto_id = :pid");
        $stmt->execute([':pid' => $productoId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Calcular el precio de venta sugerido basado en costos.
     * El costo se toma en su moneda (`productos_costos.moneda_codigo`) y se
     * convierte a la moneda de venta del producto con la cotizacion vigente,
     * de modo que el precio sugerido quede en la moneda en que se vende.
     */
    public static function calcularPrecioVenta(array $costo, float $precioVentaActual = 0, ?string $monedaVenta = null, ?float $cotizacion = null): array
    {
        $precioCompraNativo = max(0, (float)($costo['precio_compra'] ?? 0));
        $costoFijoNativo    = max(0, (float)($costo['costo_fijo'] ?? 0));
        $costoVarPct        = (float)($costo['costo_variable_pct'] ?? 0);
        $margenPct          = (float)($costo['margen_ganancia_pct'] ?? 0);

        $monedaCosto = DocumentoBimonetario::moneda((string)($costo['moneda_codigo'] ?? 'ARS'));
        $monedaVenta = $monedaVenta !== null && trim($monedaVenta) !== ''
            ? DocumentoBimonetario::moneda($monedaVenta)
            : $monedaCosto;
        $cot = $cotizacion !== null && $cotizacion > 0
            ? $cotizacion
            : (float)DocumentoBimonetario::cotizacion()['valor'];
        if ($cot <= 0) { $cot = 1; }

        $factor = 1.0;
        if ($monedaCosto === 'USD' && $monedaVenta === 'ARS') {
            $factor = $cot;
        } elseif ($monedaCosto === 'ARS' && $monedaVenta === 'USD') {
            $factor = 1 / $cot;
        }

        // Valores pasados a la moneda de venta para que el desglose sume el precio sugerido
        $precioCompra   = $precioCompraNativo * $factor;
        $costoFijo      = $costoFijoNativo * $factor;

        // Costo variable = precio_compra * (costo_variable_pct / 100)
        $costoVariable = $precioCompra * ($costoVarPct / 100);

        // Costo total = precio_compra + costo_fijo + costo_variable
        $costoTotal = $precioCompra + $costoFijo + $costoVariable;
        $costoVariableNativo = $precioCompraNativo * ($costoVarPct / 100);
        $costoTotalNativo = $precioCompraNativo + $costoFijoNativo + $costoVariableNativo;

        // Precio venta = costo_total * (1 + margen_ganancia_pct / 100)
        $precioSugerido = $costoTotal * (1 + $margenPct / 100);

        // Ganancia neta = precio_venta_sugerido - costo_total
        $gananciaNeta = $precioSugerido - $costoTotal;

        // Margen real sobre precio de venta
        $margenReal = $precioSugerido > 0 ? ($gananciaNeta / $precioSugerido * 100) : 0;

        return [
            'moneda_costo'      => $monedaCosto,
            'moneda_venta'      => $monedaVenta,
            'cotizacion'        => $cot,
            'conversion'        => $monedaCosto !== $monedaVenta,
            'precio_compra'     => round($precioCompra, 2),
            'precio_compra_nativo' => round($precioCompraNativo, 2),
            'costo_fijo'        => round($costoFijo, 2),
            'costo_fijo_nativo' => round($costoFijoNativo, 2),
            'costo_variable_pct' => $costoVarPct,
            'costo_variable'    => round($costoVariable, 2),
            'costo_variable_nativo' => round($costoVariableNativo, 2),
            'costo_total'       => round($costoTotal, 2),
            'costo_total_nativo' => round($costoTotalNativo, 2),
            'margen_ganancia_pct' => $margenPct,
            'precio_sugerido'   => round($precioSugerido, 2),
            'ganancia_neta'     => round($gananciaNeta, 2),
            'margen_real_pct'   => round($margenReal, 2),
            'precio_venta_actual' => $precioVentaActual,
        ];
    }
}
