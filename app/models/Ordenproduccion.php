<?php
use Dompdf\Dompdf;
use Dompdf\Options;
require_once BASE_PATH . '/app/core/Model.php';
require_once BASE_PATH . '/app/models/Receta.php';
require_once BASE_PATH . '/app/models/Deposito.php';
require_once BASE_PATH . '/app/models/Serie.php';
require_once BASE_PATH . '/app/models/Lote.php';
require_once BASE_PATH . '/app/models/Reservaproductonp.php';
require_once BASE_PATH . '/app/models/Configuracion.php';
require_once BASE_PATH . '/app/models/Numerador.php';
class OrdenProduccion extends Model
{
    public function all(): array
    {
        return $this->db->query("
            SELECT op.*, COALESCE(p.nombre, op.producto_libre, 'Item libre') AS producto,
                   EXISTS(
                       SELECT 1 FROM ordenes_produccion_procesos opp
                       WHERE opp.orden_produccion_id = op.id
                   ) AS tiene_procesos
            FROM ordenes_produccion op
            LEFT JOIN productos p ON p.id = op.producto_id
            ORDER BY op.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
    public function crear(array $data): int //creo OP y reservo MP, pero si no hay stock de MP lanzo excepcion y rollback para no crear nada.
    {
        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }

        try {
            // Por defecto la OP nace aprobada y reserva MP al crearse (como hasta ahora).
            // Si la empresa desactiva op_automatica_aprobada, nace en BORRADOR y la
            // reserva se hace al aprobarla manualmente desde la vista de la OP.
            $autoAprobar = (new Configuracion())->activa('op_automatica_aprobada', true);
            $estadoInicial = $autoAprobar ? 'PENDIENTE' : 'BORRADOR';
            $planReserva = [
                'deposito_items' => $data['deposito_items'] ?? [],
                'lote_items'     => $data['lote_items'] ?? [],
                'series_items'   => $data['series_items'] ?? [],
            ];
            $num = (new Numerador())->siguienteConFormato('ORDEN_PRODUCCION');

            $stmt = $this->db->prepare("
                INSERT INTO ordenes_produccion
                (producto_id,producto_libre,receta_id,nota_pedido_id,numero,punto_venta,numero_comprobante,
                 cantidad,fecha_entrega,observaciones,usuario_id,estado,reserva_plan)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                !empty($data['producto_id']) ? (int)$data['producto_id'] : null,
                $data['producto_libre'] ?? null,
                $data['receta_id'],
                $data['nota_pedido_id'] ?? null,
                $num['numero'],
                $num['punto_venta'],
                $num['formateado'],
                $data['cantidad'],
                $data['f_entrega'],
                $data['observaciones'],
                $data['usuario_id'],
                $estadoInicial,
                $autoAprobar ? null : json_encode($planReserva, JSON_UNESCAPED_UNICODE),
            ]);

            $ordenId = (int)$this->db->lastInsertId();

            $this->crearProcesosOP((int)$ordenId, (int)$data['receta_id'], (float)$data['cantidad']);
            if ($autoAprobar) {
                $this->reservarMateriaPrima(
                    $ordenId,
                    $planReserva['deposito_items'],
                    $planReserva['lote_items'],
                    $planReserva['series_items']
                ); // hago la reserva de MP, si falla se lanza excepcion y hace rollback
            }

            if (!$inTransaction) {
                $this->db->commit();
            }
            return $ordenId;

        } catch (Exception $e) {
            if (!$inTransaction) {
                $this->db->rollBack(); //revierto los cambios si hubo error
            }
            error_log(__FILE__ . ':' . __LINE__ . ' - Error al crear la OP.'.$e->getMessage());
            throw $e;
        }
    }

    /**
     * Aprueba una OP en BORRADOR: reserva las materias primas con el plan
     * elegido al crearla y la pasa a PENDIENTE (lista para producir).
     */
    public function aprobar(int $id, ?array $planOverride = null): void
    {
        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $stmt = $this->db->prepare("SELECT * FROM ordenes_produccion WHERE id = ? FOR UPDATE");
            $stmt->execute([$id]);
            $orden = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$orden) {
                throw new Exception('La orden de produccion no existe.');
            }
            if ($orden['estado'] !== 'BORRADOR') {
                if ($orden['estado'] === 'PENDIENTE') {
                    throw new Exception('La orden de produccion ya esta aprobada.');
                }
                throw new Exception('La orden de produccion no esta pendiente de aprobacion.');
            }

            $plan = $planOverride;
            if ($plan === null && !empty($orden['reserva_plan'])) {
                $decodificado = json_decode((string)$orden['reserva_plan'], true);
                $plan = is_array($decodificado) ? $decodificado : [];
            }
            $plan = is_array($plan) ? $plan : [];

            $this->reservarMateriaPrima(
                $id,
                $plan['deposito_items'] ?? [],
                $plan['lote_items'] ?? [],
                $plan['series_items'] ?? []
            );

