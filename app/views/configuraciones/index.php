<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="bi bi-gear"></i> <?= htmlspecialchars($title) ?></h3>
</div>

<!-- Nomenclador por cliente -->
<div class="card mb-3">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-tags"></i> Nomenclador por cliente</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/configuraciones/guardar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="guardar" value="usar_nomenclador">

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="usar_nomenclador"
                       name="usar_nomenclador" value="1" <?= $nomenclador ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="usar_nomenclador">
                    Usar nomenclador por cliente
                </label>
            </div>
            <p class="text-muted mb-0 small">
                Con esta opcion activa, cada cliente puede tener un <strong>nomenclador</strong> (sufijo de codigo)
                definido en su ficha (ABM Clientes). Los productos creados para ese cliente se guardan con el
                SKU <code>BASE-nomenclador</code> (ej: <code>ABC-001-PIST</code>), y al agregar un producto
                existente a un presupuesto o nota de pedido se usa la variante con el sufijo del cliente,
                para identificar sus etiquetas/precios sin mezclarlos con otros clientes.
            </p>

            <div class="mt-3">
                <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= BASE_URL ?>/home" class="btn btn-secondary">Volver</a>
            </div>
        </form>
    </div>
</div>

<!-- Listas de precios -->
<div class="card mb-3">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-tags"></i> Listas de precios</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/configuraciones/guardar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="guardar" value="usar_listas_precios">

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="usar_listas_precios"
                       name="usar_listas_precios" value="1" <?= $usarListasPrecios ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="usar_listas_precios">
                    Usar listas de precios al generar presupuestos
                </label>
            </div>
            <p class="text-muted mb-2 small">
                Con esta opción activa, al crear o editar un presupuesto se elige una
                <strong>lista de precios</strong> y el precio de cada producto se toma de esa lista
                (se puede seguir modificando línea por línea). También se puede elegir en una
                <strong>Nota de Pedido sin presupuesto</strong> y en un <strong>remito manual</strong>.
                Apagada, se usa directamente el <strong>precio de venta del producto</strong>.
                Siempre existe una <strong>Lista Base</strong>, que refleja el precio de venta del producto.
            </p>
            <a href="<?= BASE_URL ?>/listasprecios" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-list-ul"></i> Administrar listas de precios
            </a>

            <div class="mt-3">
                <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= BASE_URL ?>/home" class="btn btn-secondary">Volver</a>
            </div>
        </form>
    </div>
</div>

<!-- Venta de materias primas -->
<div class="card mb-3">
    <div class="card-header bg-primary text-white">
        <h5 class="mb-0"><i class="bi bi-box-seam"></i> Venta de materias primas</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/configuraciones/guardar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="guardar" value="usar_venta_mp">

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="usar_venta_mp"
                       name="usar_venta_mp" value="1" <?= $usarVentaMp ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="usar_venta_mp">
                    Permitir presupuestar, armar notas de pedido y remitar materias primas
                </label>
            </div>

            <div class="row g-2 align-items-end mb-2" style="max-width: 360px;">
                <div class="col-md-7">
                    <label class="form-label mb-1" for="venta_mp_ganancia_pct">
                        % de ganancia sobre último precio de compra
                    </label>
                    <input type="number" step="0.01" min="0" class="form-control"
                           id="venta_mp_ganancia_pct" name="venta_mp_ganancia_pct"
                           value="<?= e(number_format((float)($ventaMpGananciaPct ?? 0), 2, '.', '')) ?>">
                </div>
                <div class="col-md-5">
                    <div class="form-text mt-0">
                        Se usa para sugerir el precio de venta de la MP.
                    </div>
                </div>
            </div>

            <p class="text-muted mb-0 small">
                Con esta opción activa, los presupuestos, notas de pedido y remitos permiten elegir
                <strong>materias primas</strong> además de productos. El stock se descuenta desde los
                movimientos de stock de la MP, respetando lote y número de serie cuando corresponda.
                Apagada, el circuito de ventas sigue trabajando solo con productos.
            </p>

            <div class="mt-3">
                <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= BASE_URL ?>/home" class="btn btn-secondary">Volver</a>
            </div>
        </form>
    </div>
</div>

