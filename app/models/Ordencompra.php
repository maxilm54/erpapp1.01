<?php
use Dompdf\Dompdf;
use Dompdf\Options;

require_once BASE_PATH . '/app/helpers/DocumentoBimonetario.php';
require_once BASE_PATH . '/app/models/Moneda.php';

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
        $cot = DocumentoBimonetario::cotizacion($data['cotizacion'] ?? null);
        $stmt = $this->db->prepare(
            "INSERT INTO ordenes_compra
                (proveedor_id, observaciones, usuario_id, fecha_entrega,
                 moneda_codigo, cotizacion, cotizacion_id, total_ars, total_usd)
             VALUES (:p, :obs, :u, :fe, 'ARS', :cot, :cot_id, 0, 0)"
        );
        $stmt->execute([
            'p' => $data['proveedor_id'],
            'obs' => $data['observaciones'] ?? null,
            'u' => $data['usuario_id'],
            'fe' => $data['fecha_entrega'] ?? null,
            'cot' => $cot['valor'],
            'cot_id' => $cot['id'] ?: null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function addDetalle(
        int $ocId,
        ?int $mpId,
        ?int $productoId,
        float $cantidad,
        float $precioUnitario,
        int $moneda,
        ?float $cotizacion = null,
        float $alicuotaIva = 0
    ): void {
        $monedaModel = new Moneda();
        $monedaCodigo = $monedaModel->codigoDesdeIdLegacy($moneda);

        $cot = $cotizacion !== null && $cotizacion > 0
            ? $cotizacion
            : (float)DocumentoBimonetario::cotizacion()['valor'];
        if ($cot <= 0) { $cot = 1; }

        $precioArs = $monedaCodigo === 'USD' ? $precioUnitario * $cot : $precioUnitario;
        $precioUsd = $monedaCodigo === 'USD' ? $precioUnitario : ($cot > 0 ? $precioUnitario / $cot : 0);
        $importeArs = round($precioArs * $cantidad, 2);
        $importeUsd = round($precioUsd * $cantidad, 2);
        $alicuotaIva = max(0, min(100, $alicuotaIva));
        $ivaArs = round($importeArs * $alicuotaIva / 100, 2);
        $ivaUsd = round($importeUsd * $alicuotaIva / 100, 2);

        $sql = "INSERT INTO ordenes_compra_detalle
             (orden_compra_id, materia_prima_id, producto_id, cantidad, precio_unitario, moneda,
              moneda_codigo, cotizacion, cotizacion_id, precio_unitario_ars, precio_unitario_usd,
              importe_ars, importe_usd, alicuota_iva, iva_ars, iva_usd)
             VALUES (:o, :m, :p, :c, :pre, :mon,
              :moneda_codigo, :cot, :cot_id, :pre_ars, :pre_usd,
              :imp_ars, :imp_usd, :iva, :iva_ars, :iva_usd)";
        $this->db->prepare($sql)->execute([
            'o' => $ocId,
            'm' => $mpId,
            'p' => $productoId,
            'c' => $cantidad,
            'pre' => $precioUnitario,
            'mon' => $moneda,
            'moneda_codigo' => $monedaCodigo,
            'cot' => $cot,
            'cot_id' => null,
            'pre_ars' => $precioArs,
            'pre_usd' => $precioUsd,
            'imp_ars' => $importeArs,
            'imp_usd' => $importeUsd,
            'iva' => $alicuotaIva,
            'iva_ars' => $ivaArs,
            'iva_usd' => $ivaUsd,
        ]);

        $this->recalcularTotales($ocId, $cot);
    }

    private function recalcularTotales(int $ocId, ?float $cotizacion = null): void
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(importe_ars), 0), COALESCE(SUM(importe_usd), 0),
                   COALESCE(SUM(iva_ars), 0), COALESCE(SUM(iva_usd), 0)
            FROM ordenes_compra_detalle
            WHERE orden_compra_id = ?
        ");
        $stmt->execute([$ocId]);
        [$netoArs, $netoUsd, $ivaArs, $ivaUsd] = $stmt->fetch(PDO::FETCH_NUM);
        $ars = round((float)$netoArs + (float)$ivaArs, 2);
        $usd = round((float)$netoUsd + (float)$ivaUsd, 2);

        $cot = $cotizacion;
        if ($cot === null) {
            $stmtCot = $this->db->prepare("SELECT cotizacion FROM ordenes_compra WHERE id = ?");
            $stmtCot->execute([$ocId]);
            $cot = (float)$stmtCot->fetchColumn();
        }
        if ($cot <= 0) { $cot = 1; }

        $this->db->prepare("
            UPDATE ordenes_compra
            SET total_ars = ?, total_usd = ?,
                total_neto_ars = ?, total_neto_usd = ?,
                total_iva_ars = ?, total_iva_usd = ?,
                cotizacion = ?
            WHERE id = ?
        ")->execute([
            $ars, $usd,
            $netoArs, $netoUsd,
            $ivaArs, $ivaUsd,
            $cot, $ocId,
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
    public function renderPdfHtml(int $id): string
    {
        $orden = $this->findWithDetalle($id);
        if (!$orden) {
            throw new Exception('Orden de compra no encontrada.');
        }

        extract($data = ['orden' => $orden]);
        $empresa = loadEmpresaFromDb();
        $logoPath = empresaLogoPath();
        $logo = ($logoPath && file_exists($logoPath))
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : '';

        ob_start();
        require BASE_PATH . '/app/views/pdf/orden_compra.php';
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

        $dir = empresaStoragePath('ordenes_compra');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = sprintf('orden_compra_%09d.pdf', $id);
        $path = $dir . '/' . $filename;
        file_put_contents($path, $dompdf->output());

        return $path;
    }

    //Busca orden de compra con su detalle, pidiendo el id_oc
    public function findWithDetalle(int $id): ?array
    {
        // 1️⃣ CABECERA
        $stmt = $this->db->prepare(
            "SELECT
                oc.*,
                p.razon_social,
                p.email AS proveedor_email,
                p.telefono AS proveedor_telefono,
                p.direccion AS proveedor_direccion,
                p.cuit AS proveedor_cuit,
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
                d.alicuota_iva, d.iva_ars, d.iva_usd, d.moneda_codigo,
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
            GROUP BY d.materia_prima_id, d.producto_id, d.precio_unitario, d.cantidad,
                     d.alicuota_iva, d.iva_ars, d.iva_usd, d.moneda_codigo, mon.simbolo"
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

            $cotInput = $data['cotizacion'] ?? $data['cotizacion_documento'] ?? null;
            $cotData = DocumentoBimonetario::cotizacion($cotInput);
            $cotValor = (float)$cotData['valor'];
            if ($cotValor <= 0) { $cotValor = 1; }

            // 1️⃣ Actualizar cabecera
            $this->db->prepare(
                "UPDATE ordenes_compra
                SET proveedor_id = :p, observaciones = :obs, fecha_entrega = :fe,
                    cotizacion = :cot, cotizacion_id = :cot_id
                WHERE id = :id AND estado = 'PENDIENTE'"
            )->execute([
                'p'  => $data['proveedor_id'],
                'obs' => $data['observaciones'] ?? null,
                'fe' => $data['fecha_entrega'] ?? null,
                'cot' => $cotData['valor'],
                'cot_id' => $cotData['id'] ?: null,
                'id' => $id
            ]);

            // 2️⃣ Borrar detalle actual
            $this->db->prepare(
                "DELETE FROM ordenes_compra_detalle
                WHERE orden_compra_id = ?"
            )->execute([$id]);

            // 3️⃣ Insertar nuevo detalle
            foreach ($data['items'] as $item) {
                $cantidad = (float)($item['cantidad'] ?? 0);
                if ($cantidad <= 0) continue;

                $mpId = !empty($item['materia_prima_id']) ? (int)$item['materia_prima_id'] : null;
                $prodId = !empty($item['producto_id']) ? (int)$item['producto_id'] : null;
                $moneda = is_numeric($item['moneda'] ?? '') ? (int)$item['moneda'] : 4;

                $this->addDetalle(
                    (int)$id,
                    $mpId,
                    $prodId,
                    $cantidad,
                    (float)($item['precio_unitario'] ?? 0),
                    $moneda,
                    $cotValor,
                    (float)($item['alicuota_iva'] ?? 0)
                );
            }

            $this->recalcularTotales((int)$id, $cotValor);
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