            $this->db->prepare("
                UPDATE ordenes_produccion
                SET estado = 'PENDIENTE', reserva_plan = NULL
                WHERE id = ?
            ")->execute([$id]);

            if (!$inTransaction) {
                $this->db->commit();
            }
        } catch (Exception $e) {
            if (!$inTransaction) {
                $this->db->rollBack();
            }
            error_log(__FILE__ . ':' . __LINE__ . ' - Error al aprobar la OP ' . $id . ': ' . $e->getMessage());
            throw $e;
        }
    }
    
    private function reservarMateriaPrima(
        int $ordenId,
        array $depositosSeleccionados = [],
        array $lotesSeleccionados = [],
        array $seriesSeleccionadas = []
    ): void {
        $orden = $this->find($ordenId);
        $receta = (new Receta())->detalle($orden['receta_id']);
        $usuarioId = $_SESSION['user_id'] ?? null;
        $fecha = defined('FECHA_ACTUAL') ? FECHA_ACTUAL : date('Y-m-d H:i:s');

        foreach ($receta as $item) {
            $mpId = (int)$item['materia_prima_id'];
            $cantidadNecesaria = (float)$item['cantidad'] * (float)$orden['cantidad'];
            $usaSerie = !empty($item['usa_serie']);
            $usaLote = !empty($item['usa_lote']);

            if ($usaSerie) {
                $seleccion = $seriesSeleccionadas[$mpId] ?? $seriesSeleccionadas[(string)$mpId] ?? [];
                $serieModel = new Serie();
                $totalSeries = 0;

                foreach ($seleccion as $depositoId => $ids) {
                    if (!is_array($ids)) continue;
                    $ids = array_values(array_unique(array_map('intval', $ids)));
                    foreach ($ids as $serieId) {
                        $serie = $serieModel->find($serieId);
                        if (!$serie || (int)$serie['materia_prima_id'] !== $mpId) {
                            throw new Exception('La serie #' . $serieId . ' no pertenece a la materia prima "' . $item['nombre'] . '".');
                        }
                        if (($serie['estado'] ?? '') !== 'DISPONIBLE' || (int)($serie['activo'] ?? 0) !== 1) {
                            throw new Exception('La serie ' . $serie['numero_serie'] . ' no está disponible.');
                        }
                        if ((int)($serie['deposito_id'] ?? 0) !== (int)$depositoId) {
                            throw new Exception('La serie ' . $serie['numero_serie'] . ' no está en el depósito seleccionado.');
                        }

                        $this->db->prepare("
                            INSERT INTO reservas_materia_prima
                            (orden_produccion_id, materia_prima_id, deposito_id, lote_id, serie_id, cantidad, cantidad_asignada)
                            VALUES (?, ?, ?, ?, ?, 1, 1)
                        ")->execute([$ordenId, $mpId, (int)$depositoId, $serie['lote_id'] ?? null, $serieId]);
                        $this->db->prepare("
                            INSERT INTO movimientos_stock
                            (tipo,origen,referencia_id,materia_prima_id,deposito_id,lote_id,serie_id,cantidad,observaciones,usuario_id,created_at)
                            values ('SALIDA','RESERVA',?,?,?,?,?,1,'Reserva de MP con serie para Orden de Produccion',?,?)
                        ")->execute([$ordenId, $mpId, (int)$depositoId, $serie['lote_id'] ?? null, $serieId, $usuarioId, $fecha]);

                        $this->db->prepare("
                            UPDATE series SET estado = 'CONSUMIDO', orden_produccion_id = ?, updated_at = NOW()
                            WHERE id = ? AND estado = 'DISPONIBLE'
                        ")->execute([$ordenId, $serieId]);

                        $totalSeries++;
                    }
                }

                if (abs($totalSeries - $cantidadNecesaria) > 0.0005) {
                    throw new Exception(
                        'La materia prima "' . $item['nombre'] . '" controla serie: seleccioná exactamente '
                        . (int)round($cantidadNecesaria) . ' número(s) de serie. Seleccionados: ' . $totalSeries . '.'
                    );
                }
                continue;
            }

            $asignaciones = $depositosSeleccionados[$mpId] ?? $depositosSeleccionados[(string)$mpId] ?? null;
            $fuentes = $this->resolverFuentesReserva(
                $mpId,
                $cantidadNecesaria,
                $asignaciones,
                (string)($item['nombre'] ?? '')
            );

            if ($usaLote) {
                $lotesPorDeposito = $lotesSeleccionados[$mpId] ?? $lotesSeleccionados[(string)$mpId] ?? [];
                $loteModel = new Lote();

                foreach ($fuentes as $fuente) {
                    $depositoId = (int)$fuente['deposito_id'];
                    $cantidadFuente = (float)$fuente['cantidad'];
                    if ($cantidadFuente <= 0) continue;

                    $loteId = !empty($lotesPorDeposito[$depositoId]) ? (int)$lotesPorDeposito[$depositoId] : null;
                    if (!$loteId) {
                        throw new Exception(
                            'La materia prima "' . $item['nombre'] . '" controla lote: seleccioná un lote para el depósito indicado.'
                        );
                    }
                    $lote = $loteModel->find($loteId);
                    if (!$lote || (int)$lote['materia_prima_id'] !== $mpId) {
                        throw new Exception('El lote seleccionado no pertenece a la materia prima "' . $item['nombre'] . '".');
                    }
                    $stockLote = $loteModel->stockMateriaPrimaPorLote($mpId, $loteId, $depositoId);
                    if ($stockLote + 0.0005 < $cantidadFuente) {
                        throw new Exception(
                            'El lote ' . $lote['codigo_lote'] . ' no tiene stock suficiente para "' . $item['nombre'] . '". '
                            . 'Disponible: ' . number_format($stockLote, 3, ',', '.')
                            . ', solicitado: ' . number_format($cantidadFuente, 3, ',', '.') . '.'
                        );
                    }

                    $this->db->prepare("
                        INSERT INTO reservas_materia_prima
                        (orden_produccion_id, materia_prima_id, deposito_id, lote_id, cantidad, cantidad_asignada)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ")->execute([$ordenId, $mpId, $depositoId, $loteId, $cantidadFuente, $cantidadFuente]);
                    $this->db->prepare("
                        INSERT INTO movimientos_stock
                        (tipo,origen,referencia_id,materia_prima_id,deposito_id,lote_id,cantidad,observaciones,usuario_id,created_at)
                        values ('SALIDA','RESERVA',?,?,?,?,?,'Reserva de MP por lote para Orden de Produccion',?,?)
                    ")->execute([$ordenId, $mpId, $depositoId, $loteId, $cantidadFuente, $usuarioId, $fecha]);
                }
                continue;
            }

            // Sin trazabilidad: una reserva y un movimiento por cada deposito.
            foreach ($fuentes as $fuente) {
                $depositoId = (int)$fuente['deposito_id'];
                $cantidadFuente = (float)$fuente['cantidad'];
                if ($cantidadFuente <= 0) continue;

                $this->db->prepare("
                    INSERT INTO reservas_materia_prima
                    (orden_produccion_id, materia_prima_id, deposito_id, cantidad, cantidad_asignada)
                    VALUES (?, ?, ?, ?, ?)
                ")->execute([$ordenId, $mpId, $depositoId, $cantidadFuente, $cantidadFuente]);
                $this->db->prepare("
                    INSERT INTO movimientos_stock
                    (tipo,origen,referencia_id,materia_prima_id,deposito_id,cantidad,observaciones,usuario_id,created_at)
                    values ('SALIDA','RESERVA',?,?,?,?,'Reserva de MP para Orden de Produccion',?,?)
                ")->execute([$ordenId, $mpId, $depositoId, $cantidadFuente, $usuarioId, $fecha]);
            }
        }
    }

    /**
     * Copia los procesos de la receta a la OP. Todas las piezas arrancan en el
     * primer proceso y los demas quedan en cero.
     */
    private function crearProcesosOP(int $ordenId, int $recetaId, float $cantidad): void
    {
        $procesos = (new Receta())->procesos($recetaId);
        if (empty($procesos)) {
            $procesos = [[
                'id' => null,
                'nombre' => 'Proceso 1',
                'minutos_por_unidad' => 0,
                'secuencia' => 1,
            ]];
        }

        $stmt = $this->db->prepare("
            INSERT INTO ordenes_produccion_procesos
            (orden_produccion_id, receta_proceso_id, nombre, minutos_por_unidad, secuencia, cantidad_en_proceso)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $primero = true;
        foreach ($procesos as $proceso) {
            $stmt->execute([
                $ordenId,
                $proceso['id'] ?? null,
                $proceso['nombre'],
                (float)($proceso['minutos_por_unidad'] ?? $proceso['horas_por_unidad'] ?? 0),
                (int)($proceso['secuencia'] ?? 0),
                0,
            ]);
            $primero = false;
        }
    }

    public function procesosOP(int $ordenId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM ordenes_produccion_procesos
            WHERE orden_produccion_id = ?
            ORDER BY secuencia ASC, id ASC
        ");
        $stmt->execute([$ordenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function tieneProcesos(int $ordenId): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM ordenes_produccion_procesos WHERE orden_produccion_id = ?
        ");
        $stmt->execute([$ordenId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function movimientosProcesos(int $ordenId, int $limite = 30): array
    {
        $limite = max(1, min(200, $limite));
        $stmt = $this->db->prepare("
            SELECT m.*,
                   po.nombre AS origen_nombre,
                   pd.nombre AS destino_nombre,
                   u.nombre AS usuario
            FROM ordenes_produccion_procesos_movimientos m
            LEFT JOIN ordenes_produccion_procesos po ON po.id = m.proceso_origen_id
            LEFT JOIN ordenes_produccion_procesos pd ON pd.id = m.proceso_destino_id
            LEFT JOIN users u ON u.id = m.usuario_id
            WHERE m.orden_produccion_id = ?
            ORDER BY m.id DESC
            LIMIT {$limite}
        ");
        $stmt->execute([$ordenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Inicia la produccion cargando piezas en el primer proceso.
     * Se puede llamar varias veces para cargar tandas; la primera vez
     * registra la fecha/hora de inicio de produccion.
     */
    public function iniciarPiezasProceso(int $ordenId, float $cantidad, int $usuarioId, string $observaciones = ''): bool
    {
        if ($cantidad <= 0) {
            $_SESSION['error'] = 'La cantidad a iniciar debe ser mayor a cero.';
            return false;
        }

        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("SELECT * FROM ordenes_produccion WHERE id = ? FOR UPDATE");
            $stmt->execute([$ordenId]);
            $orden = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$orden) throw new Exception('La orden de produccion no existe.');
            if ($orden['estado'] === 'BORRADOR') {
                throw new Exception('La orden esta pendiente de aprobacion. Aprobala antes de producir.');
            }
            if (in_array($orden['estado'], ['FINALIZADA', 'CANCELADA'], true)) {
                throw new Exception('La orden ya esta cerrada.');
            }

            $procesos = $this->procesosOP($ordenId);
            if (empty($procesos)) throw new Exception('La orden no tiene procesos cargados.');
            $primerProceso = $procesos[0];

            $totalFinalizado = $this->totalFinalizado($ordenId);
            $totalEnProceso = 0.0;
            foreach ($procesos as $proceso) {
                $totalEnProceso += (float)$proceso['cantidad_en_proceso'];
            }
            $pendiente = max(0, (float)$orden['cantidad'] - $totalFinalizado - $totalEnProceso);
            if ($cantidad > $pendiente + 0.0005) {
                throw new Exception(
                    'No se pueden iniciar ' . number_format($cantidad, 3, ',', '.')
                    . ' piezas: quedan ' . number_format($pendiente, 3, ',', '.')
                    . ' pendientes de cargar.'
                );
            }

            $checkProductos = $this->validarStockProductosOP($ordenId, $totalEnProceso + $cantidad);
            if ($checkProductos['estado'] !== 'ok') {
                throw new Exception(
                    'Stock insuficiente de productos componentes: '
                    . $this->resumenFaltantesProductos($checkProductos)
                );
            }

            $this->db->prepare("
                UPDATE ordenes_produccion_procesos
                SET cantidad_en_proceso = cantidad_en_proceso + ?
                WHERE id = ?
            ")->execute([$cantidad, (int)$primerProceso['id']]);

            $this->db->prepare("
                UPDATE ordenes_produccion
                SET estado = CASE WHEN estado = 'PENDIENTE' THEN 'EN_PRODUCCION' ELSE estado END,
                    produccion_inicio_at = COALESCE(produccion_inicio_at, NOW())
                WHERE id = ?
            ")->execute([$ordenId]);

            $this->db->prepare("
                INSERT INTO ordenes_produccion_procesos_movimientos
                (orden_produccion_id, proceso_origen_id, proceso_destino_id, cantidad, tipo, usuario_id, observaciones)
                VALUES (?, NULL, ?, ?, 'INICIO', ?, ?)
            ")->execute([
                $ordenId,
                (int)$primerProceso['id'],
                $cantidad,
                $usuarioId ?: null,
                $observaciones ?: null,
            ]);

            if (!$inTransaction) $this->db->commit();
            return true;
        } catch (Exception $e) {
            if (!$inTransaction) $this->db->rollBack();
            $_SESSION['error'] = 'No se pudo iniciar la produccion: ' . $e->getMessage();
            error_log('Error al iniciar piezas de OP ' . $ordenId . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Mueve piezas de un proceso al siguiente. No consume MP ni suma producto:
     * solo actualiza el tablero de procesos.
     */
    public function moverPiezasProceso(int $ordenId, int $procesoId, float $cantidad, int $usuarioId, string $observaciones = ''): bool
    {
        if ($cantidad <= 0) {
            $_SESSION['error'] = 'La cantidad a mover debe ser mayor a cero.';
            return false;
        }

        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("SELECT estado FROM ordenes_produccion WHERE id = ? FOR UPDATE");
            $stmt->execute([$ordenId]);
            $estado = $stmt->fetchColumn();
            if ($estado === false) throw new Exception('La orden de produccion no existe.');
            if ($estado === 'BORRADOR') {
                throw new Exception('La orden esta pendiente de aprobacion. Aprobala antes de producir.');
            }
            if (in_array($estado, ['FINALIZADA', 'CANCELADA'], true)) {
                throw new Exception('La orden ya esta cerrada.');
            }

            $checkProductos = $this->validarStockProductosOP($ordenId, $cantidad);
            if ($checkProductos['estado'] !== 'ok') {
                throw new Exception(
                    'Stock insuficiente de productos componentes: '
                    . $this->resumenFaltantesProductos($checkProductos)
                );
            }

            $procesos = $this->procesosOP($ordenId);
            $indice = null;
            foreach ($procesos as $i => $proceso) {
                if ((int)$proceso['id'] === $procesoId) {
                    $indice = $i;
                    break;
                }
            }
            if ($indice === null) throw new Exception('El proceso no pertenece a la orden.');
            if (!isset($procesos[$indice + 1])) {
                throw new Exception('Este es el ultimo proceso: usa Finalizar piezas.');
            }

            $origen = $procesos[$indice];
            $destino = $procesos[$indice + 1];

            $stmt = $this->db->prepare("
                UPDATE ordenes_produccion_procesos
                SET cantidad_en_proceso = cantidad_en_proceso - ?
                WHERE id = ? AND cantidad_en_proceso >= ?
            ");
            $stmt->execute([$cantidad, (int)$origen['id'], $cantidad]);
            if ($stmt->rowCount() === 0) {
                throw new Exception('No hay suficientes piezas en el proceso ' . $origen['nombre'] . '.');
            }

            $this->db->prepare("
                UPDATE ordenes_produccion_procesos
                SET cantidad_en_proceso = cantidad_en_proceso + ?
                WHERE id = ?
            ")->execute([$cantidad, (int)$destino['id']]);

            $this->db->prepare("
                INSERT INTO ordenes_produccion_procesos_movimientos
                (orden_produccion_id, proceso_origen_id, proceso_destino_id, cantidad, tipo, usuario_id, observaciones)
                VALUES (?, ?, ?, ?, 'MOVER', ?, ?)
            ")->execute([$ordenId, (int)$origen['id'], (int)$destino['id'], $cantidad, $usuarioId ?: null, $observaciones ?: null]);

            $this->db->prepare("
                UPDATE ordenes_produccion
                SET estado = CASE WHEN estado = 'PENDIENTE' THEN 'EN_PRODUCCION' ELSE estado END,
                    produccion_inicio_at = COALESCE(produccion_inicio_at, NOW())
                WHERE id = ?
            ")->execute([$ordenId]);

            if (!$inTransaction) $this->db->commit();
            return true;
        } catch (Exception $e) {
            if (!$inTransaction) $this->db->rollBack();
            $_SESSION['error'] = 'No se pudieron mover las piezas: ' . $e->getMessage();
            error_log('Error al mover piezas de proceso OP ' . $ordenId . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Finaliza piezas desde el ultimo proceso: las saca del tablero, registra
     * el avance confirmado (consumo de MP + stock de producto) y deja la OP
     * abierta hasta completar la cantidad pedida.
     */
    public function finalizarPiezasProceso(
        int $ordenId,
        int $procesoId,
        float $cantidad,
        int $usuarioId,
        string $observaciones = '',
        array $numerosSerie = [],
        ?string $codigoLote = null
    ): bool {
        if ($cantidad <= 0) {
            $_SESSION['error'] = 'La cantidad a finalizar debe ser mayor a cero.';
            return false;
        }

        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) $this->db->beginTransaction();

        try {
            $stmt = $this->db->prepare("SELECT * FROM ordenes_produccion WHERE id = ? FOR UPDATE");
            $stmt->execute([$ordenId]);
            $orden = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$orden) throw new Exception('La orden de produccion no existe.');
            if ($orden['estado'] === 'BORRADOR') {
                throw new Exception('La orden esta pendiente de aprobacion. Aprobala antes de producir.');
            }
            if (in_array($orden['estado'], ['FINALIZADA', 'CANCELADA'], true)) {
                throw new Exception('La orden ya esta cerrada.');
            }

            $productoId = !empty($orden['producto_id']) ? (int)$orden['producto_id'] : null;
            $usaSerie = $productoId ? $this->productoUsaSerie($productoId) : false;
            $usaLote = $productoId ? $this->productoUsaLote($productoId) : false;
            $loteId = null;

            if ($usaLote) {
                $codigo = trim((string)$codigoLote);
                if ($codigo === '') {
                    throw new Exception('El producto terminado controla lote: indique el código de lote de la producción.');
                }
                $loteId = (new Lote())->findOrCreate([
                    'codigo_lote' => $codigo,
                    'producto_id' => $productoId,
                ]) ?: null;
            }

            if ($usaSerie) {
                if (abs($cantidad - round($cantidad)) > 0.0005) {
                    throw new Exception('La cantidad a finalizar debe ser entera para un producto con N° de serie.');
                }
                $numerosSerie = array_values(array_filter(
                    array_map(fn($n) => trim((string)$n), $numerosSerie),
                    fn($n) => $n !== ''
                ));
                if (count($numerosSerie) !== (int)round($cantidad)) {
                    throw new Exception(
                        'El producto terminado controla serie: debe ingresar exactamente '
                        . (int)round($cantidad) . ' número(s) de serie.'
                    );
                }
                $serieModel = new Serie();
                foreach ($numerosSerie as $numero) {
                    if ($serieModel->existe($numero)) {
                        throw new Exception('El número de serie ' . $numero . ' ya existe en el sistema.');
                    }
                }
            }

            $checkProductos = $this->validarStockProductosOP($ordenId, $cantidad);
            if ($checkProductos['estado'] !== 'ok') {
                throw new Exception(
                    'Stock insuficiente de productos componentes: '
                    . $this->resumenFaltantesProductos($checkProductos)
                );
            }

            $procesos = $this->procesosOP($ordenId);
            if (empty($procesos)) throw new Exception('La orden no tiene procesos cargados.');

            $indice = null;
            foreach ($procesos as $i => $proceso) {
                if ((int)$proceso['id'] === $procesoId) {
                    $indice = $i;
                    break;
                }
            }
            if ($indice === null) throw new Exception('El proceso no pertenece a la orden.');
            if ($indice !== count($procesos) - 1) {
                throw new Exception('Solo se pueden finalizar piezas desde el ultimo proceso.');
            }

            $proceso = $procesos[$indice];
            $confirmado = $this->totalAvances($ordenId, true);
            $pedido = (float)$orden['cantidad'];
            if ($confirmado + $cantidad > $pedido + 0.0005) {
                $disponible = max(0, $pedido - $confirmado);
                throw new Exception(
                    'No se pueden finalizar ' . number_format($cantidad, 3, ',', '.') . ' piezas: la OP pide '
                    . number_format($pedido, 3, ',', '.') . ' y ya hay '
                    . number_format($confirmado, 3, ',', '.') . ' finalizadas. Disponible: '
                    . number_format($disponible, 3, ',', '.') . '.'
                );
            }

            $stmt = $this->db->prepare("
                UPDATE ordenes_produccion_procesos
                SET cantidad_en_proceso = cantidad_en_proceso - ?
                WHERE id = ? AND cantidad_en_proceso >= ?
            ");
            $stmt->execute([$cantidad, (int)$proceso['id'], $cantidad]);
            if ($stmt->rowCount() === 0) {
                throw new Exception('No hay suficientes piezas en el proceso ' . $proceso['nombre'] . '.');
            }

            $stmt = $this->db->prepare("
                INSERT INTO orden_produccion_detalle
                (orden_id, producto_id, registred_at, cantidad_producida, observaciones, user_id, confirma_produccion)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $ordenId,
                !empty($orden['producto_id']) ? (int)$orden['producto_id'] : null,
                defined('FECHA_ACTUAL') ? FECHA_ACTUAL : date('Y-m-d H:i:s'),
                $cantidad,
                'Finalizado desde proceso ' . $proceso['nombre'] . ($observaciones !== '' ? ': ' . $observaciones : ''),
                $usuarioId ?: null,
                defined('FECHA_ACTUAL') ? FECHA_ACTUAL : date('Y-m-d H:i:s'),
            ]);

            $this->aplicarAvanceConfirmado([
                'orden_id' => $ordenId,
                'producto_id' => $productoId,
                'cantidad_producida' => $cantidad,
                'lote_id' => $loteId,
                'numeros_serie' => $numerosSerie,
            ]);

            $this->db->prepare("
                INSERT INTO ordenes_produccion_procesos_movimientos
                (orden_produccion_id, proceso_origen_id, proceso_destino_id, cantidad, tipo, usuario_id, observaciones)
                VALUES (?, ?, NULL, ?, 'FINALIZAR', ?, ?)
            ")->execute([$ordenId, (int)$proceso['id'], $cantidad, $usuarioId ?: null, $observaciones ?: null]);

            $this->db->prepare("
                UPDATE ordenes_produccion
                SET estado = CASE WHEN estado = 'PENDIENTE' THEN 'EN_PRODUCCION' ELSE estado END,
                    produccion_inicio_at = COALESCE(produccion_inicio_at, NOW())
                WHERE id = ?
            ")->execute([$ordenId]);

            if (!$inTransaction) $this->db->commit();
            return true;
        } catch (Exception $e) {
            if (!$inTransaction) $this->db->rollBack();
            $_SESSION['error'] = 'No se pudieron finalizar las piezas: ' . $e->getMessage();
            error_log('Error al finalizar piezas de proceso OP ' . $ordenId . ': ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Stock actual de una MP en cada deposito activo (sin contar el de transito).
     */
    public function stockPorDepositoMP(int $mpId): array
    {
        $principalId = (new Deposito())->principalId();

        $stmt = $this->db->prepare("
            SELECT d.id, d.nombre, d.es_sobrante,
                   COALESCE(SUM(
                       CASE
                           WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                           WHEN m.tipo = 'SALIDA' THEN -m.cantidad
                       END
                   ), 0) AS stock
            FROM depositos d
            LEFT JOIN movimientos_stock m
                   ON m.materia_prima_id = ?
                  AND (m.deposito_id = d.id OR (m.deposito_id IS NULL AND d.id = ?))
            WHERE d.activo = 1 AND d.es_transito = 0 AND d.es_reservado_np = 0
            GROUP BY d.id, d.nombre, d.es_sobrante
            ORDER BY d.es_sobrante ASC, (d.id = ?) DESC, d.nombre
        ");
        $stmt->execute([$mpId, $principalId, $principalId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Genera los movimientos automaticos de sobrante de presentacion para una OP.
     *
     * Cuando una MP se consume desde un unico deposito no sobrante y tiene
     * presentacion (ej. barra de 6 M), se toma la cantidad necesaria de barras
     * completas y el resto de la ultima barra se mueve al deposito "MP sobrante":
     *   SALIDA  origen  -> sobrante
     *   ENTRADA sobrante <- sobrante
     * El stock total no cambia, solo se separa el resto.
     *
     * Es idempotente y ajustable: compara el sobrante objetivo con lo que ya se
     * movio para esa OP/MP/deposito y mueve solo la diferencia. Asi tambien
     * corrige una OP que se finalizo antes de confirmar todos los avances.
     * Se aplica por cada deposito de origen que no sea el propio sobrante.
     */
    public function registrarSobrantesAutomaticos(int $ordenId): void
    {
        $stmt = $this->db->prepare("
            SELECT r.materia_prima_id, r.deposito_id,
                   SUM(r.cantidad) AS consumido,
                   esp.presentacion
            FROM reservas_materia_prima r
            JOIN materias_primas mp ON mp.id = r.materia_prima_id
            LEFT JOIN materias_primas_especificaciones esp ON esp.materia_prima_id = mp.id
            WHERE r.orden_produccion_id = ? AND r.estado = 'CONSUMIDO'
            GROUP BY r.materia_prima_id, r.deposito_id, esp.presentacion
        ");
        $stmt->execute([$ordenId]);
        $consumos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($consumos)) {
            return;
        }

        $depositoModel = new Deposito();
        $sobranteId = $depositoModel->ensureSobrante();
        $principalId = $depositoModel->principalId();
        $usuarioId = $_SESSION['user_id'] ?? null;
        $fecha = defined('FECHA_ACTUAL') ? FECHA_ACTUAL : date('Y-m-d H:i:s');

        foreach ($consumos as $c) {
            $mpId = (int)$c['materia_prima_id'];
            $presentacion = (float)($c['presentacion'] ?? 0);
            $consumido = (float)$c['consumido'];
            if ($presentacion <= 0 || $consumido <= 0) {
                continue;
            }

            $depositoId = $c['deposito_id'] !== null ? (int)$c['deposito_id'] : $principalId;
            if ($depositoId <= 0 || $depositoId === $sobranteId) {
                continue;
            }

            $paquetes = (int)ceil(($consumido / $presentacion) - 0.0000001);
            $objetivo = round(($paquetes * $presentacion) - $consumido, 6);

            // Neto ya movido entre este deposito y el sobrante para esta OP/MP.
            $filtroDeposito = ($depositoId === $principalId)
                ? '(deposito_id = ? OR deposito_id IS NULL)'
                : 'deposito_id = ?';
            $stmt = $this->db->prepare("
                SELECT COALESCE(SUM(
                    CASE WHEN tipo = 'SALIDA' THEN cantidad
                         WHEN tipo = 'ENTRADA' THEN -cantidad END
                ), 0)
                FROM movimientos_stock
                WHERE referencia_id = ? AND origen = 'SOBRANTE_MP'
                  AND materia_prima_id = ? AND {$filtroDeposito}
            ");
            $stmt->execute([$ordenId, $mpId, $depositoId]);
            $existente = (float)$stmt->fetchColumn();

            $diferencia = round($objetivo - $existente, 6);
            if (abs($diferencia) <= 0.000001) {
                continue;
            }

            if ($diferencia > 0) {
                // Falta mover resto desde el deposito de origen al sobrante.
                $this->db->prepare("
                    INSERT INTO movimientos_stock
                    (tipo, origen, referencia_id, materia_prima_id, deposito_id, cantidad, observaciones, usuario_id, created_at)
                    VALUES ('SALIDA', 'SOBRANTE_MP', ?, ?, ?, ?, 'Sobrante automatico de presentacion enviado a MP sobrante', ?, ?)
                ")->execute([$ordenId, $mpId, $depositoId, $diferencia, $usuarioId, $fecha]);

                $this->db->prepare("
                    INSERT INTO movimientos_stock
                    (tipo, origen, referencia_id, materia_prima_id, deposito_id, cantidad, observaciones, usuario_id, created_at)
                    VALUES ('ENTRADA', 'SOBRANTE_MP', ?, ?, ?, ?, 'Sobrante automatico de presentacion recibido de produccion', ?, ?)
                ")->execute([$ordenId, $mpId, $sobranteId, $diferencia, $usuarioId, $fecha]);
            } else {
                // Hay mas sobrante que el objetivo: devolver el exceso al origen.
                $ajuste = abs($diferencia);
                $this->db->prepare("
                    INSERT INTO movimientos_stock
                    (tipo, origen, referencia_id, materia_prima_id, deposito_id, cantidad, observaciones, usuario_id, created_at)
                    VALUES ('SALIDA', 'SOBRANTE_MP', ?, ?, ?, ?, 'Ajuste de sobrante automatico: devolucion al deposito de origen', ?, ?)
                ")->execute([$ordenId, $mpId, $sobranteId, $ajuste, $usuarioId, $fecha]);

                $this->db->prepare("
                    INSERT INTO movimientos_stock
                    (tipo, origen, referencia_id, materia_prima_id, deposito_id, cantidad, observaciones, usuario_id, created_at)
                    VALUES ('ENTRADA', 'SOBRANTE_MP', ?, ?, ?, ?, 'Ajuste de sobrante automatico recibido desde MP sobrante', ?, ?)
                ")->execute([$ordenId, $mpId, $depositoId, $ajuste, $usuarioId, $fecha]);
            }

            error_log("[Produccion] OP {$ordenId} MP {$mpId}: sobrante objetivo {$objetivo}, movido antes {$existente}, ajuste {$diferencia}.");
        }
    }

    /**
     * Convierte las asignaciones del formulario (una o varias fuentes por MP) en
     * una lista de [deposito_id, cantidad]. Valida que la suma coincida con lo
     * necesario y que no se supere el stock de un deposito cuando hay stock total
     * suficiente. Si no vienen asignaciones, reparte automaticamente.
     */
    private function resolverFuentesReserva(int $mpId, float $cantidadNecesaria, $asignaciones, string $nombreMp = ''): array
    {
        $depositos = $this->stockPorDepositoMP($mpId);
        if (empty($depositos)) {
            throw new Exception('No hay depositos activos para reservar ' . $nombreMp . '.');
        }

        $porId = [];
        foreach ($depositos as $d) {
            $porId[(int)$d['id']] = $d;
        }

        // Compatibilidad con el formato viejo: deposito_items[mpId] = idDeposito.
        if (!is_array($asignaciones)) {
            $asignaciones = !empty($asignaciones)
                ? [(int)$asignaciones => $cantidadNecesaria]
                : [];
        }

        $fuentes = [];
        $totalAsignado = 0.0;
        foreach ($asignaciones as $depId => $cantidad) {
            $depId = (int)$depId;
            $cantidad = round((float)str_replace(',', '.', (string)$cantidad), 6);
            if ($cantidad <= 0) {
                continue;
            }
            if (!isset($porId[$depId])) {
                throw new Exception('El deposito seleccionado para ' . $nombreMp . ' no es valido.');
            }
            $fuentes[] = ['deposito_id' => $depId, 'cantidad' => $cantidad];
            $totalAsignado += $cantidad;
        }

        // Sin asignaciones (por ejemplo, JS deshabilitado): repartir automaticamente.
        if (empty($fuentes)) {
            $fuentes = $this->distribuirFuentesReserva($depositos, $cantidadNecesaria);
            $totalAsignado = array_sum(array_column($fuentes, 'cantidad'));
        }

        if (abs($totalAsignado - $cantidadNecesaria) > 0.0005) {
            throw new Exception(
                'Las fuentes de ' . $nombreMp . ' suman ' . number_format($totalAsignado, 3, ',', '.')
                . ' y se necesitan ' . number_format($cantidadNecesaria, 3, ',', '.') . '.'
            );
        }

        // Si el stock total alcanza, cada fuente debe caber en su deposito.
        // Si no alcanza, se permite negativo para planificar la compra.
        $stockTotal = 0.0;
        foreach ($depositos as $d) {
            $stockTotal += (float)$d['stock'];
        }
        if ($stockTotal + 0.0005 >= $cantidadNecesaria) {
            foreach ($fuentes as $fuente) {
                $disponible = (float)$porId[$fuente['deposito_id']]['stock'];
                if ($fuente['cantidad'] > $disponible + 0.0005) {
                    throw new Exception(
                        'El deposito "' . $porId[$fuente['deposito_id']]['nombre'] . '" no tiene stock suficiente de '
                        . $nombreMp . ' (asignado: ' . number_format($fuente['cantidad'], 3, ',', '.')
                        . ', disponible: ' . number_format($disponible, 3, ',', '.') . ').'
                    );
                }
            }
        }

        return $fuentes;
    }

    /**
     * Reparte una cantidad entre depositos: primero el principal, luego los
     * demas y por ultimo el sobrante. Si no alcanza, el resto va al principal
     * (permite crear la OP para planificar la compra).
     */
    private function distribuirFuentesReserva(array $depositos, float $cantidad): array
    {
        $restante = $cantidad;
        $fuentes = [];

        foreach ($depositos as $d) {
            if ($restante <= 0.000001) {
                break;
            }
            $disponible = max(0, (float)$d['stock']);
            $tomar = min($restante, $disponible);
            if ($tomar > 0.000001) {
                $fuentes[] = ['deposito_id' => (int)$d['id'], 'cantidad' => round($tomar, 6)];
                $restante -= $tomar;
            }
        }

        if ($restante > 0.000001) {
            $principalId = (int)$depositos[0]['id'];
            $agregado = false;
            foreach ($fuentes as &$fuente) {
                if ((int)$fuente['deposito_id'] === $principalId) {
                    $fuente['cantidad'] = round((float)$fuente['cantidad'] + $restante, 6);
                    $agregado = true;
                    break;
                }
            }
            unset($fuente);
            if (!$agregado) {
                $fuentes[] = [
                    'deposito_id' => $principalId,
                    'cantidad' => round($restante, 6),
                ];
            }
        }

        return $fuentes;
    }

    public function find(int $id): ?array //devuelve la info de la orden de produccion
    {
        $stmt = $this->db->prepare("
            SELECT op.*, COALESCE(p.nombre, op.producto_libre, 'Item libre') AS producto,
                   p.precio_venta, p.usa_serie, p.usa_lote, u.nombre AS nombre_user,
                   r.nombre AS receta, r.producto_id AS receta_producto_id
            FROM ordenes_produccion op
            LEFT JOIN productos p ON p.id = op.producto_id
            LEFT JOIN users u ON u.id=op.usuario_id
            LEFT JOIN recetas r ON r.id = op.receta_id
            WHERE op.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    public function findopdetalle(int $id): ?array //devuelve el detalle de la info
    {
        $stmt = $this->db->prepare("
            SELECT opd.*,p.nombre AS producto,u.nombre AS nombre_user
            FROM orden_produccion_detalle opd
            LEFT JOIN users u ON u.id=opd.user_id
            LEFT JOIN productos p ON p.id=opd.producto_id
            WHERE opd.orden_id = ?
            ORDER BY opd.registred_at ASC
        ");
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findreservas(int $ordenId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                r.materia_prima_id,
                mp.nombre,
                r.cantidad,
                r.estado,
                r.deposito_id,
                dep.nombre AS deposito_nombre,
                um.nombre AS unidad_medida,
                COALESCE(
                    (SELECT ocd.precio_unitario
                     FROM ordenes_compra_detalle ocd
                     JOIN ordenes_compra oc ON oc.id = ocd.orden_compra_id
                     WHERE ocd.materia_prima_id = r.materia_prima_id
                       AND oc.estado IN ('APROBADA','RECIBIDA','PARCIAL')
                     ORDER BY oc.created_at DESC
                     LIMIT 1),
                    mp.precio_actual,
                    0
                ) AS precio_unitario
            FROM reservas_materia_prima r
            JOIN materias_primas mp ON mp.id = r.materia_prima_id
            LEFT JOIN unidad_medida um ON um.id_medida = mp.id_unidadmedida
            LEFT JOIN depositos dep ON dep.id = r.deposito_id
            WHERE r.orden_produccion_id = ?
              AND r.estado = 'RESERVADO'
        ");
        $stmt->execute([$ordenId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function stockDisponible(int $mpId, float $cantidad): bool
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(
                CASE
                    WHEN tipo IN ('ENTRADA','AJUSTE') THEN cantidad
                    WHEN tipo = 'SALIDA' THEN -cantidad
                END
            ), 0)
            FROM movimientos_stock
            WHERE materia_prima_id = ?
        ");
        $stmt->execute([$mpId]);
        return (float)$stmt->fetchColumn() >= $cantidad;
    }

    public function stockDisponibleCantidad(int $mpId): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(
                    CASE
                        WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                        WHEN m.tipo = 'SALIDA' THEN -m.cantidad
                    END
                ),0) AS stock
            FROM materias_primas mp
            LEFT JOIN movimientos_stock m ON m.materia_prima_id = mp.id
            WHERE mp.id=? LIMIT 1
        ");
        $stmt->execute([$mpId]);
        return (float)$stmt->fetchColumn();
    }

    /**
     * Stock disponible de un producto componente. Si el producto usa series,
     * la fuente de verdad es la cantidad de series DISPONIBLES.
     */
    public function stockDisponibleProductoCantidad(int $productoId): float
    {
        if ($this->productoUsaSerie($productoId)) {
            return (new Serie())->countDisponiblesProducto($productoId);
        }

        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(
                CASE
                    WHEN tipo IN ('ENTRADA','AJUSTE') THEN cantidad
                    WHEN tipo = 'SALIDA' THEN -cantidad
                END
            ), 0)
            FROM movimientos_stock
            WHERE producto_id = ?
        ");
        $stmt->execute([$productoId]);
        return (float)$stmt->fetchColumn();
    }

    public function productoUsaSerie(int $productoId): bool
    {
        $stmt = $this->db->prepare("SELECT usa_serie FROM productos WHERE id = ?");
        $stmt->execute([$productoId]);
        return (bool)$stmt->fetchColumn();
    }

    public function productoUsaLote(int $productoId): bool
    {
        $stmt = $this->db->prepare("SELECT usa_lote FROM productos WHERE id = ?");
        $stmt->execute([$productoId]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Valida el stock de los productos que integran la receta para una
     * cantidad a producir. Devuelve el detalle de faltantes y el maximo
     * producible segun el componente mas limitante.
     */
    public function validarStockProductosReceta(int $recetaId, float $cantidad): array
    {
        $productos = (new Receta())->detalleProductos($recetaId);
        $faltantes = [];
        $items = [];
        $maxProducible = null;

        foreach ($productos as $producto) {
            $porUnidad = (float)$producto['cantidad'];
            $necesario = $porUnidad * $cantidad;
            $disponible = $this->stockDisponibleProductoCantidad((int)$producto['producto_id']);
            $faltante = max(0, $necesario - $disponible);

            if ($porUnidad > 0) {
                $maxItem = floor(($disponible + 0.0000001) / $porUnidad);
                $maxProducible = $maxProducible === null ? $maxItem : min($maxProducible, $maxItem);
            }

            $item = [
                'producto_id' => (int)$producto['producto_id'],
                'producto'    => $producto['nombre'],
                'sku'         => $producto['sku'] ?? null,
                'unidad'      => $producto['unidad_medida'] ?? '',
                'necesario'   => $necesario,
                'disponible'  => $disponible,
                'faltante'    => $faltante,
            ];
            $items[] = $item;

            if ($faltante > 0.0000001) {
                $faltantes[] = $item;
            }
        }

        return [
            'estado'         => empty($faltantes) ? 'ok' : 'error',
            'faltantes'      => $faltantes,
            'items'          => $items,
            'max_producible' => $maxProducible,
        ];
    }

    /**
     * Valida los productos componentes de una OP. Si no se indica cantidad,
     * se valida lo que queda por producir (pedido - finalizado).
     */
    public function validarStockProductosOP(int $ordenId, ?float $cantidad = null): array
    {
        $orden = $this->find($ordenId);
        if (!$orden) {
            return ['estado' => 'error', 'faltantes' => [], 'items' => [], 'max_producible' => null];
        }

        if ($cantidad === null) {
            $cantidad = max(0, (float)$orden['cantidad'] - $this->totalFinalizado($ordenId));
        }

        return $this->validarStockProductosReceta((int)$orden['receta_id'], (float)$cantidad);
    }

    /**
     * Texto corto con los faltantes de productos componentes.
     */
    public function resumenFaltantesProductos(array $check): string
    {
        if (empty($check['faltantes'])) {
            return '';
        }

        $partes = [];
        foreach ($check['faltantes'] as $f) {
            $partes[] = $f['producto'] . ' (faltan '
                . number_format((float)$f['faltante'], 3, ',', '.')
                . ' ' . ($f['unidad'] ?? '') . ')';
        }
        return implode(', ', $partes);
    }

    public function chequearStockReceta(int $recetaId, float $cantidad): array //chequeo de receta con la cantidad a producir de esa receta.
    {
        $receta = (new Receta())->detalle($recetaId); //traigo los datos de la receta, que incluye la cantidad de cada materia prima necesaria para producir 1 unidad del producto final. Luego multiplico esa cantidad por la cantidad a producir que me pasan por parametro, y chequeo si hay stock disponible para cada materia prima. Devuelvo un array con el estado general (ok, warning o error) y un detalle de las materias primas faltantes si las hubiera.

        $faltantes = [];
        $items = [];
        $ok = 0;
        foreach ($receta as $item) {
            $necesario = (float)$item['cantidad'] * $cantidad; //cantidad a producir * cantidad de ese item que se necesita para producir 1 unidad del producto final, me da la cantidad total necesaria de ese item para producir la cantidad deseada del producto final
            $disponibleTotal = !empty($item['usa_serie'])
                ? (new Serie())->countDisponiblesMateriaPrima((int)$item['materia_prima_id'])
                : $this->stockDisponibleCantidad($item['materia_prima_id']);

            if ($disponibleTotal < $necesario) { //comprar lo disponible y mostrar lo faltante, o directamente mostrar que no hay stock suficiente para esa cantidad a producir?
                $faltantes[] = [
                    'materia_prima_id' => $item['materia_prima_id'],
                    'materia_prima' => $item['nombre'],
                    'unidad'        => $item['unidad_medida'] ?? '',
                    'necesario'     => $necesario,
                    'disponible'    => $disponibleTotal,
                    'faltante'      => $necesario - $disponibleTotal
                ];
            } else {
                $ok++;
            }

            // Depositos con stock y sugerencia de reparto: primero el principal,
            // luego los demas y por ultimo el sobrante. El operario puede modificarlo.
            $depositos = $this->stockPorDepositoMP((int)$item['materia_prima_id']);
            $faltanteSugerir = $necesario;
            foreach ($depositos as &$d) {
                $disponibleDeposito = max(0, (float)$d['stock']);
                $sugerido = min($faltanteSugerir, $disponibleDeposito);
                $d['sugerido'] = round($sugerido, 6);
                $faltanteSugerir -= $sugerido;

                if (!empty($item['usa_lote'])) {
                    $d['lotes'] = (new Lote())->disponiblesMateriaPrima((int)$item['materia_prima_id'], (int)$d['id']);
                }
                if (!empty($item['usa_serie'])) {
                    $d['series'] = (new Serie())->disponibles((int)$d['id'], null, (int)$item['materia_prima_id']);
                }
            }
            unset($d);
            // Si no alcanza el stock, el faltante queda sugerido en el primer deposito
            // (permite crear la OP para planificar la compra).
            if ($faltanteSugerir > 0.000001 && !empty($depositos)) {
                $depositos[0]['sugerido'] = round((float)$depositos[0]['sugerido'] + $faltanteSugerir, 6);
            }

            $items[] = [
                'materia_prima_id' => (int)$item['materia_prima_id'],
                'materia_prima'    => $item['nombre'],
                'unidad'           => $item['unidad_medida'] ?? '',
                'necesario'        => $necesario,
                'disponible'       => $disponibleTotal,
                'presentacion'     => $item['presentacion'] ?? null,
                'usa_serie'        => !empty($item['usa_serie']),
                'usa_lote'         => !empty($item['usa_lote']),
                'depositos'        => $depositos,
            ];
        }

        $estado = 'ok'; // normalmente devuelve ok salvo no haya stock o si hay varios items y alguno no tiene stocks muestra warning.
        if (count($receta) > 0 && count($faltantes) === count($receta)) {
            $estado = 'error';
        } elseif (count($faltantes) > 0) {
            $estado = 'warning';
        }

        // Los productos que integran la receta tambien deben tener stock.
        $productosCheck = $this->validarStockProductosReceta($recetaId, $cantidad);
        if ($productosCheck['estado'] !== 'ok') {
            $estado = 'error';
        }

        return [
            'estado'              => $estado,
            'faltantes'           => $faltantes,
            'items'               => $items,
            'faltantes_productos' => $productosCheck['faltantes'],
            'productos'           => $productosCheck['items'],
            'max_producible'      => $productosCheck['max_producible'],
        ];
    }
    public function actualizarEstado(int $id, string $estado): void // aca tengo que cambiar para corregir cuando se tomas las reservas o se devuelven
    {
        error_log($id.'-'.$estado);
        if ($estado === 'EN_PRODUCCION') {
            $this->db->prepare("
                UPDATE ordenes_produccion
                SET estado = ?, produccion_inicio_at = COALESCE(produccion_inicio_at, NOW())
                WHERE id = ?
            ")->execute([$estado, $id]);
        } elseif ($estado === 'FINALIZADA') {
            $this->db->prepare("
                UPDATE ordenes_produccion
                SET estado = ?, finalizada_at = COALESCE(finalizada_at, NOW())
                WHERE id = ?
            ")->execute([$estado, $id]);
        } else {
            $stmt = $this->db->prepare("
                UPDATE ordenes_produccion
                SET estado = ?
                WHERE id = ?
            ");
            $stmt->execute([$estado, $id]);
        }

        if ($estado === 'FINALIZADA') {
            $this->registrarSobrantesAutomaticos($id);
        }
    }

    /**
     * Suma de avances de una OP. Si $soloConfirmados = true, cuenta unicamente
     * los avances ya confirmados (los que realmente produjeron).
     */
    private function totalAvances(int $ordenId, bool $soloConfirmados = false): float
    {
        $sql = "SELECT COALESCE(SUM(cantidad_producida), 0)
                FROM orden_produccion_detalle
                WHERE orden_id = ?";
        if ($soloConfirmados) {
            $sql .= " AND confirma_produccion IS NOT NULL";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$ordenId]);
        return (float)$stmt->fetchColumn();
    }

    public function totalFinalizado(int $ordenId): float
    {
        return $this->totalAvances($ordenId, true);
    }

    public function avances(array $data){ //llamo desde controlador avances para registrar producciones, aca solo inicio el
                                        //proceso de produccion, luego falta registrar el fin de produccion,
                                        //ahi es cuando hago los mov de stock producto.
        $this->db->beginTransaction();
        try {
            $ordenId = (int)$data['orden_id'];
            $nuevaCantidad = (float)$data['cantidad_producida'];
            if ($nuevaCantidad <= 0) {
                throw new Exception('La cantidad producida debe ser mayor a cero.');
            }

            $orden = $this->find($ordenId);
            if (!$orden) {
                throw new Exception('La orden de produccion no existe.');
            }
            if ($orden['estado'] === 'BORRADOR') {
                throw new Exception('La orden esta pendiente de aprobacion. Aprobala antes de producir.');
            }

            $checkProductos = $this->validarStockProductosOP($ordenId, $nuevaCantidad);
            if ($checkProductos['estado'] !== 'ok') {
                throw new Exception(
                    'Stock insuficiente de productos componentes: '
                    . $this->resumenFaltantesProductos($checkProductos)
                );
            }

            // No permitir cargar mas avances que lo pedido, contando tanto los
            // confirmados como los pendientes de confirmar.
            $comprometido = $this->totalAvances($ordenId, false);
            $pedido = (float)$orden['cantidad'];
            if ($comprometido + $nuevaCantidad > $pedido + 0.0005) {
                $disponible = max(0, $pedido - $comprometido);
                throw new Exception(
                    'La cantidad supera lo pedido. La OP pide ' . number_format($pedido, 3, ',', '.')
                    . ', ya hay ' . number_format($comprometido, 3, ',', '.')
                    . ' cargado/confirmado y quedan ' . number_format($disponible, 3, ',', '.')
                    . ' disponibles para cargar.'
                );
            }

            //pasos:
            //1 registrar el avance en la tabla de detalle de OP, esto me permite llevar un historial de los avances registrados
                //con fecha y hora, cantidad producida, observaciones, etc.
            //paso 2,3y4 solo se completan cuanso se confirma el avance.
            //2 actualizar el stock de producto incrementando la cantidad producida,esto debe agregarse en movimientos de stock
                //con el tipo de movimiento "ENTRADA" y la referencia a la OP, esto me permite tener el stock real del producto
                //actualizado a medida que se van registrando los avances, sin necesidad de esperar a que se complete toda la producción.
            //3 actualizar el stock de materia prima consumida, esto me permite tener el stock real, tambien en tabla movimientos
            //4 actualizar el estado de la orden de produccion a EN_PRODUCCION si no estaba en ese estado,
                //esto me permite tener el estado real de la orden actualizado a medida que se van registrando los avances,
                //y poder mostrarlo en la vista de avance.
            //1
            $stmt = $this->db->prepare("
                INSERT INTO orden_produccion_detalle
                (orden_id,producto_id,registred_at,cantidad_producida,observaciones,user_id)
                VALUES (?,?,?,?,?,?)
            ");
            $stmt->execute([
                $data['orden_id'],
                !empty($data['producto_id']) ? (int)$data['producto_id'] : null,
                $data['f_registro'],
                $data['cantidad_producida'],
                $data['observaciones'],
                $data['usuario_id']
            ]);
            //cambiar el estado de la orden si se completo o no, solo para finalizar?
            //10/7/26 no debo cambiar el estado, aca solo registro un avance
            //$dato_opid=(int) $data['orden_id']; //obtengo el id de produccion (tabla orden_produccion_detalle)
            //$change_estado= $this->estadoChange($dato_opid); // validar true.
            //error_log('Cambio de estado:'.$change_estado.' - '.__FILE__.":".__LINE__);
            //2 No debo insertar en la tabla de mov el ingreso de producto que viene de produccion, porque esto se confirma cuando se cierra el avance
            //error_log('Insertando movimiento de stock para el producto: '.$data['producto_id'].' - '.__FILE__.":".__LINE__);
            //cambiar el estado de la materia prima solo si lo producido alcanza lo pedido
            //si esta completa eliminar el dato de la tabla reserva MP antes cambiando el estado reservado a consumido.
            //a medida que se va agregando producccion se debe ir aumentando el stock del producto.
            /*if($change_estado === true){
                error_log('confirmo la creacion del avance pero no muevo stock todavia');
                //this->ajustarProducto($data['producto_id'],$data['cantidad_producida'],$data['observaciones'],$data['usuario_id'],'ENTRADA',$data['orden_id']);
            }*/
            $this->db->commit();
            $_SESSION['success']="Registro de Avance generado correctamente. Se espera su finalizacion de Produccion para actualizar el stock de producto y materia prima consumida.";
            return (int) $data['orden_id'];
        }catch(Exception $e){
            $this->db->rollBack();
            error_log($e->getMessage());
            $_SESSION['error']="Ocurrio un error al generar el registro de produccion. E: ".$e->getMessage();
            return (int) $data['orden_id'];
        }
    }

    public function estadoChange($id_orden): bool{
        /* TODO: cambiar el estado de una orden de produccion implica lo soguiente:
        *PRIMERO comprobar si la cantidad que se produce es la misma que se pide para cerrar la orden de un solo paso.
        *SEGUNDO la materia prima virtualmente esta en reserva, a medida que se avanza en la op se inserta la cantidad de mp con estado consumida, cuando reservado es = a (consumido+liberado) se cierra
        *asi se usa en la misma tabla el registro de reserva y el descuento a medida que se produce o si se anula.
        *TERCERO en ambos casos se debe incrementar en stock de producto la cantidad producida.
        */
        error_log("Se hizo un registro de avance para la orden: ".$id_orden." - ".__FILE__.":".__LINE__);
        try{
            $pedidas=$this->find($id_orden);
            $stmt = $this->db->prepare("
                SELECT SUM(cantidad_producida) FROM orden_produccion_detalle
                WHERE orden_id=? AND confirma_produccion IS NOT NULL
            ");
            $stmt->execute([$id_orden]);
            $producidas= (float)$stmt->fetchColumn();
            $total=(float) $pedidas['cantidad'] - $producidas; // si este valor da 0 la produccion esta completa sino sigue en produccion
            error_log((float)$pedidas['cantidad'].'-'.(float)$producidas.'- Total:'.$total.' - '.__FILE__.":".__LINE__);
            if($total==0){ // aca solo entra si la OP se completo de forma total en este registro de avance
                error_log('If si la producida es = a la pedida, solo si el avance creado es el que completa lo OP'.' - '.__FILE__.":".__LINE__);
                $stmt = $this->db->prepare("
                    UPDATE ordenes_produccion
                    SET estado = ?, finalizada_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute(['FINALIZADA', $id_orden]);
                $this->registrarSobrantesAutomaticos($id_orden);
            }
            return true;
        }catch(Exception $e){
            $this->db->rollBack();
            error_log($e->getMessage().' - '.__FILE__.":".__LINE__);
            $_SESSION['error']="Ocurrio un error al generar el cambio de estado en orden de produccion. E: ".$e->getMessage();
            //redirigir para mostrar el error
            return false;
        }

    }

    // esta funcion ajusta el stock de productos impactando en movimientos de stock.
    public function ajustarProducto(
        int $productoId,
        float $cantidad,
        string $motivo,
        int $usuarioId,
        string $tipo,
        int $orden_id,
        ?int $depositoId = null,
        ?int $loteId = null,
        ?int $serieId = null
    ): void {
        try {
            if ($cantidad == 0) {
            throw new Exception('La cantidad no puede ser 0');
            }
$this->db->prepare("
                INSERT INTO movimientos_stock
                (tipo, origen, producto_id, cantidad, deposito_id, lote_id, serie_id, observaciones, usuario_id,referencia_id)
                VALUES (?, 'OP', ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                $tipo,
                $productoId,
                $cantidad,
                $depositoId,
                $loteId,
                $serieId,
                $motivo,
                $usuarioId,
                $orden_id
            ]);
        } catch (Exception $e) {
            error_log('Error al ajustar stock: ' . $e->getMessage() . ' - ' . __FILE__ . ':' . __LINE__);
            $_SESSION['error'] = 'Error al ajustar stock: ' . $e->getMessage();
            $this->db->rollBack();
            throw $e;
        }
    }
    /**
     * Consume reservas vigentes de una MP conservando deposito, lote y serie.
     * Si una reserva se consume parcialmente se divide en dos filas.
     */
    private function consumirReservasMateriaPrima(int $ordenId, int $mpId, float $cantidad): void
    {
        if ($cantidad <= 0.0000001) {
            return;
        }

        $stmt = $this->db->prepare("
            SELECT id, cantidad, deposito_id, lote_id, serie_id
            FROM reservas_materia_prima
            WHERE orden_produccion_id = ? AND materia_prima_id = ? AND estado = 'RESERVADO'
            ORDER BY id ASC
            FOR UPDATE
        ");
        $stmt->execute([$ordenId, $mpId]);
        $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $fecha = defined('FECHA_ACTUAL') ? FECHA_ACTUAL : date('Y-m-d H:i:s');
        $usuarioId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        if ($usuarioId === null) {
            $stmtUsuario = $this->db->prepare("SELECT usuario_id FROM ordenes_produccion WHERE id = ?");
            $stmtUsuario->execute([$ordenId]);
            $usuarioId = (int)$stmtUsuario->fetchColumn() ?: null;
        }
        $restante = $cantidad;
        $consumirTodo = $this->db->prepare("
            UPDATE reservas_materia_prima
            SET estado = 'CONSUMIDO', procesado_at = ?
            WHERE id = ?
        ");
        $consumirParcial = $this->db->prepare("
            UPDATE reservas_materia_prima
            SET cantidad = cantidad - ?, cantidad_asignada = cantidad_asignada - ?
            WHERE id = ?
        ");
        $insertarConsumo = $this->db->prepare("
            INSERT INTO reservas_materia_prima
            (orden_produccion_id, materia_prima_id, deposito_id, lote_id, serie_id,
             cantidad, cantidad_asignada, estado, procesado_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'CONSUMIDO', ?)
        ");
        // Movimiento informativo del consumo de MP: la reserva ya descontó el
        // stock como SALIDA/RESERVA, por eso se registra como CONSUMO (no
        // vuelve a restar stock) y sirve para ver la trazabilidad en el historial.
        $insertarMovimientoConsumo = $this->db->prepare("
            INSERT INTO movimientos_stock
            (tipo, origen, referencia_id, materia_prima_id, deposito_id, lote_id, serie_id,
             cantidad, motivo, observaciones, usuario_id, created_at)
            VALUES ('CONSUMO', 'OP', ?, ?, ?, ?, ?, ?, '', ?, ?, ?)
        ");

        foreach ($reservas as $reserva) {
            if ($restante <= 0.0000001) break;

            $disponible = (float)$reserva['cantidad'];
            $tomar = min($disponible, $restante);
            if ($tomar <= 0.0000001) continue;

            if (abs($tomar - $disponible) <= 0.0000001) {
                $consumirTodo->execute([$fecha, (int)$reserva['id']]);
            } else {
                $consumirParcial->execute([$tomar, $tomar, (int)$reserva['id']]);
                $insertarConsumo->execute([
                    $ordenId,
                    $mpId,
                    $reserva['deposito_id'],
                    $reserva['lote_id'],
                    $reserva['serie_id'],
                    $tomar,
                    $tomar,
                    $fecha,
                ]);
            }

            $insertarMovimientoConsumo->execute([
                $ordenId,
                $mpId,
                $reserva['deposito_id'],
                $reserva['lote_id'],
                $reserva['serie_id'],
                $tomar,
                'Consumo de MP por produccion OP ID: ' . $ordenId,
                $usuarioId,
                $fecha,
            ]);

            $restante -= $tomar;
        }

        if ($restante > 0.0000001) {
            // Sin reserva suficiente: se registra el consumo sin trazabilidad.
            $insertarConsumo->execute([$ordenId, $mpId, null, null, null, $restante, $restante, $fecha]);
            $insertarMovimientoConsumo->execute([
                $ordenId,
                $mpId,
                null,
                null,
                null,
                $restante,
                'Consumo de MP sin reserva por produccion OP ID: ' . $ordenId,
                $usuarioId,
                $fecha,
            ]);
        }
    }

    /**
     * Reservas vigentes de una MP agrupadas por deposito de origen.
     */
    private function fuentesReservadas(int $ordenId, int $mpId): array
    {
        $stmt = $this->db->prepare("
            SELECT deposito_id, SUM(cantidad) AS cantidad
            FROM reservas_materia_prima
            WHERE orden_produccion_id = ? AND materia_prima_id = ? AND estado = 'RESERVADO'
            GROUP BY deposito_id
            ORDER BY deposito_id
        ");
        $stmt->execute([$ordenId, $mpId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Reparte una cantidad entre las fuentes reservadas, en proporcion a lo
     * reservado en cada deposito. Devuelve [deposito_id, cantidad].
     */
    private function distribuirCantidadFuentes(array $fuentes, float $cantidad): array
    {
        if (empty($fuentes) || $cantidad <= 0) {
            return [];
        }

        $totalReservado = 0.0;
        foreach ($fuentes as $f) {
            $totalReservado += (float)$f['cantidad'];
        }
        if ($totalReservado <= 0.000001) {
            return [];
        }

        $asignaciones = [];
        $restante = $cantidad;
        $ultimo = count($fuentes) - 1;

        foreach ($fuentes as $i => $f) {
            $cant = ($i === $ultimo)
                ? $restante
                : round($cantidad * ((float)$f['cantidad'] / $totalReservado), 6);
            $cant = min($cant, $restante);
            if ($cant > 0.000001) {
                $asignaciones[] = [
                    'deposito_id' => $f['deposito_id'] !== null ? (int)$f['deposito_id'] : null,
                    'cantidad' => round($cant, 6),
                ];
                $restante -= $cant;
            }
        }

        if ($restante > 0.000001) {
            $asignaciones[] = [
                'deposito_id' => $fuentes[0]['deposito_id'] !== null ? (int)$fuentes[0]['deposito_id'] : null,
                'cantidad' => round($restante, 6),
            ];
        }

        return $asignaciones;
    }

    //cancelamos un op, esto implica cambiar el estado de la OP a cancelada, eliminar las reservas de MP y 
    //devolver al stock la cantidad reservada, y si habia avances registrados cambiar el estado de esos avances a cancelados 
    //o eliminarlos segun como se quiera manejar el historial.
    public function cancelarProduccion(int $id):bool{
        error_log("Cancelacion de la OP id: ".$id." - ".__FILE__.":".__LINE__);
        //Primero evaluo que la OP no este finalizada, si esta finalizada no se puede cancelar.
        $stmt=$this->db->prepare("SELECT estado FROM ordenes_produccion where id=?");
        $stmt->execute([$id]);
        $estado=$stmt->fetchColumn();
        if($estado==='FINALIZADA'){
            error_log("La OP id: ".$id." ya esta finalizada, no se puede cancelar."." - ".__FILE__.":".__LINE__);
            $_SESSION['error']="La OP id: ".$id." ya esta finalizada, no se puede cancelar.";
            return false;
        }
        $inTransaction = $this->db->inTransaction();
        if (!$inTransaction) {
            $this->db->beginTransaction();
        }
        try {
            $fecha = defined('FECHA_ACTUAL') ? FECHA_ACTUAL : date('Y-m-d H:i:s');
            $usuarioId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
            if ($usuarioId === null) {
                $stmtUsuario = $this->db->prepare("SELECT usuario_id FROM ordenes_produccion WHERE id = ?");
                $stmtUsuario->execute([$id]);
                $usuarioId = (int)$stmtUsuario->fetchColumn() ?: null;
            }

            $stmt = $this->db->prepare("UPDATE ordenes_produccion SET estado = 'CANCELADA' WHERE id = ?");
            $stmt->execute([$id]);

            // Devuelve exactamente lo que quedo RESERVADO y sin consumir,
            // respetando deposito, lote y serie de cada reserva. Asi la reserva
            // queda liberada y el stock vuelve a su origen sin duplicar filas.
            $stmt = $this->db->prepare("
                SELECT id, materia_prima_id, deposito_id, lote_id, serie_id, cantidad
                FROM reservas_materia_prima
                WHERE orden_produccion_id = ? AND estado = 'RESERVADO'
                ORDER BY id ASC
                FOR UPDATE
            ");
            $stmt->execute([$id]);
            $reservasPendientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $insertarDevolucion = $this->db->prepare("
                INSERT INTO movimientos_stock
                (tipo, origen, referencia_id, materia_prima_id, deposito_id, lote_id, serie_id,
                 cantidad, motivo, observaciones, usuario_id, created_at)
                VALUES ('ENTRADA', 'CANCELACION_OP', ?, ?, ?, ?, ?, ?, '', 'Devolucion de MP reservada no consumida por cancelacion de OP', ?, ?)
            ");
            $liberarReserva = $this->db->prepare("
                UPDATE reservas_materia_prima
                SET estado = 'LIBERADO', procesado_at = ?
                WHERE id = ?
            ");
            $liberarSerie = $this->db->prepare("
                UPDATE series
                SET estado = 'DISPONIBLE', orden_produccion_id = NULL, updated_at = NOW()
                WHERE id = ? AND estado = 'CONSUMIDO'
            ");

            foreach ($reservasPendientes as $reserva) {
                $cantidadDevolver = (float)$reserva['cantidad'];
                if ($cantidadDevolver > 0.0000001) {
                    $insertarDevolucion->execute([
                        $id,
                        (int)$reserva['materia_prima_id'],
                        $reserva['deposito_id'],
                        $reserva['lote_id'],
                        $reserva['serie_id'],
                        $cantidadDevolver,
                        $usuarioId,
                        $fecha,
                    ]);
                }
                $liberarReserva->execute([$fecha, (int)$reserva['id']]);
                if (!empty($reserva['serie_id'])) {
                    $liberarSerie->execute([(int)$reserva['serie_id']]);
                }
            }

            // Si la OP se cancela despues de producir una parte, el resto de la
            // ultima presentacion de lo consumido queda en MP sobrante.
            $this->registrarSobrantesAutomaticos($id);

            if (!$inTransaction) {
                $this->db->commit();
            }
            return true;
        } catch (Exception $e) {
            //throw $th;
            error_log("Error al intentar anular/cancelar produccion, error: ".$e->getMessage().' - '.__FILE__.":".__LINE__);
            $_SESSION['error']="Error al intentar anular/cancelar produccion, error: ".$e->getMessage();
            if (!$inTransaction) {
                $this->db->rollBack();
            }
            return false;
        }
    }
    //devolvemos la cantidad producida relacinada a una OP, dentro orden_produccion_detalle.
    private function cantidadProducidaOP(int $op_id){
        try {
            $stmt = $this->db->prepare("
                SELECT SUM(cantidad_producida) FROM orden_produccion_detalle
                WHERE orden_id=? AND confirma_produccion IS NOT NULL
            ");
            $stmt->execute([$op_id]);
            return (float)$stmt->fetchColumn();
        } catch (Exception $e) {
            error_log("Error al Consultar la cantidad prodcida de la orden $op_id para ejecutar la cancelacion. ".$e->getMessage().' - '.__FILE__.":".__LINE__);
            $_SESSION['error']="Error al Consultar la cantidad prodcida de la orden $op_id para ejecutar la cancelacion. ".$e->getMessage();
            return;
        }

    }

    //funcion para confirmar el avance registrado en avances. Esto confirma un solo registro por vez
    /**
     * Aplica el consumo de MP, el ingreso del producto terminado y el cambio de
     * estado de una OP para un avance ya confirmado. No maneja transacciones:
     * la transaccion la controla quien llama (confirmaravance o finalizacion
     * de piezas desde el ultimo proceso).
     */
    private function aplicarAvanceConfirmado(array $avance): void
    {
        $ordenId = (int)$avance['orden_id'];
        $productoId = !empty($avance['producto_id']) ? (int)$avance['producto_id'] : null;
        $cantidadProducida = (float)$avance['cantidad_producida'];
        $esLibre = $productoId === null;
        $loteId = !empty($avance['lote_id']) ? (int)$avance['lote_id'] : null;
        $numerosSerie = $avance['numeros_serie'] ?? [];

        $stmt = $this->db->prepare("SELECT receta_id, nota_pedido_id FROM ordenes_produccion WHERE id=?");
        $stmt->execute([$ordenId]);
        $ordenDatos = $stmt->fetch(PDO::FETCH_ASSOC);
        $recetaId = $ordenDatos['receta_id'] ?? null;
        $notaPedidoId = !empty($ordenDatos['nota_pedido_id']) ? (int)$ordenDatos['nota_pedido_id'] : null;

        // Si la OP viene de una NP, el producto terminado queda reservado para
        // esa NP en el deposito "Deposito Productos Reservados (NP)". Un item
        // libre no genera stock de producto terminado: solo consume MP.
        // Los productos con lote/serie no usan la reserva automatica porque
        // esa reserva no guarda trazabilidad; quedan en el deposito principal
        // y el remito los toma con lote/serie.
        $productoTrazable = $productoId
            ? ($this->productoUsaSerie($productoId) || $this->productoUsaLote($productoId))
            : false;
        $depositoDestino = ($notaPedidoId && !$esLibre && !$productoTrazable)
            ? (new Deposito())->ensureReservadoNp()
            : null;

        $checkProductos = $this->validarStockProductosReceta((int)$recetaId, $cantidadProducida);
        if ($checkProductos['estado'] !== 'ok') {
            throw new Exception(
                'Stock insuficiente de productos componentes: '
                . $this->resumenFaltantesProductos($checkProductos)
            );
        }

        $stmt = $this->db->prepare("SELECT materia_prima_id, cantidad FROM recetas_detalle WHERE receta_id=? AND materia_prima_id IS NOT NULL");
        $stmt->execute([$recetaId]);
        $materiasPrimas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($materiasPrimas as $mp) {
            $cantidadMp = (float)$mp['cantidad'] * $cantidadProducida;
            if ($cantidadMp <= 0) continue;

            try {
                // Consume las reservas existentes conservando deposito, lote y
                // serie. Si una reserva se consume parcialmente, se divide.
                $this->consumirReservasMateriaPrima($ordenId, (int)$mp['materia_prima_id'], $cantidadMp);
                error_log("Consumo MP OK - OP {$ordenId} - MP {$mp['materia_prima_id']} - {$cantidadMp}");
            } catch (Exception $e) {
                error_log('Error al registrar consumo de MP en OP ' . $ordenId . ': ' . $e->getMessage());
            }
        }

        if (!$esLibre) {
            $usuarioProduccion = (int)($_SESSION['user_id'] ?? 0);
            $motivoProduccion = 'Ingreso por produccion OP ID: ' . $ordenId;

            if (!empty($numerosSerie)) {
                $depositoSerieId = $depositoDestino ?: (new Deposito())->principalId();
                $serieModel = new Serie();
                foreach ($numerosSerie as $numero) {
                    $serieId = $serieModel->create([
                        'producto_id' => $productoId,
                        'numero_serie' => $numero,
                        'lote_id' => $loteId,
                        'deposito_id' => $depositoSerieId,
                        'estado' => 'DISPONIBLE',
                        'orden_produccion_id' => $ordenId,
                    ]);

                    // Un movimiento por unidad para que el historial muestre
                    // el numero de serie propio de cada pieza.
                    $this->ajustarProducto(
                        $productoId,
                        1,
                        $motivoProduccion,
                        $usuarioProduccion,
                        'ENTRADA',
                        $ordenId,
                        $depositoSerieId,
                        $loteId,
                        $serieId
                    );
                }
            } else {
                $this->ajustarProducto(
                    $productoId,
                    $cantidadProducida,
                    $motivoProduccion,
                    $usuarioProduccion,
                    'ENTRADA',
                    $ordenId,
                    $depositoDestino,
                    $loteId
                );
            }

            if ($notaPedidoId && !$productoTrazable) {
                (new Reservaproductonp())->registrarProduccion(
                    $notaPedidoId,
                    $productoId,
                    $cantidadProducida,
                    $ordenId,
                    (int)($_SESSION['user_id'] ?? 0)
                );
            }
        } else {
            // Item libre: no hay producto en la base ni stock de producto
            // terminado. El consumo de MP ya se registro arriba y el ciclo
            // termina al remitir la NP con su linea libre.
            error_log("[Produccion] OP {$ordenId} es item libre: no se genera stock de producto terminado.");
        }

        $this->consumirProductosComponentes($ordenId, (int)$recetaId, $cantidadProducida);

        $this->estadoChange($ordenId);
    }

    /**
     * Descuenta del stock los productos que integran la receta (componentes).
     * Las series de esos productos pasan a CONSUMIDO. Se ejecuta dentro de la
     * transaccion de confirmacion de produccion.
     */
    private function consumirProductosComponentes(int $ordenId, int $recetaId, float $cantidadProducida): void
    {
        $stmt = $this->db->prepare("
            SELECT rd.producto_id, rd.cantidad, p.usa_serie, p.usa_lote
            FROM recetas_detalle rd
            JOIN productos p ON p.id = rd.producto_id
            WHERE rd.receta_id = ? AND rd.producto_id IS NOT NULL
        ");
        $stmt->execute([$recetaId]);
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($productos)) {
            return;
        }

        $serieModel = null;
        $usuarioId = $_SESSION['user_id'] ?? null;

        foreach ($productos as $producto) {
            $productoId = (int)$producto['producto_id'];
            $cantidad = (float)$producto['cantidad'] * $cantidadProducida;
            if ($cantidad <= 0.0000001) {
                continue;
            }

            $usaSerie = !empty($producto['usa_serie']);
            $usaLote = !empty($producto['usa_lote']);

            if ($usaSerie) {
                if ($serieModel === null) {
                    $serieModel = new Serie();
                }
                $seriesConsumidas = $serieModel->consumirDisponibles($productoId, $cantidad, $ordenId);
                if (!empty($seriesConsumidas)) {
                    $stmtMovSerie = $this->db->prepare("
                        INSERT INTO movimientos_stock
                        (tipo, origen, referencia_id, producto_id, cantidad, deposito_id, lote_id, serie_id, observaciones, usuario_id)
                        VALUES ('SALIDA', 'OP', ?, ?, 1, ?, ?, ?, ?, ?)
                    ");
                    foreach ($seriesConsumidas as $serieId) {
                        $serie = $serieModel->find((int)$serieId);
                        $stmtMovSerie->execute([
                            $ordenId,
                            $productoId,
                            $serie['deposito_id'] ?? null,
                            $serie['lote_id'] ?? null,
                            (int)$serieId,
                            'Consumo de producto componente con serie por produccion OP ID: ' . $ordenId,
                            $usuarioId,
                        ]);
                    }
                }
                continue;
            } elseif ($usaLote) {
                // Producto componente controlado por lote: consumir FIFO por
                // lote/deposito para no perder la trazabilidad.
                $this->consumirLotesProductoFIFO($productoId, $cantidad, $ordenId, $usuarioId);
                continue;
            }

            $this->db->prepare("
                INSERT INTO movimientos_stock
                (tipo, origen, referencia_id, producto_id, cantidad, deposito_id, observaciones, usuario_id)
                VALUES ('SALIDA', 'OP', ?, ?, ?, NULL, ?, ?)
            ")->execute([
                $ordenId,
                $productoId,
                $cantidad,
                'Consumo de producto componente por produccion OP ID: ' . $ordenId,
                $usuarioId,
            ]);
        }
    }

    /**
     * Consume lotes de un producto componente en orden FIFO, registrando un
     * movimiento por lote/deposito. Se usa para productos con usa_lote.
     */
    private function consumirLotesProductoFIFO(int $productoId, float $cantidad, int $ordenId, ?int $usuarioId): void
    {
        $stmt = $this->db->prepare("
            SELECT l.id,
                   SUM(CASE WHEN m.tipo IN ('ENTRADA','AJUSTE') THEN m.cantidad
                            WHEN m.tipo = 'SALIDA' THEN -m.cantidad END) AS stock
            FROM lotes l
            JOIN movimientos_stock m ON m.lote_id = l.id AND m.producto_id = ?
            WHERE l.producto_id = ? AND l.activo = 1
            GROUP BY l.id
            HAVING stock > 0.0005
            ORDER BY l.fecha_vencimiento IS NULL, l.fecha_vencimiento, l.id
        ");
        $stmt->execute([$productoId, $productoId]);
        $lotes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmtDeposito = $this->db->prepare("
            SELECT deposito_id,
                   SUM(CASE WHEN tipo IN ('ENTRADA','AJUSTE') THEN cantidad
                            WHEN tipo = 'SALIDA' THEN -cantidad END) AS stock
            FROM movimientos_stock
            WHERE producto_id = ? AND lote_id = ?
            GROUP BY deposito_id
            HAVING stock > 0.0005
            ORDER BY deposito_id
        ");
        $insertar = $this->db->prepare("
            INSERT INTO movimientos_stock
            (tipo, origen, referencia_id, producto_id, cantidad, deposito_id, lote_id, observaciones, usuario_id)
            VALUES ('SALIDA', 'OP', ?, ?, ?, ?, ?, ?, ?)
        ");

        $restante = $cantidad;
        foreach ($lotes as $lote) {
            if ($restante <= 0.0000001) break;

            $stmtDeposito->execute([$productoId, $lote['id']]);
            foreach ($stmtDeposito->fetchAll(PDO::FETCH_ASSOC) as $deposito) {
                if ($restante <= 0.0000001) break;

                $tomar = min((float)$deposito['stock'], $restante);
                if ($tomar <= 0.0000001) continue;

                $insertar->execute([
                    $ordenId,
                    $productoId,
                    $tomar,
                    $deposito['deposito_id'],
                    $lote['id'],
                    'Consumo de producto componente con lote por produccion OP ID: ' . $ordenId,
                    $usuarioId,
                ]);
                $restante -= $tomar;
            }
        }

        if ($restante > 0.0000001) {
            throw new Exception('No hay lotes suficientes del producto componente #' . $productoId . ' para produccion.');
        }
    }

    public function confirmaravance(int $id_avance, array $numerosSerie = [], ?string $codigoLote = null):bool{
        try {
            $this->db->beginTransaction();

            // Leer el avance antes de confirmar para validar el tope de produccion
            // y evitar dobles confirmaciones del mismo avance.
            $stmt = $this->db->prepare("
                SELECT id_tbl_ordendetalle, orden_id, producto_id, cantidad_producida, confirma_produccion
                FROM orden_produccion_detalle
                WHERE id_tbl_ordendetalle = ?
                FOR UPDATE
            ");
            $stmt->execute([$id_avance]);
            $filaAvance = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$filaAvance) {
                $this->db->rollBack();
                $_SESSION['error'] = 'El avance indicado no existe.';
                return false;
            }
            if (!empty($filaAvance['confirma_produccion'])) {
                // Ya estaba confirmado: no duplicar consumo ni stock de producto.
                $this->db->rollBack();
                return true;
            }

            $ordenId = (int)$filaAvance['orden_id'];
            $cantidadAvance = (float)$filaAvance['cantidad_producida'];
            $orden = $this->find($ordenId);
            if (!$orden) {
                $this->db->rollBack();
                $_SESSION['error'] = 'La orden de produccion no existe.';
                return false;
            }
            if ($orden['estado'] === 'BORRADOR') {
                $this->db->rollBack();
                $_SESSION['error'] = 'La orden esta pendiente de aprobacion. Aprobala antes de producir.';
                return false;
            }

            $productoId = !empty($orden['producto_id']) ? (int)$orden['producto_id'] : null;
            $usaSerie = $productoId ? $this->productoUsaSerie($productoId) : false;
            $usaLote = $productoId ? $this->productoUsaLote($productoId) : false;
            $loteId = null;

            if ($usaLote) {
                $codigo = trim((string)$codigoLote);
                if ($codigo === '') {
                    throw new Exception('El producto terminado controla lote: indique el código de lote.');
                }
                $loteId = (new Lote())->findOrCreate([
                    'codigo_lote' => $codigo,
                    'producto_id' => $productoId,
                ]) ?: null;
            }

            if ($usaSerie) {
                if (abs($cantidadAvance - round($cantidadAvance)) > 0.0005) {
                    throw new Exception('La cantidad del avance debe ser entera para un producto con N° de serie.');
                }
                $numerosSerie = array_values(array_filter(
                    array_map(fn($n) => trim((string)$n), $numerosSerie),
                    fn($n) => $n !== ''
                ));
                if (count($numerosSerie) !== (int)round($cantidadAvance)) {
                    throw new Exception(
                        'El producto terminado controla serie: debe ingresar exactamente '
                        . (int)round($cantidadAvance) . ' número(s) de serie.'
                    );
                }
                $serieModel = new Serie();
                foreach ($numerosSerie as $numero) {
                    if ($serieModel->existe($numero)) {
                        throw new Exception('El número de serie ' . $numero . ' ya existe en el sistema.');
                    }
                }
            }

            $filaAvance['lote_id'] = $loteId;
            $filaAvance['numeros_serie'] = $numerosSerie;

            $checkProductos = $this->validarStockProductosOP($ordenId, $cantidadAvance);
            if ($checkProductos['estado'] !== 'ok') {
                $this->db->rollBack();
                $_SESSION['error'] = 'No se puede confirmar el avance: stock insuficiente de productos componentes. '
                    . $this->resumenFaltantesProductos($checkProductos);
                return false;
            }

            $confirmadoSinEste = $this->totalAvances($ordenId, true);
            $pedido = (float)$orden['cantidad'];
            if ($confirmadoSinEste + $cantidadAvance > $pedido + 0.0005) {
                $disponible = max(0, $pedido - $confirmadoSinEste);
                $this->db->rollBack();
                $_SESSION['error'] = 'No se puede confirmar el avance: la OP pide '
                    . number_format($pedido, 3, ',', '.') . ' y ya hay '
                    . number_format($confirmadoSinEste, 3, ',', '.') . ' confirmado. '
                    . 'Disponible para confirmar: ' . number_format($disponible, 3, ',', '.') . '.';
                return false;
            }

            $stmt=$this->db->prepare("UPDATE orden_produccion_detalle set confirma_produccion=? WHERE id_tbl_ordendetalle=?");//Solo confirmo que se ha cerrado un avance
            $stmt->execute([FECHA_ACTUAL,$id_avance]);

            $this->aplicarAvanceConfirmado($filaAvance);

            $this->db->commit();
            error_log("Registro el cierre OK del avance: $id_avance. ".__FILE__.":".__LINE__);
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Error al intentar regitraar el cierre del avance $id_avance.". $e->getMessage().". ".__FILE__.":".__LINE__);
            if (empty($_SESSION['error'])) {
                $_SESSION['error'] = 'Error al confirmar el avance: ' . $e->getMessage();
            }
            return false;
        }
    }
    //devuelvo el id de una op luego de hacer un registro de avance
    public function numeroOP(int $id_avance):int {
        try {
            $stmt=$this->db->prepare("SELECT orden_id FROM orden_produccion_detalle WHERE id_tbl_ordendetalle=?");
            $stmt->execute([$id_avance]);
            $id_op=(int)$stmt->fetchColumn();
            return $id_op;
        } catch (Exception $e) {
            error_log("Error al intentar devolver el id de OP para el avance: $id_avance. ".$e->getMessage()."-".__FILE__.":".__LINE__);
            return 0;
        }
    }

    public function producirvsStockMP(int $recetaId, float $cantidad,int $idOP): array //chequeo de receta con la cantidad a producir de esa receta.
    {
        $receta = (new Receta())->detalle($recetaId); //traigo los datos de la receta, que incluye la cantidad de cada materia prima necesaria para producir 1 unidad del producto final. Luego multiplico esa cantidad por la cantidad a producir que me pasan por parametro, y chequeo si hay stock disponible para cada materia prima. Devuelvo un array con el estado general (ok, warning o error) y un detalle de las materias primas faltantes si las hubiera.

        $faltantes = [];
        $ok = 0;
        error_log(print_r($receta, true)." - ".__FILE__.":".__LINE__);
        foreach ($receta as $item) {
            $necesario = $item['cantidad'] * $cantidad; //cantidad a producir * cantidad de ese item que se necesita para producir 1 unidad del producto final, me da la cantidad total necesaria de ese item para producir la cantidad deseada del producto final
            $disponible = $this->stockDisponibleCantidad($item['materia_prima_id']); // disponible en movimientos_stock (stock libre para usar)
            $disponible_reservado = $this->stockReservadoCantidad($item['materia_prima_id'], $idOP); // stock reservado  de mp para una OP especifica
            error_log("MP: {$item['nombre']} - Necesario: $necesario - Disponible: $disponible - Disponible Reservado: $disponible_reservado. ".__FILE__.":".__LINE__);

            if ($disponible_reservado < $necesario) { //comprar lo disponible y mostrar lo faltante, o directamente mostrar que no hay stock suficiente para esa cantidad a producir?
                $faltantes[] = [
                    'materia_prima_id' => $item['materia_prima_id'],
                    'materia_prima' => $item['nombre'],
                    'necesario'     => $necesario,
                    'disponible'    => $disponible,
                    'faltante'      => $necesario - $disponible
                ];
            } else {
                $ok++;
            }
            
        }

        $estado = 'ok'; // normalmente devuelve ok salvo no haya stock o si hay varios items y alguno no tiene stocks muestra warning.
        if (count($receta) > 0 && count($faltantes) === count($receta)) {
            $estado = 'error';
        } elseif (count($faltantes) > 0) {
            $estado = 'warning';
        }

        $productosCheck = $this->validarStockProductosReceta($recetaId, $cantidad);
        if ($productosCheck['estado'] !== 'ok') {
            $estado = 'error';
        }

        return [
            'estado'              => $estado,
            'faltantes'           => $faltantes,
            'faltantes_productos' => $productosCheck['faltantes'],
            'productos'           => $productosCheck['items'],
            'max_producible'      => $productosCheck['max_producible'],
        ];
    }
    private function renderPdfHtml(int $id): string
    {
        $orden = $this->find($id);
        if (!$orden) {
            throw new Exception('Orden de produccion no encontrada.');
        }

        $stmt = $this->db->prepare("
            SELECT r.*, COALESCE(p.nombre, r.descripcion_libre, 'Item libre') AS producto
            FROM recetas r
            LEFT JOIN productos p ON p.id = r.producto_id
            WHERE r.id = ?
        ");
        $stmt->execute([(int)$orden['receta_id']]);
        $receta = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$receta) {
            $receta = [
                'id' => (int)$orden['receta_id'],
                'nombre' => 'Receta #' . (int)$orden['receta_id'],
                'producto' => $orden['producto'] ?? '',
                'proceso_fabrica' => '',
            ];
        }

        $stmt = $this->db->prepare("
            SELECT rd.cantidad, mp.nombre, mp.sku, um.nombre AS unidad_medida,
                   mp.usa_lote, mp.usa_serie
            FROM recetas_detalle rd
            JOIN materias_primas mp ON mp.id = rd.materia_prima_id
            LEFT JOIN unidad_medida um ON um.id_medida = mp.id_unidadmedida
            WHERE rd.receta_id = ? AND rd.materia_prima_id IS NOT NULL
            ORDER BY mp.nombre
        ");
        $stmt->execute([(int)$orden['receta_id']]);
        $materiasPrimas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare("
            SELECT rd.cantidad, p.nombre, p.sku, um.nombre AS unidad_medida,
                   p.usa_lote, p.usa_serie
            FROM recetas_detalle rd
            JOIN productos p ON p.id = rd.producto_id
            LEFT JOIN unidad_medida um ON um.id_medida = p.unidad_medida
            WHERE rd.receta_id = ? AND rd.producto_id IS NOT NULL
            ORDER BY p.nombre
        ");
        $stmt->execute([(int)$orden['receta_id']]);
        $productosComponentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare("
            SELECT opp.*, rp.costo
            FROM ordenes_produccion_procesos opp
            LEFT JOIN recetas_procesos rp ON rp.id = opp.receta_proceso_id
            WHERE opp.orden_produccion_id = ?
            ORDER BY opp.secuencia ASC, opp.id ASC
        ");
        $stmt->execute([$id]);
        $procesos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $totalFinalizado = $this->totalFinalizado($id);
        $totalEnProceso = 0.0;
        foreach ($procesos as $proceso) {
            $totalEnProceso += (float)$proceso['cantidad_en_proceso'];
        }
        $pendienteCargar = max(0, (float)$orden['cantidad'] - $totalFinalizado - $totalEnProceso);

        $reservas = $this->findreservas($id);
        $avances = $this->findopdetalle($id);

        $empresa = loadEmpresaFromDb();
        $logoPath = empresaLogoPath();
        $logo = ($logoPath && file_exists($logoPath))
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : '';

        ob_start();
        extract($data = [
            'orden' => $orden,
            'receta' => $receta,
            'materiasPrimas' => $materiasPrimas,
            'productosComponentes' => $productosComponentes,
            'procesos' => $procesos,
            'reservas' => $reservas,
            'avances' => $avances,
            'totalFinalizado' => $totalFinalizado,
            'totalEnProceso' => $totalEnProceso,
            'pendienteCargar' => $pendienteCargar,
            'empresa' => $empresa,
            'logo' => $logo,
        ]);
        require BASE_PATH . '/app/views/pdf/orden_produccion.php';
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

        $dir = empresaStoragePath('ordenes_produccion');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $filename = sprintf('orden_produccion_%09d.pdf', $id);
        $path = $dir . '/' . $filename;
        file_put_contents($path, $dompdf->output());

        $this->db->prepare("
            UPDATE ordenes_produccion SET pdf_path = ? WHERE id = ?
        ")->execute([$path, $id]);

        return $path;
    }

    //Devuelvo de la reserva de MP para un OP la cantidad Reservada - Consumida para tener el stock real que me queda para producir
    public function stockReservadoCantidad(int $mpId, int $idOP): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(cantidad), 0) AS saldo
            FROM reservas_materia_prima
            WHERE materia_prima_id = ?
              AND orden_produccion_id = ?
              AND estado = 'RESERVADO';
        ");
        $stmt->execute([$mpId, $idOP]);
        return (float)$stmt->fetchColumn();
    }

}
