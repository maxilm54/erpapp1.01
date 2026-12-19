<?php

require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/models/Configuracion.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';

/**
 * Listas de precios de venta del tenant.
 *
 * La lista base (es_base = 1) siempre existe y no guarda precios propios:
 * su precio es productos.precio_venta, por lo que editar la base actualiza
 * el precio del producto. Las demas listas guardan un precio por producto en
 * listas_precios_detalle; si un producto no tiene fila en la lista se usa su
 * precio de venta como respaldo.
 *
 * Se activan con la configuracion usar_listas_precios (default apagada).
 */
class ListaPrecio extends Model
{
    protected string $table = 'listas_precios';

    public function all(bool $soloActivas = true): array
    {
        $sql = "SELECT l.*,
                       CASE WHEN l.es_base = 1
                            THEN (SELECT COUNT(*) FROM productos p WHERE p.activo = 1)
                            ELSE (SELECT COUNT(*) FROM listas_precios_detalle d
                                  WHERE d.lista_precio_id = l.id)
                       END AS cantidad_items
                FROM listas_precios l";
        if ($soloActivas) {
            $sql .= " WHERE l.activo = 1";
        }
        $sql .= " ORDER BY l.es_base DESC, l.nombre ASC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM listas_precios WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Lista base activa. Si no existe, la crea (defensivo: la migracion 050
     * ya la deja creada).
     */
    public function asegurarBase(): array
    {
        $base = $this->base();
        if ($base) {
            return $base;
        }

        $this->db->prepare(
            "INSERT INTO listas_precios (nombre, es_base, activo) VALUES ('Lista Base', 1, 1)"
        )->execute();

        return $this->find((int)$this->db->lastInsertId()) ?? [
            'id' => 0,
            'nombre' => 'Lista Base',
            'es_base' => 1,
            'activo' => 1,
        ];
    }

