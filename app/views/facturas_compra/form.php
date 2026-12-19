<?php
$factura = $factura ?? null;
$oc = $oc ?? null;
$facturaOriginal = $facturaOriginal ?? null;
$claseInicial = $claseInicial ?? 'FACTURA';
$itemsOrigen = $itemsOrigen ?? [];
$proveedores = $proveedores ?? [];
$ocs = $ocs ?? [];
$monedas = $monedas ?? [];
$impuestos = $impuestos ?? [];
$condicionesIva = $condicionesIva ?? Fiscal::CONDICIONES;
$empresaFiscal = $empresaFiscal ?? [];
$csrf = $csrf ?? Csrf::generate();

$ocTotal = 0.0;
$ocFacturado = 0.0;
if ($oc && !empty($oc['detalle'])) {
    foreach ($oc['detalle'] as $d) {
        $ocTotal += (float)$d['pedida'] * (float)$d['precio_unitario'];
    }
}
if ($oc) {
    require_once BASE_PATH . '/app/models/Facturacompra.php';
    $ocFacturado = (new FacturaCompra())->facturadoOC((int)$oc['id']);
}
$ocSaldo = max(0, $ocTotal - $ocFacturado);
$monedaDefault = (int)($monedaDefault ?? 1);
$empresaCond = (int)($empresaFiscal['condicion_iva_id'] ?? 0);
?>

<h3><i class="bi bi-receipt"></i> <?= e($title) ?></h3>

<div class="alert alert-info">
    <strong>Condición de su empresa:</strong>
    <?= e(isset($condicionesIva[$empresaCond]) ? $condicionesIva[$empresaCond] : 'Sin definir') ?>.
    <?php if ($empresaCond <= 0): ?>
        <span class="text-danger">Configúrela en Mi Empresa antes de registrar compras fiscales.</span>
    <?php endif; ?>
</div>

<?php if ($facturaOriginal): ?>
<div class="alert alert-warning">
    <strong><?= e($claseInicial === 'NOTA_CREDITO' ? 'Nota de Crédito' : 'Nota de Débito') ?></strong>
    imputada a la factura
    <strong><?= e(($facturaOriginal['tipo_fiscal'] ?? '') . ' ' . ($facturaOriginal['numero'] ?? '')) ?></strong>
    de <strong><?= e($facturaOriginal['proveedor_nombre'] ?? '') ?></strong>
    (<?= e($facturaOriginal['fecha_factura'] ?? '') ?> — total $ <?= number_format((float)($facturaOriginal['monto_total'] ?? 0), 2, ',', '.') ?>).
    <?php if ($claseInicial === 'NOTA_CREDITO'): ?>
        <div class="small mt-1">Crédito disponible para notas de crédito: <strong><?= number_format((float)($facturaOriginal['credito_disponible'] ?? $facturaOriginal['monto_total'] ?? 0), 2, ',', '.') ?></strong></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($oc): ?>
<div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        Facturando la <strong>Orden de Compra #<?= (int)$oc['id'] ?></strong> de
        <strong><?= e($oc['razon_social']) ?></strong>.
        Total de la OC: <strong>$ <?= number_format($ocTotal, 2, ',', '.') ?></strong>
        <?php if ($ocFacturado > 0): ?>
            — ya facturado: <strong>$ <?= number_format($ocFacturado, 2, ',', '.') ?></strong>
        <?php endif; ?>
        — saldo por facturar: <strong>$ <?= number_format($ocSaldo, 2, ',', '.') ?></strong>.
        <?php if ($ocSaldo <= 0.02): ?>
            <span class="badge bg-success">OC completamente facturada</span>
        <?php endif; ?>
    </div>
    <a href="<?= BASE_URL ?>/facturascompra/create" class="btn btn-sm btn-outline-secondary">Quitar OC</a>
</div>
<?php endif; ?>

