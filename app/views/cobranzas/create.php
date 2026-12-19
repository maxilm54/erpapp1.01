<?php
$clientes = $clientes ?? [];
$cajas = $cajas ?? [];
$cot = $cotizacionActual ?? ['valor' => '1', 'fuente' => 'Actual'];
$clienteSeleccionadoId = (int)($clienteSeleccionadoId ?? 0);
$remitoSeleccionadoId = (int)($remitoSeleccionadoId ?? 0);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-cash-coin"></i> Nueva Cobranza</h4>
        <small class="text-muted">Seleccione las deudas, cargue uno o varios pagos/cheques y aplique los importes.</small>
    </div>
    <a href="<?= BASE_URL ?>/cobranzas" class="btn btn-outline-secondary">Volver</a>
</div>

<form method="POST" action="<?= BASE_URL ?>/cobranzas/store" id="form_cobranza">
    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Cliente *</label>
                    <select name="cliente_id" id="cliente_id" class="form-select" required>
                        <option value="">Seleccione...</option>
                        <?php foreach ($clientes as $cli): ?>
                            <option value="<?= (int)$cli['id'] ?>"
                                <?= $clienteSeleccionadoId === (int)$cli['id'] ? 'selected' : '' ?>>
                                <?= e($cli['razon_social']) ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="9999" <?= $clienteSeleccionadoId === 9999 ? 'selected' : '' ?>>Cliente ocasional</option>
                    </select>
                </div>
                <div class="col-md-4 d-none" id="ocasional_wrap">
                    <label class="form-label">Nombre del cliente ocasional</label>
                    <input type="text" name="cliente_nombre" id="cliente_nombre" class="form-control" maxlength="150">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Fecha</label>
                    <input type="date" name="fecha" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Cotizacion ARS/USD</label>
                    <input type="number" step="0.000001" min="0.000001" name="cotizacion" id="cotizacion"
                           class="form-control" value="<?= e($cot['valor'] ?? '1') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Observaciones</label>
                    <input type="text" name="observaciones" class="form-control" maxlength="255">
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white fw-bold d-flex justify-content-between">
            <span><i class="bi bi-list-check"></i> Deudas pendientes</span>
            <span class="small text-muted" id="deudas_resumen">Seleccione un cliente</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0" id="tabla_deudas">
                <thead class="table-light">
                    <tr>
                        <th width="40"></th>
                        <th>Remito</th>
                        <th>Fecha</th>
                        <th>Moneda</th>
                        <th class="text-end">Saldo pendiente</th>
                        <th class="text-end" width="160">Monto a aplicar</th>
                    </tr>
                </thead>
                <tbody id="deudas_tbody">
                    <tr><td colspan="6" class="text-center text-muted py-3">Seleccione un cliente para ver sus deudas.</td></tr>
                </tbody>
            </table>
        </div>
        <div id="saldo_favor_info" class="alert alert-success d-none m-3 mb-3"></div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <span class="fw-bold"><i class="bi bi-wallet2"></i> Pagos y cheques</span>
            <button type="button" class="btn btn-sm btn-outline-success" id="btn_add_pago">
                <i class="bi bi-plus-lg"></i> Agregar pago
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="150">Medio</th>
                        <th width="100">Moneda</th>
                        <th class="text-end" width="130">Monto</th>
                        <th width="120">Cotizacion</th>
                        <th width="170">Caja / Banco</th>
                        <th>Observaciones</th>
                        <th width="40"></th>
                    </tr>
                </thead>
                <tbody id="pagos_tbody"></tbody>
            </table>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-header bg-white fw-bold"><i class="bi bi-receipt"></i> Retención / Impuesto (opcional)</div>
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Régimen</label>
                    <select name="retenciones[0][regimen_id]" class="form-select">
                        <option value="">Sin retención</option>
                        <?php foreach (($regimenes ?? []) as $reg): ?>
                            <option value="<?= (int)$reg['id'] ?>"><?= e($reg['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Base</label>
                    <input type="number" step="0.01" min="0" name="retenciones[0][base_imponible]" class="form-control" value="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Alícuota %</label>
                    <input type="number" step="0.001" min="0" name="retenciones[0][alicuota]" class="form-control" value="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Importe</label>
                    <input type="number" step="0.01" min="0" name="retenciones[0][importe]" class="form-control" value="0">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Moneda</label>
                    <select name="retenciones[0][moneda_codigo]" class="form-select">
                        <option value="ARS" selected>ARS</option>
                        <option value="USD">USD</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">N° certificado / referencia</label>
                    <input type="text" name="retenciones[0][numero_certificado]" class="form-control" maxlength="50">
                </div>
            </div>
            <div class="form-text">Si no corresponde, dejá el régimen vacío y el importe en 0.</div>
        </div>
    </div>

    <div class="row justify-content-end mb-3">
        <div class="col-md-5">
            <div class="card border-primary">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between"><span>Cobrado ARS</span><strong id="cobrado_ars">$ 0,00</strong></div>
                    <div class="d-flex justify-content-between"><span>Cobrado USD</span><strong id="cobrado_usd">US$ 0,00</strong></div>
                    <hr class="my-1">
                    <div class="d-flex justify-content-between"><span>Aplicado ARS</span><strong id="aplicado_ars">$ 0,00</strong></div>
                    <div class="d-flex justify-content-between"><span>Aplicado USD</span><strong id="aplicado_usd">US$ 0,00</strong></div>
                    <hr class="my-1">
                    <div class="d-flex justify-content-between text-success"><span>Saldo a favor ARS</span><strong id="favor_ars">$ 0,00</strong></div>
                    <div class="d-flex justify-content-between text-success"><span>Saldo a favor USD</span><strong id="favor_usd">US$ 0,00</strong></div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Registrar Cobranza</button>
        <a href="<?= BASE_URL ?>/cobranzas" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<script>
const CAJAS = <?= json_encode(array_map(static function ($c) {
    return ['id' => (int)$c['id'], 'nombre' => $c['nombre']];
}, $cajas), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

let pagoIndex = 0;
const deudasTbody = document.getElementById('deudas_tbody');
const pagosTbody = document.getElementById('pagos_tbody');
const clienteSelect = document.getElementById('cliente_id');
const ocasionalWrap = document.getElementById('ocasional_wrap');
const cotizacionInput = document.getElementById('cotizacion');
const REMITO_PRESELECCIONADO = <?= (int)$remitoSeleccionadoId ?>;

function escapeHtml(texto) {
    return String(texto).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
function fmt(n) {
    return Number(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}
function money(n, moneda) {
    return (moneda === 'USD' ? 'US$ ' : '$ ') + fmt(n);
}

function actualizarOcasional() {
    ocasionalWrap.classList.toggle('d-none', clienteSelect.value !== '9999');
}

async function cargarDeudas() {
    const id = parseInt(clienteSelect.value, 10) || 0;
    deudasTbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Cargando...</td></tr>';
    if (id <= 0) {
        deudasTbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Seleccione un cliente.</td></tr>';
        document.getElementById('deudas_resumen').textContent = 'Seleccione un cliente';
        recalcular();
        return;
    }

    try {
        const res = await fetch('<?= BASE_URL ?>/cobranzas/deudas/' + id, { headers: { 'Accept': 'application/json' } });
        const data = await res.json();
        if (!data.ok) throw new Error(data.error || 'Error');
        renderDeudas(data.deudas || []);
        document.getElementById('deudas_resumen').textContent =
            'Pendiente: ' + money(data.totales.ars, 'ARS') + ' / ' + money(data.totales.usd, 'USD');

        const favorInfo = document.getElementById('saldo_favor_info');
        const favorArs = Number(data.saldo_favor_ars || 0);
        const favorUsd = Number(data.saldo_favor_usd || 0);
        if (favorArs > 0.01 || favorUsd > 0.01) {
            favorInfo.innerHTML = '<i class="bi bi-piggy-bank"></i> Saldo a favor del cliente: <strong>'
                + money(favorArs, 'ARS') + ' / ' + money(favorUsd, 'USD') + '</strong>';
            favorInfo.classList.remove('d-none');
        } else {
            favorInfo.classList.add('d-none');
        }
    } catch (e) {
        deudasTbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-3">No se pudieron cargar las deudas.</td></tr>';
    }
    recalcular();
}

function renderDeudas(deudas) {
    if (!deudas.length) {
        deudasTbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">El cliente no tiene deudas pendientes.</td></tr>';
        return;
    }

    let html = '';
    deudas.forEach(function (d) {
        const key = d.remito_id + '|' + d.moneda_codigo;
        const seleccion = REMITO_PRESELECCIONADO > 0
            ? Number(d.remito_id) === REMITO_PRESELECCIONADO
            : true;
        const disabled = seleccion ? '' : ' disabled';
        const valor = seleccion ? Number(d.saldo) : 0;
        html += '<tr data-moneda="' + escapeHtml(d.moneda_codigo) + '" data-saldo="' + Number(d.saldo) + '">';
        html += '<td><input type="checkbox" class="form-check-input deuda-check"' + (seleccion ? ' checked' : '') + '></td>';
        html += '<td>#' + Number(d.remito_id) + '</td>';
        html += '<td>' + escapeHtml(d.fecha || '') + '</td>';
        html += '<td><span class="badge ' + (d.moneda_codigo === 'USD' ? 'bg-success' : 'bg-secondary') + '">' + escapeHtml(d.moneda_codigo) + '</span></td>';
        html += '<td class="text-end">' + money(d.saldo, d.moneda_codigo) + '</td>';
        html += '<td><input type="number" step="0.01" min="0" max="' + Number(d.saldo) + '" class="form-control form-control-sm deuda-monto" name="deudas[' + key + ']" value="' + valor + '"' + disabled + '></td>';
        html += '</tr>';
    });
    deudasTbody.innerHTML = html;

    deudasTbody.querySelectorAll('.deuda-monto').forEach(function (input) {
        input.addEventListener('input', recalcular);
    });
    deudasTbody.querySelectorAll('.deuda-check').forEach(function (chk) {
        chk.addEventListener('change', function () {
            const input = this.closest('tr').querySelector('.deuda-monto');
            input.disabled = !this.checked;
            if (!this.checked) input.value = 0;
            recalcular();
        });
    });
}

function addPago() {
    const i = pagoIndex++;
    const tr = document.createElement('tr');
    tr.dataset.index = i;
    let cajasHtml = '<option value="">Sin asignar</option>';
    CAJAS.forEach(function (c) {
        cajasHtml += '<option value="' + c.id + '">' + escapeHtml(c.nombre) + '</option>';
    });

    tr.innerHTML = `
        <td>
            <select name="pagos[${i}][medio_pago]" class="form-select form-select-sm pago-medio">
                <option value="EFECTIVO">Efectivo</option>
                <option value="TRANSFERENCIA">Transferencia</option>
                <option value="CHEQUE">Cheque</option>
            </select>
        </td>
        <td>
            <select name="pagos[${i}][moneda_codigo]" class="form-select form-select-sm pago-moneda">
                <option value="ARS">ARS</option>
                <option value="USD">USD</option>
            </select>
        </td>
        <td><input type="number" step="0.01" min="0" name="pagos[${i}][monto]" class="form-control form-control-sm pago-monto" value="0"></td>
        <td><input type="number" step="0.000001" min="0.000001" name="pagos[${i}][cotizacion]" class="form-control form-control-sm pago-cot" value="${escapeHtml(cotizacionInput.value)}"></td>
        <td><select name="pagos[${i}][caja_banco_id]" class="form-select form-select-sm">${cajasHtml}</select></td>
        <td><input type="text" name="pagos[${i}][observaciones]" class="form-control form-control-sm" maxlength="255"></td>
        <td><button type="button" class="btn btn-sm btn-outline-danger btn-remove-pago">&times;</button></td>
    `;

    tr.querySelector('.pago-medio').addEventListener('change', function () { toggleCheque(tr); recalcular(); });
    tr.querySelector('.pago-moneda').addEventListener('change', recalcular);
    tr.querySelector('.pago-monto').addEventListener('input', recalcular);
    tr.querySelector('.pago-cot').addEventListener('input', recalcular);
    tr.querySelector('.btn-remove-pago').addEventListener('click', function () { tr.remove(); recalcular(); });

    pagosTbody.appendChild(tr);
    toggleCheque(tr);
    recalcular();
}

function toggleCheque(tr) {
    const esCheque = tr.querySelector('.pago-medio').value === 'CHEQUE';
    let extra = tr.nextElementSibling;
    if (extra && extra.classList.contains('cheque-row')) {
        if (!esCheque) extra.remove();
        return;
    }
    if (!esCheque) return;

    const i = tr.dataset.index;
    const chequeTr = document.createElement('tr');
    chequeTr.className = 'cheque-row';
    chequeTr.innerHTML = `
        <td colspan="7" class="bg-light">
            <div class="row g-2">
                <div class="col-md-2">
                    <label class="form-label small mb-0">Tipo</label>
                    <select name="pagos[${i}][cheque_tipo]" class="form-select form-select-sm">
                        <option value="FISICO">Fisico</option>
                        <option value="ECHEQ">ECHEQ</option>
                    </select>
                </div>
                <div class="col-md-2"><label class="form-label small mb-0">Numero *</label><input type="text" name="pagos[${i}][cheque_numero]" class="form-control form-control-sm" required></div>
                <div class="col-md-2"><label class="form-label small mb-0">Banco *</label><input type="text" name="pagos[${i}][cheque_banco]" class="form-control form-control-sm" required></div>
                <div class="col-md-2"><label class="form-label small mb-0">Sucursal</label><input type="text" name="pagos[${i}][cheque_sucursal]" class="form-control form-control-sm"></div>
                <div class="col-md-2"><label class="form-label small mb-0">Titular</label><input type="text" name="pagos[${i}][cheque_titular]" class="form-control form-control-sm"></div>
                <div class="col-md-2"><label class="form-label small mb-0">CUIT</label><input type="text" name="pagos[${i}][cheque_cuit]" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label class="form-label small mb-0">Emision</label><input type="date" name="pagos[${i}][cheque_fecha_emision]" class="form-control form-control-sm"></div>
                <div class="col-md-3"><label class="form-label small mb-0">Vencimiento *</label><input type="date" name="pagos[${i}][cheque_fecha_vencimiento]" class="form-control form-control-sm" required></div>
            </div>
        </td>
    `;
    tr.after(chequeTr);
}

function recalcular() {
    const cot = Math.max(parseFloat(cotizacionInput.value) || 1, 0.000001);
    let aplicadoArs = 0, aplicadoUsd = 0;
    deudasTbody.querySelectorAll('tr[data-moneda]').forEach(function (tr) {
        const chk = tr.querySelector('.deuda-check');
        const input = tr.querySelector('.deuda-monto');
        if (!chk || !chk.checked || !input) return;
        const monto = parseFloat(input.value) || 0;
        if (tr.dataset.moneda === 'USD') {
            aplicadoUsd += monto;
            aplicadoArs += monto * cot;
        } else {
            aplicadoArs += monto;
            aplicadoUsd += monto / cot;
        }
    });

    let cobradoArs = 0, cobradoUsd = 0;
    pagosTbody.querySelectorAll('tr[data-index]').forEach(function (tr) {
        const monto = parseFloat(tr.querySelector('.pago-monto').value) || 0;
        const moneda = tr.querySelector('.pago-moneda').value;
        const cotPago = Math.max(parseFloat(tr.querySelector('.pago-cot').value) || cot, 0.000001);
        if (moneda === 'USD') {
            cobradoUsd += monto;
            cobradoArs += monto * cotPago;
        } else {
            cobradoArs += monto;
            cobradoUsd += monto / cotPago;
        }
    });

    document.getElementById('cobrado_ars').textContent = money(cobradoArs, 'ARS');
    document.getElementById('cobrado_usd').textContent = money(cobradoUsd, 'USD');
    document.getElementById('aplicado_ars').textContent = money(aplicadoArs, 'ARS');
    document.getElementById('aplicado_usd').textContent = money(aplicadoUsd, 'USD');
    document.getElementById('favor_ars').textContent = money(Math.max(0, cobradoArs - aplicadoArs), 'ARS');
    document.getElementById('favor_usd').textContent = money(Math.max(0, cobradoUsd - aplicadoUsd), 'USD');
}

clienteSelect.addEventListener('change', function () {
    actualizarOcasional();
    cargarDeudas();
});
cotizacionInput.addEventListener('input', recalcular);
document.getElementById('btn_add_pago').addEventListener('click', addPago);

document.getElementById('form_cobranza').addEventListener('submit', function (e) {
    const cot = Math.max(parseFloat(cotizacionInput.value) || 1, 0.000001);
    let aplicadoArs = 0, aplicadoUsd = 0;
    deudasTbody.querySelectorAll('tr[data-moneda]').forEach(function (tr) {
        const chk = tr.querySelector('.deuda-check');
        const input = tr.querySelector('.deuda-monto');
        if (!chk || !chk.checked || !input) return;
        const monto = parseFloat(input.value) || 0;
        if (tr.dataset.moneda === 'USD') { aplicadoUsd += monto; aplicadoArs += monto * cot; }
        else { aplicadoArs += monto; aplicadoUsd += monto / cot; }
    });

    let cobradoArs = 0, cobradoUsd = 0;
    pagosTbody.querySelectorAll('tr[data-index]').forEach(function (tr) {
        const monto = parseFloat(tr.querySelector('.pago-monto').value) || 0;
        const moneda = tr.querySelector('.pago-moneda').value;
        const cotPago = Math.max(parseFloat(tr.querySelector('.pago-cot').value) || cot, 0.000001);
        if (moneda === 'USD') { cobradoUsd += monto; cobradoArs += monto * cotPago; }
        else { cobradoArs += monto; cobradoUsd += monto / cotPago; }
    });

    if (aplicadoArs > cobradoArs + 0.01 || aplicadoUsd > cobradoUsd + 0.01) {
        e.preventDefault();
        Swal.fire('Importes inconsistentes', 'Lo aplicado no puede superar lo cobrado. Revise los montos.', 'warning');
        return;
    }
    if (cobradoArs <= 0 && cobradoUsd <= 0) {
        e.preventDefault();
        Swal.fire('Sin pagos', 'Cargue al menos un pago mayor a cero.', 'warning');
    }
});

actualizarOcasional();
addPago();
if (parseInt(clienteSelect.value, 10) > 0) {
    cargarDeudas();
}
</script>