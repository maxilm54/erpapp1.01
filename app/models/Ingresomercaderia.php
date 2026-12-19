<?php

require_once BASE_PATH.'/app/models/Ordencompra.php';
require_once BASE_PATH.'/app/models/Materiaprima.php';
require_once BASE_PATH.'/app/helpers/DocumentoBimonetario.php';
class IngresoMercaderia extends Model
{
    public function all()
    {
        return $this->db->query("
            SELECT i.*, p.razon_social proveedor
            FROM ingresos_mercaderia i
            JOIN proveedores p ON p.id = i.proveedor_id
            ORDER BY i.fecha DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
    // devulevo si o no si existe el remito para el proveedor
    public function findByRemitoProveedor(int $proveedorId, string $remito)
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) as remito_existe FROM ingresos_mercaderia
             WHERE proveedor_id = :p AND remito = :r"
        );
        $stmt->execute([
            'p'=>$proveedorId,
            'r'=>$remito
        ]);
        $existente = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$existente['remito_existe'] > 0;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO ingresos_mercaderia
            (orden_compra_id, proveedor_id, remito, usuario_id)
            VALUES (:o,:p,:r,:u)"
        );
        $stmt->execute([
            'o'=>$data['orden_compra_id'],
            'p'=>$data['proveedor_id'],
            'r'=>$data['remito'],
            'u'=>$data['usuario_id']
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function addDetalle(int $ingresoId, int $mpId, float $cantidad): void
    {
        $this->db->prepare(
            "INSERT INTO ingresos_mercaderia_detalle
             (ingreso_id, materia_prima_id, cantidad)
             VALUES (:i,:m,:c)"
        )->execute([
            'i'=>$ingresoId,
            'm'=>$mpId,
            'c'=>$cantidad
        ]);
    }
    //metodo completo para registrar el ingreso de mercaderia, ya sea Materia o Productos de reventa
    public function registrar(int $orden_id, int $proveedor_id, int $usuario_id, array $data): int
    {
        try {
            $this->db->beginTransaction();
            error_log('Dato del array para que viene del post:'.print_r($data, true).'--'.__FILE__.' - '.__LINE__);
            // 1️⃣ Validar remito único por proveedor, por segunda vez. Seguridad. OK
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM ingresos_mercaderia im
                 JOIN ordenes_compra oc ON oc.id = im.orden_compra_id
                 WHERE oc.proveedor_id = (
                     SELECT proveedor_id FROM ordenes_compra WHERE id = ?
                 )
                 AND im.remito = ?"
            );
            $stmt->execute([$orden_id, $data['remito']]);

            if ($stmt->fetchColumn() > 0) {
                error_log('error creado a proposito para validar el remito exixtente para el proveedor - '.__FILE__.' - '.__LINE__);
                throw new Exception('El número de remito ya fue ingresado para este proveedor. OC: '.$orden_id.', RE: '.$data['remito']);
            }

            // 2️⃣ Insertar cabecera ingreso 
            // buscamos agregar un ingreso para un mismo OC con un numero indicador secuencial
            // voy a tener uno o muchos ingresos de mercaderia para la misma oc, eso no es un problema es una de las tantas formas de trabajo que tienen los clientes.
            $stmt = $this->db->prepare(
                "INSERT INTO ingresos_mercaderia
                    (orden_compra_id, ing_num_indicador, proveedor_id, usuario_id, remito)
                SELECT ?, COALESCE(MAX(ing_num_indicador), 0) + 1, ?, ?, ?
                FROM ingresos_mercaderia
                WHERE orden_compra_id = ?"
            );
            $stmt->execute([$orden_id, $proveedor_id, $usuario_id, $data['remito'], $orden_id]);
            $ingreso_id = (int)$this->db->lastInsertId(); // con este numero de ingreso identifico para agergar el movimiento de stock

            // 3️⃣ Detalle + movimiento de stock
            foreach ($data['items'] as $item) {
                $tipo = $item['tipo'] ?? 'materia_prima';
                $mpId = $item['materia_prima_id'] ?? null;
                $prodId = $item['producto_id'] ?? null;
                $cantidad = (float)$item['cantidad'];

                if ($cantidad <= 0) {
                    continue;
                }

                // La cantidad del ingreso viene en la unidad de COMPRA (kg, barra, rollo...).
                // El movimiento de stock siempre se registra en la unidad de STOCK.
                $cantidadStock = $cantidad;
                if ($tipo === 'materia_prima' && !empty($mpId)) {
                    $mpDatos = (new MateriaPrima())->find((int)$mpId);
                    if ($mpDatos) {
                        $cantidadStock = MateriaPrima::cantidadStockDesdeCompra($mpDatos, $cantidad);
                    }
                }
                
                // Validar faltante según tipo
                if ($tipo === 'materia_prima') {
                    $faltante = $this->faltantePorMateria($orden_id, $mpId);
                } else {
                    $faltante = $this->faltantePorProducto($orden_id, $prodId);
                }
                
                error_log("Validando faltante: tipo=$tipo, id=" . ($mpId ?? $prodId) . ", cantidad=$cantidad, faltante=$faltante -- ".__FILE__.' - '.__LINE__);

                if ($cantidad > $faltante) {
                    error_log("Se intentó ingresar más de la cuenta. No se puede ingresar $cantidad. Faltante: $faltante".__FILE__.' - '.__LINE__);
                    throw new Exception("Error al ingresar mercadería oc: $orden_id. No se puede ingresar $cantidad. Faltante: $faltante");
                }

                // Precio del item: viene del POST o se toma de la OC
                $precioItem = isset($item['precio_unitario']) ? (float)$item['precio_unitario'] : 0;
                $monedaItem = (string)($item['moneda_codigo'] ?? '');
                $cotItem = (float)($item['cotizacion'] ?? 0);
                if ($precioItem <= 0 || $monedaItem === '') {
                    $stmtPrecio = $this->db->prepare("
                        SELECT precio_unitario, moneda, moneda_codigo, cotizacion
                        FROM ordenes_compra_detalle
                        WHERE orden_compra_id = ?
                          AND (materia_prima_id = ? OR producto_id = ?)
                        LIMIT 1
                    ");
                    $stmtPrecio->execute([$orden_id, $mpId, $prodId]);
                    $precioOc = $stmtPrecio->fetch(PDO::FETCH_ASSOC) ?: [];
                    if ($precioItem <= 0) {
                        $precioItem = (float)($precioOc['precio_unitario'] ?? 0);
                    }
                    if ($monedaItem === '') {
                        $monedaItem = (string)($precioOc['moneda_codigo'] ?? '');
                    }
                    if ($cotItem <= 0) {
                        $cotItem = (float)($precioOc['cotizacion'] ?? 0);
                    }
                }
                $monedaItem = DocumentoBimonetario::moneda($monedaItem !== '' ? $monedaItem : 'ARS');
                if ($cotItem <= 0) {
                    $cotItem = (float)DocumentoBimonetario::cotizacion()['valor'];
                }
                if ($cotItem <= 0) { $cotItem = 1; }
                $precioItemArs = $monedaItem === 'USD' ? $precioItem * $cotItem : $precioItem;
                $precioItemUsd = $monedaItem === 'USD' ? $precioItem : ($cotItem > 0 ? $precioItem / $cotItem : 0);
                $importeItemArs = round($precioItemArs * $cantidad, 2);
                $importeItemUsd = round($precioItemUsd * $cantidad, 2);

                // Insertar detalle ingreso (soporta ambos tipos)
                $this->db->prepare(
                    "INSERT INTO ingresos_mercaderia_detalle
                     (ingreso_id, materia_prima_id, producto_id, oc_id, cantidad,
                      moneda_codigo, cotizacion, precio_unitario, precio_unitario_ars, precio_unitario_usd,
                      importe_ars, importe_usd)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                )->execute([
                    $ingreso_id,
                    $mpId,
                    $prodId,
                    $orden_id,
                    $cantidad,
                    $monedaItem, $cotItem, $precioItem,
                    $precioItemArs, $precioItemUsd,
                    $importeItemArs, $importeItemUsd,
                ]);

                // Si controla serie, crear registro individual en tabla series
                $serieId = null;
                if (!empty($item['usa_serie']) && !empty($item['numero_serie'])) {
                    require_once BASE_PATH . '/app/models/Serie.php';
                    $serieModel = new Serie();
                    // Verificar unicidad del número de serie
                    if ($serieModel->existe($item['numero_serie'])) {
                        throw new Exception('El número de serie '.$item['numero_serie'].' ya existe en el sistema.');
                    }
                    $serieId = $serieModel->create([
                        'producto_id' => $prodId,
                        'materia_prima_id' => $mpId,
                        'numero_serie' => $item['numero_serie'],
                        'lote_id' => $item['lote_id'] ?? null,
                        'deposito_id' => $item['deposito_id'] ?? null,
                        'estado' => 'DISPONIBLE',
                        'ingreso_id' => $ingreso_id
                    ]);
                }

                // Insertar movimiento de stock
                $this->db->prepare(
                    "INSERT INTO movimientos_stock
                     (tipo, origen, referencia_id, materia_prima_id, producto_id, deposito_id, lote_id, serie_id, cantidad, motivo, usuario_id, observaciones)
                     VALUES ('ENTRADA', 'OC', ?, ?, ?, ?, ?, ?, ?, 'Ingreso mercadería', ?, 'Ingreso mercadería')"
                )->execute([
                    $ingreso_id,
                    $mpId,
                    $prodId,
                    $item['deposito_id'] ?? null,
                    $item['lote_id'] ?? null,
                    $serieId,
                    $cantidadStock,
                    $usuario_id
                ]);
                
                error_log("Ingreso mercadería: Ingreso #$ingreso_id - Tipo: $tipo - ID: " . ($mpId ?? $prodId) . " - Cantidad compra: $cantidad - Cantidad stock: $cantidadStock -- ".__FILE__.' - '.__LINE__);
            }

            // 4️⃣ Commit
            $this->db->commit();
            $this->actualizarEstadoOrden($orden_id); // aca actiualizo para saber si la orden sigue parcial o se recibio completa
            return $ingreso_id;

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('error de excepcion al insertar movimientos de stock'.$e->getMessage() . ' in ' . __FILE__ . ' on line ' . __LINE__);
            $_SESSION['error'] = 'Error al registrar el ingreso: ' . $e->getMessage();
            header('Location: '.BASE_URL.'/ingresosmercaderia/create/'.$orden_id);
            exit;
        }
    }

    public function findWithDetalle($id)
    {
        // 1️⃣ Cabecera del ingreso
        $stmt = $this->db->prepare("
            SELECT i.*, p.razon_social AS proveedor
            FROM ingresos_mercaderia i
            JOIN proveedores p ON p.id = i.proveedor_id
            JOIN ordenes_compra oc ON oc.id = i.orden_compra_id
            WHERE i.id = ?
        ");
        $stmt->execute([$id]);
        $ingreso = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$ingreso) {
            return null;
        }

        // 2️⃣ Detalle con control de pedida / ingresada / faltante
        $stmt = $this->db->prepare("
            SELECT 
                COALESCE(mp.nombre, pr.nombre) AS nombre,
                COALESCE(umc_mp.nombre, um_mp.nombre, um_pr.nombre) AS nombre_medida,
                MAX(d.cantidad) AS pedida,
                idt.materia_prima_id,
                idt.producto_id,
                SUM(idt.cantidad) AS ingresada,
                (MAX(d.cantidad) - SUM(idt.cantidad)) AS faltante
            FROM ingresos_mercaderia_detalle idt
            JOIN ordenes_compra_detalle d ON d.orden_compra_id = idt.oc_id
                AND (d.materia_prima_id = idt.materia_prima_id OR d.producto_id = idt.producto_id)
            LEFT JOIN materias_primas mp ON mp.id = idt.materia_prima_id
            LEFT JOIN unidad_medida umc_mp ON umc_mp.id_medida = mp.id_unidadcompra
            LEFT JOIN unidad_medida um_mp ON um_mp.id_medida = mp.id_unidadmedida
            LEFT JOIN productos pr ON pr.id = idt.producto_id
            LEFT JOIN unidad_medida um_pr ON um_pr.id_medida = pr.unidad_medida
            WHERE idt.ingreso_id = ?
            GROUP BY idt.materia_prima_id, idt.producto_id
        ");
        $stmt->execute([$id]);

        $ingreso['detalle'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $ingreso;
    }

    private function actualizarEstadoOrden($orden_id)
    {
        // Estado por LINEA, no por total global: la OC queda RECIBIDA solo cuando
        // todas sus lineas tienen lo pedido ingresado. Antes se sumaban todos los
        // ingresos contra el total de la OC (y el JOIN multiplicaba el total por
        // la cantidad de lineas), lo que marcaba RECIBIDA con ingresos parciales.
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*)
                FROM ordenes_compra_detalle d
                WHERE d.orden_compra_id = ?
                  AND d.cantidad > COALESCE((
                      SELECT SUM(idt.cantidad)
                      FROM ingresos_mercaderia_detalle idt
                      WHERE idt.oc_id = d.orden_compra_id
                        AND (
                            (idt.materia_prima_id IS NOT NULL AND idt.materia_prima_id = d.materia_prima_id)
                            OR (idt.producto_id IS NOT NULL AND idt.producto_id = d.producto_id)
                        )
                  ), 0)
            ");
            $stmt->execute([$orden_id]);
            $lineasConFaltante = (int)$stmt->fetchColumn();

            if ($lineasConFaltante === 0) {
                $this->db->prepare(
                    "UPDATE ordenes_compra SET estado = 'RECIBIDA' WHERE id = ?"
                )->execute([$orden_id]);
            } else {
                $this->db->prepare(
                    "UPDATE ordenes_compra SET estado = 'PARCIAL' WHERE id = ?"
                )->execute([$orden_id]);
            }
            error_log("Actualizando estado orden #$orden_id: $lineasConFaltante linea(s) con faltante");
        } catch (Exception $e) {
            error_log('Error actualizando estado de OC ' . $orden_id . ': ' . $e->getMessage());
        }
    }

    public function historicoIngresosPorOrden(int $ordenCompraId, int $ingreso_num): array
    { // en esta consulta traigo todos los ingresos anteriores a este numero de ingreso para mostrar en el detalle del ingreso actual
        $stmt = $this->db->prepare("
            SELECT items.id AS item_id,
                   items.nombre AS item_nombre,
                   COALESCE(SUM(ing_det.cantidad), 0) AS total_cantidad
            FROM (
                SELECT id, nombre FROM materias_primas
                UNION ALL
                SELECT id, nombre FROM productos
            ) AS items
            LEFT JOIN ingresos_mercaderia_detalle ing_det 
                ON (ing_det.materia_prima_id = items.id OR ing_det.producto_id = items.id)
                AND ing_det.oc_id = ?
            LEFT JOIN ingresos_mercaderia ing_cab ON ing_cab.id = ing_det.ingreso_id
            WHERE ing_cab.ing_num_indicador < ?
            GROUP BY items.id, items.nombre
        ");
        $stmt->execute([$ordenCompraId, $ingreso_num]);
        $faltantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return $faltantes;
    }
    //funcion que devuleve el faltante de ingreso de cada MP en una OC
    public function faltantePorMateria(int $ocId, int $mpId): float
    {
        
        try {
            $stmt = $this->db->prepare("
            SELECT
                d.cantidad - COALESCE(SUM(idt.cantidad),0) AS faltante
            FROM ordenes_compra_detalle d
            LEFT JOIN ingresos_mercaderia i
                ON i.orden_compra_id = d.orden_compra_id
            LEFT JOIN ingresos_mercaderia_detalle idt
                ON idt.ingreso_id = i.id
                AND idt.materia_prima_id = d.materia_prima_id
            WHERE d.orden_compra_id = ?
            AND d.materia_prima_id = ?
            GROUP BY d.cantidad
        ");
        $stmt->execute([$ocId, $mpId]);

        return (float)($stmt->fetchColumn() ?? 0); // retorno 0 si no hay mercaderia
        } catch (Exception $e) {
            error_log('error al obtener falantes de materia prima en IngresoMercaderia::faltantePorMateria - ' . $e->getMessage() . ' in ' . __FILE__ . ' on line ' . __LINE__);
            
            return 0;
        }
    }

    public function faltantePorProducto(int $ocId, int $prodId): float
    {
        try {
            $stmt = $this->db->prepare("
            SELECT
                d.cantidad - COALESCE(SUM(idt.cantidad),0) AS faltante
            FROM ordenes_compra_detalle d
            LEFT JOIN ingresos_mercaderia i
                ON i.orden_compra_id = d.orden_compra_id
            LEFT JOIN ingresos_mercaderia_detalle idt
                ON idt.ingreso_id = i.id
                AND idt.producto_id = d.producto_id
            WHERE d.orden_compra_id = ?
            AND d.producto_id = ?
            GROUP BY d.cantidad
        ");
            $stmt->execute([$ocId, $prodId]);

            return (float)($stmt->fetchColumn() ?? 0);
        } catch (Exception $e) {
            error_log('error al obtener faltantes de producto en IngresoMercaderia::faltantePorProducto - ' . $e->getMessage() . ' in ' . __FILE__ . ' on line ' . __LINE__);
            return 0;
        }
    }

    public function historialPorOrden(): array
    {
        $stmt = $this->db->prepare("
            SELECT 
                i.id,
                i.fecha,
                i.remito,
                u.nombre AS usuario,
                COALESCE(mp.nombre, pr.nombre) AS item_nombre,
                d.materia_prima_id,
                d.producto_id,
                idt.cantidad
            FROM ingresos_mercaderia i
            JOIN ingresos_mercaderia_detalle idt ON idt.ingreso_id = i.id
            JOIN users u ON u.id = i.usuario_id
            LEFT JOIN materias_primas mp ON mp.id = idt.materia_prima_id
            LEFT JOIN productos pr ON pr.id = idt.producto_id
            LEFT JOIN ordenes_compra_detalle d ON d.id = idt.oc_id
            ORDER BY i.fecha DESC, i.id DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
