<h3 class="mb-3"><?= e($title) ?></h3>

<form method="POST" class="card p-4" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">

    <?php
    $cotizacionInputName = 'cotizacion_documento';
    $cotizacionInputId = 'cotizacion_documento';
    require BASE_PATH . '/app/views/cotizaciones/_campo.php';
    ?>
    <div class="mb-3">
        <label class="form-label">Proveedor</label>
        <select name="proveedor_id" class="form-select" required>
            <option value="">Seleccione proveedor</option>
            <?php foreach ($proveedores as $p): ?>
                <option value="<?= e($p['id']) ?>"
                    <?= isset($orden) && $orden['proveedor_id']==$p['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($p['razon_social']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Fecha de entrega comprometida <small class="text-muted">(opcional)</small></label>
        <input type="date" name="fecha_entrega" class="form-control" style="max-width: 220px;"
               value="<?= htmlspecialchars($orden['fecha_entrega'] ?? '') ?>">
        <div class="form-text">
            Si la carga, entra en los avisos automáticos de recepciones atrasadas mientras la orden siga pendiente/aprobada.
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Observaciones</label>
        <textarea name="observaciones" class="form-control" rows="2" placeholder="Información adicional..."><?= isset($orden['observaciones']) ? htmlspecialchars($orden['observaciones']) : '' ?></textarea>
    </div>

    <?php $cpCampos = $cpCampos ?? []; $cpValores = $cpValores ?? [];
          require BASE_PATH . '/app/views/campos_personalizados/inputs.php'; ?>

    <h5>Detalle</h5>
    
    <div class="row mb-3">
        <div class="col-md-10 position-relative">
            <input type="text" id="buscador-item" class="form-control" placeholder="Buscar producto o materia prima...">
            <div id="resultados" class="list-group position-absolute w-100 shadow"
                 style="z-index:1000; display:none; top:100%; left:0;"></div>
        </div>
        <div class="col-md-2">
            <button type="button" class="btn btn-success w-100" id="btn-agregar">+ Agregar</button>
        </div>
    </div>

    <div class="table-scroll mt-3">
        <table class="table">
            <thead>
                <tr>
                    <th>Tipo</th>
                    <th>Nombre</th>
                    <th>Unidad</th>
                    <th>Cantidad</th>
                    <th>Precio Unitario</th>
                    <th>Moneda</th>
                    <th>IVA</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="detalle">
            </tbody>
        </table>
    </div>

    <div class="form-text mb-3">
        Las cantidades y precios de materias primas se cargan en su <strong>unidad de compra</strong>
        (kg, barra, rollo...). Al registrar el ingreso, el stock se convierte automáticamente a la unidad de medida.
    </div>
    
    <div id="items-container">
    </div>

    <?php if (!empty($usarAdjuntosCompra)): ?>
    <!-- Adjuntos (comprobantes) - config Empresa -> Configuraciones -->
    <div class="card border-secondary mt-3">
        <div class="card-header bg-secondary-subtle py-2">
            <strong><i class="bi bi-paperclip"></i> Adjuntar comprobantes</strong>
            <small class="text-muted">— opcional, también podrá agregar más luego desde la vista de la orden</small>
        </div>
        <div class="card-body py-2">
            <input type="file" class="form-control form-control-sm" name="archivos_adjuntos[]" multiple
                   accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.heic,.doc,.docx,.odt,.xls,.xlsx,.ods,.csv,.ppt,.pptx,.txt,.zip,.rar,.msg,.eml">
            <div class="form-text small">Hasta 10 MB por archivo. Si no adjunta nada, la orden se guarda igual.</div>
        </div>
    </div>
    <?php endif; ?>

    <div class="d-flex gap-2 justify-content-end">
        <a href="<?= BASE_URL ?>/ordenescompra" class="btn btn-secondary">Cancelar</a>
        <button class="btn btn-primary">Guardar Orden de Compra</button>
    </div>
</form>

<script>
let itemsCache = [];
let itemSeleccionado = null;
let itemCount = <?= isset($detalle) && is_array($detalle) ? count($detalle) : 0 ?>;
const COTIZACION_OC = <?= json_encode((float)($cotizacionActual['valor'] ?? 1)) ?>;

function escapeHtml(valor) {
    return String(valor ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function selectIva(selected, name) {
    const valor = parseFloat(selected) || 0;
    const opciones = [
        [21, '21%'], [10.5, '10,5%'], [27, '27%'],
        [5, '5%'], [2.5, '2,5%'], [0, '0%']
    ];
    let html = `<select name="${escapeHtml(name)}" class="form-select iva-select">`;
    opciones.forEach(function (op) {
        html += `<option value="${op[0]}" ${Math.abs(valor - op[0]) < 0.001 ? 'selected' : ''}>${op[1]}</option>`;
    });
    html += '</select>';
    return html;
}

// Unidad de compra (si la MP se compra en otra unidad) y equivalencia con el stock.
function datosUnidad(item) {
    const tipo = item.tipo || 'materia_prima';
    const esMateria = tipo === 'materia_prima';
    const unidad = esMateria
        ? (item.nombre_medida_compra || item.nombre_medida || '')
        : (item.nombre_medida || '');
    const stockUnit = esMateria
        ? (item.nombre_medida_stock || item.nombre_medida || '')
        : '';
    const factor = parseFloat(item.factor_conversion || 0);
    let detalle = '';
    if (esMateria && item.id_unidadcompra && stockUnit && factor > 0) {
        detalle = '1 ' + unidad + ' = ' + factor.toLocaleString('es-AR', { maximumFractionDigits: 6 }) + ' ' + stockUnit;
    }
    return { unidad: unidad, detalle: detalle };
}

// 📥 Cargar items existentes al iniciar (para modo edición)
<?php if (isset($detalle) && is_array($detalle)): ?>
document.addEventListener('DOMContentLoaded', function() {
    const detalleData = <?= json_encode($detalle, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    console.log('detalleData:', detalleData);
    detalleData.forEach(function(item) {
        agregarLineaExistente(item);
    });
});

function agregarLineaExistente(item) {
    const tbody = document.getElementById('detalle');
    const unidad = datosUnidad(item);
    const nombreMedida = (unidad.unidad || '').toLowerCase();
    const esUnidadEntera = ['u', 'un', 'unidad', 'unidades'].includes(nombreMedida);
    const stepCantidad = esUnidadEntera ? '1' : '0.01';
    const minCantidad = esUnidadEntera ? '1' : '0.01';
    const tipo = item.tipo || 'materia_prima';
    const tipoLabel = tipo === 'producto' ? 'Producto' : 'Materia Prima';
    const uniqueId = tipo + '-' + (item.materia_prima_id || item.producto_id);
    const monedaExistente = String(item.moneda_codigo || item.moneda || 'ARS').toUpperCase();
    const monedaDefault = monedaExistente === 'USD' ? 5 : (monedaExistente === 'EUR' ? 6 : 4);

    const tr = document.createElement('tr');
    tr.id = 'item-' + uniqueId;
    
    tr.innerHTML = `
        <td><span class="badge bg-${tipo === 'producto' ? 'info' : 'warning'}">${tipoLabel}</span></td>
        <td>${escapeHtml(item.nombre)}</td>
        <td>${escapeHtml(unidad.unidad)}${unidad.detalle ? '<br><small class="text-muted">' + escapeHtml(unidad.detalle) + '</small>' : ''}</td>
        <td>
            <input type="number" step="${stepCantidad}" min="${minCantidad}" class="form-control cantidad-input"
                data-index="${itemCount}" value="${item.pedida || ''}">
        </td>
        <td>
            <input type="number" step="0.01" min="0" class="form-control"
                name="items[${itemCount}][precio_unitario]" value="${item.precio_unitario || ''}" required>
        </td>
        <td>
            <select name="items[${itemCount}][moneda]" class="form-select moneda-select" data-moneda-anterior="${monedaDefault}">
                <option value="4" ${monedaDefault === 4 ? 'selected' : ''}>$</option>
                <option value="5" ${monedaDefault === 5 ? 'selected' : ''}>USD</option>
                <option value="6" ${monedaDefault === 6 ? 'selected' : ''}>€</option>
            </select>
        </td>
        <td>
            ${selectIva(item.alicuota_iva ?? item.alicuota_iva_compra ?? 0, 'items[' + itemCount + '][alicuota_iva]')}
        </td>
        <td>
            <input type="hidden" name="items[${itemCount}][tipo]" value="${tipo}">
            <input type="hidden" name="items[${itemCount}][materia_prima_id]" value="${item.materia_prima_id ?? ''}">
            <input type="hidden" name="items[${itemCount}][producto_id]" value="${item.producto_id ?? ''}">
            <button type="button" class="btn btn-danger btn-sm" onclick="eliminarLinea('${uniqueId}')">×</button>
        </td>
    `;

    tbody.appendChild(tr);
    
    // El precio y moneda son inputs visibles con name correcto
    // Solo necesitamos crear el hidden para cantidad
    const cantidadInput = tr.querySelector('.cantidad-input');
    const cantidadHidden = document.createElement('input');
    cantidadHidden.type = 'hidden';
    cantidadHidden.name = `items[${itemCount}][cantidad]`;
    cantidadHidden.value = cantidadInput.value;
    tr.appendChild(cantidadHidden); // Agregar al tr, no al td
    
    cantidadInput.addEventListener('input', function() {
        cantidadHidden.value = this.value;
    });
    
    itemCount++;
}
<?php endif; ?>

// 🔍 Buscar items (productos y materias primas)
document.getElementById('buscador-item').addEventListener('input', function () {
    const q = this.value.trim();

    if (q.length < 2) {
        cerrarResultados();
        return;
    }

    fetch(`<?= BASE_URL ?>/ordenescompra/search?q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(data => {
            itemsCache = data;
            mostrarResultados(data);
        });
});

// 📋 Mostrar dropdown
function mostrarResultados(items) {
    const cont = document.getElementById('resultados');
    cont.innerHTML = '';

    if (items.length === 0) {
        cerrarResultados();
        return;
    }

    items.forEach(item => {
        const itemDiv = document.createElement('button');
        itemDiv.type = 'button';
        itemDiv.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
        
        const tipoBadge = item.tipo === 'producto' 
            ? '<span class="badge bg-info">Producto</span>' 
            : '<span class="badge bg-warning">Materia Prima</span>';
        
        const prov = item.proveedor_prioritario_nombre
            ? `<small class="text-muted ms-2">Prov. prioritario: ${escapeHtml(item.proveedor_prioritario_nombre)}</small>`
            : '';
        itemDiv.innerHTML = `
            <span>${escapeHtml(item.nombre)}${prov}</span>
            ${tipoBadge}
        `;

        itemDiv.onclick = () => seleccionarItem(item);
        cont.appendChild(itemDiv);
    });

    cont.style.display = 'block';
}

// ✅ Seleccionar item
function seleccionarItem(item) {
    itemSeleccionado = item;
    document.getElementById('buscador-item').value = item.nombre;

    // Si el item tiene proveedor prioritario y todavia no se eligio uno,
    // se preselecciona para agilizar la OC.
    if (item.proveedor_prioritario_id) {
        const selectProv = document.querySelector('select[name="proveedor_id"]');
        if (selectProv && !selectProv.value) {
            selectProv.value = String(item.proveedor_prioritario_id);
        }
    }

    cerrarResultados();
}

// ❌ Cerrar dropdown
function cerrarResultados() {
    document.getElementById('resultados').style.display = 'none';
}

// 🧾 Crear fila
function agregarLinea(item) {
    const tbody = document.getElementById('detalle');
    const tipo = item.tipo;
    const tipoLabel = tipo === 'producto' ? 'Producto' : 'Materia Prima';
    const uniqueId = tipo + '-' + item.id;

    if (document.getElementById('item-' + uniqueId)) {
        alert('El item ya está agregado');
        return;
    }

    const nombreMedida = (datosUnidad(item).unidad || '').toLowerCase();
    const esUnidadEntera = ['u', 'un', 'unidad', 'unidades'].includes(nombreMedida);
    const stepCantidad = esUnidadEntera ? '1' : '0.01';
    const minCantidad = esUnidadEntera ? '1' : '0.01';
    const precioCompra = parseFloat(item.precio_compra ?? item.costo_compra ?? item.ultimo_precio_compra ?? item.precio_actual ?? 0) || 0;
    const monedaCompra = String(item.moneda_compra || item.moneda_venta_codigo || 'ARS').toUpperCase();
    let monedaDefault = monedaCompra === 'USD' ? 5 : 4;
    if (!item.precio_compra && item.ultimo_precio_moneda) {
        monedaDefault = parseInt(item.ultimo_precio_moneda, 10) || monedaDefault;
    }
    const alicuotaDefault = parseFloat(item.alicuota_iva_compra ?? item.alicuota_iva ?? 0) || 0;
    const provPrioritario = item.proveedor_prioritario_nombre
        ? ` <span class="badge bg-secondary" title="Proveedor prioritario">${escapeHtml(item.proveedor_prioritario_nombre)}</span>`
        : '';

    const tr = document.createElement('tr');
    tr.id = 'item-' + uniqueId;

    const unidad = datosUnidad(item);
    tr.innerHTML = `
        <td><span class="badge bg-${tipo === 'producto' ? 'info' : 'warning'}">${tipoLabel}</span></td>
        <td>${escapeHtml(item.nombre)}${provPrioritario}</td>
        <td>${escapeHtml(unidad.unidad)}${unidad.detalle ? '<br><small class="text-muted">' + escapeHtml(unidad.detalle) + '</small>' : ''}</td>
        <td>
            <input type="number" step="${stepCantidad}" min="${minCantidad}" class="form-control cantidad-input" required>
        </td>
        <td>
            <input type="number" step="0.01" min="0" class="form-control precio-input"
                   value="${precioCompra > 0 ? precioCompra : ''}" required>
        </td>
        <td>
            <select class="form-select moneda-select" data-moneda-anterior="${monedaDefault}">
                <option value="4" ${monedaDefault === 4 ? 'selected' : ''}>$</option>
                <option value="5" ${monedaDefault === 5 ? 'selected' : ''}>USD</option>
                <option value="6" ${monedaDefault === 6 ? 'selected' : ''}>€</option>
            </select>
        </td>
        <td>
            ${selectIva(alicuotaDefault, 'items[' + itemCount + '][alicuota_iva]')}
        </td>
        <td>
            <input type="hidden" name="items[${itemCount}][tipo]" value="${tipo}">
            <input type="hidden" name="items[${itemCount}][materia_prima_id]" value="${tipo === 'materia_prima' ? item.id : ''}">
            <input type="hidden" name="items[${itemCount}][producto_id]" value="${tipo === 'producto' ? item.id : ''}">
            <input type="hidden" name="items[${itemCount}][cantidad]" class="cantidad-hidden">
            <input type="hidden" name="items[${itemCount}][precio_unitario]" class="precio-hidden">
            <input type="hidden" name="items[${itemCount}][moneda]" class="moneda-hidden">
            <button type="button" class="btn btn-danger btn-sm" onclick="eliminarLinea('${uniqueId}')">×</button>
        </td>
    `;

    tbody.appendChild(tr);

    // Sincronizar inputs
    const cantidadInput = tr.querySelector('.cantidad-input');
    const precioInput = tr.querySelector('.precio-input');
    const monedaSelect = tr.querySelector('.moneda-select');
    const cantidadHidden = tr.querySelector('.cantidad-hidden');
    const precioHidden = tr.querySelector('.precio-hidden');
    const monedaHidden = tr.querySelector('.moneda-hidden');

    function syncInputs() {
        if (cantidadHidden) cantidadHidden.value = cantidadInput ? cantidadInput.value : '';
        if (precioHidden) precioHidden.value = precioInput ? precioInput.value : '';
        if (monedaHidden) monedaHidden.value = monedaSelect ? monedaSelect.value : '4';
    }

    if (cantidadInput) cantidadInput.addEventListener('input', syncInputs);
    if (precioInput) precioInput.addEventListener('input', syncInputs);
    if (monedaSelect) monedaSelect.addEventListener('change', syncInputs);
    
    syncInputs();
    itemCount++;
}

// ➕ Agregar línea
document.getElementById('btn-agregar').addEventListener('click', function () {
    if (!itemSeleccionado) {
        alert('Seleccione un producto o materia prima');
        return;
    }

    agregarLinea(itemSeleccionado);
    itemSeleccionado = null;
    document.getElementById('buscador-item').value = '';
    document.getElementById('resultados').style.display = 'none';
});

// 🗑 Eliminar línea
function eliminarLinea(uniqueId) {
    document.getElementById('item-' + uniqueId).remove();
}

// 💱 Al cambiar la moneda de una línea, convertir el precio unitario con la
// cotización del dólar disponible en el formulario.
document.getElementById('detalle').addEventListener('change', function (e) {
    if (!e.target.classList || !e.target.classList.contains('moneda-select')) return;

    const select = e.target;
    const row = select.closest('tr');
    if (!row) return;

    const precioInput = row.querySelector('.precio-input')
        || row.querySelector('input[name$="[precio_unitario]"]');
    if (!precioInput) return;

    const anterior = parseInt(select.dataset.monedaAnterior || '4', 10) || 4;
    const nueva = parseInt(select.value || '4', 10) || 4;
    if (anterior === nueva) return;

    const quoteInput = document.getElementById('cotizacion_documento');
    const cot = parseFloat(quoteInput ? quoteInput.value : COTIZACION_OC) || 1;
    let precio = parseFloat(precioInput.value) || 0;

    if (anterior === 4 && nueva === 5 && cot > 0) {
        precio = precio / cot; // ARS -> USD
    } else if (anterior === 5 && nueva === 4 && cot > 0) {
        precio = precio * cot; // USD -> ARS
    }

    precioInput.value = precio ? precio.toFixed(2) : '';
    select.dataset.monedaAnterior = nueva;

    // Sincroniza los hidden de las filas nuevas.
    precioInput.dispatchEvent(new Event('input', { bubbles: true }));
    precioInput.dispatchEvent(new Event('change', { bubbles: true }));
});

// ❗ Validación antes de enviar
document.querySelector('form').addEventListener('submit', function (e) {
    // Sincronizar todos los inputs antes de validar
    document.querySelectorAll('#detalle tr').forEach(tr => {
        const cantidadInput = tr.querySelector('.cantidad-input');
        const cantidadHidden = tr.querySelector('.cantidad-hidden');
        if (cantidadInput && cantidadHidden) {
            cantidadHidden.value = cantidadInput.value;
        }
        
        const precioInput = tr.querySelector('.precio-input');
        const precioHidden = tr.querySelector('.precio-hidden');
        if (precioInput && precioHidden) {
            precioHidden.value = precioInput.value;
        }
        
        const monedaSelect = tr.querySelector('.moneda-select');
        const monedaHidden = tr.querySelector('.moneda-hidden');
        if (monedaSelect && monedaHidden) {
            monedaHidden.value = monedaSelect.value;
        }
    });

    const filas = document.querySelectorAll('#detalle tr');
    if (filas.length === 0) {
        e.preventDefault();
        alert('Debe agregar al menos un producto o materia prima');
    }
});
</script>

</form>