<?php
$productosNpAprobacion = [];
$lineasLibresNpAprobacion = 0;
foreach (($np['detalle'] ?? []) as $dNp) {
    if (empty($dNp['producto_id'])) {
        $lineasLibresNpAprobacion++;
    } else {
        $productosNpAprobacion[(int)$dNp['producto_id']] = true;
    }
}
$puedeProduccionNp = count($productosNpAprobacion) === 1 && $lineasLibresNpAprobacion === 0;
// Fallback: si el controlador no envio la bandera, se deduce de la evaluacion.
if (!isset($soloRecetaLibre)) {
    $soloRecetaLibre = !empty($npProduccion['evaluacion']['es_libre'])
        && !empty($npProduccion['evaluacion']['elegible']);
}
?>
<h1>Nota de Pedido <?= e($np['numero_comprobante'] ?? numero_comprobante('NOTA_PEDIDO', (int)$np['id'])) ?></h1>

<p><strong>Cliente:</strong> <?= e($np['razon_social']) ?></p>
<p>
    <strong>Estado:</strong> <?= e($np['estado']) ?>
    <?php if (!empty($np['produccion_pendiente'])): ?>
        <span class="badge bg-warning text-dark ms-1">Pendiente de producir</span>
    <?php endif; ?>
    <?php if (($np['remitido'] ?? '') === 'RemitidoCompleto'): ?>
        <span class="badge bg-success ms-1">Remitido Completo</span>
    <?php endif; ?>
</p>
<?php if (!empty($np['fecha_entrega'])): ?>
    <p><strong>Entrega comprometida:</strong> <?= date('d/m/Y', strtotime($np['fecha_entrega'])) ?></p>
<?php endif; ?>
<?php if ($np['estado'] === 'ANULADA'): ?>
    <div class="alert alert-danger">
        <strong>Nota de Pedido ANULADA</strong><br>
        <strong>Motivo:</strong> <?= nl2br(htmlspecialchars($np['motivo_anulacion'])) ?><br>
        <small class="text-muted">
            Anulada el <?= date('d/m/Y H:i', strtotime($np['anulado_at'])) ?>
        </small>
    </div>
<?php endif; ?>
<?php if (!empty($np['presupuesto_id'])): ?>
    <div class="mb-3">
        <strong>Presupuesto asociado:</strong>
        <a href="<?= BASE_URL ?>/presupuestos/show/<?= (int)$np['presupuesto_id'] ?>"
           class="btn btn-outline-primary btn-sm">
            Ver Presupuesto #<?= (int)$np['presupuesto_id'] ?>
            (<?= date('d/m/Y', strtotime($np['presupuesto_fecha'])) ?>)
        </a>
    </div>
<?php else: ?>
    <div class="mb-3 text-muted">
        <strong>Presupuesto:</strong> Sin presupuesto asociado
    </div>
<?php endif; ?>

<?php if (!empty($listaPrecioNombre)): ?>
    <div class="mb-3">
        <strong>Lista de precios:</strong> <?= htmlspecialchars($listaPrecioNombre) ?>
    </div>
<?php endif; ?>

<?php if ($np['observaciones']): ?>
<p><strong>Observaciones:</strong> <?= nl2br(e($np['observaciones'])) ?></p>
<?php endif ?>

<?php $adjModulo = 'NOTA_PEDIDO'; $adjDocId = (int)$np['id'];
      require BASE_PATH . '/app/views/adjuntos/panel.php'; ?>

<?php $cpModulo = 'NOTA_PEDIDO'; $cpDocId = (int)$np['id'];
      $cpEditable = true;
      $cpEditAction = BASE_URL . '/notaspedido/guardar-campos/' . (int)$np['id'];
      $cpQuitarBase = BASE_URL . '/notaspedido/quitar-valor';
      require BASE_PATH . '/app/views/campos_personalizados/panel.php'; ?>

