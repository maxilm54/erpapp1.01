<?php

class OrdenCompra extends Model
{
    protected string $table = 'ordenes_compra';
    public function all()
    {
        $stmt = $this->db->query(
            "SELECT oc.*,
                    COALESCE(p.razon_social, CONCAT('Proveedor #', COALESCE(oc.proveedor_id, 0))) AS razon_social
             FROM ordenes_compra oc
             LEFT JOIN proveedores p ON p.id = oc.proveedor_id
             ORDER BY oc.created_at DESC"
        );
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            if (empty($row['id'])) {
                $row['id'] = $row['id_orden_compra']
                    ?? $row['id_oc']
                    ?? $row['orden_compra_id']
                    ?? $row['id_orden']
                    ?? $row['id_ordencompra']
                    ?? $row['orden_id']
                    ?? null;
            }
        }
        unset($row);

        return $rows;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO ordenes_compra (proveedor_id, observaciones, usuario_id, fecha_entrega)
             VALUES (:p, :obs, :u, :fe)"
        );
        $stmt->execute([
            'p' => $data['proveedor_id'],
            'obs' => $data['observaciones'] ?? null,
            'u' => $data['usuario_id'],
            'fe' => $data['fecha_entrega'] ?? null
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function addDetalle(int $ocId, ?int $mpId, ?int $productoId, float $cantidad, float $precioUnitario, int $moneda): void
    {
        $sql = "INSERT INTO ordenes_compra_detalle
             (orden_compra_id, materia_prima_id, producto_id, cantidad, precio_unitario, moneda)
             VALUES (:o, :m, :p, :c, :pre, :mon)";
        $this->db->prepare($sql)->execute([
            'o' => $ocId,
            'm' => $mpId,
            'p' => $productoId,
            'c' => $cantidad,
            'pre' => $precioUnitario,
            'mon' => $moneda
        ]);
    }

    public function find(int $id)
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM ordenes_compra WHERE id = :id"
        );
        $stmt->execute(['id'=>$id]);
        return $stmt->fetch();
    }

    public function detalle(int $id): array
    {
        $stmt = $this->db->prepare(
            "SELECT d.*, mp.nombre, mp.id_unidadmedida
             FROM ordenes_compra_detalle d
             JOIN materias_primas mp ON mp.id = d.materia_prima_id
             WHERE d.orden_compra_id = :id"
        );
        $stmt->execute(['id'=>$id]);
        return $stmt->fetchAll();
    }

    public function aprobar(int $id, int $usuarioId): void
    {
        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $stmt = $this->db->prepare(
                "SELECT estado FROM ordenes_compra WHERE id = ? FOR UPDATE"
            );
            $stmt->execute([$id]);
            $estado = $stmt->fetchColumn();

            if ($estado === false) {
                throw new Exception('La orden de compra no existe.');
            }
            if ($estado !== 'PENDIENTE') {
                throw new Exception('Solo se pueden aprobar órdenes pendientes (estado actual: ' . $estado . ').');
            }

            $this->db->prepare(
                "UPDATE ordenes_compra
                 SET estado = 'APROBADA', aprobada_at = ?, aprobado_por = ?
                 WHERE id = ?"
            )->execute([date('Y-m-d H:i:s'), $usuarioId, $id]);

            if (!$inTransaction) {
                $this->db->commit();
            }
        } catch (Exception $e) {
            if (!$inTransaction) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
    //Busca orden de compra con su detalle, pidiendo el id_oc
    public function findWithDetalle(int $id): ?array
    {
        // 1️⃣ CABECERA
        $stmt = $this->db->prepare(
            "SELECT
                oc.*,
                p.razon_social,
                up.nombre AS aprobado_por_nombre
            FROM ordenes_compra oc
            JOIN proveedores p ON p.id = oc.proveedor_id
            LEFT JOIN users up ON up.id = oc.aprobado_por
            WHERE oc.id = ?"
        );
        $stmt->execute([$id]);
        $orden = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$orden) {
            return null;
        }

        // 2️⃣ DETALLE con recibidas / faltantes
        $stmt = $this->db->prepare(
            "SELECT 
                d.materia_prima_id,
                d.producto_id,
                d.precio_unitario,
                mon.simbolo AS moneda,
                COALESCE(mp.nombre, pr.nombre) AS nombre,
                COALESCE(mp.id_unidadmedida, pr.unidad_medida) AS id_unidadmedida,
                COALESCE(mp.id_unidadcompra, pr.unidad_medida) AS id_unidadcompra,
                COALESCE(mp.factor_conversion, 1) AS factor_conversion,
                COALESCE(umc_mp.nombre, um_mp.nombre, um_pr.nombre) AS nombre_medida,
                um_mp.nombre AS nombre_medida_stock,
                COALESCE(mp.usa_serie, pr.usa_serie, 0) AS usa_serie,
                COALESCE(mp.usa_lote, pr.usa_lote, 0) AS usa_lote,
                d.cantidad AS pedida,
                COALESCE(SUM(idt.cantidad), 0) AS recibida,
                (d.cantidad - COALESCE(SUM(idt.cantidad), 0)) AS faltante,
                CASE 
                    WHEN d.producto_id IS NOT NULL THEN 'producto'
                    ELSE 'materia_prima'
                END AS tipo
            FROM ordenes_compra_detalle d
            LEFT JOIN materias_primas mp ON mp.id = d.materia_prima_id
            LEFT JOIN unidad_medida um_mp ON um_mp.id_medida = mp.id_unidadmedida
            LEFT JOIN unidad_medida umc_mp ON umc_mp.id_medida = mp.id_unidadcompra
            LEFT JOIN productos pr ON pr.id = d.producto_id
            LEFT JOIN unidad_medida um_pr ON um_pr.id_medida = pr.unidad_medida
            LEFT JOIN ingresos_mercaderia i ON i.orden_compra_id = d.orden_compra_id
            LEFT JOIN ingresos_mercaderia_detalle idt ON idt.ingreso_id = i.id
                AND (idt.materia_prima_id = d.materia_prima_id OR idt.producto_id = d.producto_id)
            LEFT JOIN monedas mon ON mon.id_moned = d.moneda
            WHERE d.orden_compra_id = ?
            GROUP BY d.materia_prima_id, d.producto_id, d.precio_unitario, d.cantidad"
        );
        $stmt->execute([$id]);
        $orden['detalle'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // el retorno es $orden y $orden['detalle']
        return $orden;
    }
    public function update(int $id, array $data): bool
    {
        try {
            $this->db->beginTransaction();

            // 1️⃣ Actualizar cabecera
            $this->db->prepare(
                "UPDATE ordenes_compra
                SET proveedor_id = :p, observaciones = :obs, fecha_entrega = :fe
                WHERE id = :id AND estado = 'PENDIENTE'"
            )->execute([
                'p'  => $data['proveedor_id'],
                'obs' => $data['observaciones'] ?? null,
                'fe' => $data['fecha_entrega'] ?? null,
                'id' => $id
            ]);

            // 2️⃣ Borrar detalle actual
            $this->db->prepare(
                "DELETE FROM ordenes_compra_detalle
                WHERE orden_compra_id = ?"
            )->execute([$id]);

            // 3️⃣ Insertar nuevo detalle
            foreach ($data['items'] as $item) {
                if ($item['cantidad'] <= 0) continue;

                $mpId = !empty($item['materia_prima_id']) ? $item['materia_prima_id'] : null;
                $prodId = !empty($item['producto_id']) ? $item['producto_id'] : null;

                $this->db->prepare(
                    "INSERT INTO ordenes_compra_detalle
                    (orden_compra_id, materia_prima_id, producto_id, cantidad, precio_unitario, moneda)
                    VALUES (:id, :mp, :prod, :cant, :pre, :mon)"
                )->execute([
                    'id' => $id,
                    'mp' => $mpId,
                    'prod' => $prodId,
                    'cant' => $item['cantidad'],
                    'pre' => $item['precio_unitario'] ?? 0,
                    'mon' => $item['moneda'] ?? 1
                ]);
            }

            $this->db->commit();
            return true;

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('Error al actualizar OC: '.$e->getMessage().'-'.__FILE__.'-'.__LINE__);
            die('Error al actualizar OC: '.$e->getMessage());
        }
    }

    public function materiasPrimas(): array
    {
        return $this->db
            ->query("SELECT id, nombre FROM materias_primas ORDER BY nombre")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function proveedores(): array
    {
        return $this->db
            ->query("SELECT id, razon_social FROM proveedores ORDER BY razon_social")
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    public function anular(int $id): void
    {
        $this->db->prepare(
            "UPDATE ordenes_compra
             SET estado = 'ANULADA'
             WHERE id = :id"
        )->execute(['id'=>$id]);
    }

    public function calcularStockProyectado(int $materiaId) {
        try {
            $stmt = $this->db->prepare("
                    SELECT
                        mp.stock_actual,

                        IFNULL((
                            SELECT SUM(r.cantidad)
                            FROM reservas_materia_prima r
                            WHERE r.materia_prima_id = mp.id
                            AND r.estado = 'RESERVADO'
                        ),0) AS reservado,

                        IFNULL((
                            SELECT SUM(ocd.cantidad * CASE
                                WHEN mp2.id_unidadcompra IS NOT NULL
                                 AND mp2.id_unidadcompra <> mp2.id_unidadmedida
                                 AND mp2.factor_conversion > 0
                                THEN mp2.factor_conversion
                                ELSE 1
                            END)
                            FROM ordenes_compra_detalle ocd
                            JOIN ordenes_compra oc
                                ON oc.id = ocd.orden_compra_id
                            JOIN materias_primas mp2
                                ON mp2.id = ocd.materia_prima_id
                            WHERE ocd.materia_prima_id = mp.id
                            AND oc.estado IN ('BORRADOR','PENDIENTE')
                        ),0) AS en_compra

                    FROM materias_primas mp
                    WHERE mp.id = ?
                ");
                $stmt->execute([$materiaId]);
                $stockData = $stmt->fetch(PDO::FETCH_ASSOC);
                return $stockData;
        } catch (Exception $e) {
            error_log('Error al calcular el sotck proyectado: '.$e->getMessage().'-'.__FILE__.'-'.__LINE__);
        }

    }

    public function ocExistente(int $mp_id){
        error_log('funcion ocExistente con mp: '.$mp_id.' ok'.'-'.__FILE__.'-'.__LINE__);
        $stmt = $this->db->prepare("
                        SELECT oc.id
                        FROM ordenes_compra oc
                        LEFT JOIN ordenes_compra_detalle ocd ON ocd.orden_compra_id=oc.id
                        WHERE oc.estado IN ('BORRADOR','PENDIENTE') AND ocd.materia_prima_id=?
                        ORDER BY id DESC
                        LIMIT 1
                    ");
        $stmt->execute([$mp_id]);
        $ocExistente = $stmt->fetch(PDO::FETCH_COLUMN);
        error_log('funcion ocExistente devuelve: '.print_r($ocExistente,true).'-'.__FILE__.'-'.__LINE__);
        return (int)$ocExistente;
    }

    public function crearOc(){ //funcion para crear una cabecera de un oc desde el controloador que es llamado para crear OC desde faltantes
        try{
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("
                                INSERT INTO ordenes_compra
                                (proveedor_id, estado, usuario_id, created_at)
                                VALUES (0, 'PENDIENTE', ?, NOW())
                            ");
            $stmt->execute([$_SESSION['user_id']]);
            $ordenCompraId = $this->db->lastInsertId(); // devuelvo el id de una oc que no existia y se creo nueva
            $this->db->commit();
            error_log('Funcion crearoc desde faltantes devuelve id de oc nueva: '.$ordenCompraId.'-'.__FILE__.'-'.__LINE__);
            return (int)$ordenCompraId;
        }catch(Exception $e){
            $this->db->rollBack();
            error_log('Error al crear la cabecera de OC para ordenes automaticas al momento de generar produccion, '.$e->getMessage().'-'.__FILE__.'-'.__LINE__);
            return (int)0;
        }
    }

    public function updateMpOc(int $id_oc, int $id_mp, $cant_add): void{
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare("
                            UPDATE ordenes_compra_detalle
                            SET cantidad = cantidad + ?
                            WHERE orden_compra_id = ? and materia_prima_id =?
                            ");
            $stmt->execute([$cant_add,$id_oc,$id_mp]);
            $this->db->commit();
            error_log('Funcion actualizar cant de mp '.$id_mp.' en oc '.$id_oc.', desde proceso oc faltantes'.'-'.__FILE__.'-'.__LINE__);
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('Error al actualizar la cantidad de una mp existente en una oc(proceso desde creacion con faltantes), '.$e->getMessage().'-'.__FILE__.'-'.__LINE__);
        }
    }

    public function addMpOc($id_oc,$id_mp,$cant_add): void{
        try {
            $this->db->beginTransaction();
            $stmt=$this->db->prepare("SELECT MAX(id) FROM ordenes_produccion");
            $stmt->execute();
            $oc_id=(int) $stmt->fetch(PDO::FETCH_COLUMN);
            $oc_id ++;
            $stmt = $this->db->prepare("
                        INSERT INTO ordenes_compra_detalle
                        (orden_compra_id, materia_prima_id, cantidad, precio_unitario, moneda,referencia_oc,referencia_id)
                        VALUES (?, ?, ?, 0, 4,'STOCK_OP',?)
                    ");
            $stmt->execute([$id_oc,$id_mp,$cant_add,$oc_id]);
            $this->db->commit();
            error_log('Funcion actualizar cant de mp '.$id_mp.' en oc '.$id_oc.', desde proceso oc faltantes'.'-'.__FILE__.'-'.__LINE__);
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('Error al agregar la cantidad de una mp en una oc(proceso desde creacion con faltantes), '.$e->getMessage().'-'.__FILE__.'-'.__LINE__);
        }

    }

    /**
     * Ordenes de compra con fecha de entrega comprometida que vencen dentro de N dias
     * (o ya vencidas) y que todavia no fueron avisadas hoy. Lo usa el cron
     * app/helpers/notificar_entregas.php. Solo ordenes vivas que no se recibieron
     * por completo y no estan anuladas.
     */
    public function pendientesAvisoEntrega(int $dias = 7, bool $ignorarAviso = false): array
    {
        $dias = max(0, $dias);
        $filtroAviso = $ignorarAviso
            ? ''
            : 'AND (oc.aviso_entrega_at IS NULL OR DATE(oc.aviso_entrega_at) < CURDATE())';

        return $this->db->query("
            SELECT oc.id, oc.fecha_entrega, oc.estado,
                   DATEDIFF(oc.fecha_entrega, CURDATE()) AS dias_restantes,
                   p.razon_social
            FROM ordenes_compra oc
            JOIN proveedores p ON p.id = oc.proveedor_id
            WHERE oc.fecha_entrega IS NOT NULL
              AND oc.estado IN ('PENDIENTE','APROBADA','PARCIAL')
              AND oc.fecha_entrega <= DATE_ADD(CURDATE(), INTERVAL {$dias} DAY)
              {$filtroAviso}
            ORDER BY oc.fecha_entrega ASC, oc.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Marca las ordenes de compra avisadas para no repetir el mail el mismo dia.
     */
    public function marcarAvisadosEntrega(array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (empty($ids)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("UPDATE ordenes_compra SET aviso_entrega_at = NOW() WHERE id IN ({$placeholders})");
        $stmt->execute($ids);
    }

}
