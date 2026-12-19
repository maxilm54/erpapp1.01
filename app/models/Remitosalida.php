<?php
    use Dompdf\Dompdf;
    use Dompdf\Options;
require_once BASE_PATH.'/app/models/Cuentacorrientecliente.php';
require_once BASE_PATH.'/app/models/Numerador.php';
require_once BASE_PATH.'/app/models/Deposito.php';
require_once BASE_PATH.'/app/models/Reservaproductonp.php';
require_once BASE_PATH.'/app/models/Configuracion.php';
require_once BASE_PATH.'/app/helpers/AsientoAutomatico.php';
require_once BASE_PATH.'/app/helpers/DocumentoBimonetario.php';
require_once BASE_PATH.'/app/helpers/FiscalVenta.php';
class RemitoSalida extends Model
{
    protected string $table = 'remitos_salida';


    public function generarPdf(int $remitoId): void // esta funcion genera y descarga el pdf automaticamente y queda obsoleta
    {
        // Traer datos completos del remito
        $stmt = $this->db->prepare("
            SELECT r.id, r.observaciones,
                c.razon_social AS cliente,
                c.direccion, c.cuit,r.numero,r.created_at
            FROM remitos_salida r
            JOIN notas_pedido np ON np.id = r.nota_pedido_id
            JOIN clientes c ON c.id = np.cliente_id
            WHERE r.id = ?
        ");
        $stmt->execute([$remitoId]);
        $remito = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$remito) {
            throw new Exception('Remito no encontrado');
        }

        $stmt = $this->db->prepare("
            SELECT d.cantidad, d.precio_unitario, COALESCE(p.nombre, mp.nombre, d.descripcion) AS nombre
            FROM remitos_salida_detalle d
            LEFT JOIN productos p ON p.id = d.producto_id
            LEFT JOIN materias_primas mp ON mp.id = d.materia_prima_id
            WHERE d.remito_id = ?
        ");
        $stmt->execute([$remitoId]);
        $remito['detalle'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $logoPath = empresaLogoPath();

        if ($logoPath && file_exists($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
        } else {
            $logoBase64 = '';
        }
        // Render HTML
        ob_start();
        $logo = $logoBase64;
        $empresa = ['nombre'=>'', 'cuit'=>'', 'email'=>'', 'telefono'=>'', 'direccion'=>''];
        try {
            $masterDb = Database::getMaster();
            $empRow = $masterDb->query("SELECT nombre, cuit, email, telefono, direccion FROM tenants WHERE id = " . (int)(Auth::getTenantId() ?? 0))->fetch(PDO::FETCH_ASSOC);
            if ($empRow) $empresa = $empRow;
        } catch (Exception $e) {}
        require BASE_PATH.'/app/views/pdf/remito_salida.php';
        $html = ob_get_clean();

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true); // 🔴 OBLIGATORIO

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        // Descargar automáticamente
        $dompdf->stream(
            'remito_'.$remitoId.'.pdf',
            ['Attachment' => true]
        );
        exit;
    }
    private function renderPdfHtml(int $remitoId): string
    {
        // Cabecera (soporta remitos con o sin NP)
        $stmt = $this->db->prepare("
            SELECT r.id, r.created_at, r.observaciones, r.numero, r.pdf_path,
                r.moneda_codigo, r.cotizacion, r.total_ars, r.total_usd,
                r.letra, r.codigo_afip, r.estado_fiscal,
                COALESCE(r.cliente_nombre, c.razon_social) AS cliente,
                COALESCE(r.cliente_direccion, c.direccion) AS direccion,
                COALESCE(r.cliente_cuit, c.cuit) AS cuit
            FROM remitos_salida r
            LEFT JOIN notas_pedido np ON np.id = r.nota_pedido_id
            LEFT JOIN clientes c ON c.id = r.cliente_id OR (np.id IS NOT NULL AND c.id = np.cliente_id)
            WHERE r.id = ?
        ");
        $stmt->execute([$remitoId]);
        $remito = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$remito) {
            throw new Exception('Remito no encontrado');
        }

        // Detalle (soporta items sin producto)
        $stmt = $this->db->prepare("
            SELECT d.cantidad, d.precio_unitario, d.descripcion,
                   d.moneda_codigo, d.cotizacion, d.precio_unitario_ars, d.precio_unitario_usd,
                   d.importe_ars, d.importe_usd,
                   d.alicuota_iva, d.iva_ars, d.iva_usd,
                   COALESCE(p.nombre, mp.nombre, d.descripcion) AS nombre
            FROM remitos_salida_detalle d
            LEFT JOIN productos p ON p.id = d.producto_id
            LEFT JOIN materias_primas mp ON mp.id = d.materia_prima_id
            WHERE d.remito_id = ?
        ");
        $stmt->execute([$remitoId]);
        $detalle = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $remito['detalle'] = $detalle;

        // Campos personalizados con valores (para el PDF)
        require_once BASE_PATH . '/app/models/Campopersonalizado.php';
        $remito['campos_personalizados'] = (new Campopersonalizado())->valoresVisibles('REMITO_SALIDA', (int)$remitoId);

        // Cargar empresa directamente del master DB - sin depender de Auth/tenant
        $empresa = ['nombre'=>'', 'cuit'=>'', 'email'=>'', 'telefono'=>'', 'direccion'=>'', 'logo'=>'', 'logo_file'=>null];
        $logo = '';
        try {
            $masterDb = Database::getMaster();
            $tenantId = Auth::getTenantId();
            error_log("[PDF Remito] tenantId detectado: " . var_export($tenantId, true));
            
            $empRow = $masterDb->query("SELECT id, nombre, cuit, email, telefono, direccion, logo FROM tenants WHERE id = " . (int)$tenantId)->fetch(PDO::FETCH_ASSOC);
            error_log("[PDF Remito] Datos de tenant: " . var_export($empRow, true));
            
            if ($empRow) {
                $empresa['nombre']    = $empRow['nombre'] ?? 'Empresa';
                $empresa['cuit']      = $empRow['cuit'] ?? '';
                $empresa['email']     = $empRow['email'] ?? '';
                $empresa['telefono']  = $empRow['telefono'] ?? '';
                $empresa['direccion'] = $empRow['direccion'] ?? '';
                $empresa['logo_file'] = $empRow['logo'] ?? null;
                if (!empty($empRow['logo'])) {
                    $logoFile = BASE_PATH . "/public/uploads/img_config/empresa_{$empRow['id']}/{$empRow['logo']}";
                    if (file_exists($logoFile)) {
                        $empresa['logo'] = 'data:image/png;base64,' . base64_encode(file_get_contents($logoFile));
                        $logo = $empresa['logo'];
                    }
                }
            } else {
                error_log("[PDF Remito] No se encontró datos para tenantId: " . var_export($tenantId, true));
            }
            
        } catch (Exception $e) {
            error_log("[PDF] Error cargando empresa: " . $e->getMessage() . " en " . __FILE__ . ":" . __LINE__);
        }

        // Variables disponibles en la vista
        ob_start();
        require BASE_PATH . '/app/views/pdf/remito_salida.php';
        return ob_get_clean();
    }
    public function generarYGuardarPdf(int $remitoId): string
    {
        $html = $this->renderPdfHtml($remitoId);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        $output = $dompdf->output();

        $year = date('Y');
        $month = date('m');
        $dir = empresaStoragePath("remitos/$year/$month");

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = sprintf('remito_%09d.pdf', $remitoId);
        $path = "$dir/$filename";

        file_put_contents($path, $output);

        $hash = hash_file('sha256', $path);

        $this->db->prepare("
            UPDATE remitos_salida
            SET pdf_path = ?, pdf_hash = ?
            WHERE id = ?
        ")->execute([$path, $hash, $remitoId]);

        return $path;
    }


    /**
     * 📋 Listado de remitos (para index)
     */
    public function all(): array
    {
        $sql = "
            SELECT 
                r.id,
                r.nota_pedido_id,
                r.usuario_id,
                r.created_at,
                r.entregado,
                r.entregado_at,
                COALESCE(r.cliente_nombre, c.razon_social) AS cliente,
                u.nombre         AS usuario,
                CASE WHEN r.nota_pedido_id IS NULL THEN 'MANUAL' ELSE 'NP' END AS tipo
            FROM remitos_salida r
            LEFT JOIN notas_pedido np 
                ON np.id = r.nota_pedido_id
            LEFT JOIN clientes c 
                ON c.id = r.cliente_id OR (np.id IS NOT NULL AND c.id = np.cliente_id)
            JOIN users u 
                ON u.id = r.usuario_id
            ORDER BY r.created_at DESC
        ";

        return $this->db
            ->query($sql)
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * 🔍 Buscar remito con detalle (para show)
     */
    public function findWithDetalle(int $id): ?array
    {
        // Cabecera
        $stmt = $this->db->prepare("
            SELECT r.*,c.razon_social AS cliente,u.nombre AS usuario, c.id AS cliente_id
            FROM remitos_salida r
            JOIN notas_pedido np ON np.id = r.nota_pedido_id
            JOIN clientes c      ON c.id = np.cliente_id
            JOIN users u      ON u.id = r.usuario_id
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        $remito = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$remito) {
            return null;
        }

        // Detalle
        $stmt = $this->db->prepare("
            SELECT 
                d.cantidad,
                d.precio_unitario,
                d.producto_id,
                d.materia_prima_id,
                COALESCE(p.nombre, mp.nombre, d.descripcion) AS nombre,
                COALESCE(p.sku, mp.sku) AS sku,
                d.descripcion
            FROM remitos_salida_detalle d
            LEFT JOIN productos p ON p.id = d.producto_id
            LEFT JOIN materias_primas mp ON mp.id = d.materia_prima_id
            WHERE d.remito_id = ?
        ");
        $stmt->execute([$id]);
        $remito['detalle'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $remito;
    }

    /**
     * Stock de un producto en depósitos normales. Excluye el depósito de
     * productos reservados por NP: ese stock no se puede tomar desde un remito
     * manual ni desde el selector general.
     */
    public function stockDisponibleProducto(int $productoId): float
    {
        $reservado = (new Deposito())->getReservadoNp();
        $filtro = '';
        $params = [$productoId];
        if ($reservado) {
            $filtro = ' AND (deposito_id IS NULL OR deposito_id <> ?)';
            $params[] = (int)$reservado['id'];
        }

        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(
                CASE
                    WHEN tipo IN ('ENTRADA','AJUSTE') THEN cantidad
                    WHEN tipo = 'SALIDA' THEN -cantidad
                END
            ),0) AS stock
            FROM movimientos_stock
            WHERE producto_id = ?{$filtro}
        ");
        $stmt->execute($params);
        return (float)$stmt->fetchColumn();
    }

    public function stockDisponibleProductoPorDeposito(int $productoId, int $depositoId): float
    {
        $principalId = (new Deposito())->principalId();
        $filtro = ($depositoId === $principalId)
            ? ' AND (deposito_id = ? OR deposito_id IS NULL)'
            : ' AND deposito_id = ?';

        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(
                CASE
                    WHEN tipo IN ('ENTRADA','AJUSTE') THEN cantidad
                    WHEN tipo = 'SALIDA' THEN -cantidad
                END
            ),0) AS stock
            FROM movimientos_stock
            WHERE producto_id = ?{$filtro}
        ");
        $stmt->execute([$productoId, $depositoId]);
        return (float)$stmt->fetchColumn();
    }

    /**
     * Stock de una materia prima en todos los depositos (sin el deposito de
     * reservas de NP, que solo aplica a productos).
     */
    public function stockDisponibleMateriaPrima(int $materiaPrimaId): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(
                CASE
                    WHEN tipo IN ('ENTRADA','AJUSTE') THEN cantidad
                    WHEN tipo = 'SALIDA' THEN -cantidad
                END
            ),0) AS stock
            FROM movimientos_stock
            WHERE materia_prima_id = ?
        ");
        $stmt->execute([$materiaPrimaId]);
        return (float)$stmt->fetchColumn();
    }

    /**
     * Stock de una materia prima en un deposito concreto.
     */
    public function stockDisponibleMateriaPrimaPorDeposito(int $materiaPrimaId, int $depositoId): float
    {
        $principalId = (new Deposito())->principalId();
        $filtro = ($depositoId === $principalId)
            ? ' AND (deposito_id = ? OR deposito_id IS NULL)'
            : ' AND deposito_id = ?';

        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(
                CASE
                    WHEN tipo IN ('ENTRADA','AJUSTE') THEN cantidad
                    WHEN tipo = 'SALIDA' THEN -cantidad
                END
            ),0) AS stock
            FROM movimientos_stock
            WHERE materia_prima_id = ?{$filtro}
        ");
        $stmt->execute([$materiaPrimaId, $depositoId]);
        return (float)$stmt->fetchColumn();
    }

    /**
     * 📝 Enriquece observaciones con los N° de serie remitidos
     * Formato: "S/N remitidos — Producto: SN001, SN002"
     */
    private function conObservacionesConSeries(array $items, ?string $observaciones, array $itemsMp = []): ?string
    {
        $lineas = [];
        $colecciones = [
            ['items' => $items, 'tipo' => 'producto'],
            ['items' => $itemsMp, 'tipo' => 'materia_prima'],
        ];

        foreach ($colecciones as $coleccion) {
            foreach ($coleccion['items'] as $itemId => $itemValue) {
                if (!is_array($itemValue) || empty($itemValue['series']) || !is_array($itemValue['series'])) {
                    continue;
                }
                $ids = array_values(array_unique(array_filter(array_map('intval', $itemValue['series']))));
                if (!$ids) continue;

                $ph = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $this->db->prepare("SELECT numero_serie FROM series WHERE id IN ($ph) ORDER BY numero_serie");
                $stmt->execute($ids);
                $nums = $stmt->fetchAll(PDO::FETCH_COLUMN);
                if (!$nums) continue;

                $tabla = $coleccion['tipo'] === 'producto' ? 'productos' : 'materias_primas';
                $stmtP = $this->db->prepare("SELECT nombre FROM {$tabla} WHERE id = ?");
                $stmtP->execute([$itemId]);
                $nombre = $stmtP->fetchColumn() ?: "ID $itemId";

                $lineas[] = $nombre . ': ' . implode(', ', $nums);
            }
        }
        if (!$lineas) return $observaciones;

        $texto = "S/N remitidos — " . implode(' | ', $lineas);
        return trim(($observaciones ? $observaciones . "\n" : '') . $texto);
    }

    /**
     * ➕ Crear remito (impacta stock)
     * (lo usará create/store)
     * Se agrega la funcionde cuenta corriente para el manejos del libro de cuentas
     */
    public function create(
        int $notaPedidoId,
        int $usuarioId,
        array $items,
        ?string $observaciones = null,
        array $itemsManuales = [],
        array $itemsMp = [],
        array $opciones = []
        ): int{
        if (!empty($itemsMp) && !(new Configuracion())->activa('usar_venta_mp', false)) {
            throw new Exception('La venta de materias primas no está habilitada en Configuraciones.');
        }

        $cotRemito = DocumentoBimonetario::cotizacion();
        $cotDefault = (float)$cotRemito['valor'];
        if ($cotDefault <= 0) { $cotDefault = 1; }

        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $numero = (new Numerador())->siguiente('REMITO');
            $cc = new CuentaCorrienteCliente();
            $contextoFiscal = FiscalVenta::contextoEmisor();
            $definicionesFiscales = FiscalVenta::resolverDefiniciones(
                $opciones,
                'REMITO_SALIDA',
                null,
                'NOTA_PEDIDO',
                $notaPedidoId
            );

            // Agregar S/N de series seleccionadas a observaciones
            $observaciones = $this->conObservacionesConSeries($items, $observaciones, $itemsMp);

            // 1️⃣ Cabecera
            $stmtLp = $this->db->prepare("SELECT lista_precio_id FROM notas_pedido WHERE id = ?");
            $stmtLp->execute([$notaPedidoId]);
            $listaPrecioNp = $stmtLp->fetchColumn() ?: null;

            $stmt = $this->db->prepare("
                INSERT INTO remitos_salida
                (numero, nota_pedido_id, lista_precio_id, usuario_id, observaciones,
                 moneda_codigo, cotizacion, cotizacion_id, total_ars, total_usd)
                VALUES (?, ?, ?, ?, ?, 'ARS', ?, ?, 0, 0)
            ");
            $stmt->execute([
                $numero, $notaPedidoId, $listaPrecioNp, $usuarioId, $observaciones,
                $cotDefault, $cotRemito['id'] ?: null,
            ]);

            $remitoId = (int)$this->db->lastInsertId();
            error_log('Remito de Salida creado con ID: ' . $remitoId . ' - ' . __FILE__ . ':' . __LINE__);
            $totalRemito = 0;

            // 2️⃣ Detalle + impacto stock
            foreach ($items as $productoId => $itemValue) {
                // Soporta tanto formato simple [id => cantidad] como [id => ['cantidad' => n, 'deposito_id' => n, 'lote_id' => n]]
                $depositoId = null;
                $loteId = null;
                if (is_array($itemValue)) {
                    $cantidad = (float)($itemValue['cantidad'] ?? 0);
                    $depositoId = !empty($itemValue['deposito_id']) ? (int)$itemValue['deposito_id'] : null;
                    $loteId = !empty($itemValue['lote_id']) ? (int)$itemValue['lote_id'] : null;
                } else {
                    $cantidad = (float)$itemValue;
                }
                if ($cantidad <= 0) continue;

                if (!is_numeric($productoId)) {
                    throw new Exception('ID de producto inválido');
                }

                $stmtProd = $this->db->prepare("SELECT nombre, usa_serie, usa_lote, alicuota_iva, tratamiento_iva FROM productos WHERE id = ?");
                $stmtProd->execute([$productoId]);
                $prodDatos = $stmtProd->fetch(PDO::FETCH_ASSOC);
                $nombreProd = $prodDatos['nombre'] ?? "ID: $productoId";
                $usaSerie = (int)($prodDatos['usa_serie'] ?? 0) === 1;
                $usaLote = (int)($prodDatos['usa_lote'] ?? 0) === 1;

                // Prioridad de consumo: primero lo reservado para esta NP en el
                // deposito "Deposito Productos Reservados (NP)"; si no alcanza,
                // el resto sale del deposito elegido en el remito (o el principal).
                $reservaModel = new Reservaproductonp();
                $reservado = $reservaModel->disponible((int)$notaPedidoId, (int)$productoId);
                $depositoReservadoId = $reservado > 0.000001
                    ? $reservaModel->depositoReservadoId()
                    : 0;
                $cantidadReservada = $reservado > 0.000001
                    ? min($cantidad, $reservado)
                    : 0.0;
                $cantidadRestante = $cantidad - $cantidadReservada;

                if ($usaSerie && $cantidadReservada > 0.000001) {
                    throw new Exception(
                        "El producto '$nombreProd' usa series y tiene reservas para la NP. "
                        . 'Libere la reserva o gestione el remito desde el depósito reservado.'
                    );
                }
                if ($usaLote && $cantidadReservada > 0.000001) {
                    throw new Exception(
                        "El producto '$nombreProd' controla lote y tiene reservas para la NP. "
                        . 'Libere la reserva o gestione el remito desde el depósito reservado.'
                    );
                }

                $depositoRestanteId = 0;
                if ($cantidadRestante > 0.000001) {
                    $depositoRestanteId = $depositoId ?: (new Deposito())->principalId();
                    if ($depositoRestanteId <= 0) {
                        throw new Exception("No hay depósito de origen para remitar '$nombreProd'.");
                    }
                    if ($depositoReservadoId > 0 && $depositoRestanteId === $depositoReservadoId) {
                        $depositoRestanteId = (new Deposito())->principalId();
                    }
                }

                // Trazabilidad: si el producto controla serie/lote, el remito debe
                // identificar las unidades o el lote que salen.
                $seriesSeleccionadas = [];
                $seriesData = [];
                if (!$usaSerie && !empty($itemValue['series'])) {
                    throw new Exception("El producto '$nombreProd' no controla serie: no debe enviar series.");
                }
                if ($usaSerie) {
                    if (!empty($itemValue['series']) && is_array($itemValue['series'])) {
                        $seriesSeleccionadas = array_values(array_unique(array_map('intval', $itemValue['series'])));
                    }
                    if (count($seriesSeleccionadas) !== (int)round($cantidad)) {
                        throw new Exception(
                            "El producto '$nombreProd' controla serie: debe seleccionar exactamente "
                            . (int)round($cantidad) . ' número(s) de serie.'
                        );
                    }

                    require_once BASE_PATH . '/app/models/Serie.php';
                    $serieModel = new Serie();
                    $lotesSeries = [];
                    foreach ($seriesSeleccionadas as $serieId) {
                        $serie = $serieModel->find((int)$serieId);
                        if (!$serie || (int)$serie['producto_id'] !== (int)$productoId) {
                            throw new Exception("La serie #$serieId no pertenece al producto '$nombreProd'.");
                        }
                        if (($serie['estado'] ?? '') !== 'DISPONIBLE' || (int)($serie['activo'] ?? 0) !== 1) {
                            throw new Exception("La serie {$serie['numero_serie']} no está disponible.");
                        }
                        if ((int)($serie['deposito_id'] ?? 0) !== (int)$depositoRestanteId) {
                            throw new Exception("La serie {$serie['numero_serie']} no está en el depósito seleccionado.");
                        }
                        if ($usaLote && empty($serie['lote_id'])) {
                            throw new Exception("La serie {$serie['numero_serie']} no tiene lote asignado.");
                        }
                        if (!empty($serie['lote_id'])) {
                            $lotesSeries[] = (int)$serie['lote_id'];
                        }
                        $seriesData[(int)$serieId] = $serie;
                    }
                    $lotesSeries = array_values(array_unique($lotesSeries));
                    $loteId = count($lotesSeries) === 1 ? $lotesSeries[0] : null;
                } elseif ($usaLote) {
                    if (empty($loteId)) {
                        throw new Exception("El producto '$nombreProd' controla lote: debe seleccionar un lote.");
                    }
                    require_once BASE_PATH . '/app/models/Lote.php';
                    $loteModel = new Lote();
                    $lote = $loteModel->find((int)$loteId);
                    if (!$lote || (int)$lote['producto_id'] !== (int)$productoId || (int)($lote['activo'] ?? 1) !== 1) {
                        throw new Exception("El lote seleccionado no pertenece al producto '$nombreProd'.");
                    }
                    $stockLote = $loteModel->stockProductoPorLote((int)$productoId, (int)$loteId, (int)$depositoRestanteId);
                    if ($stockLote + 0.0005 < $cantidadRestante) {
                        throw new Exception(
                            "El lote seleccionado no tiene stock suficiente para '$nombreProd'. "
                            . 'Disponible: ' . number_format($stockLote, 2)
                            . ', solicitado: ' . number_format($cantidadRestante, 2)
                        );
                    }
                }

                if ($cantidadReservada > 0.000001) {
                    $stockReservado = $this->stockDisponibleProductoPorDeposito($productoId, $depositoReservadoId);
                    if ($stockReservado + 0.0005 < $cantidadReservada) {
                        throw new Exception(
                            "La reserva de la NP para '$nombreProd' no tiene stock suficiente "
                            . 'en el depósito reservado. Disponible: ' . number_format($stockReservado, 2)
                            . ', reservado: ' . number_format($cantidadReservada, 2)
                        );
                    }
                }

                if ($cantidadRestante > 0.000001) {
                    $stockRestante = $this->stockDisponibleProductoPorDeposito($productoId, $depositoRestanteId);
                    if ($stockRestante + 0.0005 < $cantidadRestante) {
                        throw new Exception(
                            "Stock insuficiente para '$nombreProd' en el depósito seleccionado. "
                            . 'Disponible: ' . number_format($stockRestante, 2)
                            . ', solicitado: ' . number_format($cantidadRestante, 2)
                        );
                    }
                }

                // Detalle
                $this->db->prepare("
                    INSERT INTO remitos_salida_detalle
                    (remito_id, producto_id, cantidad, precio_unitario,
                     moneda_codigo, cotizacion, cotizacion_id,
                     precio_unitario_ars, precio_unitario_usd, importe_ars, importe_usd,
                     alicuota_iva, iva_ars, iva_usd)
                    VALUES (?, ?, ?, ?, 'ARS', 1, NULL, 0, 0, 0, 0, 0, 0, 0)
                ")->execute([
                    $remitoId,
                    $productoId,
                    $cantidad,
                    0 // Se actualizará con el precio de la NP a continuación
                ]);

                // Traer el valor del producto en esa NP (incluye moneda/cotizacion)
                $npdata = (new CuentaCorrienteCliente())->datonp($notaPedidoId, $productoId);
                $cliente_id = $npdata['cliente_id'];
                $precio = (float)$npdata['precio'];
                $monedaLinea = strtoupper((string)($npdata['moneda_codigo'] ?? 'ARS'));
                $cotLinea = (float)($npdata['cotizacion'] ?? 1);
                if ($cotLinea <= 0) { $cotLinea = 1; }

                $precioArs = isset($npdata['precio_ars']) && (float)$npdata['precio_ars'] != 0.0
                    ? (float)$npdata['precio_ars']
                    : ($monedaLinea === 'USD' ? $precio * $cotLinea : $precio);
                $precioUsd = isset($npdata['precio_usd']) && (float)$npdata['precio_usd'] != 0.0
                    ? (float)$npdata['precio_usd']
                    : ($monedaLinea === 'USD' ? $precio : ($cotLinea > 0 ? $precio / $cotLinea : 0));

                $subtotalUsd = round($precioUsd * $cantidad, 2);
                $subtotalArs = round($precioArs * $cantidad, 2);
                $subtotal = $subtotalArs;
                $efProd = FiscalVenta::efectivoLinea(
                    $npdata['alicuota_iva'] ?? 0,
                    $npdata['tratamiento_iva'] ?? ($prodDatos['tratamiento_iva'] ?? null),
                    $contextoFiscal
                );
                $alicuotaIva = (float)$efProd['alicuota_iva'];
                $tratamientoIva = $efProd['tratamiento_iva'];
                $ivaArs = round($subtotalArs * $alicuotaIva / 100, 2);
                $ivaUsd = round($subtotalUsd * $alicuotaIva / 100, 2);
                $totalLineaArs = round($subtotalArs + $ivaArs, 2);
                $totalLineaUsd = round($subtotalUsd + $ivaUsd, 2);

                // Obtener nombre del cliente para ctacte (soporta cliente ocasional 9999)
                $stmtCli = $this->db->prepare("SELECT razon_social FROM clientes WHERE id = ?");
                $stmtCli->execute([$cliente_id]);
                $clienteNombre = $stmtCli->fetchColumn() ?: null;

                // Actualizar precio y equivalencias en el detalle
                $this->db->prepare("
                    UPDATE remitos_salida_detalle
                    SET precio_unitario = ?, moneda_codigo = ?, cotizacion = ?,
                        precio_unitario_ars = ?, precio_unitario_usd = ?,
                        importe_ars = ?, importe_usd = ?,
                        alicuota_iva = ?, tratamiento_iva = ?, iva_ars = ?, iva_usd = ?
                    WHERE remito_id = ? AND producto_id = ?
                ")->execute([
                    $precio, $monedaLinea, $cotLinea,
                    $precioArs, $precioUsd,
                    $subtotalArs, $subtotalUsd,
                    $alicuotaIva, $tratamientoIva, $ivaArs, $ivaUsd,
                    $remitoId, $productoId,
                ]);

                // Ctacte: el legacy guarda ARS y el subledger USD guarda dolares.
                $montoOriginal = $monedaLinea === 'USD' ? $totalLineaUsd : $totalLineaArs;
                $cc->registrarDebito(
                    $cliente_id,
                    $montoOriginal,
                    'REMITO',
                    $remitoId,
                    $usuarioId,
                    'Remito generado desde NP #' . $notaPedidoId,
                    $clienteNombre,
                    $monedaLinea,
                    $cotLinea,
                    $totalLineaUsd
                );
                // Generar asiento contable automático (ARS)
                try {
                    $asientoAuto = new AsientoAutomatico();
                    $asientoAuto->ventaDebito($cliente_id, $totalLineaArs, 'REMITO', $remitoId, $usuarioId);
                } catch (Exception $e) {
                    error_log("Error generando asiento para remito #{$remitoId}: " . $e->getMessage());
                }

                // Movimiento de stock: parte reservada para la NP
                if ($cantidadReservada > 0.000001) {
                    $consumido = $reservaModel->consumir((int)$notaPedidoId, (int)$productoId, $cantidadReservada);
                    if ($consumido + 0.0005 < $cantidadReservada) {
                        throw new Exception("No se pudo consumir la reserva de '$nombreProd' para la NP.");
                    }

                    $this->db->prepare("
                        INSERT INTO movimientos_stock
                        (tipo, origen, referencia_id, producto_id, cantidad, deposito_id, lote_id, observaciones, usuario_id)
                        VALUES ('SALIDA', 'REMITO_SALIDA', ?, ?, ?, ?, NULL, ?, ?)
                    ")->execute([
                        $remitoId,
                        $productoId,
                        $cantidadReservada,
                        $depositoReservadoId,
                        'Remito de salida #' . $remitoId . ' (reserva NP)',
                        $usuarioId
                    ]);
                }

                // Movimiento de stock: resto desde el deposito elegido
                if ($cantidadRestante > 0.000001) {
                    if ($usaSerie && !empty($seriesSeleccionadas)) {
                        // Un movimiento por serie para que el historial
                        // muestre el numero propio en cada fila.
                        $stmtMovSerie = $this->db->prepare("
                            INSERT INTO movimientos_stock
                            (tipo, origen, referencia_id, producto_id, cantidad, deposito_id, lote_id, serie_id, observaciones, usuario_id)
                            VALUES ('SALIDA', 'REMITO_SALIDA', ?, ?, 1, ?, ?, ?, ?, ?)
                        ");
                        foreach ($seriesSeleccionadas as $serieId) {
                            $serie = $seriesData[(int)$serieId] ?? [];
                            $stmtMovSerie->execute([
                                $remitoId,
                                $productoId,
                                $depositoRestanteId,
                                $serie['lote_id'] ?? null,
                                (int)$serieId,
                                'Remito de salida #' . $remitoId,
                                $usuarioId
                            ]);
                        }
                    } else {
                        $this->db->prepare("
                            INSERT INTO movimientos_stock
                            (tipo, origen, referencia_id, producto_id, cantidad, deposito_id, lote_id, observaciones, usuario_id)
                            VALUES ('SALIDA', 'REMITO_SALIDA', ?, ?, ?, ?, ?, ?, ?)
                        ")->execute([
                            $remitoId,
                            $productoId,
                            $cantidadRestante,
                            $depositoRestanteId,
                            $loteId,
                            'Remito de salida #' . $remitoId,
                            $usuarioId
                        ]);
                    }
                }

                // Si el item tiene series, marcarlas como remitidas
                if (!empty($seriesSeleccionadas)) {
                    require_once BASE_PATH . '/app/models/Serie.php';
                    $serieModel = new Serie();
                    foreach ($seriesSeleccionadas as $serieId) {
                        $ok = $serieModel->marcarRemitida((int)$serieId, $remitoId);
                        if (!$ok) {
                            $s = $serieModel->find((int)$serieId);
                            $num = $s['numero_serie'] ?? $serieId;
                            throw new Exception("La serie #$num no está disponible (ya fue remitida o no existe).");
                        }
                    }
                }

            }

            // 2a-bis️⃣ Lineas de materias primas (config usar_venta_mp)
            if (!empty($itemsMp)) {
                $stmtCliMp = $this->db->prepare("
                    SELECT np.cliente_id, c.razon_social
                    FROM notas_pedido np
                    LEFT JOIN clientes c ON c.id = np.cliente_id
                    WHERE np.id = ?
                ");
                $stmtCliMp->execute([$notaPedidoId]);
                $npCliMp = $stmtCliMp->fetch(PDO::FETCH_ASSOC) ?: [];
                $cliMpId = (int)($npCliMp['cliente_id'] ?? 0);
                $cliMpNombre = $npCliMp['razon_social'] ?? null;

                foreach ($itemsMp as $mpId => $itemValue) {
                    $mpId = (int)$mpId;
                    if ($mpId <= 0) {
                        throw new Exception('ID de materia prima inválido');
                    }

                    $depositoId = null;
                    $loteId = null;
                    $seriesSeleccionadas = [];
                    if (is_array($itemValue)) {
                        $cantidad = (float)($itemValue['cantidad'] ?? 0);
                        $depositoId = !empty($itemValue['deposito_id']) ? (int)$itemValue['deposito_id'] : null;
                        $loteId = !empty($itemValue['lote_id']) ? (int)$itemValue['lote_id'] : null;
                        if (!empty($itemValue['series']) && is_array($itemValue['series'])) {
                            $seriesSeleccionadas = array_values(array_unique(array_filter(array_map('intval', $itemValue['series']))));
                            $cantidad = count($seriesSeleccionadas);
                        }
                    } else {
                        $cantidad = (float)$itemValue;
                    }
                    if ($cantidad <= 0) continue;

                    $stmtMp = $this->db->prepare("SELECT nombre, precio_actual, usa_serie, usa_lote, alicuota_iva, tratamiento_iva FROM materias_primas WHERE id = ?");
                    $stmtMp->execute([$mpId]);
                    $mpDatos = $stmtMp->fetch(PDO::FETCH_ASSOC);
                    if (!$mpDatos) {
                        throw new Exception("La materia prima #$mpId no existe.");
                    }
                    $nombreMp = $mpDatos['nombre'] ?? "ID: $mpId";
                    $usaSerieMp = (int)($mpDatos['usa_serie'] ?? 0) === 1;
                    $usaLoteMp = (int)($mpDatos['usa_lote'] ?? 0) === 1;
                    $precioMp = is_array($itemValue) && isset($itemValue['precio'])
                        ? (float)$itemValue['precio']
                        : (float)($mpDatos['precio_actual'] ?? 0);
                    $depositoValidacion = $depositoId ?: (new Deposito())->principalId();

                    if (!$usaSerieMp && !empty($seriesSeleccionadas)) {
                        throw new Exception("La materia prima '$nombreMp' no controla serie: no debe enviar series.");
                    }
                    if ($usaSerieMp) {
                        if (count($seriesSeleccionadas) !== (int)round($cantidad)) {
                            throw new Exception(
                                "La materia prima '$nombreMp' controla serie: debe seleccionar exactamente "
                                . (int)round($cantidad) . ' número(s) de serie.'
                            );
                        }
                        require_once BASE_PATH . '/app/models/Serie.php';
                        $serieModel = new Serie();
                        $lotesSeries = [];
                        $seriesData = [];
                        foreach ($seriesSeleccionadas as $serieId) {
                            $serie = $serieModel->find((int)$serieId);
                            if (!$serie || (int)($serie['materia_prima_id'] ?? 0) !== $mpId) {
                                throw new Exception("La serie #$serieId no pertenece a la materia prima '$nombreMp'.");
                            }
                            if (($serie['estado'] ?? '') !== 'DISPONIBLE' || (int)($serie['activo'] ?? 0) !== 1) {
                                throw new Exception("La serie {$serie['numero_serie']} no está disponible.");
                            }
                            if ((int)($serie['deposito_id'] ?? 0) !== (int)$depositoValidacion) {
                                throw new Exception("La serie {$serie['numero_serie']} no está en el depósito seleccionado.");
                            }
                            if ($usaLoteMp && empty($serie['lote_id'])) {
                                throw new Exception("La serie {$serie['numero_serie']} no tiene lote asignado.");
                            }
                            if (!empty($serie['lote_id'])) {
                                $lotesSeries[] = (int)$serie['lote_id'];
                            }
                            $seriesData[(int)$serieId] = $serie;
                        }
                        $lotesSeries = array_values(array_unique($lotesSeries));
                        $loteId = count($lotesSeries) === 1 ? $lotesSeries[0] : null;
                    } elseif ($usaLoteMp) {
                        if (empty($loteId)) {
                            throw new Exception("La materia prima '$nombreMp' controla lote: debe seleccionar un lote.");
                        }
                        require_once BASE_PATH . '/app/models/Lote.php';
                        $loteModel = new Lote();
                        $lote = $loteModel->find((int)$loteId);
                        if (!$lote || (int)$lote['materia_prima_id'] !== $mpId || (int)($lote['activo'] ?? 1) !== 1) {
                            throw new Exception("El lote seleccionado no pertenece a la materia prima '$nombreMp'.");
                        }
                        $stockLote = $loteModel->stockMateriaPrimaPorLote($mpId, (int)$loteId, (int)$depositoValidacion);
                        if ($stockLote + 0.0005 < $cantidad) {
                            throw new Exception(
                                "El lote seleccionado no tiene stock suficiente para '$nombreMp'. "
                                . 'Disponible: ' . number_format($stockLote, 2)
                                . ', solicitado: ' . number_format($cantidad, 2)
                            );
                        }
                    }

                    $stockMp = $depositoId
                        ? $this->stockDisponibleMateriaPrimaPorDeposito($mpId, $depositoId)
                        : $this->stockDisponibleMateriaPrima($mpId);
                    if ($stockMp + 0.0005 < $cantidad) {
                        $ubicacion = $depositoId ? ' del depósito seleccionado' : '';
                        throw new Exception(
                            "Stock insuficiente en" . $ubicacion . " para '$nombreMp'. Disponible: "
                            . number_format($stockMp, 2) . ', solicitado: ' . number_format($cantidad, 2)
                        );
                    }

                    $monedaMp = is_array($itemValue)
                        ? DocumentoBimonetario::moneda((string)($itemValue['moneda_codigo'] ?? 'ARS'))
                        : 'ARS';
                    $cotMp = is_array($itemValue) && !empty($itemValue['cotizacion'])
                        ? (float)$itemValue['cotizacion']
                        : $cotDefault;
                    if ($cotMp <= 0) { $cotMp = $cotDefault; }

                    $precioMpArs = $monedaMp === 'USD' ? $precioMp * $cotMp : $precioMp;
                    $precioMpUsd = $monedaMp === 'USD' ? $precioMp : ($cotMp > 0 ? $precioMp / $cotMp : 0);
                    $subtotalMp = round($precioMpArs * $cantidad, 2);
                    $subtotalMpUsd = round($precioMpUsd * $cantidad, 2);
                    $alicuotaMpRaw = is_array($itemValue) && isset($itemValue['alicuota_iva']) && $itemValue['alicuota_iva'] !== ''
                        ? (float)$itemValue['alicuota_iva']
                        : (float)($mpDatos['alicuota_iva'] ?? 0);
                    $efMp = FiscalVenta::efectivoLinea(
                        $alicuotaMpRaw,
                        (is_array($itemValue) ? ($itemValue['tratamiento_iva'] ?? null) : null) ?? ($mpDatos['tratamiento_iva'] ?? null),
                        $contextoFiscal
                    );
                    $alicuotaMp = (float)$efMp['alicuota_iva'];
                    $tratamientoMp = $efMp['tratamiento_iva'];
                    $ivaMpArs = round($subtotalMp * $alicuotaMp / 100, 2);
                    $ivaMpUsd = round($subtotalMpUsd * $alicuotaMp / 100, 2);

                    $this->db->prepare("
                        INSERT INTO remitos_salida_detalle
                        (remito_id, producto_id, materia_prima_id, descripcion, cantidad, precio_unitario,
                         moneda_codigo, cotizacion, cotizacion_id,
                         precio_unitario_ars, precio_unitario_usd, importe_ars, importe_usd,
                         alicuota_iva, tratamiento_iva, iva_ars, iva_usd)
                        VALUES (?, NULL, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ")->execute([
                        $remitoId, $mpId, $cantidad, $precioMp,
                        $monedaMp, $cotMp, $cotRemito['id'] ?: null,
                        $precioMpArs, $precioMpUsd, $subtotalMp, $subtotalMpUsd,
                        $alicuotaMp, $tratamientoMp, $ivaMpArs, $ivaMpUsd,
                    ]);

                    $totalRemito += $subtotalMp + $ivaMpArs;

                    $depositoMov = $depositoId ?: (new Deposito())->principalId();
                    if ($usaSerieMp && !empty($seriesSeleccionadas)) {
                        $stmtMovMpSerie = $this->db->prepare("
                            INSERT INTO movimientos_stock
                            (tipo, origen, referencia_id, materia_prima_id, cantidad, deposito_id, lote_id, serie_id, observaciones, usuario_id)
                            VALUES ('SALIDA', 'REMITO_SALIDA', ?, ?, 1, ?, ?, ?, ?, ?)
                        ");
                        foreach ($seriesSeleccionadas as $serieId) {
                            $serie = $seriesData[(int)$serieId] ?? [];
                            $stmtMovMpSerie->execute([
                                $remitoId,
                                $mpId,
                                $depositoMov,
                                $serie['lote_id'] ?? null,
                                (int)$serieId,
                                'Remito de salida #' . $remitoId,
                                $usuarioId
                            ]);
                        }
                        require_once BASE_PATH . '/app/models/Serie.php';
                        $serieModel = new Serie();
                        foreach ($seriesSeleccionadas as $serieId) {
                            $ok = $serieModel->marcarRemitida((int)$serieId, $remitoId);
                            if (!$ok) {
                                $s = $serieModel->find((int)$serieId);
                                $num = $s['numero_serie'] ?? $serieId;
                                throw new Exception("La serie #$num no está disponible (ya fue remitida o no existe).");
                            }
                        }
                    } else {
                        $this->db->prepare("
                            INSERT INTO movimientos_stock
                            (tipo, origen, referencia_id, materia_prima_id, cantidad, deposito_id, lote_id, observaciones, usuario_id)
                            VALUES ('SALIDA', 'REMITO_SALIDA', ?, ?, ?, ?, ?, ?, ?)
                        ")->execute([
                            $remitoId,
                            $mpId,
                            $cantidad,
                            $depositoMov,
                            $loteId,
                            'Remito de salida #' . $remitoId,
                            $usuarioId
                        ]);
                    }

                    if ($cliMpId > 0) {
                        $totalLineaMpUsd = $subtotalMpUsd + $ivaMpUsd;
                        $totalLineaMpArs = $subtotalMp + $ivaMpArs;
                        $montoMpOriginal = $monedaMp === 'USD' ? $totalLineaMpUsd : $totalLineaMpArs;
                        $cc->registrarDebito(
                            $cliMpId,
                            $montoMpOriginal,
                            'REMITO',
                            $remitoId,
                            $usuarioId,
                            'Remito generado desde NP #' . $notaPedidoId,
                            $cliMpNombre,
                            $monedaMp,
                            $cotMp,
                            $totalLineaMpUsd
                        );
                        try {
                            $asientoAutoMp = new AsientoAutomatico();
                            $asientoAutoMp->ventaDebito($cliMpId, $totalLineaMpArs, 'REMITO', $remitoId, $usuarioId);
                        } catch (Exception $e) {
                            error_log("Error generando asiento (MP) para remito #{$remitoId}: " . $e->getMessage());
                        }
                    }
                }
            }

            // 2b️⃣ Lineas libres de la NP (sin producto): no descuentan stock
            if (!empty($itemsManuales)) {
                $stmtCliNp = $this->db->prepare("
                    SELECT np.cliente_id, c.razon_social
                    FROM notas_pedido np
                    LEFT JOIN clientes c ON c.id = np.cliente_id
                    WHERE np.id = ?
                ");
                $stmtCliNp->execute([$notaPedidoId]);
                $npCli = $stmtCliNp->fetch(PDO::FETCH_ASSOC) ?: [];
                $cliLibreId = (int)($npCli['cliente_id'] ?? 0);
                $cliLibreNombre = $npCli['razon_social'] ?? null;

                $stmtDetLibre = $this->db->prepare("
                    SELECT id, descripcion, precio, moneda_codigo, cotizacion, precio_ars, precio_usd, alicuota_iva, tratamiento_iva
                    FROM notas_pedido_detalle
                    WHERE id = ? AND nota_pedido_id = ? AND producto_id IS NULL
                ");

                foreach ($itemsManuales as $detalleId => $itemValue) {
                    $cantidad = is_array($itemValue) ? (float)($itemValue['cantidad'] ?? 0) : (float)$itemValue;
                    if ($cantidad <= 0) continue;

                    $stmtDetLibre->execute([(int)$detalleId, $notaPedidoId]);
                    $lineaLibre = $stmtDetLibre->fetch(PDO::FETCH_ASSOC);
                    if (!$lineaLibre) continue;

                    $descripcionLibre = trim((string)$lineaLibre['descripcion']);
                    $precioLibre = (float)$lineaLibre['precio'];
                    if ($descripcionLibre === '') continue;

                    $monedaLibre = strtoupper((string)($lineaLibre['moneda_codigo'] ?? 'ARS'));
                    $cotLibre = (float)($lineaLibre['cotizacion'] ?? $cotDefault);
                    if ($cotLibre <= 0) { $cotLibre = $cotDefault; }
                    $precioLibreArs = (float)($lineaLibre['precio_ars'] ?? 0);
                    $precioLibreUsd = (float)($lineaLibre['precio_usd'] ?? 0);
                    if ($precioLibreArs == 0.0 && $precioLibreUsd == 0.0) {
                        $precioLibreArs = $monedaLibre === 'USD' ? $precioLibre * $cotLibre : $precioLibre;
                        $precioLibreUsd = $monedaLibre === 'USD' ? $precioLibre : ($cotLibre > 0 ? $precioLibre / $cotLibre : 0);
                    }

                    $subtotalLibre = round($precioLibreArs * $cantidad, 2);
                    $subtotalLibreUsd = round($precioLibreUsd * $cantidad, 2);
                    $efLibre = FiscalVenta::efectivoLinea(
                        $lineaLibre['alicuota_iva'] ?? 0,
                        $lineaLibre['tratamiento_iva'] ?? null,
                        $contextoFiscal
                    );
                    $alicuotaLibre = (float)$efLibre['alicuota_iva'];
                    $tratamientoLibre = $efLibre['tratamiento_iva'];
                    $ivaLibreArs = round($subtotalLibre * $alicuotaLibre / 100, 2);
                    $ivaLibreUsd = round($subtotalLibreUsd * $alicuotaLibre / 100, 2);

                    $this->db->prepare("
                        INSERT INTO remitos_salida_detalle
                        (remito_id, producto_id, descripcion, cantidad, precio_unitario,
                         moneda_codigo, cotizacion, cotizacion_id,
                         precio_unitario_ars, precio_unitario_usd, importe_ars, importe_usd,
                         alicuota_iva, tratamiento_iva, iva_ars, iva_usd)
                        VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ")->execute([
                        $remitoId, $descripcionLibre, $cantidad, $precioLibre,
                        $monedaLibre, $cotLibre, $cotRemito['id'] ?: null,
                        $precioLibreArs, $precioLibreUsd, $subtotalLibre, $subtotalLibreUsd,
                        $alicuotaLibre, $tratamientoLibre, $ivaLibreArs, $ivaLibreUsd,
                    ]);

                    if ($cliLibreId > 0) {
                        $totalLibreUsd = $subtotalLibreUsd + $ivaLibreUsd;
                        $totalLibreArs = $subtotalLibre + $ivaLibreArs;
                        $montoLibreOriginal = $monedaLibre === 'USD' ? $totalLibreUsd : $totalLibreArs;
                        $cc->registrarDebito(
                            $cliLibreId,
                            $montoLibreOriginal,
                            'REMITO',
                            $remitoId,
                            $usuarioId,
                            'Remito generado desde NP #' . $notaPedidoId,
                            $cliLibreNombre,
                            $monedaLibre,
                            $cotLibre,
                            $totalLibreUsd
                        );
                        try {
                            $asientoAutoLibre = new AsientoAutomatico();
                            $asientoAutoLibre->ventaDebito($cliLibreId, $totalLibreArs, 'REMITO', $remitoId, $usuarioId);
                        } catch (Exception $e) {
                            error_log("Error generando asiento (linea libre) para remito #{$remitoId}: " . $e->getMessage());
                        }
                    }
                }
            }

            /// 🔄 Actualizar estado de la NP
            $stmt = $this->db->prepare("
                SELECT SUM(d.cantidad) AS pedidoTotal , (SELECT SUM(cantidad) AS RemTotal
                FROM remitos_salida_detalle rsd
                LEFT JOIN remitos_salida rs ON rs.id=rsd.remito_id
                LEFT JOIN notas_pedido np ON np.id=rs.nota_pedido_id
                WHERE rs.nota_pedido_id= ?) AS RemTotal
                FROM notas_pedido_detalle d
                WHERE d.nota_pedido_id = ?
            ");
            $stmt->execute([$notaPedidoId, $notaPedidoId]);
            $totales = $stmt->fetch(PDO::FETCH_ASSOC);

            $estado = ($totales['RemTotal'] >= $totales['pedidoTotal']) ? 'RemitidoCompleto' : 'RemitidoParcial';
            error_log('Remitando y Actualizando estado NP ID '.$notaPedidoId.' a '.$estado.' (Pedida: '.$totales['pedidoTotal'].' - Remitida: '.$totales['RemTotal'].')');

            $this->db->prepare("
                UPDATE notas_pedido
                SET remitido = ?
                WHERE id = ?
            ")->execute([$estado, $notaPedidoId]);

            

            $recalcFiscal = $this->recalcularTotalesRemito($remitoId, $cotDefault, $definicionesFiscales, $contextoFiscal);
            $this->registrarDebitoImpuestosRemito($remitoId, $usuarioId, $cc, 'NOTA_PEDIDO', $notaPedidoId, $recalcFiscal);

            // ✅ Commit;

            if (!$inTransaction) {
                $this->db->commit();
            }
            return $remitoId;

        } catch (Exception $e) {
            if (!$inTransaction) {
                $this->db->rollBack();
            }
            error_log('Error al generar remito: ' . $e->getMessage() . ' - ' . __FILE__ . ':' . __LINE__);
            throw new Exception('Error al generar remito: ' . $e->getMessage());
        }
    }

    private function recalcularTotalesRemito(
        int $remitoId,
        ?float $cotizacion = null,
        ?array $definiciones = null,
        ?array $contexto = null
    ): array {
        $stmt = $this->db->prepare("
            SELECT id, cantidad, precio_unitario, moneda_codigo, cotizacion,
                   alicuota_iva, tratamiento_iva
            FROM remitos_salida_detalle
            WHERE remito_id = ?
            ORDER BY id ASC
        ");
        $stmt->execute([$remitoId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $cot = $cotizacion;
        if ($cot === null || $cot <= 0) {
            $stmtCot = $this->db->prepare("SELECT cotizacion FROM remitos_salida WHERE id = ?");
            $stmtCot->execute([$remitoId]);
            $cot = (float)$stmtCot->fetchColumn();
        }
        if ($cot <= 0) { $cot = 1; }

        if ($definiciones === null) {
            $definiciones = FiscalVenta::resolverDefiniciones([], 'REMITO_SALIDA', $remitoId);
        }
        $ctx = $contexto ?? FiscalVenta::contextoEmisor();
        // El detalle ya guarda el tratamiento/alicuota efectivo del documento:
        // se conserva aunque cambie la condicion actual del emisor.
        $ctx['discrimina_iva'] = true;

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'cantidad' => (string)($row['cantidad'] ?? '0'),
                'precio' => (string)($row['precio_unitario'] ?? '0'),
                'moneda_codigo' => (string)($row['moneda_codigo'] ?? 'ARS'),
                'cotizacion' => (string)($row['cotizacion'] ?? $cot),
                'alicuota_iva' => (string)($row['alicuota_iva'] ?? '0'),
                'tratamiento_iva' => $row['tratamiento_iva'] ?? null,
            ];
        }

        $calc = FiscalVenta::calcular($items, (string)$cot, false, $definiciones, $ctx);
        $upd = $this->db->prepare("
            UPDATE remitos_salida_detalle
            SET precio_unitario_ars = ?, precio_unitario_usd = ?,
                importe_ars = ?, importe_usd = ?,
                alicuota_iva = ?, tratamiento_iva = ?, iva_ars = ?, iva_usd = ?
            WHERE id = ?
        ");
        foreach ($calc['lineas'] as $i => $linea) {
            if (!isset($rows[$i])) continue;
            $cantidad = (float)($rows[$i]['cantidad'] ?? 0);
            $precioArs = $cantidad > 0 ? ((float)$linea['importe_ars'] / $cantidad) : 0;
            $precioUsd = $cantidad > 0 ? ((float)$linea['importe_usd'] / $cantidad) : 0;
            $upd->execute([
                number_format($precioArs, 6, '.', ''),
                number_format($precioUsd, 6, '.', ''),
                number_format((float)$linea['importe_ars'], 2, '.', ''),
                number_format((float)$linea['importe_usd'], 2, '.', ''),
                number_format((float)($linea['alicuota_iva'] ?? 0), 2, '.', ''),
                $linea['tratamiento_iva'] ?? 'GRAVADO',
                number_format((float)$linea['iva_ars'], 2, '.', ''),
                number_format((float)$linea['iva_usd'], 2, '.', ''),
                (int)$rows[$i]['id'],
            ]);
        }

        $tot = $calc['totales'];
        $this->db->prepare("
            UPDATE remitos_salida
            SET total_ars = ?, total_usd = ?,
                total_neto_ars = ?, total_neto_usd = ?,
                total_iva_ars = ?, total_iva_usd = ?,
                total_percepciones_ars = ?, total_percepciones_usd = ?,
                cotizacion = ?
            WHERE id = ?
        ")->execute([
            number_format((float)$tot['total_ars'], 2, '.', ''),
            number_format((float)$tot['total_usd'], 2, '.', ''),
            number_format((float)$tot['total_neto_ars'], 2, '.', ''),
            number_format((float)$tot['total_neto_usd'], 2, '.', ''),
            number_format((float)$tot['total_iva_ars'], 2, '.', ''),
            number_format((float)$tot['total_iva_usd'], 2, '.', ''),
            number_format((float)($tot['total_percepciones_ars'] ?? 0), 2, '.', ''),
            number_format((float)($tot['total_percepciones_usd'] ?? 0), 2, '.', ''),
            $cot,
            $remitoId,
        ]);

        FiscalVenta::persistirTributos('REMITO_SALIDA', $remitoId, $calc['tributos'] ?? []);
        return $calc;
    }

    /**
     * Registra en la cuenta corriente y en el asiento los impuestos AGREGAR
     * del remito (los INCLUIDO son solo informativos).
     */
    private function registrarDebitoImpuestosRemito(
        int $remitoId,
        int $usuarioId,
        CuentaCorrienteCliente $cc,
        string $origenModulo,
        int $origenId,
        array $calc
    ): void {
        $otros = FiscalVenta::totalesAgregados($calc['tributos'] ?? []);
        $importeArs = (float)($otros['ars'] ?? 0);
        if ($importeArs <= 0) return;

        $stmt = $this->db->prepare("SELECT cliente_id FROM notas_pedido WHERE id = ?");
        $stmt->execute([$origenId]);
        $clienteId = (int)$stmt->fetchColumn();
        if ($clienteId <= 0) return;
        $stmtCli = $this->db->prepare("SELECT razon_social FROM clientes WHERE id = ?");
        $stmtCli->execute([$clienteId]);
        $clienteNombre = $stmtCli->fetchColumn() ?: null;

        $cc->registrarDebito(
            $clienteId,
            $importeArs,
            'REMITO',
            $remitoId,
            $usuarioId,
            'Impuestos remito #' . $remitoId . ' (NP #' . $origenId . ')',
            $clienteNombre,
            'ARS',
            null,
            (float)($otros['usd'] ?? 0)
        );
        try {
            $asientoAuto = new AsientoAutomatico();
            $asientoAuto->ventaDebito($clienteId, $importeArs, 'REMITO', $remitoId, $usuarioId);
        } catch (Exception $e) {
            error_log("Error generando asiento (impuestos) para remito #{$remitoId}: " . $e->getMessage());
        }
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT
                remsal.id AS NumRem,
                COALESCE(remsal.cliente_nombre, c.razon_social) AS RazonSocial,
                np.id AS idNpRem, np.presupuesto_id AS PresNpRem, np.observaciones AS obsNpRem, 
                u.nombre AS UserRem, remsal.observaciones AS obsRemRem, remsal.created_at AS fecha, remsal.pdf_path AS pdf_path,
                COALESCE(remsal.cliente_cuit, c.cuit) AS cuit,
                COALESCE(remsal.cliente_direccion, c.direccion) AS direccion,
                COALESCE(remsal.cliente_email, c.email) AS email,
                COALESCE(remsal.cliente_telefono, c.telefono) AS telefono,
                COALESCE(remsal.cliente_localidad, c.localidad) AS localidad,
                remsal.cliente_nombre, remsal.cliente_cuit, remsal.cliente_direccion,
                remsal.cliente_email, remsal.cliente_telefono, remsal.cliente_localidad,
                remsal.firmado, remsal.firmado_at,
                remsal.entregado, remsal.entregado_at,
                remsal.lista_precio_id,
                remsal.moneda_codigo, remsal.cotizacion, remsal.total_ars, remsal.total_usd,
                remsal.letra, remsal.codigo_afip, remsal.estado_fiscal,
                ue.nombre AS EntregadoPor
             FROM remitos_salida remsal
             LEFT JOIN notas_pedido np ON np.id = remsal.nota_pedido_id
             LEFT JOIN clientes c ON c.id = remsal.cliente_id OR (np.id IS NOT NULL AND c.id = np.cliente_id)
             JOIN users u ON u.id = remsal.usuario_id
             LEFT JOIN users ue ON ue.id = remsal.entregado_por
             WHERE remsal.id = ?"
        );
        $stmt->execute([$id]);
        $remito = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$remito) return null;

        $stmt = $this->db->prepare(
            "SELECT remdet.remito_id AS NumRem, remdet.producto_id AS idProdRem, remdet.materia_prima_id AS idMpRem,
                    remdet.cantidad AS CantRem, remdet.precio_unitario AS precioUnitario,
                    remdet.moneda_codigo, remdet.cotizacion, remdet.importe_ars, remdet.importe_usd,
                    remdet.alicuota_iva, remdet.tratamiento_iva, remdet.iva_ars, remdet.iva_usd,
                    COALESCE(p.nombre, mp.nombre, remdet.descripcion) AS ProdRem, remdet.descripcion
             FROM remitos_salida_detalle remdet
             LEFT JOIN productos p ON p.id = remdet.producto_id
             LEFT JOIN materias_primas mp ON mp.id = remdet.materia_prima_id
             WHERE remdet.remito_id = ?"
        );
        $stmt->execute([$id]);
        $remito['detalle'] = $stmt->fetchall(PDO::FETCH_ASSOC);

        return $remito;
    }
    
    public function firmar(int $remitoId, int $usuarioId): void
    {
        $this->db->prepare("
            UPDATE remitos_salida
            SET firmado = 1,
                firmado_por = ?,
                firmado_at = NOW()
            WHERE id = ?
        ")->execute([$usuarioId, $remitoId]);
    }

    /**
     * Confirma la entrega del remito (el remito nace pendiente).
     * Devuelve false si el remito no existe o ya estaba entregado.
     */
    public function confirmarEntrega(int $remitoId, int $usuarioId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE remitos_salida
            SET entregado = 1,
                entregado_por = :usuario,
                entregado_at = NOW()
            WHERE id = :id AND COALESCE(entregado, 0) = 0
        ");
        $stmt->execute(['usuario' => $usuarioId, 'id' => $remitoId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Revierte la confirmacion de entrega (vuelve a quedar pendiente).
     * Devuelve false si el remito no existe o no estaba entregado.
     */
    public function revertirEntrega(int $remitoId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE remitos_salida
            SET entregado = 0,
                entregado_por = NULL,
                entregado_at = NULL
            WHERE id = :id AND COALESCE(entregado, 0) = 1
        ");
        $stmt->execute(['id' => $remitoId]);
        return $stmt->rowCount() > 0;
    }

    public function findCompleto(int $id): ?array
    {
        // Cabecera + cliente (soporta remitos con o sin NP)
        $stmt = $this->db->prepare("
            SELECT r.*,
                COALESCE(r.cliente_nombre, c.razon_social) AS razon_social,
                COALESCE(c.email, r.cliente_email) AS email,
                COALESCE(c.direccion, r.cliente_direccion) AS direccion,
                npd.precio AS precio_produto, npd.cantidad AS prod_cantidad
            FROM remitos_salida r
            LEFT JOIN notas_pedido np ON np.id = r.nota_pedido_id
            LEFT JOIN notas_pedido_detalle npd ON npd.nota_pedido_id = r.nota_pedido_id
            LEFT JOIN clientes c ON c.id = r.cliente_id OR (np.id IS NOT NULL AND c.id = np.cliente_id)
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        $remito = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$remito) {
            return null;
        }

        // Detalle
        $stmt = $this->db->prepare("
            SELECT d.cantidad, d.precio_unitario, d.producto_id, d.materia_prima_id,
                   d.moneda_codigo, d.cotizacion, d.precio_unitario_ars, d.precio_unitario_usd,
                   d.importe_ars, d.importe_usd, d.alicuota_iva, d.tratamiento_iva, d.iva_ars, d.iva_usd,
                   COALESCE(p.nombre, mp.nombre, d.descripcion) AS nombre, d.descripcion
            FROM remitos_salida_detalle d
            LEFT JOIN productos p ON p.id = d.producto_id
            LEFT JOIN materias_primas mp ON mp.id = d.materia_prima_id
            WHERE d.remito_id = ?
        ");
        $stmt->execute([$id]);
        $remito['detalle'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Estructura esperada por MailService
        return [
            'id' => $remito['id'],
            'numero' => $remito['numero'],
            'fecha' => $remito['created_at'],
            'pdf_path' => $remito['pdf_path'],
            'cliente' => [
                'razon_social' => $remito['razon_social'],
                'email' => $remito['email'],
                'direccion' => $remito['direccion']
            ],
            'detalle' => $remito['detalle']
        ];
    }

    // =====================================================
    // REMITO MANUAL (sin Nota de Pedido)
    // =====================================================

    /**
     * Crear remito manual (sin NP).
     * $clienteData puede tener:
     *   - 'cliente_id' (cliente existente)
     *   - O bien: cliente_nombre, cliente_cuit, cliente_direccion, cliente_email, cliente_telefono, cliente_localidad
     * $itemsManuales - array de items sin producto: [{descripcion, cantidad, precio}]
     */
    public function createManual(
        int $usuarioId,
        array $items,
        array $itemsManuales = [],
        array $clienteData = [],
        ?string $observaciones = null,
        ?int $listaPrecioId = null,
        array $itemsMp = [],
        ?string $cotizacion = null,
        array $opciones = []
    ): int {
        if (!empty($itemsMp) && !(new Configuracion())->activa('usar_venta_mp', false)) {
            throw new Exception('La venta de materias primas no está habilitada en Configuraciones.');
        }

        try {
            $this->db->beginTransaction();
            $numero = (new Numerador())->siguiente('REMITO');
            $contextoFiscal = FiscalVenta::contextoEmisor();
            $definicionesFiscales = FiscalVenta::resolverDefiniciones($opciones, 'REMITO_SALIDA', null);

            $cotManual = DocumentoBimonetario::cotizacion($cotizacion);
            $cotDefaultManual = (float)$cotManual['valor'];
            if ($cotDefaultManual <= 0) { $cotDefaultManual = 1; }
            $totalArsSolo = 0.0;
            $totalUsdSolo = 0.0;
            $totalArsEquivalente = 0.0;
            $totalUsdEquivalente = 0.0;

            $clienteId = $clienteData['cliente_id'] ?? null;
            $clienteNombre = $clienteData['cliente_nombre'] ?? null;
            $clienteCuit = $clienteData['cliente_cuit'] ?? null;
            $clienteDireccion = $clienteData['cliente_direccion'] ?? null;
            $clienteEmail = $clienteData['cliente_email'] ?? null;
            $clienteTelefono = $clienteData['cliente_telefono'] ?? null;
            $clienteLocalidad = $clienteData['cliente_localidad'] ?? null;

            if ($clienteId && $clienteId != 9999) {
                $stmtCli = $this->db->prepare("SELECT * FROM clientes WHERE id = ?");
                $stmtCli->execute([$clienteId]);
                $cli = $stmtCli->fetch(PDO::FETCH_ASSOC);
                if ($cli) {
                    $clienteNombre = $cli['razon_social'];
                    $clienteCuit = $cli['cuit'];
                    $clienteDireccion = $cli['direccion'];
                    $clienteEmail = $cli['email'];
                    $clienteTelefono = $cli['telefono'];
                    $clienteLocalidad = $cli['localidad'];
                }
            }

            if (empty($clienteId) && !empty($clienteNombre)) {
                $stmtCheck = $this->db->prepare("SELECT id FROM clientes WHERE id = 9999");
                $stmtCheck->execute();
                if (!$stmtCheck->fetch()) {
                    $this->db->prepare("INSERT IGNORE INTO clientes (id, razon_social, cuit, activo) VALUES (9999, 'CLIENTE OCASIONAL', '00-00000000-0', 1)")->execute();
                }
                $clienteId = 9999;
            }

            if (empty($clienteNombre)) {
                throw new Exception('El nombre o razón social del cliente es obligatorio.');
            }

            if (empty($clienteEmail)) {
                $clienteEmail = 'contacto@alimentostriba.com.ar';
            }

            // Agregar S/N de series seleccionadas a observaciones
            $observaciones = $this->conObservacionesConSeries($items, $observaciones, $itemsMp);

            $stmt = $this->db->prepare("
                INSERT INTO remitos_salida
                (numero, nota_pedido_id, lista_precio_id, cliente_id, usuario_id, observaciones,
                 cliente_nombre, cliente_cuit, cliente_direccion, cliente_email,
                 cliente_telefono, cliente_localidad,
                 moneda_codigo, cotizacion, cotizacion_id, total_ars, total_usd)
                VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ARS', ?, ?, 0, 0)
            ");
            $stmt->execute([
                $numero,
                $listaPrecioId,
                $clienteId,
                $usuarioId,
                $observaciones,
                $clienteNombre,
                $clienteCuit ?: null,
                $clienteDireccion ?: null,
                $clienteEmail,
                $clienteTelefono ?: null,
                $clienteLocalidad ?: null,
                $cotDefaultManual,
                $cotManual['id'] ?: null,
            ]);

            $remitoId = (int)$this->db->lastInsertId();

            $totalRemito = 0;

            // 2️⃣ Detalle de productos con stock
            foreach ($items as $productoId => $itemData) {
                $cantidad = is_array($itemData) ? (float)($itemData['cantidad'] ?? 0) : (float)$itemData;
                $precioUnitario = is_array($itemData) ? (float)($itemData['precio'] ?? 0) : 0;
                $depositoId = is_array($itemData) ? (!empty($itemData['deposito_id']) ? (int)$itemData['deposito_id'] : null) : null;
                $loteId = is_array($itemData) ? (!empty($itemData['lote_id']) ? (int)$itemData['lote_id'] : null) : null;
                if ($cantidad <= 0) continue;

                if (!is_numeric($productoId)) {
                    throw new Exception('ID de producto inválido');
                }

                $depositoReservadoNp = (new Deposito())->reservadoNpId();
                if ($depositoId && $depositoReservadoNp && $depositoId === $depositoReservadoNp) {
                    throw new Exception('El depósito de productos reservados por NP no se puede usar en un remito manual.');
                }

                $stmtProdDatos = $this->db->prepare("SELECT nombre, usa_serie, usa_lote, alicuota_iva, tratamiento_iva FROM productos WHERE id = ?");
                $stmtProdDatos->execute([$productoId]);
                $prodDatos = $stmtProdDatos->fetch(PDO::FETCH_ASSOC) ?: [];
                $nombreProd = $prodDatos['nombre'] ?? "ID: $productoId";
                $usaSerie = (int)($prodDatos['usa_serie'] ?? 0) === 1;
                $usaLote = (int)($prodDatos['usa_lote'] ?? 0) === 1;
                $depositoValidacion = $depositoId ?: (new Deposito())->principalId();

                $seriesSeleccionadas = [];
                $seriesData = [];
                if (!$usaSerie && !empty($itemData['series'])) {
                    throw new Exception("El producto '$nombreProd' no controla serie: no debe enviar series.");
                }
                if ($usaSerie) {
                    if (!empty($itemData['series']) && is_array($itemData['series'])) {
                        $seriesSeleccionadas = array_values(array_unique(array_map('intval', $itemData['series'])));
                    }
                    if (count($seriesSeleccionadas) !== (int)round($cantidad)) {
                        throw new Exception(
                            "El producto '$nombreProd' controla serie: debe seleccionar exactamente "
                            . (int)round($cantidad) . ' número(s) de serie.'
                        );
                    }
                    require_once BASE_PATH . '/app/models/Serie.php';
                    $serieModel = new Serie();
                    $lotesSeries = [];
                    foreach ($seriesSeleccionadas as $serieId) {
                        $serie = $serieModel->find((int)$serieId);
                        if (!$serie || (int)$serie['producto_id'] !== (int)$productoId) {
                            throw new Exception("La serie #$serieId no pertenece al producto '$nombreProd'.");
                        }
                        if (($serie['estado'] ?? '') !== 'DISPONIBLE' || (int)($serie['activo'] ?? 0) !== 1) {
                            throw new Exception("La serie {$serie['numero_serie']} no está disponible.");
                        }
                        if ((int)($serie['deposito_id'] ?? 0) !== (int)$depositoValidacion) {
                            throw new Exception("La serie {$serie['numero_serie']} no está en el depósito seleccionado.");
                        }
                        if ($usaLote && empty($serie['lote_id'])) {
                            throw new Exception("La serie {$serie['numero_serie']} no tiene lote asignado.");
                        }
                        if (!empty($serie['lote_id'])) {
                            $lotesSeries[] = (int)$serie['lote_id'];
                        }
                        $seriesData[(int)$serieId] = $serie;
                    }
                    $lotesSeries = array_values(array_unique($lotesSeries));
                    $loteId = count($lotesSeries) === 1 ? $lotesSeries[0] : null;
                } elseif ($usaLote) {
                    if (empty($loteId)) {
                        throw new Exception("El producto '$nombreProd' controla lote: debe seleccionar un lote.");
                    }
                    require_once BASE_PATH . '/app/models/Lote.php';
                    $loteModel = new Lote();
                    $lote = $loteModel->find((int)$loteId);
                    if (!$lote || (int)$lote['producto_id'] !== (int)$productoId || (int)($lote['activo'] ?? 1) !== 1) {
                        throw new Exception("El lote seleccionado no pertenece al producto '$nombreProd'.");
                    }
                    $stockLote = $loteModel->stockProductoPorLote((int)$productoId, (int)$loteId, (int)$depositoValidacion);
                    if ($stockLote + 0.0005 < $cantidad) {
                        throw new Exception(
                            "El lote seleccionado no tiene stock suficiente para '$nombreProd'. "
                            . 'Disponible: ' . number_format($stockLote, 2)
                            . ', solicitado: ' . number_format($cantidad, 2)
                        );
                    }
                }

                // Validar stock por depósito si se indicó uno
                if ($depositoId) {
                    $stock = $this->stockDisponibleProductoPorDeposito($productoId, $depositoId);
                } else {
                    $stock = $this->stockDisponibleProducto($productoId);
                }

                if ($stock <= 0) {
                    $stmtProd = $this->db->prepare("SELECT nombre FROM productos WHERE id = ?");
                    $stmtProd->execute([$productoId]);
                    $nombreProd = $stmtProd->fetchColumn() ?? "ID: $productoId";
                    throw new Exception("El producto '$nombreProd' no tiene stock disponible (Stock: 0).");
                }

                if ($stock < $cantidad) {
                    $stmtProd = $this->db->prepare("SELECT nombre FROM productos WHERE id = ?");
                    $stmtProd->execute([$productoId]);
                    $nombreProd = $stmtProd->fetchColumn() ?? "ID: $productoId";
                    $ubicacion = $depositoId ? ' del depósito seleccionado' : '';
                    throw new Exception("Stock insuficiente en" . $ubicacion . " para '$nombreProd'. Disponible: " . number_format($stock, 2) . ", Solicitado: " . number_format($cantidad, 2));
                }

                $monedaProd = is_array($itemData)
                    ? DocumentoBimonetario::moneda((string)($itemData['moneda_codigo'] ?? 'ARS'))
                    : 'ARS';
                $cotProd = is_array($itemData) && !empty($itemData['cotizacion'])
                    ? (float)$itemData['cotizacion']
                    : $cotDefaultManual;
                if ($cotProd <= 0) { $cotProd = $cotDefaultManual; }
                $precioProdArs = $monedaProd === 'USD' ? $precioUnitario * $cotProd : $precioUnitario;
                $precioProdUsd = $monedaProd === 'USD' ? $precioUnitario : ($cotProd > 0 ? $precioUnitario / $cotProd : 0);
                $subtotalProdArs = round($precioProdArs * $cantidad, 2);
                $subtotalProdUsd = round($precioProdUsd * $cantidad, 2);
                $alicuotaProdRaw = is_array($itemData) && isset($itemData['alicuota_iva']) && $itemData['alicuota_iva'] !== ''
                    ? (float)$itemData['alicuota_iva']
                    : (float)($prodDatos['alicuota_iva'] ?? 0);
                $efProd = FiscalVenta::efectivoLinea(
                    $alicuotaProdRaw,
                    (is_array($itemData) ? ($itemData['tratamiento_iva'] ?? null) : null) ?? ($prodDatos['tratamiento_iva'] ?? null),
                    $contextoFiscal
                );
                $alicuotaProd = (float)$efProd['alicuota_iva'];
                $tratamientoProd = $efProd['tratamiento_iva'];
                $ivaProdArs = round($subtotalProdArs * $alicuotaProd / 100, 2);
                $ivaProdUsd = round($subtotalProdUsd * $alicuotaProd / 100, 2);

                $this->db->prepare("
                    INSERT INTO remitos_salida_detalle
                    (remito_id, producto_id, cantidad, precio_unitario,
                     moneda_codigo, cotizacion, cotizacion_id,
                     precio_unitario_ars, precio_unitario_usd, importe_ars, importe_usd,
                     alicuota_iva, tratamiento_iva, iva_ars, iva_usd)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([
                    $remitoId,
                    $productoId,
                    $cantidad,
                    $precioUnitario,
                    $monedaProd, $cotProd, $cotManual['id'] ?: null,
                    $precioProdArs, $precioProdUsd, $subtotalProdArs, $subtotalProdUsd,
                    $alicuotaProd, $tratamientoProd, $ivaProdArs, $ivaProdUsd,
                ]);

                $totalArsEquivalente += $subtotalProdArs + $ivaProdArs;
                $totalUsdEquivalente += $subtotalProdUsd + $ivaProdUsd;
                if ($monedaProd === 'USD') {
                    $totalUsdSolo += $subtotalProdUsd + $ivaProdUsd;
                } else {
                    $totalArsSolo += $subtotalProdArs + $ivaProdArs;
                }
                $totalRemito += $subtotalProdArs + $ivaProdArs;

                if ($usaSerie && !empty($seriesSeleccionadas)) {
                    $stmtMovSerie = $this->db->prepare("
                        INSERT INTO movimientos_stock
                        (tipo, origen, referencia_id, producto_id, cantidad, deposito_id, lote_id, serie_id, observaciones, usuario_id)
                        VALUES ('SALIDA', 'REMITO_SALIDA', ?, ?, 1, ?, ?, ?, ?, ?)
                    ");
                    foreach ($seriesSeleccionadas as $serieId) {
                        $serie = $seriesData[(int)$serieId] ?? [];
                        $stmtMovSerie->execute([
                            $remitoId,
                            $productoId,
                            $depositoId,
                            $serie['lote_id'] ?? null,
                            (int)$serieId,
                            'Remito manual #' . $remitoId,
                            $usuarioId
                        ]);
                    }
                } else {
                    $this->db->prepare("
                        INSERT INTO movimientos_stock
                        (tipo, origen, referencia_id, producto_id, cantidad, deposito_id, lote_id, observaciones, usuario_id)
                        VALUES ('SALIDA', 'REMITO_SALIDA', ?, ?, ?, ?, ?, ?, ?)
                    ")->execute([
                        $remitoId,
                        $productoId,
                        $cantidad,
                        $depositoId,
                        $loteId,
                        'Remito manual #' . $remitoId,
                        $usuarioId
                    ]);
                }

                // Si el item tiene series, marcarlas como remitidas
                if (!empty($seriesSeleccionadas)) {
                    require_once BASE_PATH . '/app/models/Serie.php';
                    $serieModel = new Serie();
                    foreach ($seriesSeleccionadas as $serieId) {
                        $ok = $serieModel->marcarRemitida((int)$serieId, $remitoId);
                        if (!$ok) {
                            $s = $serieModel->find((int)$serieId);
                            $num = $s['numero_serie'] ?? $serieId;
                            throw new Exception("La serie #$num no está disponible (ya fue remitida o no existe).");
                        }
                    }
                }
            }

            // 2a-bis️⃣ Lineas de materias primas (config usar_venta_mp)
            if (!empty($itemsMp)) {
                foreach ($itemsMp as $mpId => $itemData) {
                    $mpId = (int)$mpId;
                    if ($mpId <= 0) {
                        throw new Exception('ID de materia prima inválido');
                    }

                    $cantidad = is_array($itemData) ? (float)($itemData['cantidad'] ?? 0) : (float)$itemData;
                    $precioUnitario = is_array($itemData) && array_key_exists('precio', $itemData)
                        ? (float)$itemData['precio']
                        : null;
                    $depositoId = is_array($itemData) && !empty($itemData['deposito_id'])
                        ? (int)$itemData['deposito_id']
                        : null;
                    $loteId = is_array($itemData) && !empty($itemData['lote_id'])
                        ? (int)$itemData['lote_id']
                        : null;
                    $seriesSeleccionadas = [];
                    if (is_array($itemData) && !empty($itemData['series']) && is_array($itemData['series'])) {
                        $seriesSeleccionadas = array_values(array_unique(array_filter(array_map('intval', $itemData['series']))));
                        $cantidad = count($seriesSeleccionadas);
                    }
                    if ($cantidad <= 0) continue;

                    $stmtMp = $this->db->prepare("SELECT nombre, precio_actual, usa_serie, usa_lote, alicuota_iva, tratamiento_iva FROM materias_primas WHERE id = ?");
                    $stmtMp->execute([$mpId]);
                    $mpDatos = $stmtMp->fetch(PDO::FETCH_ASSOC);
                    if (!$mpDatos) {
                        throw new Exception("La materia prima #$mpId no existe.");
                    }
                    $nombreMp = $mpDatos['nombre'] ?? "ID: $mpId";
                    $usaSerieMp = (int)($mpDatos['usa_serie'] ?? 0) === 1;
                    $usaLoteMp = (int)($mpDatos['usa_lote'] ?? 0) === 1;
                    if ($precioUnitario === null) {
                        $precioUnitario = (float)($mpDatos['precio_actual'] ?? 0);
                    }
                    $depositoValidacion = $depositoId ?: (new Deposito())->principalId();

                    if (!$usaSerieMp && !empty($seriesSeleccionadas)) {
                        throw new Exception("La materia prima '$nombreMp' no controla serie: no debe enviar series.");
                    }
                    if ($usaSerieMp) {
                        if (count($seriesSeleccionadas) !== (int)round($cantidad)) {
                            throw new Exception(
                                "La materia prima '$nombreMp' controla serie: debe seleccionar exactamente "
                                . (int)round($cantidad) . ' número(s) de serie.'
                            );
                        }
                        require_once BASE_PATH . '/app/models/Serie.php';
                        $serieModel = new Serie();
                        $lotesSeries = [];
                        $seriesData = [];
                        foreach ($seriesSeleccionadas as $serieId) {
                            $serie = $serieModel->find((int)$serieId);
                            if (!$serie || (int)($serie['materia_prima_id'] ?? 0) !== $mpId) {
                                throw new Exception("La serie #$serieId no pertenece a la materia prima '$nombreMp'.");
                            }
                            if (($serie['estado'] ?? '') !== 'DISPONIBLE' || (int)($serie['activo'] ?? 0) !== 1) {
                                throw new Exception("La serie {$serie['numero_serie']} no está disponible.");
                            }
                            if ((int)($serie['deposito_id'] ?? 0) !== (int)$depositoValidacion) {
                                throw new Exception("La serie {$serie['numero_serie']} no está en el depósito seleccionado.");
                            }
                            if ($usaLoteMp && empty($serie['lote_id'])) {
                                throw new Exception("La serie {$serie['numero_serie']} no tiene lote asignado.");
                            }
                            if (!empty($serie['lote_id'])) {
                                $lotesSeries[] = (int)$serie['lote_id'];
                            }
                            $seriesData[(int)$serieId] = $serie;
                        }
                        $lotesSeries = array_values(array_unique($lotesSeries));
                        $loteId = count($lotesSeries) === 1 ? $lotesSeries[0] : null;
                    } elseif ($usaLoteMp) {
                        if (empty($loteId)) {
                            throw new Exception("La materia prima '$nombreMp' controla lote: debe seleccionar un lote.");
                        }
                        require_once BASE_PATH . '/app/models/Lote.php';
                        $loteModel = new Lote();
                        $lote = $loteModel->find((int)$loteId);
                        if (!$lote || (int)$lote['materia_prima_id'] !== $mpId || (int)($lote['activo'] ?? 1) !== 1) {
                            throw new Exception("El lote seleccionado no pertenece a la materia prima '$nombreMp'.");
                        }
                        $stockLote = $loteModel->stockMateriaPrimaPorLote($mpId, (int)$loteId, (int)$depositoValidacion);
                        if ($stockLote + 0.0005 < $cantidad) {
                            throw new Exception(
                                "El lote seleccionado no tiene stock suficiente para '$nombreMp'. "
                                . 'Disponible: ' . number_format($stockLote, 2)
                                . ', solicitado: ' . number_format($cantidad, 2)
                            );
                        }
                    }

                    $stockMp = $depositoId
                        ? $this->stockDisponibleMateriaPrimaPorDeposito($mpId, $depositoId)
                        : $this->stockDisponibleMateriaPrima($mpId);
                    if ($stockMp + 0.0005 < $cantidad) {
                        $ubicacion = $depositoId ? ' del depósito seleccionado' : '';
                        throw new Exception(
                            "Stock insuficiente en" . $ubicacion . " para '$nombreMp'. Disponible: "
                            . number_format($stockMp, 2) . ', solicitado: ' . number_format($cantidad, 2)
                        );
                    }

                    $monedaMp = is_array($itemData)
                        ? DocumentoBimonetario::moneda((string)($itemData['moneda_codigo'] ?? 'ARS'))
                        : 'ARS';
                    $cotMp = is_array($itemData) && !empty($itemData['cotizacion'])
                        ? (float)$itemData['cotizacion']
                        : $cotDefaultManual;
                    if ($cotMp <= 0) { $cotMp = $cotDefaultManual; }
                    $precioMpArs = $monedaMp === 'USD' ? $precioUnitario * $cotMp : $precioUnitario;
                    $precioMpUsd = $monedaMp === 'USD' ? $precioUnitario : ($cotMp > 0 ? $precioUnitario / $cotMp : 0);
                    $subtotalMp = round($precioMpArs * $cantidad, 2);
                    $subtotalMpUsd = round($precioMpUsd * $cantidad, 2);
                    $alicuotaMpRaw = is_array($itemData) && isset($itemData['alicuota_iva']) && $itemData['alicuota_iva'] !== ''
                        ? (float)$itemData['alicuota_iva']
                        : (float)($mpDatos['alicuota_iva'] ?? 0);
                    $efMp = FiscalVenta::efectivoLinea(
                        $alicuotaMpRaw,
                        (is_array($itemData) ? ($itemData['tratamiento_iva'] ?? null) : null) ?? ($mpDatos['tratamiento_iva'] ?? null),
                        $contextoFiscal
                    );
                    $alicuotaMp = (float)$efMp['alicuota_iva'];
                    $tratamientoMp = $efMp['tratamiento_iva'];
                    $ivaMpArs = round($subtotalMp * $alicuotaMp / 100, 2);
                    $ivaMpUsd = round($subtotalMpUsd * $alicuotaMp / 100, 2);

                    $this->db->prepare("
                        INSERT INTO remitos_salida_detalle
                        (remito_id, producto_id, materia_prima_id, descripcion, cantidad, precio_unitario,
                         moneda_codigo, cotizacion, cotizacion_id,
                         precio_unitario_ars, precio_unitario_usd, importe_ars, importe_usd,
                         alicuota_iva, tratamiento_iva, iva_ars, iva_usd)
                        VALUES (?, NULL, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ")->execute([
                        $remitoId, $mpId, $cantidad, $precioUnitario,
                        $monedaMp, $cotMp, $cotManual['id'] ?: null,
                        $precioMpArs, $precioMpUsd, $subtotalMp, $subtotalMpUsd,
                        $alicuotaMp, $tratamientoMp, $ivaMpArs, $ivaMpUsd,
                    ]);

                    $totalArsEquivalente += $subtotalMp + $ivaMpArs;
                    $totalUsdEquivalente += $subtotalMpUsd + $ivaMpUsd;
                    if ($monedaMp === 'USD') { $totalUsdSolo += $subtotalMpUsd + $ivaMpUsd; }
                    else { $totalArsSolo += $subtotalMp + $ivaMpArs; }
                    $totalRemito += $subtotalMp + $ivaMpArs;

                    $depositoMov = $depositoId ?: (new Deposito())->principalId();
                    if ($usaSerieMp && !empty($seriesSeleccionadas)) {
                        $stmtMovMpSerie = $this->db->prepare("
                            INSERT INTO movimientos_stock
                            (tipo, origen, referencia_id, materia_prima_id, cantidad, deposito_id, lote_id, serie_id, observaciones, usuario_id)
                            VALUES ('SALIDA', 'REMITO_SALIDA', ?, ?, 1, ?, ?, ?, ?, ?)
                        ");
                        foreach ($seriesSeleccionadas as $serieId) {
                            $serie = $seriesData[(int)$serieId] ?? [];
                            $stmtMovMpSerie->execute([
                                $remitoId,
                                $mpId,
                                $depositoMov,
                                $serie['lote_id'] ?? null,
                                (int)$serieId,
                                'Remito manual #' . $remitoId,
                                $usuarioId
                            ]);
                        }
                        require_once BASE_PATH . '/app/models/Serie.php';
                        $serieModel = new Serie();
                        foreach ($seriesSeleccionadas as $serieId) {
                            $ok = $serieModel->marcarRemitida((int)$serieId, $remitoId);
                            if (!$ok) {
                                $s = $serieModel->find((int)$serieId);
                                $num = $s['numero_serie'] ?? $serieId;
                                throw new Exception("La serie #$num no está disponible (ya fue remitida o no existe).");
                            }
                        }
                    } else {
                        $this->db->prepare("
                            INSERT INTO movimientos_stock
                            (tipo, origen, referencia_id, materia_prima_id, cantidad, deposito_id, lote_id, observaciones, usuario_id)
                            VALUES ('SALIDA', 'REMITO_SALIDA', ?, ?, ?, ?, ?, ?, ?)
                        ")->execute([
                            $remitoId,
                            $mpId,
                            $cantidad,
                            $depositoMov,
                            $loteId,
                            'Remito manual #' . $remitoId,
                            $usuarioId
                        ]);
                    }

                }
            }

            // 2b️⃣ Detalle de items manuales (servicios, sin stock)
            foreach ($itemsManuales as $item) {
                if (empty($item['descripcion']) || ($item['cantidad'] ?? 0) <= 0) continue;

                $descripcion = $item['descripcion'];
                $cantidad = (float)($item['cantidad'] ?? 0);
                $precioUnitario = (float)($item['precio'] ?? 0);

                $monedaLibre = DocumentoBimonetario::moneda((string)($item['moneda_codigo'] ?? 'ARS'));
                $cotLibre = !empty($item['cotizacion']) ? (float)$item['cotizacion'] : $cotDefaultManual;
                if ($cotLibre <= 0) { $cotLibre = $cotDefaultManual; }
                $precioLibreArs = $monedaLibre === 'USD' ? $precioUnitario * $cotLibre : $precioUnitario;
                $precioLibreUsd = $monedaLibre === 'USD' ? $precioUnitario : ($cotLibre > 0 ? $precioUnitario / $cotLibre : 0);
                $subtotalLibre = round($precioLibreArs * $cantidad, 2);
                $subtotalLibreUsd = round($precioLibreUsd * $cantidad, 2);
                $alicuotaLibreRaw = isset($item['alicuota_iva']) && $item['alicuota_iva'] !== ''
                    ? (float)$item['alicuota_iva']
                    : 0;
                $efLibre = FiscalVenta::efectivoLinea($alicuotaLibreRaw, $item['tratamiento_iva'] ?? null, $contextoFiscal);
                $alicuotaLibre = (float)$efLibre['alicuota_iva'];
                $tratamientoLibre = $efLibre['tratamiento_iva'];
                $ivaLibreArs = round($subtotalLibre * $alicuotaLibre / 100, 2);
                $ivaLibreUsd = round($subtotalLibreUsd * $alicuotaLibre / 100, 2);

                $this->db->prepare("
                    INSERT INTO remitos_salida_detalle
                    (remito_id, producto_id, descripcion, cantidad, precio_unitario,
                     moneda_codigo, cotizacion, cotizacion_id,
                     precio_unitario_ars, precio_unitario_usd, importe_ars, importe_usd,
                     alicuota_iva, tratamiento_iva, iva_ars, iva_usd)
                    VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([
                    $remitoId, $descripcion, $cantidad, $precioUnitario,
                    $monedaLibre, $cotLibre, $cotManual['id'] ?: null,
                    $precioLibreArs, $precioLibreUsd, $subtotalLibre, $subtotalLibreUsd,
                    $alicuotaLibre, $tratamientoLibre, $ivaLibreArs, $ivaLibreUsd,
                ]);

                $totalArsEquivalente += $subtotalLibre + $ivaLibreArs;
                $totalUsdEquivalente += $subtotalLibreUsd + $ivaLibreUsd;
                if ($monedaLibre === 'USD') { $totalUsdSolo += $subtotalLibreUsd + $ivaLibreUsd; }
                else { $totalArsSolo += $subtotalLibre + $ivaLibreArs; }
                $totalRemito += $subtotalLibre + $ivaLibreArs;
            }

            // 3️⃣ Totales duales del remito manual (neto + IVA + impuestos)
            $recalcFiscal = $this->recalcularTotalesRemito($remitoId, $cotDefaultManual, $definicionesFiscales, $contextoFiscal);
            $otrosManual = FiscalVenta::totalesAgregados($recalcFiscal['tributos'] ?? []);
            $otrosArsManual = (float)($otrosManual['ars'] ?? 0);
            $otrosUsdManual = (float)($otrosManual['usd'] ?? 0);
            if ($otrosArsManual > 0 || $otrosUsdManual > 0) {
                if ($totalUsdSolo > 0) {
                    $totalUsdSolo += $otrosUsdManual;
                    $residuoArs = $otrosArsManual - ($otrosUsdManual * $cotDefaultManual);
                    if ($residuoArs > 0.009) {
                        $totalArsSolo += $residuoArs;
                    }
                    $totalArsEquivalente += $otrosArsManual;
                } else {
                    $totalArsSolo += $otrosArsManual;
                    $totalArsEquivalente += $otrosArsManual;
                }
            }

            // 4️⃣ Registrar débitos en cuenta corriente (por moneda)
            if ($clienteId && ($totalArsSolo > 0 || $totalUsdSolo > 0)) {
                require_once BASE_PATH . '/app/models/Cuentacorrientecliente.php';
                $ccModel = new CuentaCorrienteCliente();

                if ($totalArsSolo > 0) {
                    $ccModel->registrarDebito(
                        $clienteId,
                        $totalArsSolo,
                        'REMITO',
                        $remitoId,
                        $usuarioId,
                        'Remito manual #' . $remitoId,
                        $clienteNombre,
                        'ARS',
                        $cotDefaultManual,
                        null
                    );
                }
                if ($totalUsdSolo > 0) {
                    $ccModel->registrarDebito(
                        $clienteId,
                        $totalUsdSolo,
                        'REMITO',
                        $remitoId,
                        $usuarioId,
                        'Remito manual #' . $remitoId,
                        $clienteNombre,
                        'USD',
                        $cotDefaultManual,
                        $totalUsdSolo
                    );
                }

                // 5️⃣ Asiento contable automático (ARS)
                try {
                    require_once BASE_PATH . '/app/helpers/AsientoAutomatico.php';
                    $asientoAuto = new AsientoAutomatico();
                    $asientoAuto->ventaDebito($clienteId, $totalArsEquivalente, 'REMITO', $remitoId, $usuarioId, $clienteNombre);
                } catch (Exception $e) {
                    error_log("Error generando asiento para remito manual #{$remitoId}: " . $e->getMessage());
                }
            }

            $this->db->commit();
            return $remitoId;

        } catch (Exception $e) {
            $this->db->rollBack();
            error_log('Error al crear remito manual: ' . $e->getMessage() . ' - ' . __FILE__ . ':' . __LINE__);
            throw new Exception('Error al crear remito manual: ' . $e->getMessage());
        }
    }

    /**
     * Versión simplificada de find() para remitos manuales.
     */
    public function findManual(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                r.id AS NumRem,
                r.numero,
                r.cliente_nombre AS RazonSocial,
                r.cliente_cuit AS cuit,
                r.cliente_direccion AS direccion,
                r.cliente_email AS email,
                r.cliente_telefono AS telefono,
                r.cliente_localidad AS localidad,
                r.nota_pedido_id AS idNpRem,
                r.lista_precio_id,
                r.observaciones AS obsRemRem,
                r.created_at AS fecha,
                r.pdf_path,
                u.nombre AS UserRem
            FROM remitos_salida r
            JOIN users u ON u.id = r.usuario_id
            WHERE r.id = ?
        ");
        $stmt->execute([$id]);
        $remito = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$remito) return null;

        // Si tiene NP, traer datos del cliente de la NP
        if ($remito['idNpRem']) {
            $stmt2 = $this->db->prepare("
                SELECT c.razon_social, c.cuit, c.direccion, c.email, c.telefono, c.localidad
                FROM notas_pedido np
                JOIN clientes c ON c.id = np.cliente_id
                WHERE np.id = ?
            ");
            $stmt2->execute([$remito['idNpRem']]);
            $cli = $stmt2->fetch(PDO::FETCH_ASSOC);
            if ($cli) {
                $remito['RazonSocial'] = $cli['razon_social'];
                $remito['cuit'] = $cli['cuit'];
                $remito['direccion'] = $cli['direccion'];
                $remito['email'] = $cli['email'];
                $remito['telefono'] = $cli['telefono'];
                $remito['localidad'] = $cli['localidad'];
            }
        }

        // Detalle
        $stmt3 = $this->db->prepare("
            SELECT remdet.producto_id AS idProdRem, remdet.materia_prima_id AS idMpRem,
                   remdet.cantidad AS CantRem, remdet.precio_unitario AS precioUnitario,
                   COALESCE(p.nombre, mp.nombre, remdet.descripcion) AS ProdRem, remdet.descripcion
            FROM remitos_salida_detalle remdet
            LEFT JOIN productos p ON p.id = remdet.producto_id
            LEFT JOIN materias_primas mp ON mp.id = remdet.materia_prima_id
            WHERE remdet.remito_id = ?
        ");
        $stmt3->execute([$id]);
        $remito['detalle'] = $stmt3->fetchAll(PDO::FETCH_ASSOC);

        return $remito;
    }
}
