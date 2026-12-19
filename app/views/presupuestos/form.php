<?php
$isEdit = isset($presupuesto);
$action = $isEdit
    ? BASE_URL.'/presupuestos/update/'.(int)$presupuesto['id']
    : BASE_URL.'/presupuestos/store';
?>

<div class="container-fluid">
    <h3 class="mb-3">
        <?= $isEdit ? 'Editar Presupuesto' : 'Nuevo Presupuesto' ?>
    </h3>

    <form method="POST" action="<?= e($action) ?>" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
        <!-- Cliente -->
        <div class="mb-3">
            <label class="form-label">Cliente</label>
            <select name="cliente_id" id="cliente_id" class="form-select" required>
                <option value="">Seleccione</option>
                <?php foreach ($clientes as $c): ?>
                    <option value="<?= htmlspecialchars($c['id']) ?>"
                        <?= $isEdit && $c['id'] == $presupuesto['cliente_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['razon_social']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div id="hint_nomenclador" class="form-text d-none">
                <i class="bi bi-tags"></i> Este cliente usa el nomenclador
                <strong id="hint_nomenclador_valor"></strong>:
                los productos se identificarán como <code>SKU-<span id="hint_nomenclador_sufijo"></span></code>.
            </div>
        </div>

        <!-- Lista de precios (config Empresa -> Configuraciones) -->
        <?php if (!empty($usarListasPrecios)): ?>
        <div class="mb-3" style="max-width: 480px;">
            <label class="form-label">Lista de precios</label>
            <select name="lista_precio_id" id="lista_precio_id" class="form-select" required>
                <?php foreach (($listasPrecios ?? []) as $lista): ?>
                    <option value="<?= (int)$lista['id'] ?>"
                        <?= (int)($listaPrecioSeleccionada ?? 0) === (int)$lista['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lista['nombre']) ?>
                        <?= (int)$lista['es_base'] === 1 ? ' (base)' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">
                El precio de los productos se completa con la lista elegida y se puede modificar línea por línea.
                Al cambiar la lista se recalculan los precios de las líneas cargadas.
            </div>
        </div>
        <?php endif; ?>

        <!-- Fecha de entrega comprometida (opcional) -->
        <div class="mb-3">
            <label class="form-label">Fecha de entrega comprometida <small class="text-muted">(opcional)</small></label>
            <input type="date" name="fecha_entrega" class="form-control" style="max-width: 220px;"
                   value="<?= htmlspecialchars($presupuesto['fecha_entrega'] ?? '') ?>">
            <div class="form-text">
                Si la carga, entra en los avisos automáticos de entregas mientras el presupuesto siga abierto.
            </div>
        </div>

        <!-- Vencimiento del presupuesto (opcional) -->
        <div class="mb-3">
            <label class="form-label">Vencimiento del presupuesto <small class="text-muted">(opcional)</small></label>
            <input type="date" name="vencimiento" class="form-control" style="max-width: 220px;"
                   value="<?= htmlspecialchars($presupuesto['vencimiento'] ?? '') ?>">
            <div class="form-text">
                Si se carga, el presupuesto se marca como vencido cuando la fecha sea anterior a hoy.
                Una vez aprobado no se puede modificar.
            </div>
        </div>

        <!-- Cotizacion del documento (bimonetario) -->
        <?php
        $cotizacionInputName = 'cotizacion_documento';
        $cotizacionInputId = 'cotizacion_documento';
        require BASE_PATH . '/app/views/cotizaciones/_campo.php';
        ?>

        <!-- Detalle -->
        <h5 class="mt-4">Detalle</h5>

        <div class="row g-2 align-items-end">
            <div class="col-md-10">
                <label class="form-label">Producto</label>
                <input
                    type="text"
                    id="producto_buscar"
                    class="form-control"
                    placeholder="Buscar producto..."
                    autocomplete="off"
                >
                <div id="resultado_productos" class="list-group position-absolute w-100 d-none" style="z-index: 1000;"></div>
            </div>

            <div class="col-md-2">
                <button type="button" id="btn_agregar_producto" class="btn btn-success w-100" disabled>
                    +
                </button>
            </div>
        </div>

        <?php if (!empty($usarVentaMp)): ?>
        <div class="row g-2 align-items-end mt-2">
            <div class="col-md-10">
                <label class="form-label">Materia prima</label>
                <input
                    type="text"
                    id="mp_buscar"
                    class="form-control"
                    placeholder="Buscar materia prima..."
                    autocomplete="off"
                >
                <div id="resultado_mps" class="list-group position-absolute w-100 d-none" style="z-index: 1000;"></div>
            </div>
            <div class="col-md-2">
                <button type="button" id="btn_agregar_mp" class="btn btn-outline-success w-100" disabled>
                    +
                </button>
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
                <?php if (!empty($usarRecetasLibres)): ?>
                    <div class="alert alert-light border py-2 small mb-2">
                        <i class="bi bi-book"></i>
                        Si este ítem se fabrica, después de guardar el presupuesto podrá crear una
                        <strong>receta libre</strong> desde la línea (vista del presupuesto) para cotizar su producción.
                    </div>
                <?php endif; ?>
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
        <div class="table-scroll table-responsive mt-3">
            <table class="table table-bordered align-middle" id="tabla_detalle">
                <thead class="table-dark">
                    <tr>
                        <th>Producto</th>
                        <th width="120">Cantidad</th>
                        <th width="150">Precio</th>
                        <th width="110">Moneda</th>
                        <th width="50"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($isEdit && !empty($presupuesto['detalle'])): ?>
                        <?php 
                        function esUnidadEntera($nombreMedida) {
                            $nombre = strtolower($nombreMedida ?? '');
                            return in_array($nombre, ['u', 'un', 'unidad', 'unidades']);
                        }
                        ?>
                        <?php foreach ($presupuesto['detalle'] as $idx => $item): ?>
                        <?php 
                            $stepCantidad = esUnidadEntera($item['nombre_medida']) ? '1' : '0.01';
                        ?>
                        <tr id="<?= !empty($item['materia_prima_id']) ? 'mp-' . (int)$item['materia_prima_id'] : '' ?>">
                            <td>
                                <?= htmlspecialchars($item['nombre']) ?>
                                <?php if (!empty($item['producto_id'])): ?>
                                    <input type="hidden" name="items[<?= e($idx) ?>][producto_id]" value="<?= (int)$item['producto_id'] ?>">
                                <?php elseif (!empty($item['materia_prima_id'])): ?>
                                    <span class="badge bg-info text-dark">Materia prima</span>
                                    <input type="hidden" name="items_mp[<?= (int)$item['materia_prima_id'] ?>][materia_prima_id]" value="<?= (int)$item['materia_prima_id'] ?>">
                                <?php else: ?>
                                    <span class="badge bg-info">Libre</span>
                                    <?php if (!empty($item['receta_id'])): ?>
                                        <?php if (!empty($usarRecetasLibres)): ?>
                                            <a href="<?= BASE_URL ?>/recetas/show/<?= (int)$item['receta_id'] ?>"
                                               class="badge bg-primary text-decoration-none">Receta #<?= (int)$item['receta_id'] ?></a>
                                        <?php endif; ?>
                                        <input type="hidden" name="items[<?= e($idx) ?>][receta_id]" value="<?= (int)$item['receta_id'] ?>">
                                    <?php endif; ?>
                                    <input type="hidden" name="items[<?= e($idx) ?>][descripcion]" value="<?= htmlspecialchars($item['descripcion'] ?? $item['nombre']) ?>">
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php $prefijoItem = !empty($item['materia_prima_id']) ? 'items_mp[' . (int)$item['materia_prima_id'] . ']' : 'items[' . e($idx) . ']'; ?>
                                <input type="number" step="<?= e($stepCantidad) ?>" min="<?= e($stepCantidad) ?>" name="<?= e($prefijoItem) ?>[cantidad]" value="<?= (float)$item['cantidad'] ?>" class="form-control" required>
                            </td>
                            <td>
                                <input type="number" step="0.01" name="<?= e($prefijoItem) ?>[precio]" value="<?= (float)$item['precio'] ?>" class="form-control precio-linea" required
                                       <?= !empty($item['producto_id']) ? 'data-producto-id="' . (int)$item['producto_id'] . '"' : '' ?>>
                                <input type="hidden" name="<?= e($prefijoItem) ?>[alicuota_iva]" value="<?= (float)($item['alicuota_iva'] ?? 0) ?>">
                                <input type="hidden" name="<?= e($prefijoItem) ?>[tratamiento_iva]" value="<?= e($item['tratamiento_iva'] ?? '') ?>">
                            </td>
                            <td>
                                <?php $monedaItem = strtoupper((string)($item['moneda_codigo'] ?? 'ARS')); ?>
                                <select name="<?= e($prefijoItem) ?>[moneda_codigo]" class="form-select form-select-sm moneda-linea" data-moneda="<?= e($monedaItem) ?>">
                                    <option value="ARS" <?= $monedaItem !== 'USD' ? 'selected' : '' ?>>$ ARS</option>
                                    <option value="USD" <?= $monedaItem === 'USD' ? 'selected' : '' ?>>US$ USD</option>
                                </select>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove()">&times;</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-end mt-2">
            <div class="border rounded bg-light px-3 py-2" style="min-width: 320px;">
                <div class="small text-muted mb-1">Totales del comprobante</div>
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
        <?php $fiscalModulo = 'PRESUPUESTO'; $fiscalDocId = (int)($presupuesto['id'] ?? 0); require BASE_PATH . '/app/views/fiscal/impuestos_form.php'; ?>
        <label>Observaciones:</label>
        <textarea name="observaciones" class="form-control" rows="4"><?= htmlspecialchars($presupuesto['observaciones'] ?? '') ?></textarea>

        <?php $cpCampos = $cpCampos ?? []; $cpValores = $cpValores ?? [];
              require BASE_PATH . '/app/views/campos_personalizados/inputs.php'; ?>

        <?php if (!empty($usarAdjuntos)): ?>
        <!-- Adjuntos (config Empresa -> Configuraciones) -->
        <div class="card border-secondary mt-3">
            <div class="card-header bg-secondary-subtle py-2">
                <strong><i class="bi bi-paperclip"></i> Adjuntar archivos</strong>
                <small class="text-muted">— también podrá agregar más luego, desde la vista del presupuesto</small>
            </div>
            <div class="card-body py-2">
                <input type="file" class="form-control form-control-sm" name="archivos_adjuntos[]" multiple
                       accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.heic,.doc,.docx,.odt,.xls,.xlsx,.ods,.csv,.ppt,.pptx,.txt,.zip,.rar,.msg,.eml">
                <div class="form-text small">Hasta 10 MB por archivo. Al aprobar este presupuesto, los adjuntos viajan con la NP automática.</div>
            </div>
        </div>
        <?php endif; ?>

        <div class="mt-3">
            <button class="btn btn-success">Guardar</button>
            <a href="<?= BASE_URL ?>/presupuestos" class="btn btn-secondary">Cancelar</a>
        </div>
    </form>
</div>
<script>
const PRODUCTOS = <?= json_encode($productos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
// Nomenclador (sufijo de codigo) por cliente, desde el ABM de Clientes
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
</script>
<script>
let productoSeleccionado = null;

const inputBuscar   = document.getElementById('producto_buscar');
const resultados    = document.getElementById('resultado_productos');
const btnAgregar    = document.getElementById('btn_agregar_producto');
const tablaDetalle  = document.querySelector('#tabla_detalle tbody');

// Nomenclador del cliente seleccionado (null si no aplica)
function nomencladorCliente() {
    if (!USAR_NOMENCLADOR) return null;
    const id = document.getElementById('cliente_id').value;
    return id && NOMENCLADORES[id] ? NOMENCLADORES[id] : null;
}

// Precio del producto segun la lista elegida (fallback: precio del producto)
function precioDeLista(producto) {
    const select = document.getElementById('lista_precio_id');
    if (!select || !select.value) {
        return producto.precio_venta;
    }
    const precios = PRECIOS_LISTAS[select.value] || {};
    return precios[producto.id] !== undefined ? precios[producto.id] : producto.precio_venta;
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
document.addEventListener('DOMContentLoaded', actualizarHintNomenclador);
<?php if ($isEdit): ?>
// En edicion el cliente ya viene elegido: mostrar el hint al cargar
setTimeout(actualizarHintNomenclador, 0);
<?php endif; ?>

inputBuscar.addEventListener('input', function () {
    const q = this.value.toLowerCase();
    resultados.innerHTML = '';
    productoSeleccionado = null;
    btnAgregar.disabled = true;

    if (q.length < 2) {
        resultados.classList.add('d-none');
        return;
    }

    const filtrados = PRODUCTOS.filter(p =>
        p.nombre.toLowerCase().includes(q)
    );

    if (filtrados.length === 0) {
        resultados.classList.add('d-none');
        return;
    }

    filtrados.forEach(p => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'list-group-item list-group-item-action';
        item.textContent = p.nombre;

        item.onclick = () => {
            inputBuscar.value = p.nombre;
            productoSeleccionado = p;
            resultados.classList.add('d-none');
            btnAgregar.disabled = false;
        };

        resultados.appendChild(item);
    });

    resultados.classList.remove('d-none');
});

<?php $initialIndex = ($isEdit && !empty($presupuesto['detalle'])) ? count($presupuesto['detalle']) : 0; ?>
let index = <?= $initialIndex ?>;

btnAgregar.addEventListener('click', function () {
    if (!productoSeleccionado) return;

    // Determinar step según unidad de medida (U, UN, UNIDAD = entero)
    const nombreMedida = (productoSeleccionado.nombre_medida || '').toLowerCase();
    const esUnidadEntera = ['u', 'un', 'unidad', 'unidades'].includes(nombreMedida);
    const stepCantidad = esUnidadEntera ? '1' : '0.01';
    const minCantidad = esUnidadEntera ? '1' : '0.01';

    const row = document.createElement('tr');

    // Si el cliente usa nomenclador, el backend crea/usara la variante SKU-nom
    const nom = nomencladorCliente();
    const badgeVariante = nom
        ? ` <span class="badge bg-secondary">${escapeHtml(productoSeleccionado.sku)}-${escapeHtml(nom)}</span>`
        : '';
    const productoId = parseInt(productoSeleccionado.id, 10) || '';

    row.innerHTML = `
        <td>
            ${escapeHtml(productoSeleccionado.nombre)}${badgeVariante}
            <input type="hidden" name="items[${index}][producto_id]" value="${productoId}">
        </td>
        <td>
            <input type="number" step="${stepCantidad}" min="${minCantidad}" name="items[${index}][cantidad]" class="form-control" required>
        </td>
        <td>
            <input type="number" step="0.01" name="items[${index}][precio]" value="${precioDeLista(productoSeleccionado)}" class="form-control precio-linea" data-producto-id="${productoId}" required>
            <input type="hidden" name="items[${index}][alicuota_iva]" value="${Number(productoSeleccionado.alicuota_iva ?? 0)}">
            <input type="hidden" name="items[${index}][tratamiento_iva]" value="${String(productoSeleccionado.tratamiento_iva || '').replace(/[^A-Z_]/g, '')}">
        </td>
        <td>
            <select name="items[${index}][moneda_codigo]" class="form-select form-select-sm moneda-linea" data-moneda="${escapeHtml(productoSeleccionado.moneda_venta_codigo || 'ARS')}">
                <option value="ARS" ${(productoSeleccionado.moneda_venta_codigo || 'ARS') !== 'USD' ? 'selected' : ''}>$ ARS</option>
                <option value="USD" ${(productoSeleccionado.moneda_venta_codigo || 'ARS') === 'USD' ? 'selected' : ''}>US$ USD</option>
            </select>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm">&times;</button>
        </td>
    `;

    row.querySelector('button').onclick = () => row.remove();

    tablaDetalle.appendChild(row);

    index++; // 🔑 CLAVE

    inputBuscar.value = '';
    productoSeleccionado = null;
    btnAgregar.disabled = true;
});

// Al cambiar la lista se recalculan los precios de las lineas con producto.
// Despues de elegir la lista, los precios se pueden editar a mano linea por
// linea; esas ediciones se respetan hasta que se vuelva a cambiar la lista.
const selectListaPrecio = document.getElementById('lista_precio_id');
if (selectListaPrecio) {
    selectListaPrecio.addEventListener('change', function () {
        const precios = PRECIOS_LISTAS[this.value] || {};
        document.querySelectorAll('#tabla_detalle tbody tr').forEach(function (fila) {
            const ref = fila.querySelector('input[data-producto-id]');
            const precio = fila.querySelector('input[name$="[precio]"]');
            if (!ref || !precio) return;

            const productoId = ref.getAttribute('data-producto-id');
            if (precios[productoId] !== undefined) {
                precio.value = precios[productoId];
            }
        });
    });
}

// 🆓 Agregar producto libre (no existe en la base)
function escapeHtml(texto) {
    return String(texto)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

document.getElementById('btn_agregar_libre').addEventListener('click', function () {
    const nombre   = document.getElementById('libre_nombre').value.trim();
    const cantidad = parseFloat(document.getElementById('libre_cantidad').value) || 0;
    const precio   = parseFloat(document.getElementById('libre_precio').value) || 0;
    const crear    = document.getElementById('libre_crear').checked;
    const conNom   = crear && document.getElementById('libre_nomenclador').checked;

    if (nombre === '') {
        Swal.fire('Falta el nombre', 'Escriba el nombre o descripción del producto libre.', 'warning');
        return;
    }
    if (cantidad <= 0) {
        Swal.fire('Cantidad inválida', 'La cantidad debe ser mayor a cero.', 'warning');
        return;
    }

    const nom = nomencladorCliente();
    const badgeNom = (crear && nom) ? `<span class="badge bg-dark">SKU ...-${escapeHtml(nom)}</span>` : '';

    const row = document.createElement('tr');
    row.innerHTML = `
        <td>
            ${escapeHtml(nombre)} <span class="badge bg-info">Libre</span>
            ${crear ? '<span class="badge bg-success">se agregará a Productos</span>' : ''}
            ${badgeNom}
            <input type="hidden" name="items[${index}][descripcion]" value="${escapeHtml(nombre)}">
            <input type="hidden" name="items[${index}][crear_producto]" value="${crear ? 1 : 0}">
            <input type="hidden" name="items[${index}][aplicar_nomenclador]" value="${conNom ? 1 : 0}">
        </td>
        <td>
            <input type="number" step="0.01" min="0.01" name="items[${index}][cantidad]" value="${cantidad}" class="form-control" required>
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="items[${index}][precio]" value="${precio}" class="form-control precio-linea" required>
            <input type="hidden" name="items[${index}][alicuota_iva]" value="0">
            <input type="hidden" name="items[${index}][tratamiento_iva]" value="">
        </td>
        <td>
            <select name="items[${index}][moneda_codigo]" class="form-select form-select-sm moneda-linea" data-moneda="ARS">
                <option value="ARS" selected>$ ARS</option>
                <option value="USD">US$ USD</option>
            </select>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm">&times;</button>
        </td>
    `;
    row.querySelector('button').onclick = () => row.remove();
    tablaDetalle.appendChild(row);
    index++;

    document.getElementById('libre_nombre').value = '';
    document.getElementById('libre_cantidad').value = 1;
    document.getElementById('libre_precio').value = 0;
    document.getElementById('libre_crear').checked = false;
    document.getElementById('libre_nomenclador').checked = false;
    document.getElementById('libre_nomenclador').disabled = !nomencladorCliente();
});

// 🧱 Materias primas (config usar_venta_mp)
let mpSeleccionada = null;
const inputBuscarMp = document.getElementById('mp_buscar');
const resultadosMp = document.getElementById('resultado_mps');
const btnAgregarMp = document.getElementById('btn_agregar_mp');

if (inputBuscarMp) {
    inputBuscarMp.addEventListener('input', function () {
        const q = this.value.toLowerCase().trim();
        resultadosMp.innerHTML = '';
        mpSeleccionada = null;
        btnAgregarMp.disabled = true;

        if (q.length < 2) {
            resultadosMp.classList.add('d-none');
            return;
        }

        const filtradas = MATERIAS_PRIMAS.filter(function (mp) {
            return (mp.nombre || '').toLowerCase().includes(q)
                || (mp.sku || '').toLowerCase().includes(q);
        }).slice(0, 20);

        if (!filtradas.length) {
            resultadosMp.classList.add('d-none');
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
                resultadosMp.classList.add('d-none');
                btnAgregarMp.disabled = false;
            };
            resultadosMp.appendChild(item);
        });

        resultadosMp.classList.remove('d-none');
    });

    btnAgregarMp.addEventListener('click', function () {
        if (!mpSeleccionada) return;
        agregarLineaMp(mpSeleccionada);
        mpSeleccionada = null;
        inputBuscarMp.value = '';
        btnAgregarMp.disabled = true;
    });
}

function agregarLineaMp(mp) {
    const id = parseInt(mp.id, 10) || 0;
    if (id <= 0) return;
    if (document.getElementById('mp-' + id)) {
        Swal.fire('Materia prima ya agregada', 'La materia prima ya está en el detalle.', 'info');
        return;
    }

    const unidad = (mp.nombre_unidad || mp.nombre_medida || '').toLowerCase();
    const esUnidadEntera = ['u', 'un', 'unidad', 'unidades'].includes(unidad);
    const step = esUnidadEntera ? '1' : '0.01';
    const precio = parseFloat(mp.precio_venta_mp ?? mp.precio_actual ?? 0) || 0;

    const tbody = tablaDetalle;
    if (!tbody) return;
    const tr = document.createElement('tr');
    tr.id = 'mp-' + id;
    tr.innerHTML = `
        <td>
            ${escapeHtml(mp.nombre)} <span class="badge bg-info text-dark">Materia prima</span>
            <input type="hidden" name="items_mp[${id}][materia_prima_id]" value="${id}">
        </td>
        <td>
            <input type="number" step="${step}" min="${step}" name="items_mp[${id}][cantidad]" class="form-control" required>
        </td>
        <td>
            <input type="number" step="0.01" min="0" name="items_mp[${id}][precio]" value="${precio}" class="form-control precio-linea" required>
            <input type="hidden" name="items_mp[${id}][alicuota_iva]" value="${Number(mp.alicuota_iva ?? 0)}">
            <input type="hidden" name="items_mp[${id}][tratamiento_iva]" value="${String(mp.tratamiento_iva || '').replace(/[^A-Z_]/g, '')}">
        </td>
        <td>
            <select name="items_mp[${id}][moneda_codigo]" class="form-select form-select-sm moneda-linea" data-moneda="${escapeHtml(mp.moneda_precio_codigo || 'ARS')}">
                <option value="ARS" ${(mp.moneda_precio_codigo || 'ARS') !== 'USD' ? 'selected' : ''}>$ ARS</option>
                <option value="USD" ${(mp.moneda_precio_codigo || 'ARS') === 'USD' ? 'selected' : ''}>US$ USD</option>
            </select>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm">&times;</button>
        </td>
    `;
    tr.querySelector('button').onclick = function () { tr.remove(); };
    tbody.appendChild(tr);
}

// --- Preview bimonetario -------------------------------------------------
function recalcularTotales() {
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

    document.querySelectorAll('#tabla_detalle tbody tr').forEach(function (tr) {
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

// Al cambiar la moneda de una linea, convertir el precio unitario con la
// cotizacion del documento. Se ejecuta en captura para que el recalculo
// posterior ya lea el precio convertido.
if (tablaDetalle) {
    tablaDetalle.addEventListener('change', function (e) {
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

if (tablaDetalle) {
    tablaDetalle.addEventListener('input', recalcularTotales);
    tablaDetalle.addEventListener('change', recalcularTotales);
    new MutationObserver(recalcularTotales).observe(tablaDetalle, { childList: true });
}
const inputCotizacion = document.getElementById('cotizacion_documento');
if (inputCotizacion) {
    inputCotizacion.addEventListener('input', recalcularTotales);
}
document.addEventListener('DOMContentLoaded', recalcularTotales);
document.addEventListener('change', function (e) {
    if (e.target && e.target.classList && e.target.classList.contains('fiscal-impuesto-check')) {
        recalcularTotales();
    }
});
</script>