<div class="table-scroll mt-3">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Precio</th>
                <th>Moneda</th>
                <th>Subtotal</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $totalArs = 0;
            $totalUsd = 0;
            $cotDoc = (float)($np['cotizacion'] ?? 1);
            if ($cotDoc <= 0) { $cotDoc = 1; }
            require_once BASE_PATH . '/app/helpers/FiscalVenta.php';
            $fiscalTributosNp = FiscalVenta::tributosDeDocumento('NOTA_PEDIDO', (int)($np['id'] ?? 0));
            $resumenMonedas = Totalizador::resumenPorMoneda($np['detalle'] ?? [], $fiscalTributosNp);
            foreach ($np['detalle'] as $d):
                $mon = strtoupper((string)($d['moneda_codigo'] ?? 'ARS'));
                $cot = (float)($d['cotizacion'] ?? $cotDoc);
                if ($cot <= 0) { $cot = $cotDoc; }
                $sub = (float)$d['cantidad'] * (float)$d['precio'];
                $subArs = (float)($d['importe_ars'] ?? 0);
                $subUsd = (float)($d['importe_usd'] ?? 0);
                if ($subArs == 0.0 && $subUsd == 0.0 && $sub != 0.0) {
                    if ($mon === 'USD') { $subUsd = $sub; $subArs = $sub * $cot; }
                    else { $subArs = $sub; $subUsd = $cot > 0 ? $sub / $cot : 0; }
                }
                $totalArs += $subArs;
                $totalUsd += $subUsd;
            ?>
            <tr>
                <td>
                    <?= htmlspecialchars($d['nombre']) ?>
                    <?php if (!empty($d['materia_prima_id'])): ?>
                        <span class="badge bg-info text-dark">Materia prima</span>
                    <?php elseif (empty($d['producto_id'])): ?>
                        <span class="badge bg-info">Libre</span>
                    <?php endif; ?>
                </td>
                <td><?= number_format($d['cantidad'], 3) ?></td>
                <td><?= money($d['precio'], $mon) ?></td>
                <td><span class="badge <?= $mon === 'USD' ? 'bg-success' : 'bg-secondary' ?>"><?= e($mon) ?></span></td>
                <td><?= money($sub, $mon) ?></td>
                <td>
                    <?php if (!empty($d['materia_prima_id'])): ?>
                        <span class="text-muted small">Materia prima</span>
                    <?php elseif (empty($d['producto_id'])): ?>
                        <?php if (!empty($usarRecetasLibres)): ?>
                            <?php if (!empty($d['receta_id']) && !empty($recetasLibres[(int)$d['id']])): ?>
                                <a href="<?= BASE_URL ?>/recetas/show/<?= (int)$d['receta_id'] ?>"
                                   class="btn btn-sm btn-outline-info">
                                    <i class="bi bi-book"></i> Ver receta
                                </a>
                                <?php if ($np['estado'] === 'BORRADOR'): ?>
                                    <a href="<?= BASE_URL ?>/recetas/edit/<?= (int)$d['receta_id'] ?>"
                                       class="btn btn-sm btn-outline-warning">
                                        <i class="bi bi-pencil"></i> Editar receta
                                    </a>
                                <?php endif; ?>
                            <?php elseif (empty($d['receta_id']) && ($np['estado'] === 'BORRADOR'
                                || ($np['estado'] === 'APROBADA'
                                    && empty($npProduccion['orden'])
                                    && ($np['remitido'] ?? '') !== 'RemitidoCompleto'))): ?>
                                <a href="<?= BASE_URL ?>/recetas/create?nota_pedido_detalle_id=<?= (int)$d['id'] ?>&amp;volver=nota-<?= (int)$np['id'] ?>"
                                   class="btn btn-sm btn-outline-info">
                                    <i class="bi bi-plus-circle"></i> Crear receta
                                </a>
                            <?php elseif (!empty($d['receta_id'])): ?>
                                <span class="badge bg-secondary" title="La receta está inactiva o no disponible">Receta inactiva</span>
                            <?php endif; ?>
                        <?php endif; ?>
                        <form method="POST"
                              action="<?= BASE_URL ?>/notaspedido/agregar-producto/<?= (int)$np['id'] ?>/<?= (int)$d['id'] ?>"
                              class="d-inline"
                              onsubmit="return confirm('¿Agregar este producto a la base de productos? Después podrá editarlo en Productos.');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
                            <button class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-plus-circle"></i> Agregar a Productos
                            </button>
                        </form>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/productos/update/<?= (int)$d['producto_id'] ?>"
                           class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-pencil"></i> Editar producto
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach ?>
        </tbody>
        <tfoot>
            <?php
            $mostrarArs = !empty($resumenMonedas['ARS']['presente']);
            $mostrarUsd = !empty($resumenMonedas['USD']['presente']);
            if (!$mostrarArs && !$mostrarUsd) { $mostrarArs = true; }
            ?>
            <?php if ($mostrarArs): ?>
                <tr><th colspan="5" class="text-end">Subtotal ARS</th><th><?= money($resumenMonedas['ARS']['subtotal'] ?? 0, 'ARS') ?></th></tr>
                <tr><th colspan="5" class="text-end">IVA ARS</th><th><?= money($resumenMonedas['ARS']['iva'] ?? 0, 'ARS') ?></th></tr>
                <tr><th colspan="5" class="text-end">Total ARS</th><th><?= money($resumenMonedas['ARS']['total'] ?? 0, 'ARS') ?></th></tr>
            <?php endif; ?>
            <?php if ($mostrarUsd): ?>
                <tr><th colspan="5" class="text-end">Subtotal USD</th><th><?= money($resumenMonedas['USD']['subtotal'] ?? 0, 'USD') ?></th></tr>
                <tr><th colspan="5" class="text-end">IVA USD</th><th><?= money($resumenMonedas['USD']['iva'] ?? 0, 'USD') ?></th></tr>
                <tr><th colspan="5" class="text-end">Total USD</th><th><?= money($resumenMonedas['USD']['total'] ?? 0, 'USD') ?></th></tr>
            <?php endif; ?>
            <tr>
                <th colspan="5" class="text-end">Cotizacion aplicada</th>
                <th><?= fx($cotDoc) ?></th>
            </tr>
        </tfoot>
    </table>
