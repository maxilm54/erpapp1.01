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
                                <input type="number" step="0.01" name="<?= e($prefijoItem) ?>[precio]" value="<?= (float)$item['precio'] ?>" class="form-control" required
                                       <?= !empty($item['producto_id']) ? 'data-producto-id="' . (int)$item['producto_id'] . '"' : '' ?>>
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
            <input type="number" step="0.01" name="items[${index}][precio]" value="${precioDeLista(productoSeleccionado)}" class="form-control" data-producto-id="${productoId}" required>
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
            <input type="number" step="0.01" min="0" name="items[${index}][precio]" value="${precio}" class="form-control" required>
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
            <input type="number" step="0.01" min="0" name="items_mp[${id}][precio]" value="${precio}" class="form-control" required>
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-danger btn-sm">&times;</button>
        </td>
    `;
    tr.querySelector('button').onclick = function () { tr.remove(); };
    tbody.appendChild(tr);
}
</script>