<!-- Adjuntos en documentos -->
<div class="card mb-3">
    <div class="card-header bg-secondary text-white">
        <h5 class="mb-0"><i class="bi bi-paperclip"></i> Adjuntos en documentos de venta y producción</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/configuraciones/guardar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="guardar" value="usar_adjuntos">

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="usar_adjuntos"
                       name="usar_adjuntos" value="1" <?= $usarAdjuntos ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="usar_adjuntos">
                    Permitir adjuntar archivos en Presupuestos, Notas de Pedido, Remitos y Producción
                </label>
            </div>
            <p class="text-muted mb-0 small">
                Con esta opcion activa, la vista y el formulario de cada documento muestran un panel de
                <strong>Adjuntos</strong> para subir archivos (PDF, imágenes, planillas, etc, hasta 10 MB c/u).
                Al aprobar un presupuesto que tiene adjuntos, se genera automáticamente la Nota de Pedido y
                estos archivos viajan con ella (y se pueden agregar más desde la NP).
            </p>

            <div class="mt-3">
                <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= BASE_URL ?>/home" class="btn btn-secondary">Volver</a>
            </div>
        </form>
    </div>
</div>

<!-- Adjuntos en Ordenes de Compra -->
<div class="card mb-3">
    <div class="card-header bg-secondary text-white">
        <h5 class="mb-0"><i class="bi bi-paperclip"></i> Adjuntos (comprobantes) en Órdenes de Compra</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/configuraciones/guardar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="guardar" value="usar_adjuntos_compra">

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="usar_adjuntos_compra"
                       name="usar_adjuntos_compra" value="1" <?= $usarAdjuntosCompra ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="usar_adjuntos_compra">
                    Permitir adjuntar comprobantes en Órdenes de Compra
                </label>
            </div>
            <p class="text-muted mb-0 small">
                Activa el panel de <strong>Adjuntos</strong> en las órdenes de compra (al crear y en la vista del
                documento) para adjuntar comprobantes, presupuestos del proveedor, etc. <strong>No es
                obligatorio</strong>: si no se adjunta nada, el flujo sigue exactamente igual.
            </p>

            <div class="mt-3">
                <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= BASE_URL ?>/home" class="btn btn-secondary">Volver</a>
            </div>
        </form>
    </div>
</div>

<!-- NP automatica al aprobar presupuesto -->
<div class="card mb-3">
    <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-lightning-charge"></i> Nota de Pedido automática al aprobar un Presupuesto</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/configuraciones/guardar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="guardar" value="np_automatica_aprobada">

            <p class="text-muted small">
                Al aprobar un presupuesto se genera <strong>siempre</strong> la Nota de Pedido automáticamente
                (hereda items, observaciones, adjuntos y los campos personalizados cargados en el presupuesto).
            </p>

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="np_automatica_aprobada"
                       name="np_automatica_aprobada" value="1" <?= $npAprobadaAuto ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="np_automatica_aprobada">
                    Las NPs generadas automáticamente quedan ya aprobadas
                </label>
            </div>
            <p class="text-muted mb-0 small">
                <strong>Activado:</strong> la NP nace en estado <span class="badge bg-success">APROBADA</span>,
                lista para remitir. <strong>Desactivado:</strong> la NP nace en
                <span class="badge bg-secondary">BORRADOR</span> y hay que aprobarla manualmente desde su vista.
                En ambos casos, los campos personalizados de la NP se pueden completar/editar después
                desde la vista de la NP.
            </p>

            <div class="mt-3">
                <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= BASE_URL ?>/home" class="btn btn-secondary">Volver</a>
            </div>
        </form>
    </div>
</div>

<!-- Aprobacion automatica de Ordenes de Produccion -->
<div class="card mb-3">
    <div class="card-header bg-success text-white">
        <h5 class="mb-0"><i class="bi bi-gear-wide-connected"></i> Aprobación de Órdenes de Producción</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/configuraciones/guardar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="guardar" value="op_automatica_aprobada">

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="op_automatica_aprobada"
                       name="op_automatica_aprobada" value="1" <?= $opAprobadaAuto ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="op_automatica_aprobada">
                    Las Órdenes de Producción quedan aprobadas automáticamente al crearse
                </label>
            </div>
            <p class="text-muted mb-0 small">
                <strong>Activado:</strong> la OP nace aprobada
                (<span class="badge bg-warning text-dark">PENDIENTE</span>) y reserva las materias primas
                en el momento de crearla. <strong>Desactivado:</strong> la OP nace en
                <span class="badge bg-dark">BORRADOR</span> sin reservar stock; desde la vista de la OP
                hay que usar <em>Aprobar OP</em> para reservar las materias primas y dejarla lista para producir.
            </p>

            <div class="mt-3">
                <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= BASE_URL ?>/home" class="btn btn-secondary">Volver</a>
            </div>
        </form>
    </div>