    public function base(): ?array
    {
        $stmt = $this->db->query(
            "SELECT * FROM listas_precios
             WHERE es_base = 1
             ORDER BY activo DESC, id ASC
             LIMIT 1"
        );
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Datos listos para el selector de listas de un formulario de documento
     * (presupuesto, nota de pedido o remito manual).
     */
    public function contextoFormulario(): array
    {
        $usar = (new Configuracion())->activa('usar_listas_precios', false);
        $base = $this->asegurarBase();
        $listas = $usar ? $this->all() : [];

        $preciosPorLista = [];
        if ($usar) {
            foreach ($listas as $lista) {
                $preciosPorLista[(string)$lista['id']] = $this->preciosMapa((int)$lista['id']);
            }
        }

        return [
            'usarListasPrecios' => $usar,
            'listasPrecios' => $listas,
            'preciosPorLista' => $preciosPorLista,
            'listaPrecioBaseId' => (int)($base['id'] ?? 0),
            'listaPrecioSeleccionada' => (int)($base['id'] ?? 0),
        ];
    }

    /**
     * Crea una lista con nombre y copia el precio de venta actual de todos
     * los productos activos, aplicando un ajuste porcentual opcional:
     * positivo = aumento, negativo = descuento (ej. -15 para distribuidor).
     * Despues esos precios se pueden editar uno por uno o importar por Excel.
     */
    public function crear(string $nombre, float $porcentaje = 0, ?int $usuarioId = null): int
    {
        $nombre = trim($nombre);
        if ($nombre === '') {
            throw new Exception('La lista de precios debe tener un nombre.');
        }

        $porcentaje = round($porcentaje, 2);
        if ($porcentaje < -100) {
            throw new Exception('El descuento no puede superar el 100%.');
        }
        if ($porcentaje > 9999.99) {
            throw new Exception('El porcentaje de ajuste es demasiado alto.');
        }

        $this->validarNombreUnico($nombre);

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "INSERT INTO listas_precios (nombre, es_base, ajuste_porcentaje, activo, user_create, moneda_codigo)
                 VALUES (?, 0, ?, 1, ?, 'ARS')"
            )->execute([$nombre, $porcentaje, $usuarioId]);

            $id = (int)$this->db->lastInsertId();

            $this->db->prepare(
                "INSERT INTO listas_precios_detalle (lista_precio_id, producto_id, precio)
                 SELECT ?, p.id, GREATEST(ROUND(p.precio_venta * (1 + ? / 100), 2), 0)
                 FROM productos p
                 WHERE p.activo = 1"
            )->execute([$id, $porcentaje]);

            $cot = (float)DocumentoBimonetario::cotizacion()['valor'];
            if ($cot <= 0) { $cot = 1; }
            $this->db->prepare("
                UPDATE listas_precios_detalle
                SET moneda_codigo = 'ARS', cotizacion = ?, precio_ars = precio, precio_usd = ROUND(precio / ?, 2)
                WHERE lista_precio_id = ?
            ")->execute([$cot, $cot, $id]);

            $this->db->commit();
            return $id;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function actualizarNombre(int $id, string $nombre): bool
    {
        $lista = $this->find($id);
        if (!$lista) {
            throw new Exception('Lista de precios no encontrada.');
        }

        $nombre = trim($nombre);
        if ($nombre === '') {
            throw new Exception('La lista de precios debe tener un nombre.');
        }
        $this->validarNombreUnico($nombre, $id);

        $stmt = $this->db->prepare("UPDATE listas_precios SET nombre = ? WHERE id = ?");
        return $stmt->execute([$nombre, $id]);
    }

    /**
     * Productos activos con el precio efectivo de la lista. Si el producto no
     * tiene precio cargado en la lista se muestra su precio de venta.
     */
    public function productosConPrecio(int $listaId): array
    {
        $lista = $this->find($listaId);
        if (!$lista) {
            return [];
        }

        $precio = (int)$lista['es_base'] === 1
            ? 'p.precio_venta'
            : 'COALESCE(d.precio, p.precio_venta)';

        $stmt = $this->db->prepare(
            "SELECT p.id, p.nombre, p.sku, p.precio_venta,
                    {$precio} AS precio,
                    d.precio AS precio_lista
             FROM productos p
             LEFT JOIN listas_precios_detalle d
                    ON d.lista_precio_id = ? AND d.producto_id = p.id
             WHERE p.activo = 1
             ORDER BY p.nombre"
        );
        $stmt->execute([$listaId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mapa producto_id => precio efectivo, para el formulario de presupuesto.
     */
    public function preciosMapa(int $listaId): array
    {
        $mapa = [];
        foreach ($this->productosConPrecio($listaId) as $fila) {
            $mapa[(string)$fila['id']] = $fila['precio'];
        }
        return $mapa;
    }

    /**
     * Guarda los precios editados de una lista.
     * En la lista base actualiza productos.precio_venta; en las demas hace
     * upsert en listas_precios_detalle.
     *
     * @param array<int|string, mixed> $precios producto_id => precio
     */
    public function guardarPrecios(int $listaId, array $precios): int
    {
        $lista = $this->find($listaId);
        if (!$lista) {
            throw new Exception('Lista de precios no encontrada.');
        }

        $esBase = (int)$lista['es_base'] === 1;
        $usuarioId = (int)($_SESSION['user_id'] ?? 0);
        $cot = (float)DocumentoBimonetario::cotizacion()['valor'];
        if ($cot <= 0) { $cot = 1; }

        $this->db->beginTransaction();
        try {
            $guardados = 0;

            if ($esBase) {
                $stmt = $this->db->prepare(
                    "UPDATE productos
                     SET precio_venta = ?, last_user_updated = ?,
                         precio_venta_ars = ?, precio_venta_usd = ?,
                         cotizacion_actualizacion = ?, precio_actualizado_at = NOW()
                     WHERE id = ? AND activo = 1"
                );
            } else {
                $stmt = $this->db->prepare(
                    "INSERT INTO listas_precios_detalle
                        (lista_precio_id, producto_id, precio, moneda_codigo, cotizacion, precio_ars, precio_usd)
                     VALUES (?, ?, ?, 'ARS', ?, ?, ?)
                     ON DUPLICATE KEY UPDATE
                        precio = VALUES(precio),
                        moneda_codigo = VALUES(moneda_codigo),
                        cotizacion = VALUES(cotizacion),
                        precio_ars = VALUES(precio_ars),
                        precio_usd = VALUES(precio_usd)"
                );
            }

            foreach ($precios as $productoId => $precio) {
                $productoId = (int)$productoId;
                if ($productoId <= 0 || !is_numeric($precio)) {
                    continue;
                }

                $precio = round((float)$precio, 2);
                if ($precio < 0) {
                    $precio = 0;
                }

                if ($esBase) {
                    $stmt->execute([$precio, $usuarioId, $precio, round($precio / $cot, 2), $cot, $productoId]);
                } else {
                    $stmt->execute([$listaId, $productoId, $precio, $cot, $precio, round($precio / $cot, 2)]);
                }
                $guardados++;
            }

            $this->db->prepare("UPDATE listas_precios SET updated_at = NOW() WHERE id = ?")
                ->execute([$listaId]);

            $this->db->commit();
            return $guardados;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Baja logica de una lista, salvo la base. Los presupuestos que la usaron
     * conservan su lista_precio_id y sus precios ya guardados.
     */
    public function eliminar(int $id): bool
    {
        $lista = $this->find($id);
        if (!$lista) {
            return false;
        }
        if ((int)$lista['es_base'] === 1) {
            throw new Exception('La lista base no se puede eliminar.');
        }

        $stmt = $this->db->prepare("UPDATE listas_precios SET activo = 0 WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    private function validarNombreUnico(string $nombre, ?int $exceptoId = null): void
    {
        $sql = "SELECT id FROM listas_precios
                WHERE activo = 1 AND LOWER(nombre) = LOWER(?)";
        $params = [$nombre];

        if ($exceptoId !== null) {
            $sql .= " AND id <> ?";
            $params[] = $exceptoId;
        }

        $sql .= " LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        if ($stmt->fetchColumn() !== false) {
            throw new Exception("Ya existe una lista de precios con el nombre '{$nombre}'.");
        }
    }
}