</div>

<?php $fiscalResumenModulo = 'NOTA_PEDIDO'; $fiscalResumenDocId = (int)($np['id'] ?? 0); require BASE_PATH . '/app/views/fiscal/tributos_detalle.php'; ?>

<?php if (!empty($usarRecetasLibres) && !empty($recetasLibres)): ?>
    <?php foreach ($np['detalle'] as $lineaNp): ?>
        <?php if (empty($lineaNp['producto_id']) && !empty($recetasLibres[(int)$lineaNp['id']])): ?>
            <?php
            $resumen = $recetasLibres[(int)$lineaNp['id']];
            $titulo = 'Receta del ítem libre';
            $precioLinea = (float)$lineaNp['precio'];
            $volverUrl = null;
            require BASE_PATH . '/app/views/recetas/_resumen_card.php';
            ?>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<?php if (!empty($npProduccion['configActiva'])): ?>
    <div class="card mb-3 border-warning">
        <div class="card-header bg-warning-subtle">
            <strong><i class="bi bi-diagram-3"></i> Producción desde receta</strong>
        </div>
        <div class="card-body">
            <?php if (!empty($npProduccion['orden'])): ?>
                <?php
                $producidoOp = (float)($npProduccion['orden']['producido'] ?? 0);
                $pedidoOp = (float)($npProduccion['orden']['cantidad'] ?? 0);
                $pendienteOp = max(0, $pedidoOp - $producidoOp);
                $remitidoOp = 0.0;
                foreach (($detalleReserva ?? []) as $lineaRemitida) {
                    $remitidoOp += (float)($lineaRemitida['remitida'] ?? 0);
                }
                $producidoPendienteRemitir = max(0, $producidoOp - $remitidoOp);
                $puedeRemitirProduccion = $np['estado'] === 'APROBADA'
                    && ($np['remitido'] ?? '') !== 'RemitidoCompleto'
                    && $producidoPendienteRemitir > 0;
                ?>
                <div class="alert alert-success mb-0">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            Esta Nota de Pedido ya generó la
                            <a href="<?= BASE_URL ?>/ordenproduccion/show/<?= (int)$npProduccion['orden']['id'] ?>">
                                Orden de Producción #<?= (int)$npProduccion['orden']['id'] ?>
                            </a>
                            <span class="badge bg-success"><?= htmlspecialchars($npProduccion['orden']['estado']) ?></span>
                            <div class="small mt-1">
                                Producido: <strong><?= number_format($producidoOp, 3, ',', '.') ?></strong>
                                / <?= number_format($pedidoOp, 3, ',', '.') ?>
                                <?php if ($remitidoOp > 0): ?>
                                    &mdash; Remitido: <strong><?= number_format($remitidoOp, 3, ',', '.') ?></strong>
                                <?php endif; ?>
                                <?php if ($pendienteOp > 0): ?>
                                    &mdash; Pendiente de producir: <strong><?= number_format($pendienteOp, 3, ',', '.') ?></strong>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($puedeRemitirProduccion): ?>
                            <a href="<?= BASE_URL ?>/remitossalida/create/<?= (int)$np['id'] ?>"
                               class="btn btn-primary btn-sm">
                                <i class="bi bi-truck"></i> Remitir producidas (<?= number_format($producidoPendienteRemitir, 3, ',', '.') ?>)
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif (($np['remitido'] ?? '') === 'RemitidoCompleto'): ?>
                <p class="text-muted mb-0 small">
                    La Nota de Pedido ya fue remitida por completo. No hace falta generar producción.
                </p>
            <?php elseif ($np['estado'] !== 'APROBADA'): ?>
                <p class="text-muted mb-0 small">
                    Aprobá la Nota de Pedido para poder generarla como orden de producción desde la receta de su producto.
                </p>
            <?php elseif (!empty($npProduccion['evaluacion']['elegible'])): ?>
                <p class="mb-2 small">
                    <strong><?= !empty($npProduccion['evaluacion']['es_libre']) ? 'Ítem libre' : 'Producto' ?>:</strong>
                    <?= htmlspecialchars($npProduccion['evaluacion']['producto']) ?>
                    <?php if (!empty($npProduccion['evaluacion']['es_libre'])): ?>
                        <span class="badge bg-info text-dark">No genera stock de producto</span>
                    <?php endif; ?>
                    &mdash;
                    <strong>Cantidad:</strong> <?= number_format((float)$npProduccion['evaluacion']['cantidad'], 3, ',', '.') ?> &mdash;
                    <strong>Receta:</strong> <?= htmlspecialchars($npProduccion['evaluacion']['receta']['nombre']) ?>
                </p>
                <form method="POST"
                      action="<?= BASE_URL ?>/notaspedido/generar-produccion/<?= (int)$np['id'] ?>"
                      onsubmit="return confirm('¿Generar la orden de producción desde la receta del producto? Se reservarán las materias primas necesarias.');">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
                    <button class="btn btn-warning">
                        <i class="bi bi-gear"></i> Generar orden de producción
                    </button>
                </form>
            <?php else: ?>
                <div class="alert alert-info mb-0">
                    <strong>No se puede generar la producción:</strong>
                    <?= htmlspecialchars($npProduccion['evaluacion']['motivo'] ?? 'No hay datos suficientes para evaluar la receta.') ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($depositoReservadoNp)): ?>
    <?php
    $puedeReservar = $np['estado'] === 'APROBADA'
        && ($np['remitido'] ?? '') !== 'RemitidoCompleto';
    $hayReservasVigentes = false;
    foreach ($reservasNp as $r) {
        if ($r['estado'] === 'RESERVADO' && (float)$r['disponible'] > 0.000001) {
            $hayReservasVigentes = true;
            break;
        }
    }

    $lineasReserva = [];
    foreach ($detalleReserva as $d) {
        if (empty($d['producto_id']) || (float)$d['pendiente'] <= 0) {
            continue;
        }
        $pid = (int)$d['producto_id'];
        if (!isset($lineasReserva[$pid])) {
            $lineasReserva[$pid] = [
                'producto_id' => $pid,
                'nombre'      => $d['nombre'],
                'pendiente'   => 0.0,
            ];
        }
        $lineasReserva[$pid]['pendiente'] += (float)$d['pendiente'];
    }
    ?>
    <div class="card mb-3 border-warning">
        <div class="card-header bg-warning-subtle">
            <strong><i class="bi bi-bookmark-check"></i> Reservas de productos</strong>
            <span class="badge bg-warning text-dark ms-2"><?= htmlspecialchars($depositoReservadoNp['nombre']) ?></span>
        </div>
        <div class="card-body">
            <?php if (!empty($reservasNp)): ?>
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Cantidad</th>
                                <th>Consumido</th>
                                <th>Disponible</th>
                                <th>Origen</th>
                                <th>Depósito origen</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservasNp as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['producto'] ?? ('Producto #' . $r['producto_id'])) ?></td>
                                    <td><?= number_format((float)$r['cantidad'], 3, ',', '.') ?></td>
                                    <td><?= number_format((float)$r['cantidad_consumida'], 3, ',', '.') ?></td>
                                    <td><?= number_format((float)$r['disponible'], 3, ',', '.') ?></td>
                                    <td>
                                        <?= $r['origen'] === 'PRODUCCION' ? 'Producción' : 'Manual' ?>
                                        <?php if (!empty($r['orden_produccion_id'])): ?>
                                            <a href="<?= BASE_URL ?>/ordenproduccion/show/<?= (int)$r['orden_produccion_id'] ?>"
                                               class="small">OP #<?= (int)$r['orden_produccion_id'] ?></a>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($r['deposito_origen_nombre'] ?? '—') ?></td>
                                    <td>
                                        <?php
                                        $claseEstado = $r['estado'] === 'RESERVADO'
                                            ? 'warning text-dark'
                                            : ($r['estado'] === 'CONSUMIDO' ? 'success' : 'secondary');
                                        ?>
                                        <span class="badge bg-<?= e($claseEstado) ?>"><?= htmlspecialchars($r['estado']) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($hayReservasVigentes): ?>
                    <form method="POST"
                          action="<?= BASE_URL ?>/notaspedido/liberar-reservas/<?= (int)$np['id'] ?>"
                          class="mb-3"
                          onsubmit="return confirm('¿Liberar las reservas vigentes y devolver el stock a su depósito de origen?');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
                        <button class="btn btn-sm btn-outline-danger">
                            <i class="bi bi-arrow-counterclockwise"></i> Liberar reservas
                        </button>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <p class="text-muted small mb-3">Esta Nota de Pedido todavía no tiene productos reservados.</p>
            <?php endif; ?>

            <?php if ($puedeReservar): ?>
                <?php if (empty($lineasReserva) || empty($depositosReserva)): ?>
                    <p class="text-muted small mb-0">
                        No hay líneas de producto pendientes o depósitos disponibles para reservar.
                    </p>
                <?php else: ?>
                    <hr>
                    <h6 class="mb-2"><i class="bi bi-plus-circle"></i> Reservar productos para esta NP</h6>
                    <?php if (!empty($npProduccion['orden'])): ?>
                        <p class="text-muted small">
                            Esta NP tiene la OP #<?= (int)$npProduccion['orden']['id'] ?>: la producción se reserva
                            automáticamente. Acá podés reservar stock adicional que ya esté en otro depósito.
                        </p>
                    <?php endif; ?>
                    <form method="POST" action="<?= BASE_URL ?>/notaspedido/reservar-productos/<?= (int)$np['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">

                        <div class="mb-2">
                            <label class="form-label small mb-1">Depósito de origen</label>
                            <select name="deposito_origen_id" class="form-select form-select-sm" required>
                                <option value="">Seleccionar depósito...</option>
                                <?php foreach ($depositosReserva as $d): ?>
                                    <option value="<?= (int)$d['id'] ?>"><?= htmlspecialchars($d['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Pendiente</th>
                                        <th>Ya reservado</th>
                                        <th>Disponible para reservar</th>
                                        <th style="width:140px">Reservar ahora</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lineasReserva as $l): ?>
                                        <?php
                                        $reservado = (float)($reservasResumen[$l['producto_id']]['disponible'] ?? 0);
                                        $aReservar = max(0, (float)$l['pendiente'] - $reservado);
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($l['nombre']) ?></td>
                                            <td><?= number_format((float)$l['pendiente'], 3, ',', '.') ?></td>
                                            <td><?= number_format($reservado, 3, ',', '.') ?></td>
                                            <td><?= number_format($aReservar, 3, ',', '.') ?></td>
                                            <td>
                                                <?php if ($aReservar > 0.000001): ?>
                                                    <input type="number"
                                                           step="0.001"
                                                           min="0"
                                                           max="<?= e($aReservar) ?>"
                                                           name="items[<?= (int)$l['producto_id'] ?>]"
                                                           class="form-control form-control-sm"
                                                           value="0">
                                                <?php else: ?>
                                                    <span class="badge bg-success">Cubierto</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <button class="btn btn-warning btn-sm">
                            <i class="bi bi-bookmark-plus"></i> Reservar productos
                        </button>
                    </form>
                <?php endif; ?>
            <?php elseif (!empty($npProduccion['orden'])): ?>
                <p class="text-muted small mb-0">
                    Esta NP tiene una OP asignada: la producción se reserva automáticamente al finalizarla.
                </p>
            <?php elseif ($np['estado'] !== 'APROBADA'): ?>
                <p class="text-muted small mb-0">
                    Aprobá la Nota de Pedido para poder reservar productos.
                </p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($np['estado'] === 'BORRADOR'): ?>
    <a href="<?= BASE_URL ?>/notaspedido/edit/<?= (int)$np['id'] ?>"
       class="btn btn-outline-secondary">
        <i class="bi bi-pencil"></i> Editar NP
    </a>

    <?php if (!empty($soloRecetaLibre)): ?>
        <form method="POST"
              action="<?= BASE_URL ?>/notaspedido/approve/<?= (int)$np['id'] ?>"
              class="d-inline"
              onsubmit="return confirm('¿Aprobar la NP y enviarla a producción con su receta?');">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="flujo" value="produccion">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-gear"></i> Aprobar y enviar a producción
            </button>
        </form>
    <?php else: ?>
        <form id="formAprobarNp" method="POST"
              action="<?= BASE_URL ?>/notaspedido/approve/<?= (int)$np['id'] ?>"
              class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="flujo" id="flujoAprobacionNp" value="normal">
            <button type="button" class="btn btn-success"
                    onclick="confirmarAprobacionNP(<?= (int)$np['id'] ?>)">
                Aprobar
            </button>
        </form>
    <?php endif; ?>
<?php endif ?>

<?php if ($np['estado'] !== 'ANULADA' && ($np['remitido'] ?? '') !== 'RemitidoCompleto'): ?>
    <button class="btn btn-danger"
        onclick="confirmarAnulacionNP(<?= (int)$np['id'] ?>)">
        Anular
    </button>
<?php endif ?>

<?php if ($np['estado'] === 'APROBADA' && ($np['remitido'] ?? '') !== 'RemitidoCompleto'): ?>
    <button class="btn btn-primary"
            onclick="confirmarRemito(<?= (int)$np['id'] ?>)">
        Remitir
    </button>
<?php endif ?>

<?php if (($np['remitido'] ?? '') === 'RemitidoCompleto' && $np['estado'] !== 'ANULADA'): ?>
    <div class="alert alert-info mt-3">
        Esta Nota de Pedido está remitida por completo y <strong>no se puede anular</strong>.
        Para revertir la entrega, generá una devolución.
        <a href="<?= BASE_URL ?>/devoluciones/create" class="alert-link">Ir a Devoluciones</a>
    </div>
<?php endif ?>

<a href="<?= BASE_URL ?>/notaspedido/pdf/<?= (int)$np['id'] ?>" target="_blank"
   class="btn btn-outline-danger">
   <i class="bi bi-file-pdf"></i> Descargar PDF
</a>
<a href="<?= BASE_URL ?>/notaspedido/regenerar-pdf/<?= (int)$np['id'] ?>"
   class="btn btn-outline-warning"
   onclick="return confirm('¿Regenerar el PDF de la nota de pedido? Se sobreescribirá el actual.')">
   <i class="bi bi-arrow-clockwise"></i> Regenerar PDF
</a>
<a href="<?= BASE_URL ?>/notaspedido/reenviar/<?= (int)$np['id'] ?>"
   class="btn btn-outline-primary"
   onclick="return confirm('¿Enviar nota de pedido por email al cliente?')">
   <i class="bi bi-envelope"></i> Enviar por Email
</a>

<a href="<?= BASE_URL ?>/notaspedido" class="btn btn-secondary">Volver</a>
<script>
function confirmarAnulacionNP(id) {
    Swal.fire({
        title: '¿Anular Nota de Pedido?',
        text: 'La nota quedará anulada y no podrá utilizarse',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Sí, anular',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '<?= BASE_URL ?>/notaspedido/anular/' + id;
        }
    });
}
</script>
<script>
function confirmarRemito(id) {
    Swal.fire({
        title: 'Generar Remito',
        text: <?= !empty($soloRecetaLibre) ? "'Se remitirán las piezas producidas del ítem libre.'" : "'Se descontará stock de los productos'" ?>,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#0d6efd',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Continuar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '<?= BASE_URL ?>/remitossalida/create/' + id;
        }
    });
}
</script>
<script>
const puedeProduccionNp = <?= ($puedeProduccionNp || !empty($puedeProduccionLibre)) ? 'true' : 'false' ?>;
const soloRecetaLibre = <?= !empty($soloRecetaLibre) ? 'true' : 'false' ?>;

function confirmarAprobacionNP(id) {
    const opcionesAprobacion = {};
    if (soloRecetaLibre) {
        opcionesAprobacion.produccion = 'Procesar mediante la receta del ítem libre';
    } else {
        opcionesAprobacion.normal = 'Camino normal: aprobar para remitir';
        if (puedeProduccionNp) {
            opcionesAprobacion.produccion = 'Procesar mediante receta en producción';
        }
    }

    Swal.fire({
        title: '¿Aprobar Nota de Pedido?',
        text: soloRecetaLibre
            ? 'El ítem libre no tiene stock: se enviará a producción con su receta.'
            : 'Elegí cómo va a continuar esta NP',
        input: 'select',
        inputOptions: opcionesAprobacion,
        inputPlaceholder: 'Elegí una opción...',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Aprobar',
        cancelButtonText: 'Cancelar',
        inputValidator: (value) => {
            if (!value) {
                return 'Tenés que elegir cómo continúa la NP';
            }
        }
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('flujoAprobacionNp').value = result.value;
            document.getElementById('formAprobarNp').submit();
        }
    });
}
</script>