</div>

<!-- Productos como componentes de recetas -->
<div class="card mb-3">
    <div class="card-header bg-info text-white">
        <h5 class="mb-0"><i class="bi bi-box-seam"></i> Productos en recetas de producción</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/configuraciones/guardar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="guardar" value="usar_productos_recetas">

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="usar_productos_recetas"
                       name="usar_productos_recetas" value="1" <?= $usarProductosRecetas ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="usar_productos_recetas">
                    Permitir agregar productos como componentes de una receta
                </label>
            </div>
            <p class="text-muted mb-0 small">
                Con esta opción activa, al <strong>crear o editar</strong> una receta se puede sumar, además de
                materias primas, <strong>productos</strong> (semielaborados, kits o componentes ya fabricados).
                Si está desactivada, la receta solo acepta materias primas.
            </p>

            <div class="mt-3">
                <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= BASE_URL ?>/home" class="btn btn-secondary">Volver</a>
            </div>
        </form>
    </div>
</div>

<!-- Levantar Nota de Pedido en una receta -->
<div class="card mb-3">
    <div class="card-header bg-warning text-dark">
        <h5 class="mb-0"><i class="bi bi-diagram-3"></i> Producción desde Notas de Pedido</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/configuraciones/guardar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="guardar" value="np_generar_produccion">

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="np_generar_produccion"
                       name="np_generar_produccion" value="1" <?= $npGenerarProduccion ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="np_generar_produccion">
                    Permitir levantar una Nota de Pedido en la receta de su producto
                </label>
            </div>
            <p class="text-muted mb-0 small">
                Con esta opción activa, una <strong>NP aprobada</strong> que tenga
                <strong>un solo producto</strong> (cargado en la base de productos) y ese producto tenga
                <strong>una única receta activa</strong> muestra el botón
                <em>Generar orden de producción</em>. La OP se crea desde esa receta, con la cantidad pedida,
                reserva las materias primas y queda vinculada a la NP. Si el producto no tiene receta, tiene
                más de una, o la NP tiene varias líneas/productos libres, no se genera y se explica el motivo.
            </p>

            <div class="mt-3">
                <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= BASE_URL ?>/home" class="btn btn-secondary">Volver</a>
            </div>
        </form>
    </div>
</div>

<!-- Recetas libres para items que no estan en la base -->
<div class="card mb-3">
    <div class="card-header bg-info text-white">
        <h5 class="mb-0"><i class="bi bi-book"></i> Recetas para ítems libres (cotizador)</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/configuraciones/guardar">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <input type="hidden" name="guardar" value="usar_recetas_libres">

            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" id="usar_recetas_libres"
                       name="usar_recetas_libres" value="1" <?= $usarRecetasLibres ? 'checked' : '' ?>>
                <label class="form-check-label fw-semibold" for="usar_recetas_libres">
                    Permitir recetas para ítems libres de Presupuestos y Notas de Pedido
                </label>
            </div>
            <p class="text-muted mb-0 small">
                Con esta opción activa, una línea <strong>libre</strong> (sin producto en la base) puede tener su propia
                <strong>receta libre</strong>, creada desde la vista del presupuesto o de la nota de pedido.
                La receta se usa como <strong>cotizador</strong> del ítem y viaja del presupuesto a la NP.
                Al aprobar la NP de un ítem libre con receta, solo se ofrece el camino de producción:
                el ítem consume materias primas pero <strong>no genera stock de producto terminado</strong>
                (no existe producto en la base) y termina al remitirse como línea libre.
            </p>

            <div class="mt-3">
                <button class="btn btn-success"><i class="bi bi-save"></i> Guardar</button>
                <a href="<?= BASE_URL ?>/home" class="btn btn-secondary">Volver</a>
            </div>
        </form>
    </div>
</div>

