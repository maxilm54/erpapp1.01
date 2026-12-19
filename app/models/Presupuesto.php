<?php

use Dompdf\Dompdf;
use Dompdf\Options;

require_once BASE_PATH . '/app/models/Producto.php';
require_once BASE_PATH . '/app/models/Materiaprima.php';
require_once BASE_PATH . '/app/models/Numerador.php';
require_once BASE_PATH . '/app/models/Cliente.php';
require_once BASE_PATH . '/app/models/Configuracion.php';
require_once BASE_PATH . '/app/models/Campopersonalizado.php';
require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';
require_once BASE_PATH . '/app/helpers/FiscalVenta.php';
require_once BASE_PATH . '/app/services/FiscalService.php';

class Presupuesto extends Model
{
    protected string $table = 'presupuestos';

    /**
     * Resuelve el producto de una linea segun el nomenclador del cliente:
     *  - Producto existente + cliente con nomenclador => variante (SKU_BASE-nomenclador),
     *    creada si todavia no existe.
     *  - Producto libre a crear + checkbox aplicar_nomenclador => se crea con
     *    sufijo en el SKU (LIBRE-XXXX-nomenclador).
     * Si la configuracion usar_nomenclador esta apagada o el cliente no tiene
     * nomenclador, la linea queda como viene.
     */
    private function resolverNomencladorLinea(array $item, ?int $productoId, int $clienteId): ?int
    {
        $config = new Configuracion();
        if (!$config->activa('usar_nomenclador', true)) {
            return $productoId;
        }

        $nomenclador = (new Cliente())->nomencladorDe($clienteId);
        if ($nomenclador === null) {
            return $productoId;
        }

        $producto = new Producto();

        // Producto existente: usar/crear la variante del cliente
        if ($productoId !== null) {
            return $producto->crearVarianteCliente($productoId, $nomenclador);
        }

        // Producto libre marcado para crearse, con el checkbox del nomenclador
        $descripcion = trim((string)($item['descripcion'] ?? ''));
        if ($descripcion !== '' && !empty($item['crear_producto']) && !empty($item['aplicar_nomenclador'])) {
            $productoId = $producto->crearDesdeLinea(
                $descripcion,
                (float)($item['precio'] ?? 0),
                1,
                $nomenclador
            );
        }

        return $productoId;
    }

    public function all(): array
    {
        return $this->db->query(
            "SELECT pr.*, c.razon_social,
                    (SELECT np.id
                     FROM notas_pedido np
                     WHERE np.presupuesto_id = pr.id
                       AND np.estado <> 'ANULADA'
                     ORDER BY np.id DESC
                     LIMIT 1) AS nota_pedido_id
             FROM presupuestos pr
             JOIN clientes c ON c.id = pr.cliente_id
             ORDER BY pr.created_at DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT pr.*, c.razon_social,
                    (SELECT np.id
                     FROM notas_pedido np
                     WHERE np.presupuesto_id = pr.id
                       AND np.estado <> 'ANULADA'
                     ORDER BY np.id DESC
                     LIMIT 1) AS nota_pedido_id
             FROM presupuestos pr
             JOIN clientes c ON c.id = pr.cliente_id
             WHERE pr.id = ?"
        );
        $stmt->execute([$id]);
        $pr = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pr) return null;