<form method="POST" action="<?= BASE_URL ?>/facturascompra/store" class="mt-3" id="formFacturaCompra">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <?php if ($facturaOriginal): ?>
        <input type="hidden" name="factura_original_id" value="<?= (int)$facturaOriginal['id'] ?>">
        <input type="hidden" name="clase_comprobante" value="<?= e($claseInicial) ?>">
        <input type="hidden" name="tipo_fiscal" value="<?= e((string)($facturaOriginal['tipo_fiscal'] ?? '')) ?>">
        <input type="hidden" name="proveedor_id" value="<?= (int)$facturaOriginal['proveedor_id'] ?>">
    <?php endif; ?>
    <?php if ($oc): ?>
        <input type="hidden" name="orden_compra_id" value="<?= (int)$oc['id'] ?>">
        <input type="hidden" name="proveedor_id" value="<?= (int)$oc['proveedor_id'] ?>">
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-person-badge"></i> Proveedor</h6></div>
        <div class="card-body">
            <div class="row">
                <?php if ($oc || $facturaOriginal): ?>
                    <div class="col-md-8 mb-3">
                        <label class="form-label fw-bold">Proveedor</label>
                        <input type="text" class="form-control" value="<?= e($oc['razon_social'] ?? $facturaOriginal['proveedor_nombre'] ?? '') ?>" readonly>
                    </div>
                <?php else: ?>
                    <div class="col-md-8 mb-3">
                        <label class="form-label fw-bold">Proveedor *</label>
                        <select name="proveedor_id" id="proveedor_id" class="form-select" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($proveedores as $p): ?>
                                <?php $condP = (int)($p['condicion_iva_id'] ?? 0); ?>
                                <option value="<?= (int)$p['id'] ?>"
                                        data-condicion="<?= (int)$condP ?>"
                                        data-cuit="<?= e($p['cuit'] ?? '') ?>">
                                    <?= e($p['razon_social']) ?>
                                    <?= $condP > 0 ? ' - ' . e($condicionesIva[$condP] ?? '') : ' - SIN CONDICION IVA' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Elegí el proveedor para ver sus OCs con saldo por facturar y su condición fiscal.</div>
                    </div>
                <?php endif; ?>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-bold">Condición IVA proveedor</label>
                    <div class="form-control bg-light" id="condicionProveedorTexto">-</div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$oc && !$facturaOriginal): ?>
    <div class="card mb-4">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-diagram-3"></i> Órdenes de Compra que cubre (opcional)</h6></div>
        <div class="card-body">
            <div id="ocs_container" class="border rounded p-2 bg-light" style="max-height: 260px; overflow-y: auto;">
                <span class="text-muted small">Seleccione un proveedor para listar sus OCs con saldo pendiente.</span>
            </div>
            <div class="form-text">
                Marcá las OCs que cubre la factura y ajustá el monto asignado a cada una (por defecto, el saldo pendiente).
                Si no marcás ninguna, queda como factura sin OC (servicio u otro gasto).
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="card mb-4">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-file-earmark-text"></i> Datos del comprobante fiscal</h6></div>
        <div class="card-body">
            <div class="row">
                <?php if ($facturaOriginal): ?>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Clase</label>
                    <input type="text" class="form-control" value="<?= e($claseInicial === 'NOTA_CREDITO' ? 'Nota de Crédito' : 'Nota de Débito') ?>" readonly>
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Letra</label>
                    <input type="text" class="form-control" value="<?= e((string)($facturaOriginal['tipo_fiscal'] ?? '')) ?>" readonly>
                </div>
                <?php else: ?>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Clase</label>
                    <input type="text" class="form-control" value="Factura" readonly>
                    <input type="hidden" name="clase_comprobante" value="FACTURA">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Letra *</label>
                    <select name="tipo_fiscal" id="tipoFiscal" class="form-select">
                        <option value="">Sin tipo (interno)</option>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="M">M</option>
                        <option value="E">E</option>
                        <option value="X">X (no fiscal)</option>
                    </select>
                    <div class="form-text" id="letraEsperada"></div>
                </div>
                <?php endif; ?>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Punto de venta *</label>
                    <input type="number" name="punto_venta" id="puntoVenta" class="form-control" min="1" max="99999"
                           value="<?= e($factura['punto_venta'] ?? '') ?>" placeholder="0001">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Número *</label>
                    <input type="text" name="numero" class="form-control" maxlength="30" required
                           value="<?= e($factura['numero'] ?? '') ?>"
                           placeholder="00012345">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Fecha factura *</label>
                    <input type="date" name="fecha_factura" class="form-control" required
                           value="<?= e($factura['fecha_factura'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Vencimiento pago</label>
                    <input type="date" name="fecha_vencimiento" class="form-control"
                           value="<?= e($factura['fecha_vencimiento'] ?? '') ?>">
                </div>

                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold">CAE / CAEA</label>
                    <input type="text" name="cae" class="form-control" maxlength="20"
                           value="<?= e($factura['cae'] ?? '') ?>" placeholder="14 dígitos (opcional)">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label fw-bold">Vencimiento CAE</label>
                    <input type="date" name="cae_vencimiento" class="form-control"
                           value="<?= e($factura['cae_vencimiento'] ?? '') ?>">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Moneda *</label>
                    <select name="moneda" id="moneda" class="form-select">
                        <?php $monedaSel = (int)($facturaOriginal['moneda'] ?? $factura['moneda'] ?? $monedaDefault); ?>
                        <?php foreach ($monedas as $m): ?>
                            <option value="<?= (int)$m['id_moned'] ?>" <?= $monedaSel === (int)$m['id_moned'] ? 'selected' : '' ?>>
                                <?= e($m['nombre']) ?> (<?= e($m['simbolo']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Cotización</label>
                    <input type="number" step="0.000001" min="0" name="cotizacion" id="cotizacion" class="form-control"
                           value="<?= e((string)($factura['cotizacion'] ?? $facturaOriginal['cotizacion'] ?? '')) ?>" placeholder="ARS por USD">
                    <div class="form-text">Solo si la moneda es USD.</div>
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Percepción IVA</label>
                    <input type="number" step="0.01" min="0" name="percepcion_iva" id="percepcionIva" class="form-control" value="0">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label fw-bold">Percepción IIBB</label>
                    <input type="number" step="0.01" min="0" name="percepcion_iibb" id="percepcionIibb" class="form-control" value="0">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="mb-0"><i class="bi bi-list-ul"></i> Detalle de conceptos</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAgregarLinea"><i class="bi bi-plus-lg"></i> Agregar línea</button>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0" id="tablaItems">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:200px;">Descripción</th>
                        <th width="90">Cantidad</th>
                        <th width="130">Precio unit. (neto)</th>
                        <th width="120">Alícuota IVA</th>
                        <th width="140">Tratamiento</th>
                        <th width="120" class="text-end">Neto</th>
                        <th width="120" class="text-end">IVA</th>
                        <th width="120" class="text-end">Total</th>
                        <th width="50"></th>
                    </tr>
                </thead>
                <tbody id="itemsBody"></tbody>
            </table>
        </div>
        <div class="card-body border-top">
            <div class="row justify-content-end">
                <div class="col-md-5">
                    <table class="table table-sm mb-0">
                        <tr><td>Neto / base imponible</td><td class="text-end" id="resumenBase">$ 0,00</td></tr>
                        <tr><td>IVA</td><td class="text-end" id="resumenIva">$ 0,00</td></tr>
                        <tr><td>Percepciones</td><td class="text-end" id="resumenPerc">$ 0,00</td></tr>
                        <tr class="fw-bold"><td>Total</td><td class="text-end" id="resumenTotal">$ 0,00</td></tr>
                    </table>
                    <input type="hidden" name="monto_total" id="montoTotal" value="0.00">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-chat-text"></i> Observaciones</h6></div>
        <div class="card-body">
            <textarea name="observaciones" class="form-control" rows="2"><?= e($factura['observaciones'] ?? '') ?></textarea>
        </div>
    </div>

    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/facturascompra" class="btn btn-secondary">Volver</a>
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg"></i> Registrar factura
        </button>
    </div>
</form>

<script>
function escapeHtml(valor) {
    return String(valor ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}
const condicionesIva = <?= json_encode($condicionesIva, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
const empresaCondicion = <?= (int)$empresaCond ?>;
const ocSaldoInicial = <?= json_encode(round($ocSaldo, 2)) ?>;
const itemsOrigen = <?= json_encode($itemsOrigen, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
const letraFactura = <?= json_encode((string)($facturaOriginal['tipo_fiscal'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

const selProveedor = document.getElementById('proveedor_id');
const selTipoFiscal = document.getElementById('tipoFiscal');
const selClase = document.getElementById('claseComprobante');
const itemsBody = document.getElementById('itemsBody');
const condProvTxt = document.getElementById('condicionProveedorTexto');
const letraEsperadaTxt = document.getElementById('letraEsperada');
const fmt = n => (parseFloat(n) || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function condicionProveedorActual() {
    if (!selProveedor) return <?= (int)($facturaOriginal['condicion_iva_id'] ?? $oc['condicion_iva_id'] ?? 0) ?> || null;
    const opt = selProveedor.selectedOptions[0];
    const c = parseInt(opt?.dataset?.condicion || '0', 10);
    return c > 0 ? c : null;
}
function actualizarTextoProveedor() {
    const c = condicionProveedorActual();
    if (condProvTxt) condProvTxt.textContent = c ? (condicionesIva[c] || ('Condición ' + c)) : 'SIN CONDICIÓN IVA';
    actualizarLetraEsperada();
}
function letraEsperada(condEmisor, condReceptor) {
    if (!condEmisor || !condReceptor) return null;
    if ([4, 6, 10, 13, 16].includes(condEmisor)) return 'C';
    if (condEmisor === 1) return [1, 6, 13, 16].includes(condReceptor) ? 'A' : 'B';
    return null;
}
function actualizarLetraEsperada() {
    if (!letraEsperadaTxt) return;
    const esperada = letraEsperada(condicionProveedorActual(), empresaCondicion);
    const actual = selTipoFiscal ? selTipoFiscal.value : '';
    if (!esperada) {
        letraEsperadaTxt.textContent = '';
        return;
    }
    letraEsperadaTxt.innerHTML = 'Esperada: <strong>' + escapeHtml(esperada) + '</strong>'
        + (actual && actual !== esperada && ['A','B','C','M'].includes(actual)
            ? ' <span class="text-danger">(no coincide)</span>' : '');
}

let nextItemIdx = 0;
function agregarLinea(desc, cant, precio, alicuota, tratamiento) {
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><input type="text" class="form-control form-control-sm item-desc" required placeholder="Descripción del bien/servicio"></td>
        <td><input type="number" step="0.001" min="0.001" class="form-control form-control-sm item-cant text-end" value="${cant ?? 1}" required></td>
        <td><input type="number" step="0.01" min="0" class="form-control form-control-sm item-precio text-end" value="${precio ?? 0}" required></td>
        <td>
            <select class="form-select form-select-sm item-ali">
                <option value="21">21%</option>
                <option value="10.5">10,5%</option>
                <option value="27">27%</option>
                <option value="5">5%</option>
                <option value="2.5">2,5%</option>
                <option value="0">0%</option>
            </select>
        </td>
        <td>
            <select class="form-select form-select-sm item-trat">
                <option value="GRAVADO">Gravado</option>
                <option value="EXENTO">Exento</option>
                <option value="NO_GRAVADO">No gravado</option>
            </select>
        </td>
        <td class="text-end item-neto">0,00</td>
        <td class="text-end item-iva">0,00</td>
        <td class="text-end item-total">0,00</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger btn-quitar"><i class="bi bi-x"></i></button></td>`;
    itemsBody.appendChild(tr);
    tr.querySelector('.item-ali').value = String(alicuota ?? 21);
    tr.querySelector('.item-trat').value = tratamiento ?? 'GRAVADO';
    if (desc) tr.querySelector('.item-desc').value = desc;
    const recalc = () => { recalcularFila(tr); recalcularTotales(); };
    tr.querySelectorAll('input,select').forEach(el => {
        el.addEventListener('input', recalc);
        el.addEventListener('change', recalc);
    });
    tr.querySelector('.btn-quitar').addEventListener('click', () => {
        if (itemsBody.querySelectorAll('tr').length <= 1) {
            alert('Debe quedar al menos una línea.');
            return;
        }
        tr.remove();
        recalcularTotales();
    });
    recalcularFila(tr);
    recalcularTotales();
}

function recalcularFila(tr) {
    const cant = parseFloat(tr.querySelector('.item-cant').value) || 0;
    const precio = parseFloat(tr.querySelector('.item-precio').value) || 0;
    const ali = parseFloat(tr.querySelector('.item-ali').value) || 0;
    const trat = tr.querySelector('.item-trat').value;
    const letra = selTipoFiscal ? selTipoFiscal.value : letraFactura;
    const base = Math.round(cant * precio * 100) / 100;
    let iva = 0;
    if (trat === 'GRAVADO' && letra !== 'C' && letra !== 'X') {
        iva = Math.round(base * ali) / 100;
    }
    const total = Math.round((base + iva) * 100) / 100;
    tr.querySelector('.item-neto').textContent = fmt(base);
    tr.querySelector('.item-iva').textContent = fmt(iva);
    tr.querySelector('.item-total').textContent = fmt(total);
}

function recalcularTotales() {
    let base = 0, iva = 0;
    itemsBody.querySelectorAll('tr').forEach(tr => {
        const cant = parseFloat(tr.querySelector('.item-cant').value) || 0;
        const precio = parseFloat(tr.querySelector('.item-precio').value) || 0;
        const ali = parseFloat(tr.querySelector('.item-ali').value) || 0;
        const trat = tr.querySelector('.item-trat').value;
        const letra = selTipoFiscal ? selTipoFiscal.value : letraFactura;
        const b = Math.round(cant * precio * 100) / 100;
        let i = 0;
        if (trat === 'GRAVADO' && letra !== 'C' && letra !== 'X') {
            i = Math.round(b * ali) / 100;
        }
        base += b; iva += i;
        tr.querySelector('.item-neto').textContent = fmt(b);
        tr.querySelector('.item-iva').textContent = fmt(i);
        tr.querySelector('.item-total').textContent = fmt(Math.round((b + i) * 100) / 100);
    });
    const percIva = parseFloat(document.getElementById('percepcionIva').value) || 0;
    const percIibb = parseFloat(document.getElementById('percepcionIibb').value) || 0;
    const perc = percIva + percIibb;
    const total = base + iva + perc;
    document.getElementById('resumenBase').textContent = '$ ' + fmt(base);
    document.getElementById('resumenIva').textContent = '$ ' + fmt(iva);
    document.getElementById('resumenPerc').textContent = '$ ' + fmt(perc);
    document.getElementById('resumenTotal').textContent = '$ ' + fmt(total);
    document.getElementById('montoTotal').value = total.toFixed(2);
    actualizarResumenOcs();
}

function serializarItems() {
    itemsBody.querySelectorAll('tr').forEach((tr, i) => {
        tr.querySelectorAll('input[type=hidden][data-item]').forEach(el => el.remove());
        const campos = {
            descripcion: tr.querySelector('.item-desc').value,
            cantidad: tr.querySelector('.item-cant').value,
            precio_unitario: tr.querySelector('.item-precio').value,
            alicuota_iva: tr.querySelector('.item-ali').value,
            tratamiento_iva: tr.querySelector('.item-trat').value
        };
        Object.entries(campos).forEach(([k, v]) => {
            let inp = tr.querySelector('input[type=hidden][data-item="' + i + '"][data-campo="' + k + '"]');
            if (!inp) {
                inp = document.createElement('input');
                inp.type = 'hidden';
                inp.dataset.item = String(i);
                inp.dataset.campo = k;
                inp.name = `items[${i}][${k}]`;
                tr.appendChild(inp);
            }
            inp.value = v;
        });
    });
}

document.getElementById('btnAgregarLinea').addEventListener('click', () => agregarLinea('', 1, 0, 21, 'GRAVADO'));
document.getElementById('percepcionIva').addEventListener('input', recalcularTotales);
document.getElementById('percepcionIibb').addEventListener('input', recalcularTotales);
if (selTipoFiscal) {
    selTipoFiscal.addEventListener('change', () => {
        const letra = selTipoFiscal.value;
        itemsBody.querySelectorAll('tr').forEach(tr => {
            if (letra === 'C') {
                tr.querySelector('.item-ali').value = '0';
                tr.querySelector('.item-trat').value = 'GRAVADO';
            }
            recalcularFila(tr);
        });
        recalcularTotales();
        actualizarLetraEsperada();
    });
}
if (selClase) selClase.addEventListener('change', actualizarLetraEsperada);
if (selProveedor) selProveedor.addEventListener('change', () => { actualizarTextoProveedor(); cargarOcs(); });

// ===== OCs que cubre la factura (multi-OC) =====
const contOcs = document.getElementById('ocs_container');
async function cargarOcs() {
    if (!contOcs || !selProveedor) return;
    const pid = selProveedor.value;
    if (!pid) {
        contOcs.innerHTML = '<span class="text-muted small">Seleccione un proveedor para listar sus OCs con saldo pendiente.</span>';
        return;
    }
    contOcs.innerHTML = '<span class="text-muted small">Cargando OCs...</span>';
    try {
        const r = await fetch(`<?= BASE_URL ?>/facturascompra/ocs-proveedor/${pid}`);
        const ocs = await r.json();
        if (!Array.isArray(ocs) || ocs.length === 0) {
            contOcs.innerHTML = '<span class="text-muted small">Este proveedor no tiene OCs con saldo por facturar.</span>';
            return;
        }
        contOcs.innerHTML = ocs.map(o => {
            const saldo = parseFloat(o.saldo_oc) || 0;
            if (saldo <= 0.02) return '';
            return `
            <div class="d-flex align-items-center gap-2 border-bottom py-1 oc-fila" data-saldo="${saldo}">
                <div class="form-check flex-grow-1">
                    <input class="form-check-input oc-check" type="checkbox" value="${o.id}" id="oc_${o.id}">
                    <label class="form-check-label" for="oc_${o.id}">
                        OC #${o.id} — ${escapeHtml(o.estado)} — Total $ ${fmt(o.total_oc)}
                        — facturado $ ${fmt(o.total_facturado)} — saldo $ ${fmt(saldo)}
                    </label>
                </div>
                <input type="number" step="0.01" min="0" max="${saldo}" class="form-control form-control-sm oc-monto"
                       style="width: 140px" value="${saldo.toFixed(2)}" name="ocs[${o.id}]" disabled>
            </div>`;
        }).join('') || '<span class="text-muted small">Este proveedor no tiene OCs con saldo por facturar.</span>';
        contOcs.querySelectorAll('.oc-check').forEach(chk => {
            chk.addEventListener('change', () => {
                const fila = chk.closest('.oc-fila');
                const monto = fila.querySelector('.oc-monto');
                monto.disabled = !chk.checked;
                if (chk.checked && (parseFloat(monto.value) || 0) <= 0) monto.value = fila.dataset.saldo;
                actualizarResumenOcs();
            });
        });
        contOcs.querySelectorAll('.oc-monto').forEach(inp => inp.addEventListener('input', actualizarResumenOcs));
    } catch (e) {
        contOcs.innerHTML = '<span class="text-danger small">Error cargando las OCs.</span>';
    }
}
function ocsAsignadas() {
    const out = {};
    if (!contOcs) return out;
    contOcs.querySelectorAll('.oc-fila').forEach(fila => {
        const chk = fila.querySelector('.oc-check');
        if (chk && chk.checked) out[chk.value] = parseFloat(fila.querySelector('.oc-monto').value) || 0;
    });
    return out;
}
function actualizarResumenOcs() {
    if (!contOcs) return;
    let resumen = document.getElementById('resumen_ocs');
    const asignado = Object.values(ocsAsignadas()).reduce((a, b) => a + b, 0);
    if (asignado <= 0) { if (resumen) resumen.remove(); return; }
    if (!resumen) {
        resumen = document.createElement('div');
        resumen.id = 'resumen_ocs';
        contOcs.insertAdjacentElement('afterend', resumen);
    }
    const totalFactura = parseFloat(document.getElementById('montoTotal').value) || 0;
    const clase = asignado > totalFactura + 0.02 ? 'text-danger fw-bold' : 'text-muted';
    resumen.className = `small mt-2 ${clase}`;
    resumen.innerHTML = `Asignado a OCs: $ ${fmt(asignado)} de un total de factura $ ${fmt(totalFactura)}`
        + (asignado > totalFactura + 0.02 ? ' — supera el total de la factura.' : '')
        + (asignado < totalFactura - 0.02 ? ` — el resto ($ ${fmt(totalFactura - asignado)}) queda sin asignar a OCs.` : '');
}

document.getElementById('formFacturaCompra').addEventListener('submit', function () {
    serializarItems();
    if (contOcs) {
        contOcs.querySelectorAll('.oc-fila').forEach(fila => {
            const chk = fila.querySelector('.oc-check');
            const monto = fila.querySelector('.oc-monto');
            if (chk && !chk.checked) { monto.disabled = true; monto.value = ''; }
        });
    }
});

// Inicializacion
if (selProveedor && selProveedor.value) {
    const optIni = selProveedor.selectedOptions[0];
    // Si viene de una OC, el proveedor esta como hidden: buscar condicion no disponible -> se completa por JS si hay select
    actualizarTextoProveedor();
    cargarOcs();
} else {
    actualizarTextoProveedor();
}
if (itemsOrigen.length > 0) {
    itemsOrigen.forEach(it => agregarLinea(it.descripcion, it.cantidad, it.precio_unitario, it.alicuota_iva, it.tratamiento_iva));
} else if (ocSaldoInicial > 0) {
    agregarLinea('Según OC', 1, ocSaldoInicial, 21, 'GRAVADO');
} else {
    agregarLinea('', 1, 0, 21, 'GRAVADO');
}
recalcularTotales();
</script>
