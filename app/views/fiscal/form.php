<?php
$empresa = $empresa ?? [];
$faltantesEmpresa = $faltantesEmpresa ?? [];
$puntosVenta = $puntosVenta ?? [];
$clientes = $clientes ?? [];
$condicionesIva = $condicionesIva ?? Fiscal::CONDICIONES;
$tiposDocumento = $tiposDocumento ?? Fiscal::TIPOS_DOCUMENTO;
$origen = $origen ?? null;
$items = $items ?? [];
$clienteId = (int)($clienteId ?? 0);
$cliente = $cliente ?? null;
$moneda = $moneda ?? 'ARS';
$cotizacion = $cotizacion ?? 1;
$claseInicial = $claseInicial ?? 'FACTURA';
$comprobanteAsociado = $comprobanteAsociado ?? null;
$asociadoErr = $asociadoErr ?? null;
$jurisdicciones = $jurisdicciones ?? [];
$csrf = $csrf ?? Csrf::generate();
$claseActual = strtoupper((string)($comprobanteAsociado['clase'] ?? $claseInicial));
$condEmisor = (int)($empresa['condicion_iva_id'] ?? 0);
$letraSugerida = null;
$condCliente = (int)($cliente['condicion_iva_id'] ?? Fiscal::COND_CONSUMIDOR_FINAL);
if ($comprobanteAsociado) {
    $letraSugerida = (string)($comprobanteAsociado['letra'] ?? '');
} else {
    $letraSugerida = Fiscal::letraVenta($condEmisor, $condCliente);
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-receipt"></i> <?= e($title) ?></h4>
        <small class="text-muted">Emisión de comprobante fiscal ARCA. El CAE puede obtenerse por WSFEv1 o registrarse luego.</small>
    </div>
    <a href="<?= BASE_URL ?>/fiscal" class="btn btn-outline-secondary btn-sm">Volver</a>
</div>

<?php if ($asociadoErr): ?>
    <div class="alert alert-danger"><?= e($asociadoErr) ?></div>
<?php endif; ?>

<?php if (!empty($faltantesEmpresa)): ?>
    <div class="alert alert-danger">
        <strong>Faltan datos fiscales de la empresa:</strong> <?= e(implode(', ', $faltantesEmpresa)) ?>.
        <a href="<?= BASE_URL ?>/empresa/edit" class="alert-link">Completar en Mi Empresa</a>.
    </div>
<?php endif; ?>

<?php if (empty($puntosVenta)): ?>
    <div class="alert alert-warning">
        No hay puntos de venta activos. <a href="<?= BASE_URL ?>/fiscal/configuracion" class="alert-link">Configurar punto de venta</a>.
    </div>
<?php endif; ?>

<?php if ($origen || $comprobanteAsociado): ?>
    <div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <?php if ($comprobanteAsociado): ?>
                Nota asociada al comprobante <strong><?= e(($comprobanteAsociado['letra'] ?? '') . ' ' . str_pad((string)$comprobanteAsociado['punto_venta'], 4, '0', STR_PAD_LEFT) . '-' . str_pad((string)$comprobanteAsociado['numero'], 8, '0', STR_PAD_LEFT)) ?></strong>
                (<?= e($comprobanteAsociado['razon_social_receptor'] ?? $comprobanteAsociado['cliente'] ?? '') ?>).
                Saldo disponible para NC en ARS: <strong><?= money($comprobanteAsociado['total_ars'] ?? 0, 'ARS') ?></strong>.
            <?php endif; ?>
            <?php if ($origen): ?>
                Facturando <strong><?= e($origen['label']) ?></strong>.
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<form method="POST" action="<?= BASE_URL ?>/fiscal/store" class="card p-3 shadow-sm" id="formFiscal">
    <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
    <?php if ($origen): ?>
        <input type="hidden" name="origen_modulo" value="<?= e($origen['modulo']) ?>">
        <input type="hidden" name="origen_id" value="<?= (int)$origen['id'] ?>">
    <?php endif; ?>
    <?php if ($comprobanteAsociado): ?>
        <input type="hidden" name="comprobante_asociado_id" value="<?= (int)$comprobanteAsociado['id'] ?>">
    <?php endif; ?>
    <input type="hidden" name="moneda_codigo" value="<?= e($moneda) ?>">
    <input type="hidden" name="cotizacion" value="<?= e((string)$cotizacion) ?>">

    <div class="row g-2 mb-3">
        <div class="col-md-6">
            <label class="form-label fw-bold">Cliente / Receptor *</label>
            <?php if ($origen || $comprobanteAsociado): ?>
                <input type="hidden" name="cliente_id" value="<?= (int)$clienteId ?>">
                <input type="text" class="form-control" readonly value="<?= e(($cliente['razon_social'] ?? 'Cliente #' . $clienteId)) ?>">
            <?php else: ?>
                <select name="cliente_id" id="cliente_id" class="form-select" required>
                    <option value="">Seleccione un cliente...</option>
                    <?php foreach ($clientes as $c): ?>
                        <?php $condC = (int)($c['condicion_iva_id'] ?? 0); ?>
                        <option value="<?= (int)$c['id'] ?>"
                                data-condicion="<?= (int)$condC ?>"
                                data-doc-tipo="<?= (int)($c['tipo_documento'] ?? 0) ?>"
                                data-doc-num="<?= e($c['numero_documento'] ?? $c['cuit'] ?? '') ?>"
                                <?= $clienteId === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= e($c['razon_social']) ?> — <?= e($condicionesIva[$condC] ?? 'Sin condición IVA') ?><?= !empty($c['cuit']) ? ' — ' . e($c['cuit']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-bold">Condición IVA receptor</label>
            <div class="form-control bg-light" id="condReceptorTxt">
                <?= e($condicionesIva[$condCliente] ?? 'Sin condición IVA') ?>
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-bold">Letra que corresponde</label>
            <div class="form-control bg-light fw-bold" id="letraSugeridaTxt"><?= e($letraSugerida ?: '—') ?></div>
            <div class="form-text" id="letraAyuda"></div>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-md-2">
            <label class="form-label fw-bold">Clase *</label>
            <select name="clase" id="claseFiscal" class="form-select" <?= $comprobanteAsociado ? 'disabled' : '' ?>>
                <option value="FACTURA" <?= $claseActual === 'FACTURA' ? 'selected' : '' ?>>Factura</option>
                <option value="NOTA_CREDITO" <?= $claseActual === 'NOTA_CREDITO' ? 'selected' : '' ?>>Nota de Crédito</option>
                <option value="NOTA_DEBITO" <?= $claseActual === 'NOTA_DEBITO' ? 'selected' : '' ?>>Nota de Débito</option>
            </select>
            <?php if ($comprobanteAsociado): ?><input type="hidden" name="clase" value="<?= e($claseActual) ?>"><?php endif; ?>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Punto de venta *</label>
            <select name="punto_venta" class="form-select" required>
                <option value="">Seleccione...</option>
                <?php foreach ($puntosVenta as $pv): ?>
                    <option value="<?= (int)$pv['numero'] ?>">
                        <?= e(str_pad((string)$pv['numero'], 4, '0', STR_PAD_LEFT)) ?> — <?= e($pv['descripcion'] ?? '') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Fecha *</label>
            <input type="date" name="fecha" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Concepto *</label>
            <select name="concepto" id="concepto" class="form-select">
                <option value="1">1 - Productos</option>
                <option value="2">2 - Servicios</option>
                <option value="3">3 - Productos y Servicios</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Período desde</label>
            <input type="date" name="servicio_desde" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Período hasta</label>
            <input type="date" name="servicio_hasta" class="form-control">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Vencimiento pago</label>
            <input type="date" name="vencimiento_pago" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label fw-bold">Motivo (NC/ND)</label>
            <input type="text" name="motivo" class="form-control" maxlength="255" placeholder="Motivo del ajuste">
        </div>
        <div class="col-md-6">
            <label class="form-label fw-bold">Observaciones</label>
            <input type="text" name="observaciones" class="form-control" maxlength="255">
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h6 class="mb-0"><i class="bi bi-list-ul"></i> Detalle</h6>
        <?php if (!$origen && !$comprobanteAsociado): ?>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddLinea"><i class="bi bi-plus-lg"></i> Agregar línea</button>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle" id="tablaFiscal">
            <thead class="table-light">
                <tr>
                    <th style="min-width:220px;">Descripción</th>
                    <th width="90">Cantidad</th>
                    <th width="130">Precio unitario</th>
                    <th width="110">Alícuota IVA</th>
                    <th width="130">Tratamiento</th>
                    <th width="120" class="text-end">Neto</th>
                    <th width="110" class="text-end">IVA</th>
                    <th width="120" class="text-end">Total</th>
                    <?php if (!$origen && !$comprobanteAsociado): ?><th width="45"></th><?php endif; ?>
                </tr>
            </thead>
            <tbody id="lineasBody">
            <?php foreach ($items as $i => $it): ?>
                <tr class="linea-fiscal">
                    <td>
                        <?php if ($origen || $comprobanteAsociado): ?>
                            <?= e($it['descripcion'] ?? '') ?>
                            <input type="hidden" name="items[<?= (int)$i ?>][descripcion]" value="<?= e($it['descripcion'] ?? '') ?>">
                        <?php else: ?>
                            <input type="text" name="items[<?= (int)$i ?>][descripcion]" class="form-control form-control-sm line-desc" value="<?= e($it['descripcion'] ?? '') ?>" required>
                        <?php endif; ?>
                    </td>
                    <td><input type="number" step="0.001" min="0.001" name="items[<?= (int)$i ?>][cantidad]" class="form-control form-control-sm line-cant text-end" value="<?= e((string)($it['cantidad'] ?? 1)) ?>" required></td>
                    <td><input type="number" step="0.01" min="0" name="items[<?= (int)$i ?>][precio_unitario]" class="form-control form-control-sm line-precio text-end" value="<?= e((string)($it['precio_unitario'] ?? 0)) ?>" required></td>
                    <td>
                        <select name="items[<?= (int)$i ?>][alicuota_iva]" class="form-select form-select-sm line-ali">
                            <?php foreach ([21 => '21%', 10.5 => '10,5%', 27 => '27%', 5 => '5%', 2.5 => '2,5%', 0 => '0%'] as $ali => $lbl): ?>
                                <option value="<?= e((string)$ali) ?>" <?= abs((float)($it['alicuota_iva'] ?? 0) - (float)$ali) < 0.001 ? 'selected' : '' ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <select name="items[<?= (int)$i ?>][tratamiento_iva]" class="form-select form-select-sm line-trat">
                            <?php foreach (Fiscal::TRATAMIENTOS_IVA as $clave => $lbl): ?>
                                <option value="<?= e($clave) ?>" <?= strtoupper((string)($it['tratamiento_iva'] ?? 'GRAVADO')) === $clave ? 'selected' : '' ?>><?= e($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="text-end line-neto">0,00</td>
                    <td class="text-end line-iva">0,00</td>
                    <td class="text-end line-total">0,00</td>
                    <?php if (!$origen && !$comprobanteAsociado): ?>
                        <td><button type="button" class="btn btn-sm btn-outline-danger btn-quitar-linea"><i class="bi bi-x"></i></button></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0"><i class="bi bi-percent"></i> Percepciones / tributos (opcional)</h6></div>
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small">Percepción IVA - Base</label>
                    <input type="number" step="0.01" min="0" name="tributos[0][base_imponible]" id="percIvaBase" class="form-control form-control-sm" value="0">
                    <input type="hidden" name="tributos[0][tipo]" value="PERCEPCION_IVA">
                    <input type="hidden" name="tributos[0][tributo_afip_id]" value="6">
                    <input type="hidden" name="tributos[0][descripcion]" value="Percepcion de IVA">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Alícuota %</label>
                    <input type="number" step="0.01" min="0" name="tributos[0][alicuota]" id="percIvaAli" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Importe</label>
                    <input type="number" step="0.01" min="0" name="tributos[0][importe]" id="percIvaImporte" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-md-4"></div>

                <div class="col-md-3">
                    <label class="form-label small">Percepción IIBB - Base</label>
                    <input type="number" step="0.01" min="0" name="tributos[1][base_imponible]" id="percIibbBase" class="form-control form-control-sm" value="0">
                    <input type="hidden" name="tributos[1][tipo]" value="PERCEPCION_IIBB">
                    <input type="hidden" name="tributos[1][tributo_afip_id]" value="7">
                    <input type="hidden" name="tributos[1][descripcion]" value="Percepcion de IIBB">
                </div>
                <div class="col-md-2">
                    <label class="form-label small">Alícuota %</label>
                    <input type="number" step="0.01" min="0" name="tributos[1][alicuota]" id="percIibbAli" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Importe</label>
                    <input type="number" step="0.01" min="0" name="tributos[1][importe]" id="percIibbImporte" class="form-control form-control-sm" value="0">
                </div>
                <div class="col-md-4">
                    <label class="form-label small">Jurisdicción IIBB</label>
                    <select name="tributos[1][jurisdiccion_id]" class="form-select form-select-sm">
                        <option value="">Sin definir</option>
                        <?php foreach ($jurisdicciones as $jid => $jnombre): ?>
                            <option value="<?= (int)$jid ?>"><?= e($jnombre) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="form-text">Si informa base y alícuota sin importe, se calcula automáticamente. Se suman al total del comprobante.</div>
        </div>
    </div>

    <div class="row justify-content-end">
        <div class="col-md-5">
            <table class="table table-sm mb-0">
                <tr><td>Neto gravado</td><td class="text-end" id="resNetoGrav">0,00</td></tr>
                <tr><td>No gravado</td><td class="text-end" id="resNoGrav">0,00</td></tr>
                <tr><td>Exento</td><td class="text-end" id="resExento">0,00</td></tr>
                <tr><td>IVA</td><td class="text-end" id="resIva">0,00</td></tr>
                <tr><td>Percepciones</td><td class="text-end" id="resPerc">0,00</td></tr>
                <tr class="fw-bold"><td>Total <?= e($moneda) ?></td><td class="text-end" id="resTotal">0,00</td></tr>
            </table>
            <?php if ($moneda === 'USD'): ?>
                <div class="form-text text-end">Cotización: <?= e((string)$cotizacion) ?> ARS/USD</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="d-flex gap-2 mt-3">
        <a href="<?= BASE_URL ?>/fiscal" class="btn btn-secondary">Cancelar</a>
        <button type="submit" class="btn btn-primary" <?= !empty($faltantesEmpresa) || empty($puntosVenta) ? 'disabled' : '' ?>>
            <i class="bi bi-check-lg"></i> Emitir comprobante
        </button>
    </div>
</form>

<script>
const condicionesIva = <?= json_encode($condicionesIva, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
const condEmisor = <?= (int)$condEmisor ?>;
let nextItemIdx = <?= count($items) ?>;
const esNota = <?= $comprobanteAsociado ? 'true' : 'false' ?>;
const letraAsociada = <?= json_encode((string)($comprobanteAsociado['letra'] ?? ''), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const selCliente = document.getElementById('cliente_id');
const selClase = document.getElementById('claseFiscal');
const tbody = document.getElementById('lineasBody');
const fmt = n => (parseFloat(n) || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

function letraDe(condRec) {
    if (!condEmisor) return null;
    if ([4, 6, 10, 13, 16].includes(condEmisor)) return 'C';
    if (condEmisor === 1) return [1, 6, 13, 16].includes(condRec) ? 'A' : 'B';
    return null;
}
function condicionCliente() {
    if (!selCliente) return <?= (int)$condCliente ?>;
    const opt = selCliente.selectedOptions[0];
    const c = parseInt(opt?.dataset?.condicion || '0', 10);
    return c > 0 ? c : 5;
}
function actualizarReceptor() {
    const cond = condicionCliente();
    const txtCond = document.getElementById('condReceptorTxt');
    if (txtCond) txtCond.textContent = condicionesIva[cond] || ('Condición ' + cond);
    const letra = document.getElementById('letraSugeridaTxt');
    const ayuda = document.getElementById('letraAyuda');
    if (!letra) return;
    if (esNota) {
        letra.textContent = letraAsociada || '—';
        if (ayuda) ayuda.textContent = 'Hereda la letra del comprobante asociado.';
        return;
    }
    const l = letraDe(cond);
    letra.textContent = l || '—';
    if (ayuda) {
        if (l === 'A' && [6,13,16].includes(cond)) {
            ayuda.textContent = 'Factura A con leyenda Ley 27.618 (monotributista).';
        } else if (l === 'B') {
            ayuda.textContent = 'IVA contenido (no discrimina).';
        } else if (l === 'C') {
            ayuda.textContent = 'Monotributo/Exento: no discrimina IVA.';
        } else {
            ayuda.textContent = '';
        }
    }
    recalcularTodo();
}

function agregarLinea(desc, cant, precio, ali, trat) {
    const idx = nextItemIdx++;
    const tr = document.createElement('tr');
    tr.className = 'linea-fiscal';
    tr.innerHTML = `
        <td><input type="text" name="items[${idx}][descripcion]" class="form-control form-control-sm line-desc" value="${desc || ''}" required></td>
        <td><input type="number" step="0.001" min="0.001" name="items[${idx}][cantidad]" class="form-control form-control-sm line-cant text-end" value="${cant ?? 1}" required></td>
        <td><input type="number" step="0.01" min="0" name="items[${idx}][precio_unitario]" class="form-control form-control-sm line-precio text-end" value="${precio ?? 0}" required></td>
        <td>
            <select name="items[${idx}][alicuota_iva]" class="form-select form-select-sm line-ali">
                ${[21,10.5,27,5,2.5,0].map(a => `<option value="${a}" ${Number(ali ?? 21) === a ? 'selected' : ''}>${String(a).replace('.', ',')}%</option>`).join('')}
            </select>
        </td>
        <td>
            <select name="items[${idx}][tratamiento_iva]" class="form-select form-select-sm line-trat">
                ${Object.entries({GRAVADO:'Gravado',EXENTO:'Exento',NO_GRAVADO:'No gravado'}).map(([k,v]) => `<option value="${k}" ${(trat || 'GRAVADO') === k ? 'selected' : ''}>${v}</option>`).join('')}
            </select>
        </td>
        <td class="text-end line-neto">0,00</td>
        <td class="text-end line-iva">0,00</td>
        <td class="text-end line-total">0,00</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger btn-quitar-linea"><i class="bi bi-x"></i></button></td>`;
    tbody.appendChild(tr);
    engancharFila(tr);
    recalcularTodo();
}
function engancharFila(tr) {
    tr.querySelectorAll('input,select').forEach(el => {
        el.addEventListener('input', recalcularTodo);
        el.addEventListener('change', recalcularTodo);
    });
    const btn = tr.querySelector('.btn-quitar-linea');
    if (btn) btn.addEventListener('click', () => {
        if (tbody.querySelectorAll('tr').length <= 1) {
            alert('Debe quedar al menos una línea.');
            return;
        }
        tr.remove();
        recalcularTodo();
    });
}
function recalcularTodo() {
    const letra = (document.getElementById('letraSugeridaTxt')?.textContent || '').trim();
    let netoGrav = 0, noGrav = 0, exento = 0, ivaTotal = 0;
    tbody.querySelectorAll('tr').forEach(tr => {
        const cant = parseFloat(tr.querySelector('.line-cant').value) || 0;
        const precio = parseFloat(tr.querySelector('.line-precio').value) || 0;
        const ali = parseFloat(tr.querySelector('.line-ali').value) || 0;
        const trat = tr.querySelector('.line-trat').value;
        const base = Math.round(cant * precio * 100) / 100;
        let iva = 0;
        if (letra === 'C') {
            noGrav += base;
            iva = 0;
        } else if (trat === 'GRAVADO') {
            netoGrav += base;
            iva = Math.round(base * ali) / 100;
            ivaTotal += iva;
        } else if (trat === 'EXENTO') {
            exento += base;
        } else {
            noGrav += base;
        }
        tr.querySelector('.line-neto').textContent = fmt(base);
        tr.querySelector('.line-iva').textContent = fmt(iva);
        tr.querySelector('.line-total').textContent = fmt(Math.round((base + iva) * 100) / 100);
    });
    const percIva = (parseFloat(document.getElementById('percIvaImporte')?.value) || 0)
        + (parseFloat(document.getElementById('percIibbImporte')?.value) || 0);
    document.getElementById('resNetoGrav').textContent = fmt(netoGrav);
    document.getElementById('resNoGrav').textContent = fmt(noGrav);
    document.getElementById('resExento').textContent = fmt(exento);
    document.getElementById('resIva').textContent = fmt(ivaTotal);
    const resPerc = document.getElementById('resPerc');
    if (resPerc) resPerc.textContent = fmt(percIva);
    document.getElementById('resTotal').textContent = fmt(netoGrav + noGrav + exento + ivaTotal + percIva);
}
function recalcularPercepcion(baseId, aliId, impId) {
    const base = parseFloat(document.getElementById(baseId)?.value) || 0;
    const ali = parseFloat(document.getElementById(aliId)?.value) || 0;
    const imp = document.getElementById(impId);
    if (imp && base > 0 && ali > 0 && (parseFloat(imp.value) || 0) === 0) {
        imp.value = (Math.round(base * ali) / 100).toFixed(2);
    }
}
['percIvaBase','percIvaAli','percIvaImporte','percIibbBase','percIibbAli','percIibbImporte'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    el.addEventListener('input', () => {
        recalcularPercepcion('percIvaBase', 'percIvaAli', 'percIvaImporte');
        recalcularPercepcion('percIibbBase', 'percIibbAli', 'percIibbImporte');
        recalcularTodo();
    });
});
const btnAdd = document.getElementById('btnAddLinea');
if (btnAdd) btnAdd.addEventListener('click', () => agregarLinea('', 1, 0, 21, 'GRAVADO'));
if (selCliente) selCliente.addEventListener('change', actualizarReceptor);
tbody.querySelectorAll('tr').forEach(engancharFila);
actualizarReceptor();
if (tbody.querySelectorAll('tr').length === 0) {
    agregarLinea('', 1, 0, 21, 'GRAVADO');
}
</script>
