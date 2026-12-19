<div class="d-flex justify-content-between mb-3">
    <h3><i class="bi bi-book"></i> Receta #<?= e($receta['id']) ?></h3>
    <div>
        <a href="<?= BASE_URL ?>/recetas" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
        <a href="<?= BASE_URL ?>/recetas/edit/<?= e($receta['id']) ?>" class="btn btn-warning" onclick="return confirm('Editar Receta?')">
            <i class="bi bi-pencil"></i> Editar
        </a>
        <form method="POST" action="<?= BASE_URL ?>/recetas/delete/<?= e($receta['id']) ?>" class="d-inline"
              onsubmit="return confirm('Eliminar Receta?')">
            <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
            <button type="submit" class="btn btn-danger"><i class="bi bi-trash"></i> Eliminar</button>
        </form>
    </div>
</div>

<div class="row">
    <!-- Columna izquierda: Detalle de la receta con costos -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0">
                    <i class="bi bi-list-check"></i> Producto: <?= htmlspecialchars($receta['producto']) ?>
                    <?php if (empty($receta['producto_id'])): ?>
                        <span class="badge bg-info text-dark">Ítem libre</span>
                    <?php endif; ?>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Insumo</th>
                                <th class="text-end">Cantidad</th>
                                <th>Unidad</th>
                                <th class="text-end">Precio Unit.</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rec_det as $d): ?>
                            <tr>
                                <td>
                                    <?php if (($d['tipo'] ?? 'MATERIA_PRIMA') === 'PRODUCTO'): ?>
                                        <span class="badge bg-info text-dark">Producto</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">MP</span>
                                    <?php endif; ?>
                                    <strong><?= htmlspecialchars($d['nombre']) ?></strong>
                                    <?php if (!empty($d['sku'])): ?>
                                        <small class="text-muted">(<?= htmlspecialchars($d['sku']) ?>)</small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end"><?= number_format($d['cantidad'], 3, ',', '.') ?></td>
                                <td><?= htmlspecialchars($d['unidad_medida'] ?? '-') ?></td>
                                <td class="text-end">
                                    <?php if ($d['precio_compra'] !== null): ?>
                                        $ <?= number_format($d['precio_compra'], 2, ',', '.') ?>
                                    <?php else: ?>
                                        <span class="text-muted">Sin precio</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($d['subtotal'] !== null): ?>
                                        <strong>$ <?= number_format($d['subtotal'], 2, ',', '.') ?></strong>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-dark">
                            <tr>
                                <td colspan="4" class="text-end"><strong>Costo Total Insumos:</strong></td>
                                <td class="text-end">
                                    <strong>$ <?= number_format($costo_total_receta, 2, ',', '.') ?></strong>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-end"><strong>Costo Fijo de Procesos:</strong></td>
                                <td class="text-end">
                                    <strong>$ <?= number_format($costo_procesos ?? 0, 2, ',', '.') ?></strong>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="4" class="text-end"><strong>Costo Total Fabricación:</strong></td>
                                <td class="text-end">
                                    <strong class="fs-5">$ <?= number_format($costo_total_fabricacion ?? $costo_total_receta, 2, ',', '.') ?></strong>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="px-3 py-2 text-muted small border-top">
                    Los precios de costo de materias primas y productos componentes se toman de sus respectivas listas en <strong>Compras → Precios de compra</strong>.
                </div>
            </div>
        </div>

        <?php $procesos = $receta['procesos'] ?? []; ?>
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-diagram-3"></i> Procesos de fabricación</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="50">#</th>
                                <th>Proceso</th>
                                <th class="text-end">Minutos por pieza</th>
                                <th class="text-end">Costo fijo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($procesos)): ?>
                                <tr><td colspan="4" class="text-center text-muted">Sin procesos cargados.</td></tr>
                            <?php else: ?>
                                <?php foreach ($procesos as $i => $proceso): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><?= htmlspecialchars($proceso['nombre']) ?></td>
                                    <td class="text-end"><?= number_format((float)$proceso['minutos_por_unidad'], 2, ',', '.') ?> min</td>
                                    <td class="text-end">$ <?= number_format((float)($proceso['costo'] ?? 0), 2, ',', '.') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="3" class="text-end"><strong>Total procesos:</strong></td>
                                <td class="text-end"><strong>$ <?= number_format($costo_procesos ?? 0, 2, ',', '.') ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="px-3 py-2 text-muted small border-top">
                    El costo de cada proceso es <strong>fijo por pieza</strong> y no se multiplica por la cantidad producida.
                </div>
            </div>
        </div>

        <!-- Procedimiento -->
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="mb-0"><i class="bi bi-clipboard-text"></i> Procedimiento / Observaciones</h6>
            </div>
            <div class="card-body">
                <?= nl2br(htmlspecialchars($receta['proceso_fabrica'] ?? 'Sin procedimiento especificado')) ?>
            </div>
        </div>

        <?php
        // Adjuntos cargados en el ABM del producto (solo lectura desde la receta).
        if (!empty($receta['producto_id'])) {
            $adjModulo = 'PRODUCTO';
            $adjDocId = (int)$receta['producto_id'];
            $adjTitulo = 'Archivos del producto';
            $adjSoloLectura = true;
            require BASE_PATH . '/app/views/adjuntos/panel.php';
        }

        // Adjuntos propios de la receta (no se muestran en el ABM del producto).
        $adjModulo = 'RECETA';
        $adjDocId = (int)($receta['id'] ?? 0);
        $adjTitulo = 'Archivos de la receta';
        $adjSoloLectura = false;
        require BASE_PATH . '/app/views/adjuntos/panel.php';
        ?>
    </div>

    <!-- Columna derecha: Comparativa de costos del producto -->
    <div class="col-lg-4">
        <!-- Costo de la receta vs precio de venta -->
        <div class="card mb-4 border-info">
            <div class="card-header bg-info text-white">
                <h6 class="mb-0"><i class="bi bi-calculator"></i> Analisis de Costos</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted">Costo Insumos (Receta)</small>
                    <div class="fs-5 fw-bold text-primary">$ <?= number_format($costo_total_receta, 2, ',', '.') ?></div>
                </div>

                <div class="mb-3">
                    <small class="text-muted">Costo Procesos (fijo)</small>
                    <div class="fs-5 fw-bold text-primary">$ <?= number_format($costo_procesos ?? 0, 2, ',', '.') ?></div>
                </div>

                <div class="mb-3">
                    <small class="text-muted">Costo Total Fabricación (por pieza)</small>
                    <div class="fs-4 fw-bold text-dark">$ <?= number_format($costo_total_fabricacion ?? $costo_total_receta, 2, ',', '.') ?></div>
                </div>

                <?php if (!empty($receta['producto_id'])): ?>
                <div class="mb-3">
                    <small class="text-muted">Precio Venta Producto</small>
                    <div class="fs-4 fw-bold text-success">
                        $ <?= number_format((float)($receta['precio_venta'] ?? 0), 2, ',', '.') ?>
                    </div>
                </div>

                <?php
                $precioVenta = (float)($receta['precio_venta'] ?? 0);
                $costoFabricacion = $costo_total_fabricacion ?? $costo_total_receta;
                $gananciaSimple = $precioVenta - $costoFabricacion;
                $margenSimple = $precioVenta > 0 ? ($gananciaSimple / $precioVenta * 100) : 0;
                ?>
                <hr>
                <div class="mb-3">
                    <small class="text-muted">Ganancia (Venta - Fabricación)</small>
                    <div class="fs-5 fw-bold <?= $gananciaSimple >= 0 ? 'text-success' : 'text-danger' ?>">
                        $ <?= number_format($gananciaSimple, 2, ',', '.') ?>
                        <small>(<?= number_format($margenSimple, 1) ?>%)</small>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-0 small">
                    Receta de ítem libre: no está atada a un producto de la base.
                    El costo de fabricación se usa para cotizar la línea del presupuesto o de la nota de pedido.
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Costos completos del producto (si existen) -->
        <?php if ($calculo_producto): ?>
        <?php $mvProd = $calculo_producto['moneda_venta'] ?? 'ARS'; ?>
        <div class="card mb-4 border-success">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="bi bi-graph-up"></i> Costos Completos Producto</h6>
                <a href="<?= BASE_URL ?>/productos/preciocompra/<?= e($receta['producto_id']) ?>"
                   class="btn btn-sm btn-light" title="Editar costos">
                    <i class="bi bi-pencil"></i>
                </a>
            </div>
            <div class="card-body">
                <?php if (!empty($calculo_producto['conversion'])): ?>
                <div class="alert alert-info py-2 small">
                    Costo en <?= e($calculo_producto['moneda_costo']) ?> convertido a <?= e($mvProd) ?>
                    con <?= fx($calculo_producto['cotizacion']) ?>.
                </div>
                <?php endif; ?>
                <div class="row text-center mb-3">
                    <div class="col">
                        <small class="text-muted d-block">Compra</small>
                        <strong><?= money($calculo_producto['precio_compra'], $mvProd) ?></strong>
                    </div>
                    <div class="col">
                        <small class="text-muted d-block">Costo Fijo</small>
                        <strong><?= money($calculo_producto['costo_fijo'], $mvProd) ?></strong>
                    </div>
                    <div class="col">
                        <small class="text-muted d-block">Variable</small>
                        <strong><?= money($calculo_producto['costo_variable'], $mvProd) ?></strong>
                    </div>
                </div>

                <div class="alert alert-success text-center mb-3">
                    <small>Precio Sugerido (<?= e($mvProd) ?>)</small>
                    <div class="fs-4 fw-bold"><?= money($calculo_producto['precio_sugerido'], $mvProd) ?></div>
                </div>

                <div class="row text-center">
                    <div class="col">
                        <small class="text-muted d-block">Costo Total</small>
                        <strong><?= money($calculo_producto['costo_total'], $mvProd) ?></strong>
                    </div>
                    <div class="col">
                        <small class="text-muted d-block">Ganancia Neta</small>
                        <strong class="text-success"><?= money($calculo_producto['ganancia_neta'], $mvProd) ?></strong>
                    </div>
                    <div class="col">
                        <small class="text-muted d-block">Margen Real</small>
                        <strong class="text-success"><?= number_format($calculo_producto['margen_real_pct'], 1) ?>%</strong>
                    </div>
                </div>

                <hr>
                <div class="text-center">
                    <a href="<?= BASE_URL ?>/productos/preciocompra/<?= e($receta['producto_id']) ?>"
                       class="btn btn-outline-success btn-sm">
                        <i class="bi bi-pencil-square"></i> Editar Costos del Producto
                    </a>
                </div>
            </div>
        </div>
        <?php elseif (!empty($receta['producto_id'])): ?>
        <!-- Sin costos configurados -->
        <div class="card mb-4 border-warning">
            <div class="card-header bg-warning text-dark">
                <h6 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Sin Costos Configurados</h6>
            </div>
            <div class="card-body text-center">
                <p class="text-muted mb-3">
                    Este producto no tiene costos configurados.<br>
                    Configure precio de compra, costos fijos/variables y margen de ganancia.
                </p>
                <a href="<?= BASE_URL ?>/productos/preciocompra/<?= e($receta['producto_id']) ?>"
                   class="btn btn-outline-success">
                    <i class="bi bi-plus-circle"></i> Configurar Costos
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
