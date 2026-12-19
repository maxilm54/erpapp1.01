<?php
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';

/**
 * Precios de compra de productos y materias primas.
 *
 * Los productos guardan su precio de compra en `productos_costos`
 * (moneda, IVA y proveedor prioritario opcional). Las materias primas
 * usan los campos de costo que ya existen en `materias_primas` y suman
 * el proveedor prioritario.
 */
class PrecioCompra extends Model
{
    public function listarProductos(?string $buscar = null): array
    {
        $sql = "
            SELECT p.id, p.nombre, p.sku,
                   p.alicuota_iva AS alicuota_venta,
                   COALESCE(pc.precio_compra, 0) AS precio_compra,
                   COALESCE(pc.moneda_codigo, 'ARS') AS moneda_compra,
                   COALESCE(pc.alicuota_iva, p.alicuota_iva, 21) AS alicuota_iva,
                   pc.proveedor_id AS proveedor_prioritario_id,
                   pr.razon_social AS proveedor_nombre,
                   pc.precio_compra_ars, pc.precio_compra_usd,
                   pc.updated_at AS precio_actualizado_at
            FROM productos p
            LEFT JOIN productos_costos pc ON pc.producto_id = p.id
            LEFT JOIN proveedores pr ON pr.id = pc.proveedor_id
            WHERE p.activo = 1
        ";
        $params = [];
        $buscar = trim((string)$buscar);
        if ($buscar !== '') {
            $sql .= " AND (p.nombre LIKE :q1 OR p.sku LIKE :q2)";
            $like = '%' . $buscar . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }
        $sql .= " ORDER BY p.nombre";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function listarMateriasPrimas(?string $buscar = null): array
    {
        $sql = "
            SELECT mp.id, mp.nombre, mp.sku,
                   mp.precio_actual AS precio_compra,
                   COALESCE(mp.moneda_precio_codigo, 'ARS') AS moneda_compra,
                   COALESCE(mp.alicuota_iva, 21) AS alicuota_iva,
                   mp.proveedor_prioritario_id,
                   pr.razon_social AS proveedor_nombre,
                   mp.precio_actual_ars, mp.precio_actual_usd,
                   mp.precio_actualizado_at
            FROM materias_primas mp
            LEFT JOIN proveedores pr ON pr.id = mp.proveedor_prioritario_id
            WHERE mp.activo = 1
        ";
        $params = [];
        $buscar = trim((string)$buscar);
        if ($buscar !== '') {
            $sql .= " AND (mp.nombre LIKE :q1 OR mp.sku LIKE :q2)";
            $like = '%' . $buscar . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
        }
        $sql .= " ORDER BY mp.nombre";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Precios de compra de la lista de productos (`productos_costos`) por id.
     * Si el producto no tiene precio en la lista, usa el ultimo precio de OC.
     * Devuelve [producto_id => datos con precio_compra_ars como costo en ARS].
     */
    public function preciosCompraProductos(array $productoIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $productoIds), fn($id) => $id > 0)));
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("
            SELECT pc.producto_id, pc.precio_compra,
                   COALESCE(pc.moneda_codigo, 'ARS') AS moneda_codigo,
                   COALESCE(pc.alicuota_iva, p.alicuota_iva, 21) AS alicuota_iva,
                   pc.precio_compra_ars, pc.precio_compra_usd
            FROM productos_costos pc
            LEFT JOIN productos p ON p.id = pc.producto_id
            WHERE pc.producto_id IN ($placeholders)
        ");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $resultado = [];
        $sinLista = [];
        foreach ($rows as $row) {
            $id = (int)$row['producto_id'];
            $precio = (float)($row['precio_compra'] ?? 0);
            $ars = (float)($row['precio_compra_ars'] ?? 0);
            if ($ars <= 0) {
                $ars = $precio;
            }
            if ($precio > 0 && $ars > 0) {
                $resultado[$id] = [
                    'precio_compra'     => $precio,
                    'moneda_codigo'     => strtoupper((string)$row['moneda_codigo']) === 'USD' ? 'USD' : 'ARS',
                    'alicuota_iva'      => (float)($row['alicuota_iva'] ?? 21),
                    'precio_compra_ars' => $ars,
                    'precio_compra_usd' => (float)($row['precio_compra_usd'] ?? 0),
                    'origen'            => 'lista',
                ];
            } else {
                $sinLista[] = $id;
            }
        }
        foreach (array_diff($ids, array_map('intval', array_keys($resultado))) as $id) {
            $sinLista[] = $id;
        }
        $sinLista = array_values(array_unique($sinLista));
        if (empty($sinLista)) {
            return $resultado;
        }

        $phUlt = implode(',', array_fill(0, count($sinLista), '?'));
        $stmt = $this->db->prepare("
            SELECT ocd.producto_id, ocd.precio_unitario, ocd.moneda, ocd.alicuota_iva
            FROM ordenes_compra_detalle ocd
            JOIN ordenes_compra oc ON oc.id = ocd.orden_compra_id
            WHERE ocd.producto_id IN ($phUlt)
              AND oc.estado IN ('APROBADA','RECIBIDA','PARCIAL')
            ORDER BY oc.created_at DESC, ocd.id DESC
        ");
        $stmt->execute($sinLista);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int)$row['producto_id'];
            if (isset($resultado[$id])) {
                continue;
            }
            $precio = (float)($row['precio_unitario'] ?? 0);
            if ($precio <= 0) {
                continue;
            }
            $resultado[$id] = [
                'precio_compra'     => $precio,
                'moneda_codigo'     => strtoupper((string)($row['moneda'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS',
                'alicuota_iva'      => (float)($row['alicuota_iva'] ?? 21),
                'precio_compra_ars' => $precio,
                'precio_compra_usd' => 0.0,
                'origen'            => 'ultima_compra',
            ];
        }
        return $resultado;
    }

    /**
     * Precios de compra de la lista de materias primas (`materias_primas.precio_actual`)
     * por id. Si la MP no tiene precio en la lista, usa el ultimo precio de OC
     * convertido a unidad de stock.
     */
    public function preciosCompraMateriasPrimas(array $materiaPrimaIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $materiaPrimaIds), fn($id) => $id > 0)));
        if (empty($ids)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("
            SELECT id, precio_actual, moneda_precio_codigo, alicuota_iva,
                   precio_actual_ars, precio_actual_usd
            FROM materias_primas
            WHERE id IN ($placeholders) AND activo = 1
        ");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $resultado = [];
        $sinLista = [];
        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $precio = (float)($row['precio_actual'] ?? 0);
            $ars = (float)($row['precio_actual_ars'] ?? 0);
            if ($ars <= 0) {
                $ars = $precio;
            }
            if ($precio > 0 && $ars > 0) {
                $resultado[$id] = [
                    'precio_compra'     => $precio,
                    'moneda_codigo'     => strtoupper((string)$row['moneda_precio_codigo']) === 'USD' ? 'USD' : 'ARS',
                    'alicuota_iva'      => (float)($row['alicuota_iva'] ?? 21),
                    'precio_compra_ars' => $ars,
                    'precio_compra_usd' => (float)($row['precio_actual_usd'] ?? 0),
                    'origen'            => 'lista',
                ];
            } else {
                $sinLista[] = $id;
            }
        }
        foreach (array_diff($ids, array_map('intval', array_keys($resultado))) as $id) {
            $sinLista[] = $id;
        }
        $sinLista = array_values(array_unique($sinLista));
        if (empty($sinLista)) {
            return $resultado;
        }

        require_once BASE_PATH . '/app/models/Materiaprima.php';
        $ultimos = (new Materiaprima())->getUltimosPreciosCompra($sinLista);
        foreach ($ultimos as $id => $precio) {
            $id = (int)$id;
            $precio = (float)$precio;
            if ($precio <= 0) {
                continue;
            }
            $resultado[$id] = [
                'precio_compra'     => $precio,
                'moneda_codigo'     => 'ARS',
                'alicuota_iva'      => 21.0,
                'precio_compra_ars' => $precio,
                'precio_compra_usd' => 0.0,
                'origen'            => 'ultima_compra',
            ];
        }
        return $resultado;
    }

    public function proveedores(): array
    {
        return $this->db->query(
            "SELECT id, razon_social FROM proveedores WHERE activo = 1 ORDER BY razon_social"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Guarda el precio de compra de un producto. Mantiene los demas
     * componentes del costo (fijo, variable, margen) si ya existian.
     */
    public function guardarProducto(int $productoId, array $data, int $usuarioId): bool
    {
        if ($productoId <= 0) {
            return false;
        }

        $precio = max(0, round((float)($data['precio_compra'] ?? 0), 2));
        $moneda = strtoupper((string)($data['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
        $alicuota = max(0, min(100, (float)($data['alicuota_iva'] ?? 21)));
        $proveedorId = !empty($data['proveedor_id']) ? (int)$data['proveedor_id'] : null;

        if ($proveedorId !== null) {
            $stmtProv = $this->db->prepare("SELECT id FROM proveedores WHERE id = ? AND activo = 1");
            $stmtProv->execute([$proveedorId]);
            if (!$stmtProv->fetchColumn()) {
                $proveedorId = null;
            }
        }

        $cot = (float)DocumentoBimonetario::cotizacion()['valor'];
        if ($cot <= 0) { $cot = 1; }
        $precioArs = $moneda === 'USD' ? round($precio * $cot, 2) : $precio;
        $precioUsd = $moneda === 'USD' ? $precio : round($precio / $cot, 2);

        $stmt = $this->db->prepare("SELECT id FROM productos_costos WHERE producto_id = ? LIMIT 1");
        $stmt->execute([$productoId]);
        $existe = $stmt->fetchColumn();

        if ($existe) {
            return $this->db->prepare("
                UPDATE productos_costos
                SET precio_compra = ?, moneda_codigo = ?, cotizacion = ?,
                    precio_compra_ars = ?, precio_compra_usd = ?,
                    alicuota_iva = ?, proveedor_id = ?,
                    updated_at = NOW()
                WHERE producto_id = ?
            ")->execute([
                $precio, $moneda, $cot,
                $precioArs, $precioUsd,
                $alicuota, $proveedorId,
                $productoId,
            ]);
        }

        return $this->db->prepare("
            INSERT INTO productos_costos
                (producto_id, precio_compra, costo_fijo, costo_variable_pct,
                 margen_ganancia_pct, moneda_codigo, cotizacion,
                 precio_compra_ars, precio_compra_usd, alicuota_iva, proveedor_id)
            VALUES (?, ?, 0, 0, 0, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $productoId, $precio, $moneda, $cot,
            $precioArs, $precioUsd, $alicuota, $proveedorId,
        ]);
    }

    public function guardarMateriaPrima(int $materiaPrimaId, array $data): bool
    {
        if ($materiaPrimaId <= 0) {
            return false;
        }

        $precio = max(0, round((float)($data['precio_compra'] ?? 0), 3));
        $moneda = strtoupper((string)($data['moneda_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
        $alicuota = max(0, min(100, (float)($data['alicuota_iva'] ?? 21)));
        $proveedorId = !empty($data['proveedor_id']) ? (int)$data['proveedor_id'] : null;

        if ($proveedorId !== null) {
            $stmtProv = $this->db->prepare("SELECT id FROM proveedores WHERE id = ? AND activo = 1");
            $stmtProv->execute([$proveedorId]);
            if (!$stmtProv->fetchColumn()) {
                $proveedorId = null;
            }
        }

        $cot = (float)DocumentoBimonetario::cotizacion()['valor'];
        if ($cot <= 0) { $cot = 1; }
        $precioArs = $moneda === 'USD' ? round($precio * $cot, 3) : $precio;
        $precioUsd = $moneda === 'USD' ? $precio : round($precio / $cot, 3);

        return $this->db->prepare("
            UPDATE materias_primas
            SET precio_actual = ?, moneda_precio_codigo = ?, alicuota_iva = ?,
                precio_actual_ars = ?, precio_actual_usd = ?,
                cotizacion_actualizacion = ?, precio_actualizado_at = NOW(),
                proveedor_prioritario_id = ?
            WHERE id = ? AND activo = 1
        ")->execute([
            $precio, $moneda, $alicuota,
            $precioArs, $precioUsd, $cot,
            $proveedorId, $materiaPrimaId,
        ]);
    }
}