<!-- Campos personalizados por modulo -->
<div class="card mb-3">
    <div class="card-header bg-dark text-white">
        <h5 class="mb-0"><i class="bi bi-card-list"></i> Campos personalizados por módulo</h5>
    </div>
    <div class="card-body">
        <p class="text-muted small">
            Definí campos adicionales (ej: <em>Número de compra</em>, <em>Número de contrato</em>, <em>Pedido por</em>)
            y aparecerán siempre en el formulario de cada módulo. Los valores cargados en un
            <strong>Presupuesto</strong> viajan automáticamente a la <strong>Nota de Pedido</strong> generada desde
            ese presupuesto, aunque la NP no tenga el campo configurado.
        </p>

        <div class="row g-3">
            <?php foreach (Campopersonalizado::MODULOS as $cpModuloClave): ?>
                <?php $cpListaModulo = $camposPorModulo[$cpModuloClave] ?? []; ?>
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header py-2 bg-secondary-subtle">
                            <strong><i class="bi bi-folder2-open"></i> <?= htmlspecialchars(Campopersonalizado::MODULOS_LABELS[$cpModuloClave]) ?></strong>
                            <span class="badge bg-secondary ms-1"><?= count($cpListaModulo) ?></span>
                        </div>
                        <div class="card-body py-2">
                            <?php if (empty($cpListaModulo)): ?>
                                <p class="text-muted small mb-2">Sin campos configurados.</p>
                            <?php else: ?>
                                <table class="table table-sm mb-2 align-middle">
                                    <tbody>
                                    <?php foreach ($cpListaModulo as $cpCampo): ?>
                                        <tr>
                                            <td>
                                                <?= htmlspecialchars($cpCampo['nombre']) ?>
                                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($cpCampo['tipo']) ?></span>
                                            </td>
                                            <td class="text-end" style="width:90px">
                                                <!-- Editar inline (sin JS: details/summary) -->
                                                <details class="d-inline-block">
                                                    <summary class="btn btn-sm btn-outline-secondary py-0 px-1" title="Editar"><i class="bi bi-pencil"></i></summary>
                                                    <form method="POST" action="<?= BASE_URL ?>/configuraciones/campo-editar/<?= (int)$cpCampo['id'] ?>"
                                                          class="border rounded p-2 mt-1 bg-light" style="min-width:230px; text-align:left;">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
                                                        <input type="text" name="cp_nombre" class="form-control form-control-sm mb-1"
                                                               value="<?= htmlspecialchars($cpCampo['nombre']) ?>" maxlength="150" required>
                                                        <select name="cp_tipo" class="form-select form-select-sm mb-1">
                                                            <?php foreach (Campopersonalizado::TIPOS as $cpTipoOpt): ?>
                                                                <option value="<?= e($cpTipoOpt) ?>" <?= $cpCampo['tipo'] === $cpTipoOpt ? 'selected' : '' ?>><?= ucfirst($cpTipoOpt) ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <button class="btn btn-sm btn-primary"><i class="bi bi-save"></i> Guardar</button>
                                                    </form>
                                                </details>
                                                <form method="POST" action="<?= BASE_URL ?>/configuraciones/campo-eliminar/<?= (int)$cpCampo['id'] ?>"
                                                      style="display:inline"
                                                      onsubmit="return confirm(<?= js("¿Eliminar el campo '" . $cpCampo['nombre'] . "' de los formularios? Los valores ya guardados siguen visibles en los documentos.") ?>)">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
                                                    <button class="btn btn-sm btn-outline-danger py-0 px-1" title="Eliminar"><i class="bi bi-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endif; ?>

                            <form method="POST" action="<?= BASE_URL ?>/configuraciones/campo-agregar" class="d-flex gap-2 align-items-center">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
                                <input type="hidden" name="cp_modulo" value="<?= htmlspecialchars($cpModuloClave) ?>">
                                <input type="text" name="cp_nombre" class="form-control form-control-sm" placeholder="Nombre del campo (ej: Número de compra)" maxlength="150" required>
                                <select name="cp_tipo" class="form-select form-select-sm" style="width:110px">
                                    <?php foreach (Campopersonalizado::TIPOS as $cpTipoOpt): ?>
                                        <option value="<?= e($cpTipoOpt) ?>"><?= ucfirst($cpTipoOpt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-sm btn-success text-nowrap"><i class="bi bi-plus-lg"></i> Agregar</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