        $pr['detalle'] = $this->detalle($id);
        return $pr;
    }

    public function detalle(int $id): array
    {
        $stmt = $this->db->prepare(
            "SELECT d.*, COALESCE(p.nombre, mp.nombre, d.descripcion) AS nombre,
                    COALESCE(p.unidad_medida, mp.id_unidadmedida) AS unidad_medida,
                    um.nombre AS nombre_medida
             FROM presupuestos_detalle d
             LEFT JOIN productos p ON p.id = d.producto_id
             LEFT JOIN materias_primas mp ON mp.id = d.materia_prima_id
             LEFT JOIN unidad_medida um ON um.id_medida = COALESCE(p.unidad_medida, mp.id_unidadmedida)
             WHERE d.presupuesto_id = ?
             ORDER BY d.id"
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data): int
    {
        if (!empty($data['items_mp']) && !(new Configuracion())->activa('usar_venta_mp', false)) {
            throw new Exception('La venta de materias primas no está habilitada en Configuraciones.');
        }

        $cot = DocumentoBimonetario::cotizacion($data['cotizacion'] ?? null);
        $items = $this->prepararItems($data);
        $definicionesFiscales = FiscalVenta::resolverDefiniciones($data, 'PRESUPUESTO', null);
        $calc = DocumentoBimonetario::calcular(array_column($items, 'item'), $cot['valor'], false, [], [
            'definiciones' => $definicionesFiscales,
        ]);

        if (empty($calc['lineas'])) {
            throw new Exception('El presupuesto no tiene lineas validas.');
        }

        $this->db->beginTransaction();

        try {
            $cab = DocumentoBimonetario::columnasCabecera($calc['totales'], 'ARS', $cot);
            $fiscal = new FiscalService();
            $fiscal->marcarInterno($cab, 'P');
            $num = (new Numerador())->siguienteConFormato('PRESUPUESTO');
            $cab['punto_venta'] = $num['punto_venta'];
            $cab['numero_comprobante'] = $num['formateado'];

            $stmt = $this->db->prepare(
                "INSERT INTO presupuestos
                    (cliente_id, usuario_id, observaciones, fecha_entrega, vencimiento, lista_precio_id,
                     moneda_codigo, cotizacion, cotizacion_id, total_ars, total_usd,
                     total_neto_ars, total_neto_usd, total_iva_ars, total_iva_usd,
                     total_percepciones_ars, total_percepciones_usd, total_retenciones_ars, total_retenciones_usd,
                     tipo_comprobante_id, letra, codigo_afip, estado_fiscal,
                     punto_venta, numero_comprobante)
                 VALUES
                    (:c, :u, :obs, :fe, :v, :lista,
                     :moneda, :cot, :cot_id, :t_ars, :t_usd,
                     :tn_ars, :tn_usd, :ti_ars, :ti_usd,
                     :tp_ars, :tp_usd, :tr_ars, :tr_usd,
                     :tipo_id, :letra, :codigo_afip, :estado_fiscal,
                     :punto_venta, :numero_comprobante)"
            );
            $stmt->execute([
                ':c' => $data['cliente_id'],
                ':u' => $_SESSION['user_id'],
                ':obs' => $data['observaciones'] ?? '',
                ':fe' => $data['fecha_entrega'] ?? null,
                ':v' => $data['vencimiento'] ?? null,
                ':lista' => !empty($data['lista_precio_id']) ? (int)$data['lista_precio_id'] : null,
                ':moneda' => $cab['moneda_codigo'],
                ':cot' => $cot['valor'],
                ':cot_id' => $cot['id'] ?: null,
                ':t_ars' => $cab['total_ars'],
                ':t_usd' => $cab['total_usd'],
                ':tn_ars' => $cab['total_neto_ars'],
                ':tn_usd' => $cab['total_neto_usd'],
                ':ti_ars' => $cab['total_iva_ars'],
                ':ti_usd' => $cab['total_iva_usd'],
                ':tp_ars' => $cab['total_percepciones_ars'],
                ':tp_usd' => $cab['total_percepciones_usd'],
                ':tr_ars' => $cab['total_retenciones_ars'],
                ':tr_usd' => $cab['total_retenciones_usd'],
                ':tipo_id' => $cab['tipo_comprobante_id'],
                ':letra' => $cab['letra'],
                ':codigo_afip' => $cab['codigo_afip'],
                ':estado_fiscal' => $cab['estado_fiscal'],
                ':punto_venta' => $cab['punto_venta'],
                ':numero_comprobante' => $cab['numero_comprobante'],
            ]);

            $presupuestoId = (int)$this->db->lastInsertId();

            foreach ($items as $i => $row) {
                $this->insertarDetalle($presupuestoId, $row, $calc['lineas'][$i], $cot);
            }

            FiscalVenta::persistirTributos('PRESUPUESTO', $presupuestoId, $calc['tributos'] ?? []);

            $this->db->commit();
            $_SESSION['success'] = "Presupuesto creado correctamente.";
            return $presupuestoId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(int $id, array $data): bool
    {
        if (!empty($data['items_mp']) && !(new Configuracion())->activa('usar_venta_mp', false)) {
            throw new Exception('La venta de materias primas no está habilitada en Configuraciones.');
        }

        $cot = DocumentoBimonetario::cotizacion($data['cotizacion'] ?? null);
        $items = $this->prepararItems($data);
        $definicionesFiscales = FiscalVenta::resolverDefiniciones($data, 'PRESUPUESTO', (int)$id);
        $calc = DocumentoBimonetario::calcular(array_column($items, 'item'), $cot['valor'], false, [], [
            'definiciones' => $definicionesFiscales,
        ]);

        if (empty($calc['lineas'])) {
            throw new Exception('El presupuesto no tiene lineas validas.');
        }

        $this->db->beginTransaction();

        try {
            $stmtEstado = $this->db->prepare(
                "SELECT estado FROM presupuestos WHERE id = ? FOR UPDATE"
            );
            $stmtEstado->execute([$id]);
            $estadoActual = $stmtEstado->fetchColumn();
            if ($estadoActual === false) {
                throw new Exception('Presupuesto no encontrado.');
            }
            if ($estadoActual !== 'BORRADOR') {
                throw new Exception('Solo se pueden editar presupuestos en borrador.');
            }

            $cab = DocumentoBimonetario::columnasCabecera($calc['totales'], 'ARS', $cot);
            $fiscal = new FiscalService();
            $fiscal->marcarInterno($cab, 'P');

            $this->db->prepare(
                "UPDATE presupuestos
                 SET cliente_id = ?, observaciones = ?, fecha_entrega = ?, vencimiento = ?, lista_precio_id = ?,
                     moneda_codigo = ?, cotizacion = ?, cotizacion_id = ?,
                     total_ars = ?, total_usd = ?, total_neto_ars = ?, total_neto_usd = ?,
                     total_iva_ars = ?, total_iva_usd = ?, total_percepciones_ars = ?, total_percepciones_usd = ?,
                     total_retenciones_ars = ?, total_retenciones_usd = ?,
                     tipo_comprobante_id = ?, letra = ?, codigo_afip = ?, estado_fiscal = ?
                 WHERE id = ? AND estado = 'BORRADOR'"
            )->execute([
                $data['cliente_id'],
                $data['observaciones'] ?? '',
                $data['fecha_entrega'] ?? null,
                $data['vencimiento'] ?? null,
                !empty($data['lista_precio_id']) ? (int)$data['lista_precio_id'] : null,
                $cab['moneda_codigo'], $cot['valor'], $cot['id'] ?: null,
                $cab['total_ars'], $cab['total_usd'], $cab['total_neto_ars'], $cab['total_neto_usd'],
                $cab['total_iva_ars'], $cab['total_iva_usd'],
                $cab['total_percepciones_ars'], $cab['total_percepciones_usd'],
                $cab['total_retenciones_ars'], $cab['total_retenciones_usd'],
                $cab['tipo_comprobante_id'], $cab['letra'], $cab['codigo_afip'], $cab['estado_fiscal'],
                $id
            ]);

            $this->db->prepare(
                "DELETE FROM presupuestos_detalle WHERE presupuesto_id = ?"
            )->execute([$id]);

            foreach ($items as $i => $row) {
                $this->insertarDetalle($id, $row, $calc['lineas'][$i], $cot);
            }

            FiscalVenta::persistirTributos('PRESUPUESTO', $id, $calc['tributos'] ?? []);

            $this->db->commit();
            $_SESSION['success'] = "Presupuesto actualizado correctamente.";
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Normaliza las lineas del POST (productos, libres y MP) y resuelve
     * nomenclador / productos libres. Se ejecuta dentro de la transaccion.
     */
    private function prepararItems(array $data): array
    {
        $items = [];
        $cacheProductos = [];
        $cacheMp = [];

        foreach (($data['items'] ?? []) as $item) {
            $cantidad = Dinero::normalizar((string)($item['cantidad'] ?? '0'));
            if (bccomp($cantidad, '0', 6) <= 0) {
                continue;
            }

            $productoId = !empty($item['producto_id']) ? (int)$item['producto_id'] : null;
            $descripcion = mb_substr(trim((string)($item['descripcion'] ?? '')), 0, 255);
            $productoId = $this->resolverNomencladorLinea($item, $productoId, (int)$data['cliente_id']);

            $fiscal = null;
            if ($productoId) {
                if (!array_key_exists($productoId, $cacheProductos)) {
                    $cacheProductos[$productoId] = (new Producto())->datosFacturacion($productoId);
                }
                $fiscal = $cacheProductos[$productoId];
            }

            $precioRaw = $item['precio'] ?? null;
            if (($precioRaw === null || trim((string)$precioRaw) === '') && $fiscal) {
                $precioRaw = $fiscal['precio_venta'] ?? '0';
            }
            $precio = Dinero::normalizar((string)($precioRaw ?? '0'));

            if ($productoId === null && $descripcion !== '' && !empty($item['crear_producto'])) {
                $productoId = (new Producto())->crearDesdeLinea($descripcion, (float)$precio);
                $descripcion = null;
            }
            if ($productoId === null && $descripcion === '') {
                continue;
            }

            $recetaId = null;
            if ($productoId === null && !empty($item['receta_id']) && (int)$item['receta_id'] > 0) {
                $recetaId = $this->recetaLibreValida((int)$item['receta_id']);
            }

            $moneda = $item['moneda_codigo'] ?? null;
            if ($moneda === null || trim((string)$moneda) === '') {
                $moneda = $fiscal['moneda_venta_codigo'] ?? 'ARS';
            }
            $alicuota = $item['alicuota_iva'] ?? null;
            if ($alicuota === null || trim((string)$alicuota) === '') {
                $alicuota = $fiscal['alicuota_iva'] ?? '0';
            }
            $tratamientoIva = $item['tratamiento_iva'] ?? ($fiscal['tratamiento_iva'] ?? null);

            $items[] = [
                'tipo' => 'producto',
                'producto_id' => $productoId,
                'materia_prima_id' => null,
                'receta_id' => $recetaId,
                'descripcion' => $productoId === null ? $descripcion : null,
                'cantidad' => $cantidad,
                'precio' => $precio,
                'item' => [
                    'cantidad' => $cantidad,
                    'precio' => $precio,
                    'moneda_codigo' => DocumentoBimonetario::moneda((string)$moneda),
                    'cotizacion' => $item['cotizacion'] ?? null,
                    'alicuota_iva' => $alicuota,
                    'tratamiento_iva' => $tratamientoIva,
                    'descuento_pct' => $item['descuento_pct'] ?? '0',
                ],
            ];
        }

        foreach (($data['items_mp'] ?? []) as $item) {
            $cantidad = Dinero::normalizar((string)($item['cantidad'] ?? '0'));
            $mpId = !empty($item['materia_prima_id']) ? (int)$item['materia_prima_id'] : 0;
            if (bccomp($cantidad, '0', 6) <= 0 || $mpId <= 0) {
                continue;
            }

            if (!array_key_exists($mpId, $cacheMp)) {
                $cacheMp[$mpId] = (new MateriaPrima())->datosFacturacion($mpId);
            }
            $fiscalMp = $cacheMp[$mpId];

            $precioRaw = $item['precio'] ?? null;
            if (($precioRaw === null || trim((string)$precioRaw) === '') && $fiscalMp) {
                $precioRaw = $fiscalMp['precio_actual'] ?? '0';
            }
            $precio = Dinero::normalizar((string)($precioRaw ?? '0'));

            $moneda = $item['moneda_codigo'] ?? null;
            if ($moneda === null || trim((string)$moneda) === '') {
                $moneda = $fiscalMp['moneda_precio_codigo'] ?? 'ARS';
            }
            $alicuota = $item['alicuota_iva'] ?? null;
            if ($alicuota === null || trim((string)$alicuota) === '') {
                $alicuota = $fiscalMp['alicuota_iva'] ?? '0';
            }
            $tratamientoIva = $item['tratamiento_iva'] ?? ($fiscalMp['tratamiento_iva'] ?? null);

            $items[] = [
                'tipo' => 'mp',
                'producto_id' => null,
                'materia_prima_id' => $mpId,
                'receta_id' => null,
                'descripcion' => null,
                'cantidad' => $cantidad,
                'precio' => $precio,
                'item' => [
                    'cantidad' => $cantidad,
                    'precio' => $precio,
                    'moneda_codigo' => DocumentoBimonetario::moneda((string)$moneda),
                    'cotizacion' => $item['cotizacion'] ?? null,
                    'alicuota_iva' => $alicuota,
                    'tratamiento_iva' => $tratamientoIva,
                    'descuento_pct' => $item['descuento_pct'] ?? '0',
                ],
            ];
        }

        return $items;
    }

    private function insertarDetalle(int $presupuestoId, array $row, array $linea, array $cot): void
    {
        $this->db->prepare(
            "INSERT INTO presupuestos_detalle
                (presupuesto_id, producto_id, materia_prima_id, receta_id, descripcion, cantidad, precio,
                 moneda_codigo, cotizacion, cotizacion_id, precio_ars, precio_usd,
                 importe_ars, importe_usd, alicuota_iva, tratamiento_iva, iva_ars, iva_usd, descuento_pct)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        )->execute([
            $presupuestoId,
            $row['producto_id'],
            $row['materia_prima_id'],
            $row['receta_id'],
            $row['descripcion'],
            $row['cantidad'],
            $row['precio'],
            $linea['moneda_codigo'],
            $linea['cotizacion'],
            $cot['id'] ?: null,
            $linea['precio_ars'],
            $linea['precio_usd'],
            $linea['importe_ars'],
            $linea['importe_usd'],
            $linea['alicuota_iva'],
            $linea['tratamiento_iva'] ?? 'GRAVADO',
            $linea['iva_ars'],
            $linea['iva_usd'],
            $linea['descuento_pct'] ?? '0',
        ]);
    }

    public function aprobar(int $id): void
    {
        $this->db->prepare(
            "UPDATE presupuestos
             SET estado = 'APROBADO',
                 aprobado_at = COALESCE(aprobado_at, NOW())
             WHERE id = ? AND estado = 'BORRADOR'"
        )->execute([$id]);
    }

    /**
     * Actualiza solo el vencimiento, mientras el presupuesto esta en BORRADOR.
     * Una vez aprobado no se puede tocar.
     */
    public function actualizarVencimiento(int $id, ?string $vencimiento): bool
    {
        $stmt = $this->db->prepare(
            "SELECT estado FROM presupuestos WHERE id = ?"
        );
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() !== 'BORRADOR') {
            return false;
        }

        $upd = $this->db->prepare(
            "UPDATE presupuestos
             SET vencimiento = ?
             WHERE id = ? AND estado = 'BORRADOR'"
        );
        $upd->execute([$vencimiento, $id]);

        if ($upd->rowCount() === 0) {
            // Puede ser que el valor no haya cambiado o que el estado cambio.
            $stmt->execute([$id]);
            return $stmt->fetchColumn() === 'BORRADOR';
        }

        return true;
    }

    /**
     * Anula el presupuesto. Queda el registro y no se puede revertir.
     * Si tiene una NP asociada, primero hay que anular la NP: eso libera el
     * presupuesto (pre_asign = LIBRE) y recien despues se puede anular.
     * Devuelve false si ya estaba anulado o no existe.
     */
    public function anular(int $id): bool
    {
        $npId = $this->getNotaPedidoActivaByPresupuesto($id);
        if ($npId > 0) {
            throw new Exception(
                'El presupuesto tiene la Nota de Pedido #' . $npId
                . ' asociada. Primero anule la NP; eso libera el presupuesto y después podrá anularlo. '
                . 'Si la NP está remitida por completo no se puede anular: genere una devolución.'
            );
        }

        $stmt = $this->db->prepare(
            "UPDATE presupuestos
             SET estado = 'ANULADO', pre_asign = 'ANULADO'
             WHERE id = ? AND estado <> 'ANULADO'"
        );
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    public function getByCliente($clienteId)
    {
        $sql = "SELECT id, DATE(created_at) AS fecha 
                FROM presupuestos 
                WHERE cliente_id = ? 
                AND estado = 'APROBADO'
                AND pre_asign = 'LIBRE'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$clienteId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function findWithDetalle(int $id): ?array
    {
        // Cabecera
        $stmt = $this->db->prepare("
            SELECT p.id, p.cliente_id, p.created_at, p.fecha_entrega,
                   p.moneda_codigo, p.cotizacion, p.total_ars, p.total_usd,
                   p.total_neto_ars, p.total_neto_usd, p.total_iva_ars, p.total_iva_usd,
                   p.letra, p.codigo_afip, p.estado_fiscal
            FROM presupuestos p
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $presupuesto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$presupuesto) {
            return null;
        }

        // Detalle
        $stmt = $this->db->prepare("
            SELECT 
                d.id,
                d.producto_id,
                d.receta_id,
                d.descripcion,
                d.materia_prima_id,
                COALESCE(pr.nombre, mp.nombre, d.descripcion) AS nombre,
                COALESCE(pr.unidad_medida, mp.id_unidadmedida) AS unidad_medida,
                um.nombre AS nombre_medida,
                d.cantidad,
                d.precio,
                d.moneda_codigo,
                d.cotizacion,
                d.precio_ars,
                d.precio_usd,
                d.importe_ars,
                d.importe_usd,
                d.alicuota_iva,
                d.tratamiento_iva,
                d.iva_ars,
                d.iva_usd
            FROM presupuestos_detalle d
            LEFT JOIN productos pr ON pr.id = d.producto_id
            LEFT JOIN materias_primas mp ON mp.id = d.materia_prima_id
            LEFT JOIN unidad_medida um ON um.id_medida = COALESCE(pr.unidad_medida, mp.id_unidadmedida)
            WHERE d.presupuesto_id = ?
            ORDER BY d.id
        ");
        $stmt->execute([$id]);
        $presupuesto['detalle'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $presupuesto;
    }

    public function marcarAsignado(int $id): void
    {
        $this->db->prepare("
            UPDATE presupuestos
            SET pre_asign = 'ASIGNADO'
            WHERE id = ?
        ")->execute([$id]);
    }

    public function getNotaPedidoByPresupuesto(int $id)
    {
        $stmt = $this->db->prepare("
            SELECT id
            FROM notas_pedido
            WHERE presupuesto_id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetchColumn();
    }

    /**
     * NP activa (no anulada) asociada al presupuesto, o 0 si no hay.
     */
    public function getNotaPedidoActivaByPresupuesto(int $id): int
    {
        $stmt = $this->db->prepare("
            SELECT id
            FROM notas_pedido
            WHERE presupuesto_id = ?
              AND estado <> 'ANULADA'
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmt->execute([$id]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Convierte una linea libre de un presupuesto en un producto real y la vincula.
     * Retorna el ID del producto creado.
     */
    public function agregarProductoADetalle(int $presupuestoId, int $detalleId): int
    {
        $stmt = $this->db->prepare(
            "SELECT id, producto_id, materia_prima_id, descripcion, precio
             FROM presupuestos_detalle
             WHERE id = ? AND presupuesto_id = ?"
        );
        $stmt->execute([$detalleId, $presupuestoId]);
        $linea = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$linea) {
            throw new Exception('La linea no pertenece a este presupuesto.');
        }
        if (!empty($linea['materia_prima_id'])) {
            throw new Exception('La linea es una materia prima y no se puede convertir en producto.');
        }
        if (!empty($linea['producto_id'])) {
            throw new Exception('La linea ya tiene un producto asociado.');
        }

        $descripcion = trim((string)$linea['descripcion']);
        if ($descripcion === '') {
            throw new Exception('La linea libre no tiene descripcion.');
        }

        $this->db->beginTransaction();
        try {
            $productoId = (new Producto())->crearDesdeLinea($descripcion, (float)$linea['precio']);

            $this->db->prepare(
                "UPDATE presupuestos_detalle
                 SET producto_id = ?, descripcion = NULL, receta_id = NULL
                 WHERE id = ?"
            )->execute([$productoId, $detalleId]);

            $this->db->commit();
            return $productoId;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Una receta solo puede atarse a una linea libre y debe estar activa.
     * Devuelve el ID validado o null.
     */
    private function recetaLibreValida(int $recetaId): ?int
    {
        $stmt = $this->db->prepare(
            "SELECT id FROM recetas
             WHERE id = ? AND producto_id IS NULL AND activa = '1'"
        );
        $stmt->execute([$recetaId]);
        return $stmt->fetchColumn() !== false ? $recetaId : null;
    }

    /**
     * Linea de detalle con los datos de su presupuesto, para crearle una
     * receta libre desde el modulo de recetas.
     */
    public function detalleLinea(int $detalleId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT d.*, pr.estado AS presupuesto_estado, pr.cliente_id
            FROM presupuestos_detalle d
            JOIN presupuestos pr ON pr.id = d.presupuesto_id
            WHERE d.id = ?
        ");
        $stmt->execute([$detalleId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Ata una receta libre a una linea del presupuesto.
     */
    public function vincularReceta(int $detalleId, int $recetaId): void
    {
        $this->db->prepare(
            "UPDATE presupuestos_detalle
             SET receta_id = ?
             WHERE id = ? AND producto_id IS NULL AND materia_prima_id IS NULL"
        )->execute([$recetaId, $detalleId]);
    }

    private function renderPdfHtml(int $id): string
    {
        $stmt = $this->db->prepare("
            SELECT p.id, p.created_at, p.observaciones, p.estado, p.fecha_entrega, p.vencimiento,
                p.moneda_codigo, p.cotizacion, p.total_ars, p.total_usd,
                p.total_neto_ars, p.total_neto_usd, p.total_iva_ars, p.total_iva_usd,
                p.letra, p.codigo_afip, p.estado_fiscal,
                c.razon_social AS cliente, c.direccion, c.cuit
            FROM presupuestos p
            LEFT JOIN clientes c ON c.id = p.cliente_id
            WHERE p.id = ?
        ");
        $stmt->execute([$id]);
        $presupuesto = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$presupuesto) {
            throw new Exception('Presupuesto no encontrado');
        }

        $stmt = $this->db->prepare("
            SELECT d.cantidad, d.precio, d.moneda_codigo, d.cotizacion,
                   d.precio_ars, d.precio_usd, d.importe_ars, d.importe_usd,
                   d.alicuota_iva, d.tratamiento_iva, d.iva_ars, d.iva_usd,
                   COALESCE(pr.nombre, mp.nombre, d.descripcion) AS nombre
            FROM presupuestos_detalle d
            LEFT JOIN productos pr ON pr.id = d.producto_id
            LEFT JOIN materias_primas mp ON mp.id = d.materia_prima_id
            WHERE d.presupuesto_id = ?
            ORDER BY d.id
        ");
        $stmt->execute([$id]);
        $presupuesto['detalle'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Campos personalizados con valores (para el PDF)
        $presupuesto['campos_personalizados'] = (new Campopersonalizado())->valoresVisibles('PRESUPUESTO', (int)$id);

        $empresa = ['nombre'=>'', 'cuit'=>'', 'email'=>'', 'telefono'=>'', 'direccion'=>'', 'logo'=>''];
        $logo = '';
        try {
            $masterDb = Database::getMaster();
            $tenantId = Auth::getTenantId();
            // Aseguramos que el tenant_id sea el correcto
            if (!$tenantId) {
                error_log('[PDF Presupuesto] tenantId invalido: ' . var_export($tenantId, true));
            }
            $empRow = $masterDb->query("SELECT id, nombre, cuit, email, telefono, direccion, logo FROM tenants WHERE id = " . (int)$tenantId)->fetch(PDO::FETCH_ASSOC);
            if ($empRow) {
                $empresa['nombre']    = $empRow['nombre'] ?? 'Empresa';
                $empresa['cuit']      = $empRow['cuit'] ?? '';
                $empresa['email']     = $empRow['email'] ?? '';
                $empresa['telefono']  = $empRow['telefono'] ?? '';
                $empresa['direccion'] = $empRow['direccion'] ?? '';
                if (!empty($empRow['logo'])) {
                    $logoFile = BASE_PATH . "/public/uploads/img_config/empresa_{$empRow['id']}/{$empRow['logo']}";
                    if (file_exists($logoFile)) {
                        $logo = 'data:image/png;base64,' . base64_encode(file_get_contents($logoFile));
                        $empresa['logo'] = $logo;
                    }
                }
            } else {
                error_log('[PDF Presupuesto] No se encontro tenant id=' . $tenantId);
            }
        } catch (Exception $e) {
            error_log("[PDF Presupuesto] Error cargando empresa: " . $e->getMessage());
        }

        ob_start();
        require BASE_PATH . '/app/views/pdf/presupuesto.php';
        return ob_get_clean();
    }

    public function generarYGuardarPdf(int $id): string
    {
        $html = $this->renderPdfHtml($id);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        $output = $dompdf->output();

        $dir = empresaStoragePath("presupuestos");
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = sprintf('presupuesto_%09d.pdf', $id);
        $path = "$dir/$filename";

        file_put_contents($path, $output);

        $this->db->prepare("
            UPDATE presupuestos SET pdf_path = ? WHERE id = ?
        ")->execute([$path, $id]);

        return $path;
    }

    /**
     * Presupuestos con fecha de entrega comprometida que vencen dentro de N dias
     * (o ya vencidos) y que todavia no fueron avisados hoy. Lo usa el cron
     * app/helpers/notificar_entregas.php. Solo se avisan presupuestos vivos que
     * todavia no derivaron en NP (pre_asign LIBRE): la entrega la sigue la NP.
     */
    public function pendientesAvisoEntrega(int $dias = 7, bool $ignorarAviso = false): array
    {
        $dias = max(0, $dias);
        $filtroAviso = $ignorarAviso
            ? ''
            : 'AND (pr.aviso_entrega_at IS NULL OR DATE(pr.aviso_entrega_at) < CURDATE())';

        return $this->db->query("
            SELECT pr.id, pr.fecha_entrega, pr.estado,
                   DATEDIFF(pr.fecha_entrega, CURDATE()) AS dias_restantes,
                   c.razon_social
            FROM presupuestos pr
            JOIN clientes c ON c.id = pr.cliente_id
            WHERE pr.fecha_entrega IS NOT NULL
              AND pr.estado IN ('BORRADOR','APROBADO')
              AND pr.pre_asign = 'LIBRE'
              AND pr.fecha_entrega <= DATE_ADD(CURDATE(), INTERVAL {$dias} DAY)
              {$filtroAviso}
            ORDER BY pr.fecha_entrega ASC, pr.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Marca los presupuestos avisados para no repetir el mail el mismo dia.
     */
    public function marcarAvisadosEntrega(array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("UPDATE presupuestos SET aviso_entrega_at = NOW() WHERE id IN ({$placeholders})");
        $stmt->execute($ids);
    }
}