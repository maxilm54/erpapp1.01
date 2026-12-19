<?php
$isEdit = isset($notaPedido);
$action = $isEdit
    ? BASE_URL . '/notaspedido/update/' . (int)$notaPedido['id']
    : BASE_URL . '/notaspedido/store';
?>
<h1><?= $isEdit ? 'Editar Nota de Pedido #' . (int)$notaPedido['id'] : 'Nueva Nota de Pedido' ?></h1>
<form method="POST" action="<?= e($action) ?>" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
    <label>Cliente</label>
    <?php if ($isEdit && !empty($notaPedido['presupuesto_id'])): ?>
        <div class="form-control bg-light mb-2"><?= e($notaPedido['razon_social'] ?? '') ?></div>
        <input type="hidden" name="cliente_id" id="cliente_id"
               value="<?= (int)$notaPedido['cliente_id'] ?>">
    <?php else: ?>
        <select name="cliente_id" id="cliente_id" class="form-control" required>
            <option value="">Seleccione cliente</option>
            <?php foreach ($clientes as $c): ?>
                <option value="<?= (int)$c['id'] ?>"
                    <?= $isEdit && (int)($notaPedido['cliente_id'] ?? 0) === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['razon_social']) ?>
                </option>
            <?php endforeach ?>
        </select>
    <?php endif; ?>
    <div id="hint_nomenclador" class="small text-muted d-none">
        <i class="bi bi-tags"></i> Este cliente usa el nomenclador
        <strong id="hint_nomenclador_valor"></strong>:
        los productos se identificarán como <code>SKU-<span id="hint_nomenclador_sufijo"></span></code>.
    </div>
    <label class="mt-3">Fecha de entrega comprometida <small class="text-muted">(opcional)</small></label>
    <input type="date" name="fecha_entrega" id="fecha_entrega" class="form-control" style="max-width: 220px;"
           value="<?= $isEdit ? htmlspecialchars((string)($notaPedido['fecha_entrega'] ?? '')) : '' ?>">
    <div class="small text-muted">
        Si la carga, entra en los avisos automáticos de entregas. Si elige un presupuesto con fecha
        de entrega, se pre-carga acá.
    </div>
    <?php if ($isEdit && !empty($notaPedido['presupuesto_id'])): ?>
        <label class="mt-3">Presupuesto asociado</label>
        <div class="form-control mb-3 bg-light">
            PR #<?= (int)$notaPedido['presupuesto_id'] ?>
            <?php if (!empty($notaPedido['presupuesto_fecha'])): ?>
                — <?= date('d/m/Y', strtotime($notaPedido['presupuesto_fecha'])) ?>
            <?php endif; ?>
        </div>
        <input type="hidden" name="presupuesto_id" id="presupuesto_id"
               value="<?= (int)$notaPedido['presupuesto_id'] ?>">
    <?php else: ?>
        <label class="mt-3">Presupuesto (opcional)</label>
        <select name="presupuesto_id" id="presupuesto_id" class="form-control mb-3">
            <option value="">Sin presupuesto</option>
        </select>
    <?php endif; ?>

    <?php if (!empty($usarListasPrecios)): ?>
    <div id="lista_precio_wrap" class="mb-3">
        <label>Lista de precios</label>
        <select name="lista_precio_id" id="lista_precio_id" class="form-control">
            <?php foreach (($listasPrecios ?? []) as $lista): ?>
                <option value="<?= (int)$lista['id'] ?>"
                    <?= (int)($listaPrecioSeleccionada ?? 0) === (int)$lista['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($lista['nombre']) ?>
                    <?= (int)$lista['es_base'] === 1 ? ' (base)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div class="small text-muted">
            Se usa para los productos que agregues manualmente. Si elegís un presupuesto,
            los precios vienen de ese presupuesto.
        </div>
    </div>
    <?php endif; ?>

    <div id="campos_presupuesto" class="alert alert-info py-2 small d-none">
        <strong><i class="bi bi-card-list"></i> Información adicional del presupuesto</strong>
        <ul id="campos_presupuesto_lista" class="mb-0 ps-3"></ul>
    </div>

    <div class="row g-2 align-items-end">
        <div class="col-md-11 position-relative">
            <input type="text" id="buscador-producto" class="form-control" placeholder="Buscar producto...">
            <div id="resultados" class="list-group position-absolute w-100 shadow"
                 style="z-index:1000; display:none; top:100%; left:0;"></div>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-success w-100" id="btn-agregar">+</button>
        </div>
    </div>

    <?php if (!empty($usarVentaMp)): ?>
    <div class="row g-2 align-items-end mt-2">
        <div class="col-md-11 position-relative">
            <input type="text" id="buscador-mp" class="form-control" placeholder="Buscar materia prima...">
            <div id="resultados-mp" class="list-group position-absolute w-100 shadow"
                 style="z-index:1000; display:none; top:100%; left:0;"></div>
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-outline-success w-100" id="btn-agregar-mp">+</button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Producto libre (no existe en la base) -->
    <div class="card border-info mt-3">
        <div class="card-header bg-info-subtle py-2">
            <strong>Producto libre</strong>
            <small class="text-muted">— para productos que todavía no están en la base</small>
        </div>
        <div class="card-body py-2">
            <div class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label">Nombre / descripción</label>
                    <input type="text" id="libre_nombre" class="form-control" placeholder="Ej: Producto especial a pedido" autocomplete="off" maxlength="255">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Cantidad</label>
                    <input type="number" id="libre_cantidad" class="form-control" step="0.01" min="0.01" value="1">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Precio</label>
                    <input type="number" id="libre_precio" class="form-control" step="0.01" min="0" value="0">
                </div>
                <div class="col-md-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="libre_crear">
                        <label class="form-check-label" for="libre_crear">
                            Agregar a Productos
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="libre_nomenclador" disabled>
                        <label class="form-check-label" for="libre_nomenclador" title="Requiere un cliente con nomenclador">
                            Aplicar nomenclador (SKU-...)
                        </label>
                    </div>
                </div>
                <div class="col-md-1">
                    <button type="button" id="btn_agregar_libre" class="btn btn-outline-success w-100">+</button>
                </div>
            </div>
        </div>
    </div>

    <?php
    $cotizacionInputName = 'cotizacion_documento';
    $cotizacionInputId = 'cotizacion_documento';
    require BASE_PATH . '/app/views/cotizaciones/_campo.php';
    ?>

    <div class="table-scroll mt-3">
        <table class="table table-striped mt-3">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th width="120">Cantidad</th>
                    <th width="150">Precio</th>
                    <th width="110">Moneda</th>
                    <th width="50"></th>
                </tr>
            </thead>
            <tbody id="detalle">
                <?php if ($isEdit && !empty($notaPedido['detalle'])): ?>
                    <?php foreach ($notaPedido['detalle'] as $idxEdit => $itemEdit): ?>
                        <?php
                        $esMpEdit = !empty($itemEdit['materia_prima_id']);
                        $esLibreEdit = empty($itemEdit['producto_id']) && empty($itemEdit['materia_prima_id']);
                        $itemIdEdit = $esMpEdit ? (int)$itemEdit['materia_prima_id'] : (int)($itemEdit['producto_id'] ?? 0);
                        $unidadEdit = strtoupper((string)($itemEdit['unidad_nombre'] ?? ''));
                        $stepEdit = in_array($unidadEdit, ['U','UN','UNIDAD','UNIDADES'], true) ? '1' : '0.01';
                        $prefijoEdit = $esMpEdit
                            ? 'items_mp[' . $itemIdEdit . ']'
                            : ($esLibreEdit ? 'items[libre_' . (int)$itemEdit['id'] . ']' : 'items[' . $itemIdEdit . ']');
                        $rowIdEdit = $esMpEdit ? 'mp-' . $itemIdEdit : ($esLibreEdit ? 'libre-edit-' . (int)$idxEdit : 'prod-' . $itemIdEdit);
                        ?>
                        <tr id="<?= e($rowIdEdit) ?>">
                            <td>
                                <?= htmlspecialchars($itemEdit['nombre']) ?>
                                <?php if ($esMpEdit): ?>
                                    <span class="badge bg-info text-dark">Materia prima</span>
                                    <input type="hidden" name="<?= e($prefijoEdit) ?>[materia_prima_id]" value="<?= (int)$itemIdEdit ?>">
                                <?php elseif ($esLibreEdit): ?>
                                    <span class="badge bg-info">Libre</span>
                                    <input type="hidden" name="<?= e($prefijoEdit) ?>[descripcion]" value="<?= htmlspecialchars($itemEdit['descripcion'] ?? $itemEdit['nombre']) ?>">
                                    <?php if (!empty($itemEdit['receta_id'])): ?>
                                        <input type="hidden" name="<?= e($prefijoEdit) ?>[receta_id]" value="<?= (int)$itemEdit['receta_id'] ?>">
                                    <?php endif; ?>
                                <?php else: ?>
                                    <input type="hidden" name="<?= e($prefijoEdit) ?>[producto_id]" value="<?= (int)$itemIdEdit ?>">
                                <?php endif; ?>
                            </td>
                            <td>
                                <input type="number" step="<?= e($stepEdit) ?>" min="<?= e($stepEdit) ?>"
                                       name="<?= e($prefijoEdit) ?>[cantidad]"
                                       value="<?= (float)$itemEdit['cantidad'] ?>" class="form-control" required>
                            </td>
                            <td>
                                <input type="number" step="0.01" min="0"
                                       name="<?= e($prefijoEdit) ?>[precio]"
                                       value="<?= (float)$itemEdit['precio'] ?>" class="form-control precio-linea" required>
                                <input type="hidden" name="<?= e($prefijoEdit) ?>[alicuota_iva]" value="<?= (float)($itemEdit['alicuota_iva'] ?? 0) ?>">
                                <input type="hidden" name="<?= e($prefijoEdit) ?>[tratamiento_iva]" value="<?= e($itemEdit['tratamiento_iva'] ?? '') ?>">
                            </td>
                            <td>
                                <?php $monedaEdit = strtoupper((string)($itemEdit['moneda_codigo'] ?? 'ARS')); ?>
                                <select name="<?= e($prefijoEdit) ?>[moneda_codigo]" class="form-select form-select-sm moneda-linea" data-moneda="<?= e($monedaEdit) ?>">
                                    <option value="ARS" <?= $monedaEdit !== 'USD' ? 'selected' : '' ?>>$ ARS</option>
                                    <option value="USD" <?= $monedaEdit === 'USD' ? 'selected' : '' ?>>US$ USD</option>
                                </select>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-danger btn-sm"
                                        onclick="this.closest('tr').remove()">&times;</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-end mt-2">
        <div class="border rounded bg-light px-3 py-2" style="min-width: 320px;">
            <div class="small text-muted mb-1">Totales de la NP</div>
            <div id="preview_ars" class="d-none">
                <span class="badge bg-secondary">ARS</span>
                Subtotal <strong id="preview_ars_subtotal">$ 0,00</strong> ·
                <span id="preview_ars_iva_wrap">IVA <strong id="preview_ars_iva">$ 0,00</strong> ·</span>
                <span id="preview_ars_otros_wrap" class="d-none">Otros impuestos <strong id="preview_ars_otros">$ 0,00</strong> ·</span>
                Total <strong id="preview_ars_total">$ 0,00</strong>
            </div>
            <div id="preview_usd" class="d-none">
                <span class="badge bg-success">USD</span>
                Subtotal <strong id="preview_usd_subtotal">US$ 0,00</strong> ·
                <span id="preview_usd_iva_wrap">IVA <strong id="preview_usd_iva">US$ 0,00</strong> ·</span>
                <span id="preview_usd_otros_wrap" class="d-none">Otros impuestos <strong id="preview_usd_otros">US$ 0,00</strong> ·</span>
                Total <strong id="preview_usd_total">US$ 0,00</strong>
            </div>
        </div>
    </div>
    <br><br>
    <?php
        $fiscalModulo = 'NOTA_PEDIDO';
        $fiscalDocId = (int)($notaPedido['id'] ?? 0);
        $fiscalOrigenModulo = !empty($notaPedido['presupuesto_id']) ? 'PRESUPUESTO' : null;
        $fiscalOrigenId = !empty($notaPedido['presupuesto_id']) ? (int)$notaPedido['presupuesto_id'] : 0;
        $fiscalSoloLectura = !empty($notaPedido['presupuesto_id']);
        require BASE_PATH . '/app/views/fiscal/impuestos_form.php';
    ?>
    <div class="mb-3">
        <label>Observaciones</label>
        <textarea name="observaciones" class="form-control"><?= $isEdit ? htmlspecialchars((string)($notaPedido['observaciones'] ?? '')) : '' ?></textarea>
    </div>

    <?php $cpCampos = $cpCampos ?? []; $cpValores = $cpValores ?? [];
          require BASE_PATH . '/app/views/campos_personalizados/inputs.php'; ?>

    <?php if (!empty($usarAdjuntos)): ?>
    <div class="card border-secondary mb-3">
        <div class="card-header bg-secondary-subtle py-2">
            <strong><i class="bi bi-paperclip"></i> Adjuntar archivos</strong>
            <small class="text-muted">— también podrá agregar más luego, desde la vista de la nota de pedido</small>
        </div>
        <div class="card-body py-2">
            <input type="file" class="form-control form-control-sm" name="archivos_adjuntos[]" multiple
                   accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.heic,.doc,.docx,.odt,.xls,.xlsx,.ods,.csv,.ppt,.pptx,.txt,.zip,.rar,.msg,.eml">
            <div class="form-text small">Hasta 10 MB por archivo.</div>
        </div>
    </div>
    <?php endif; ?>

    <button class="btn btn-success"><?= $isEdit ? 'Guardar cambios' : 'Guardar' ?></button>
    <a href="<?= $isEdit ? BASE_URL . '/notaspedido/show/' . (int)$notaPedido['id'] : BASE_URL . '/notaspedido' ?>"
       class="btn btn-secondary">Cancelar</a>

</form>
<script>
// Nomenclador por cliente (sufijo de codigo SKU)
const NOMENCLADORES = <?= json_encode(
    array_reduce($clientes, function ($acc, $c) {
        $nom = trim((string)($c['nomenclador'] ?? ''));
        if ($nom !== '') $acc[$c['id']] = $nom;
        return $acc;
    }, [])
, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const USAR_NOMENCLADOR = <?= json_encode($usarNomenclador ?? true) ?>;
const PRECIOS_LISTAS = <?= json_encode($preciosPorLista ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const MATERIAS_PRIMAS = <?= json_encode($materiasPrimas ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function precioDeLista(p) {
    if (!p) return 0;
    const select = document.getElementById('lista_precio_id');
    if (!select || !select.value || select.disabled) {
        return p.precio_venta;
    }
    const precios = PRECIOS_LISTAS[select.value] || {};
    return precios[p.id] !== undefined ? precios[p.id] : p.precio_venta;
}

function nomencladorCliente() {
    if (!USAR_NOMENCLADOR) return null;
    const id = document.getElementById('cliente_id').value;
    return id && NOMENCLADORES[id] ? NOMENCLADORES[id] : null;
}

function actualizarHintNomenclador() {
    const nom = nomencladorCliente();
    const hint = document.getElementById('hint_nomenclador');
    const chk = document.getElementById('libre_nomenclador');

    if (nom) {
        hint.classList.remove('d-none');
        document.getElementById('hint_nomenclador_valor').textContent = nom;
        document.getElementById('hint_nomenclador_sufijo').textContent = nom;
    } else {
        hint.classList.add('d-none');
        chk.checked = false;
    }
    chk.disabled = !nom;
}
document.getElementById('cliente_id').addEventListener('change', actualizarHintNomenclador);
document.getElementById('libre_crear').addEventListener('change', function () {
    const nom = nomencladorCliente();
    document.getElementById('libre_nomenclador').disabled = !nom || !this.checked;
    if (!this.checked) document.getElementById('libre_nomenclador').checked = false;
});
setTimeout(actualizarHintNomenclador, 0);

const presupuestoSelectNp = document.getElementById('presupuesto_id');
if (presupuestoSelectNp && presupuestoSelectNp.tagName === 'SELECT') {
    presupuestoSelectNp.addEventListener('change', function () {
        const presupuestoId = this.value;

        const listaWrap = document.getElementById('lista_precio_wrap');
        const listaSelect = document.getElementById('lista_precio_id');
        if (listaWrap && listaSelect) {
            listaWrap.classList.toggle('d-none', !!presupuestoId);
            listaSelect.disabled = !!presupuestoId;
        }

        if (!presupuestoId) {
            limpiarDetalle();
            return;
        }

        fetch(`<?= BASE_URL ?>/presupuestos/showAjax/${presupuestoId}`)
            .then(r => r.json())
            .then(data => {
                if (data.error) {
                    alert(data.error);
                    return;
                }

                cargarLineasDesdePresupuesto(data.detalle);
                cargarCamposPresupuesto(data.campos_personalizados || []);

                // Fecha de entrega comprometida del presupuesto: se pre-carga si el campo esta vacio
                if (data.fecha_entrega) {
                    const fecha = document.getElementById('fecha_entrega');
                    if (fecha && !fecha.value) {
                        fecha.value = data.fecha_entrega;
                    }
                }
            });
    });
}

// Información adicional cargada en el presupuesto elegido (se hereda al guardar la NP)
function cargarCamposPresupuesto(campos) {
    const cont = document.getElementById('campos_presupuesto');
    const lista = document.getElementById('campos_presupuesto_lista');
    if (!cont || !lista) return;

    lista.innerHTML = '';
    if (!campos.length) {
        cont.classList.add('d-none');
        return;
    }
    campos.forEach(cp => {
        const li = document.createElement('li');
        li.textContent = `${cp.campo_nombre}: ${cp.valor}`;
        lista.appendChild(li);
    });
    cont.classList.remove('d-none');
}

function limpiarDetalle() {
    document.getElementById('detalle').innerHTML = '';
    const cont = document.getElementById('campos_presupuesto');
    if (cont) {
        cont.classList.add('d-none');
        document.getElementById('campos_presupuesto_lista').innerHTML = '';
    }
}

// 🧾 Cargar líneas
function cargarLineasDesdePresupuesto(items) {
    limpiarDetalle();

    items.forEach(p => {
        agregarLineaPresupuesto(p);
    });
}

// ➕ Línea bloqueada desde PR
function agregarLineaPresupuesto(p) {
    // Materia prima (config usar_venta_mp): se carga bloqueada desde el PR
    if (!p.producto_id && p.materia_prima_id) {
        agregarLineaMp(p, true);
        return;
    }

    // Línea libre (sin producto en la base): ya viene resuelta desde el PR
    if (!p.producto_id) {
        agregarLineaLibre(p.nombre, p.cantidad, p.precio, false, true, p.receta_id, p.moneda_codigo, p.alicuota_iva);
        return;
    }

    const tbody = document.getElementById('detalle');

    // Determinar step según unidad de medida (U, UN, UNIDAD = entero)
    const nombreMedida = (p.nombre_medida || '').toLowerCase();
    const esUnidadEntera = ['u', 'un', 'unidad', 'unidades'].includes(nombreMedida);
    const stepCantidad = esUnidadEntera ? '1' : '0.01';
    const minCantidad = esUnidadEntera ? '1' : '0.01';

    const tr = document.createElement('tr');
    tr.id = `prod-${p.producto_id}`;

    // Si el cliente usa nomenclador, el backend usara la variante SKU-nom
    const nom = nomencladorCliente();
    const badgeVariante = nom ? ` <span class="badge bg-secondary">SKU ...-${escapeHtml(nom)}</span>` : '';

    tr.innerHTML = `
        <td>
            ${escapeHtml(p.nombre)}${badgeVariante}
            <input type="hidden" name="items[${parseInt(p.producto_id, 10) || ''}][producto_id]" value="${parseInt(p.producto_id, 10) || ''}">
        </td>
        <td>
            <input type="number"
                   class="form-control"
                   name="items[${parseInt(p.producto_id, 10) || ''}][cantidad]"
                   value="${p.cantidad}"
                   step="${stepCantidad}"
                   min="${minCantidad}"
                   readonly>
        </td>
        <td>
            <input type="number"
                   class="form-control precio-linea"
                   name="items[${parseInt(p.producto_id, 10) || ''}][precio]"
                   value="${p.precio}"
                   readonly>
            <input type="hidden" name="items[${parseInt(p.producto_id, 10) || ''}][alicuota_iva]" value="${Number(p.alicuota_iva ?? 0)}">
            <input type="hidden" name="items[${parseInt(p.producto_id, 10) || ''}][tratamiento_iva]" value="${String(p.tratamiento_iva || '').replace(/[^A-Z_]/g, '')}">
        </td>
        <td>
            <select name="items[${parseInt(p.producto_id, 10) || ''}][moneda_codigo]" class="form-select form-select-sm moneda-linea" data-moneda="${escapeHtml(p.moneda_codigo || 'ARS')}">
                <option value="ARS" ${(p.moneda_codigo || 'ARS') !== 'USD' ? 'selected' : ''}>$ ARS</option>
                <option value="USD" ${(p.moneda_codigo || 'ARS') === 'USD' ? 'selected' : ''}>US$ USD</option>
            </select>
        </td>
        <td></td>
    `;

    tbody.appendChild(tr);
}

// 🆓 Producto libre (no existe en la base)
let libreIndex = 0;

function escapeHtml(texto) {
    return String(texto)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function agregarLineaLibre(nombre, cantidad, precio, crear, readonly, recetaId, moneda, alicuota) {
    const monedaLibre = (moneda || 'ARS').toUpperCase() === 'USD' ? 'USD' : 'ARS';
    const alicuotaLibre = Number(alicuota ?? 0);
    const tbody = document.getElementById('detalle');
    const key = 'libre_' + (++libreIndex);
    const conNom = crear && !readonly && document.getElementById('libre_nomenclador').checked;
    const nom = nomencladorCliente();
    const badgeNom = conNom && nom ? `<span class="badge bg-dark">SKU ...-${escapeHtml(nom)}</span>` : '';
    const inputReceta = recetaId
        ? `<input type="hidden" name="items[${key}][receta_id]" value="${parseInt(recetaId, 10) || ''}">`
        : '';

    const tr = document.createElement('tr');
    tr.id = 'libre-' + libreIndex;
    tr.innerHTML = `
        <td>
            ${escapeHtml(nombre)}
            <span class="badge bg-info">Libre</span>
            ${crear ? '<span class="badge bg-success">se agregará a Productos</span>' : ''}
            ${badgeNom}
            <input type="hidden" name="items[${key}][descripcion]" value="${escapeHtml(nombre)}">
            <input type="hidden" name="items[${key}][crear_producto]" value="${crear ? 1 : 0}">
            <input type="hidden" name="items[${key}][aplicar_nomenclador]" value="${conNom ? 1 : 0}">
            ${inputReceta}
        </td>
        <td>
            <input type="number" class="form-control" step="0.01" min="0.01"
                   name="items[${key}][cantidad]" value="${cantidad}" ${readonly ? 'readonly' : 'required'}>
        </td>
        <td>
            <input type="number" class="form-control precio-linea" step="0.01" min="0"
                   name="items[${key}][precio]" value="${precio}" ${readonly ? 'readonly' : 'required'}>
            <input type="hidden" name="items[${key}][alicuota_iva]" value="${alicuotaLibre}">
            <input type="hidden" name="items[${key}][tratamiento_iva]" value="">
        </td>
        <td>
            <select name="items[${key}][moneda_codigo]" class="form-select form-select-sm moneda-linea" data-moneda="${monedaLibre}">
                <option value="ARS" ${monedaLibre !== 'USD' ? 'selected' : ''}>$ ARS</option>
                <option value="USD" ${monedaLibre === 'USD' ? 'selected' : ''}>US$ USD</option>
            </select>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove()">×</button>
        </td>
    `;

    tbody.appendChild(tr);
}

document.getElementById('btn_agregar_libre').addEventListener('click', function () {
    const nombre   = document.getElementById('libre_nombre').value.trim();
    const cantidad = parseFloat(document.getElementById('libre_cantidad').value) || 0;
    const precio   = parseFloat(document.getElementById('libre_precio').value) || 0;
    const crear    = document.getElementById('libre_crear').checked;

    if (nombre === '') {
        alert('Escriba el nombre o descripción del producto libre');
        return;
    }
    if (cantidad <= 0) {
        alert('La cantidad debe ser mayor a cero');
        return;
    }

    agregarLineaLibre(nombre, cantidad, precio, crear, false);

    document.getElementById('libre_nombre').value = '';
    document.getElementById('libre_cantidad').value = 1;
    document.getElementById('libre_precio').value = 0;
    document.getElementById('libre_crear').checked = false;
    document.getElementById('libre_nomenclador').checked = false;
    document.getElementById('libre_nomenclador').disabled = !nomencladorCliente();
});
</script>
<script>
    document.getElementById('cliente_id').addEventListener('change', function () {
    const clienteId = this.value;
    const select = document.getElementById('presupuesto_id');

    // Al cambiar de cliente se resetea el presupuesto: la lista vuelve a estar disponible.
    const listaWrap = document.getElementById('lista_precio_wrap');
    const listaSelect = document.getElementById('lista_precio_id');
    if (listaWrap && listaSelect) {
        listaWrap.classList.remove('d-none');
        listaSelect.disabled = false;
    }

    select.innerHTML = '<option value="">Cargando...</option>';

    if (!clienteId) {
        select.innerHTML = '<option value="">Sin presupuesto</option>';
        return;
    }

    fetch(`<?= BASE_URL ?>/presupuestos/porCliente/${clienteId}`)
        .then(r => r.json())
        .then(data => {
            select.innerHTML = '<option value="">Sin presupuesto</option>';

            data.forEach(p => {
                const opt = document.createElement('option');
                opt.value = p.id;
                opt.textContent = `PR #${p.id} - ${p.fecha}`;
                select.appendChild(opt);
            });
        });
});
let productosCache = [];
let productoSeleccionado = null;

// 🔍 Buscar productos
document.getElementById('buscador-producto').addEventListener('input', function () {
    const q = this.value.trim();

    if (q.length < 2) {
        cerrarResultados();
        return;
    }

    fetch(`<?= BASE_URL ?>/productos/search?q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(data => {
            productosCache = data;
            mostrarResultados(data);
        });
});

// 📋 Mostrar dropdown
function mostrarResultados(productos) {
    const cont = document.getElementById('resultados');
    cont.innerHTML = '';

    if (productos.length === 0) {
        cerrarResultados();
        return;
    }

    productos.forEach(p => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'list-group-item list-group-item-action';
        item.textContent = `${p.nombre} ($${precioDeLista(p)})`;

        item.onclick = () => seleccionarProducto(p);
        cont.appendChild(item);
    });

    cont.style.display = 'block';
}

// ✅ Seleccionar producto
function seleccionarProducto(p) {
    productoSeleccionado = p;
    document.getElementById('buscador-producto').value = p.nombre;
    cerrarResultados();
}

// ❌ Cerrar dropdown
function cerrarResultados() {
    document.getElementById('resultados').style.display = 'none';
}

// ➕ Agregar línea
document.getElementById('btn-agregar').addEventListener('click', function () {
    if (!productoSeleccionado) {
        alert('Seleccione un producto');
        return;
    }

    agregarLinea(productoSeleccionado);
    productoSeleccionado = null;
    document.getElementById('buscador-producto').value = '';
});

// 🧾 Crear fila
function agregarLinea(p) {
    const tbody = document.getElementById('detalle');

    // Evitar duplicados
    if (document.getElementById(`prod-${p.id}`)) {
        alert('El producto ya está agregado');
        return;
    }

    // Determinar step según unidad de medida (U, UN, UNIDAD = entero)
    const nombreMedida = (p.nombre_medida || '').toLowerCase();
    const esUnidadEntera = ['u', 'un', 'unidad', 'unidades'].includes(nombreMedida);
    const stepCantidad = esUnidadEntera ? '1' : '0.01';
    const minCantidad = esUnidadEntera ? '1' : '0.01';

    const tr = document.createElement('tr');
    tr.id = `prod-${p.id}`;

    // Si el cliente usa nomenclador, el backend usara la variante SKU-nom
    const nom = nomencladorCliente();
    const badgeVariante = nom && p.sku ? ` <span class="badge bg-secondary">${escapeHtml(p.sku)}-${escapeHtml(nom)}</span>` : '';
    const productoId = parseInt(p.id, 10) || '';

    tr.innerHTML = `
        <td>
            ${escapeHtml(p.nombre)}${badgeVariante}
            <input type="hidden" name="items[${productoId}][producto_id]" value="${productoId}">
        </td>
        <td>
            <input type="number" step="${stepCantidad}" min="${minCantidad}"
                   name="items[${productoId}][cantidad]"
                   class="form-control"
                   required>
        </td>
        <td>
            <input type="number" step="0.01" min="0"
                   name="items[${productoId}][precio]"
                   class="form-control precio-linea"
                   value="${precioDeLista(p)}"
                   data-producto-id="${productoId}"
                   required>
            <input type="hidden" name="items[${productoId}][alicuota_iva]" value="${Number(p.alicuota_iva ?? 0)}">
            <input type="hidden" name="items[${productoId}][tratamiento_iva]" value="${String(p.tratamiento_iva || '').replace(/[^A-Z_]/g, '')}">
        </td>
        <td>
            <select name="items[${productoId}][moneda_codigo]" class="form-select form-select-sm moneda-linea" data-moneda="${escapeHtml(p.moneda_venta_codigo || 'ARS')}">
                <option value="ARS" ${(p.moneda_venta_codigo || 'ARS') !== 'USD' ? 'selected' : ''}>$ ARS</option>
                <option value="USD" ${(p.moneda_venta_codigo || 'ARS') === 'USD' ? 'selected' : ''}>US$ USD</option>
            </select>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm" onclick="eliminarLinea(${productoId})">×</button>
        </td>
    `;

    tbody.appendChild(tr);
}

// 🗑 Eliminar línea
function eliminarLinea(id) {
    document.getElementById(`prod-${id}`).remove();
}

// Al cambiar la lista se recalculan los precios de las lineas cargadas
// manualmente (las lineas traidas de un presupuesto son readonly y no llevan
// el atributo data-producto-id).
const listaPrecioSelect = document.getElementById('lista_precio_id');
if (listaPrecioSelect) {
    listaPrecioSelect.addEventListener('change', function () {
        const precios = PRECIOS_LISTAS[this.value] || {};
        document.querySelectorAll('#detalle input[data-producto-id]').forEach(function (input) {
            const productoId = input.getAttribute('data-producto-id');
            if (precios[productoId] !== undefined) {
                input.value = precios[productoId];
            }
        });
    });
}

// ❗ Validación antes de enviar
document.querySelector('form').addEventListener('submit', function (e) {
    const filas = document.querySelectorAll('#detalle tr');
    if (filas.length === 0) {
        e.preventDefault();
        alert('Debe agregar al menos un producto o materia prima');
    }
});

// 🧱 Materias primas (config usar_venta_mp)
let mpSeleccionada = null;
const inputBuscarMp = document.getElementById('buscador-mp');
const resultadosMp = document.getElementById('resultados-mp');
const btnAgregarMp = document.getElementById('btn-agregar-mp');

if (inputBuscarMp) {
    inputBuscarMp.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        resultadosMp.innerHTML = '';
        mpSeleccionada = null;
        btnAgregarMp.disabled = true;

        if (q.length < 2) {
            resultadosMp.style.display = 'none';
            return;
        }

        const filtradas = MATERIAS_PRIMAS.filter(function (mp) {
            return (mp.nombre || '').toLowerCase().includes(q)
                || (mp.sku || '').toLowerCase().includes(q);
        }).slice(0, 20);

        if (!filtradas.length) {
            resultadosMp.style.display = 'none';
            return;
        }

        filtradas.forEach(function (mp) {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'list-group-item list-group-item-action';
            item.textContent = mp.nombre + (mp.sku ? ' (SKU: ' + mp.sku + ')' : '')
                + ' — Stock: ' + (parseFloat(mp.stock || 0)).toFixed(2);
            item.onclick = function () {
                inputBuscarMp.value = mp.nombre;
                mpSeleccionada = mp;
                resultadosMp.style.display = 'none';
                btnAgregarMp.disabled = false;
            };
            resultadosMp.appendChild(item);
        });

        resultadosMp.style.display = 'block';
    });

    btnAgregarMp.addEventListener('click', function () {
        if (!mpSeleccionada) return;
        agregarLineaMp(mpSeleccionada);
        mpSeleccionada = null;
        inputBuscarMp.value = '';
        btnAgregarMp.disabled = true;
    });
}

function agregarLineaMp(mp, readonly) {
    const id = parseInt(mp.id, 10) || parseInt(mp.materia_prima_id, 10) || 0;
    if (id <= 0) return;
    if (document.getElementById('mp-' + id)) {
        Swal.fire('Materia prima ya agregada', 'La materia prima ya está en el detalle.', 'info');
        return;
    }

    const unidad = (mp.nombre_unidad || mp.nombre_medida || '').toLowerCase();
    const esUnidadEntera = ['u', 'un', 'unidad', 'unidades'].includes(unidad);
    const step = esUnidadEntera ? '1' : '0.01';
    const precio = parseFloat(mp.precio_venta_mp ?? mp.precio_actual ?? mp.precio ?? 0) || 0;
    const cantidad = parseFloat(mp.cantidad || 0) || 0;
    const tbody = document.getElementById('detalle');

    const tr = document.createElement('tr');
    tr.id = 'mp-' + id;
    tr.innerHTML = `
        <td>
            ${escapeHtml(mp.nombre)} <span class="badge bg-info text-dark">Materia prima</span>
            <input type="hidden" name="items_mp[${id}][materia_prima_id]" value="${id}">
        </td>
        <td>
            <input type="number" step="${step}" min="${step}"
                   name="items_mp[${id}][cantidad]"
                   class="form-control" value="${cantidad}" ${readonly ? 'readonly' : 'required'}>
        </td>
        <td>
            <input type="number" step="0.01" min="0"
                   name="items_mp[${id}][precio]"
                   class="form-control precio-linea" value="${precio}" ${readonly ? 'readonly' : 'required'}>
            <input type="hidden" name="items_mp[${id}][alicuota_iva]" value="${Number(mp.alicuota_iva ?? 0)}">
            <input type="hidden" name="items_mp[${id}][tratamiento_iva]" value="${String(mp.tratamiento_iva || '').replace(/[^A-Z_]/g, '')}">
        </td>
        <td>
            <select name="items_mp[${id}][moneda_codigo]" class="form-select form-select-sm moneda-linea" data-moneda="${escapeHtml(mp.moneda_precio_codigo || mp.moneda_codigo || 'ARS')}">
                <option value="ARS" ${(mp.moneda_precio_codigo || mp.moneda_codigo || 'ARS') !== 'USD' ? 'selected' : ''}>$ ARS</option>
                <option value="USD" ${(mp.moneda_precio_codigo || mp.moneda_codigo || 'ARS') === 'USD' ? 'selected' : ''}>US$ USD</option>
            </select>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm" ${readonly ? 'disabled' : ''}
                    onclick="this.closest('tr').remove()">×</button>
        </td>
    `;
    tbody.appendChild(tr);
}

// --- Preview bimonetario -------------------------------------------------
function recalcularTotalesNp() {
    const tbody = document.getElementById('detalle');
    if (!tbody) return;
    const selector = document.getElementById('fiscal_venta_selector');
    const discrimina = selector ? selector.dataset.discriminaIva === '1' : true;
    const impuestos = [];
    if (selector) {
        selector.querySelectorAll('.fiscal-impuesto-check:checked').forEach(function (chk) {
            impuestos.push({
                porcentaje: parseFloat(chk.dataset.porcentaje) || 0,
                sobre: (chk.dataset.sobre || 'NETO').toUpperCase(),
                modo: (chk.dataset.modo || 'AGREGAR').toUpperCase(),
                baseMinima: parseFloat(chk.dataset.baseMinima) || 0
            });
        });
    }

    const res = {
        ARS: { subtotal: 0, iva: 0, gravado: 0, otros: 0, total: 0, presente: false },
        USD: { subtotal: 0, iva: 0, gravado: 0, otros: 0, total: 0, presente: false }
    };

    tbody.querySelectorAll('tr').forEach(function (tr) {
        const cant = parseFloat((tr.querySelector('input[name$="[cantidad]"]') || {}).value) || 0;
        const prec = parseFloat((tr.querySelector('input[name$="[precio]"]') || {}).value) || 0;
        const monSel = tr.querySelector('select[name$="[moneda_codigo]"]');
        const mon = monSel && monSel.value === 'USD' ? 'USD' : 'ARS';
        const aliInput = tr.querySelector('input[name$="[alicuota_iva]"]');
        const aliRaw = aliInput ? (parseFloat(aliInput.value) || 0) : 0;
        const ali = discrimina ? aliRaw : 0;
        const tratInput = tr.querySelector('input[name$="[tratamiento_iva]"]');
        const trat = tratInput ? (tratInput.value || '').toUpperCase() : '';
        const gravado = discrimina && (trat ? trat === 'GRAVADO' : ali > 0);
        const neto = cant * prec;
        const iva = gravado ? neto * ali / 100 : 0;

        res[mon].presente = true;
        res[mon].subtotal += neto;
        res[mon].iva += iva;
        if (gravado) res[mon].gravado += neto;
        res[mon].total += neto + iva;
    });

    ['ARS', 'USD'].forEach(function (mon) {
        if (!res[mon].presente) return;
        const baseTotal = res[mon].subtotal + res[mon].iva;
        impuestos.forEach(function (imp) {
            let base = res[mon].subtotal;
            if (imp.sobre === 'TOTAL') base = baseTotal;
            else if (imp.sobre === 'GRAVADO') base = res[mon].gravado;
            if (imp.baseMinima > 0 && base < imp.baseMinima) return;
            const monto = Math.round(base * imp.porcentaje) / 100;
            if (imp.modo === 'AGREGAR') {
                res[mon].otros += monto;
                res[mon].total += monto;
            }
        });
    });

    const fmt = function (n) {
        return n.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };
    ['ARS', 'USD'].forEach(function (mon) {
        const key = mon.toLowerCase();
        const box = document.getElementById('preview_' + key);
        if (!box) return;
        box.classList.toggle('d-none', !res[mon].presente);
        if (!res[mon].presente) return;
        const pref = mon === 'USD' ? 'US$ ' : '$ ';
        const sub = document.getElementById('preview_' + key + '_subtotal');
        const iva = document.getElementById('preview_' + key + '_iva');
        const ivaWrap = document.getElementById('preview_' + key + '_iva_wrap');
        const otros = document.getElementById('preview_' + key + '_otros');
        const otrosWrap = document.getElementById('preview_' + key + '_otros_wrap');
        const tot = document.getElementById('preview_' + key + '_total');
        if (sub) sub.textContent = pref + fmt(res[mon].subtotal);
        if (iva) iva.textContent = pref + fmt(res[mon].iva);
        if (ivaWrap) ivaWrap.style.display = discrimina ? '' : 'none';
        if (otros) otros.textContent = pref + fmt(res[mon].otros);
        if (otrosWrap) otrosWrap.classList.toggle('d-none', res[mon].otros <= 0.0001);
        if (tot) tot.textContent = pref + fmt(res[mon].total);
    });
}

const detalleConversion = document.getElementById('detalle');
if (detalleConversion) {
    detalleConversion.addEventListener('change', function (e) {
        if (!e.target.classList || !e.target.classList.contains('moneda-linea')) return;
        const tr = e.target.closest('tr');
        const precioInput = tr ? tr.querySelector('.precio-linea') : null;
        if (!precioInput) return;

        const anterior = (e.target.dataset.moneda || 'ARS').toUpperCase();
        const nueva = (e.target.value || 'ARS').toUpperCase();
        if (anterior === nueva) return;

        const quoteInput = document.getElementById('cotizacion_documento');
        const cot = Math.max(parseFloat(quoteInput ? quoteInput.value : 1) || 1, 0.000001);
        let precio = parseFloat(precioInput.value) || 0;
        if (anterior === 'ARS' && nueva === 'USD') {
            precio = precio / cot;
        } else if (anterior === 'USD' && nueva === 'ARS') {
            precio = precio * cot;
        }
        precioInput.value = precio.toFixed(2);
        e.target.dataset.moneda = nueva;
    }, true);
}

const detalleNp = document.getElementById('detalle');
if (detalleNp) {
    detalleNp.addEventListener('input', recalcularTotalesNp);
    detalleNp.addEventListener('change', recalcularTotalesNp);
    new MutationObserver(recalcularTotalesNp).observe(detalleNp, { childList: true });
}
const cotNp = document.getElementById('cotizacion_documento');
if (cotNp) cotNp.addEventListener('input', recalcularTotalesNp);
document.addEventListener('DOMContentLoaded', recalcularTotalesNp);
document.addEventListener('change', function (e) {
    if (e.target && e.target.classList && e.target.classList.contains('fiscal-impuesto-check')) {
        recalcularTotalesNp();
    }
});
</script>