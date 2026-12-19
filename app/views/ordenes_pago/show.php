<?php
$orden = $orden ?? [];
$cajas = $cajas ?? [];
$retencionesOrden = $retencionesOrden ?? [];
$regimenesRetencion = $regimenesRetencion ?? [];
$jurisdicciones = $jurisdicciones ?? [];

$estadoActual = $orden['estado'] ?? 'BORRADOR';
$esBorrador = $estadoActual === 'BORRADOR';
$esAprobada = $estadoActual === 'APROBADA';
$esPagada = $estadoActual === 'PAGADA';
$esAnulada = $estadoActual === 'ANULADA';

$badgeEstado = [
    'BORRADOR' => 'bg-secondary',
    'APROBADA' => 'bg-warning text-dark',
    'PAGADA'   => 'bg-success',
    'ANULADA'  => 'bg-danger',
][$estadoActual] ?? 'bg-secondary';
?>

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="<?= BASE_URL ?>/ordenespago" class="text-decoration-none">
        <i class="bi bi-arrow-left"></i> Volver a Órdenes de Pago
    </a>
</div>

<div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
    <h3 class="mb-0"><i class="bi bi-cash-coin"></i> Orden de Pago <?= e(numero_comprobante('ORDEN_PAGO', (int)$orden['numero'])) ?></h3>
    <span class="badge <?= e($badgeEstado) ?> fs-6 align-middle"><?= htmlspecialchars(OrdenPago::ESTADOS[$estadoActual] ?? $estadoActual) ?></span>
</div>

<?php if (!empty($retencionesOrden)): ?>
<div class="card mb-3">
    <div class="card-header bg-light"><h5 class="mb-0"><i class="bi bi-shield-check"></i> Retenciones / percepciones practicadas</h5></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Certificado</th>
                    <th>Tipo</th>
                    <th>Régimen</th>
                    <th>Jurisdicción</th>
                    <th class="text-end">Base</th>
                    <th class="text-end">Alícuota</th>
                    <th class="text-end">Importe</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($retencionesOrden as $ret): ?>
                <tr>
                    <td><strong><?= e($ret['numero_certificado'] ?? $ret['certificado_numero'] ?? '-') ?></strong></td>
                    <td>
                        <span class="badge bg-<?= ($ret['tipo'] ?? '') === 'PERCEPCION' ? 'info text-dark' : 'primary' ?>">
                            <?= e(($ret['tipo'] ?? '') === 'PERCEPCION' ? 'Percepción' : 'Retención') ?>
                        </span>
                    </td>
                    <td><?= e($ret['regimen_nombre'] ?? $ret['regimen_nombre_actual'] ?? $ret['regimen_codigo'] ?? '') ?></td>
                    <td><?= e($ret['jurisdiccion_nombre'] ?? '-') ?></td>
                    <td class="text-end"><?= number_format((float)$ret['base_imponible'], 2, ',', '.') ?></td>
                    <td class="text-end"><?= number_format((float)$ret['alicuota'], 2, ',', '.') ?>%</td>
                    <td class="text-end">$ <?= number_format((float)$ret['importe'], 2, ',', '.') ?></td>
                    <td>
                        <span class="badge bg-<?= ($ret['estado'] ?? '') === 'ANULADA' ? 'secondary' : 'success' ?>">
                            <?= e($ret['estado'] ?? 'EMITIDA') ?>
                        </span>
                    </td>
                    <td class="text-end">
                        <?php if (!empty($ret['certificado_id'])): ?>
                            <a href="<?= BASE_URL ?>/fiscal/certificado-pdf/<?= (int)$ret['certificado_id'] ?>" target="_blank" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-file-pdf"></i> PDF
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-file-earmark-text"></i> Datos de la orden</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Proveedor</small>
                        <strong><?= htmlspecialchars($orden['proveedor_nombre'] ?? 'N/D') ?></strong>
                        <?php if (!empty($orden['proveedor_cuit'])): ?>
                            <small class="text-muted d-block">CUIT: <?= htmlspecialchars($orden['proveedor_cuit']) ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Factura de compra</small>
                        <a href="<?= BASE_URL ?>/facturascompra/show/<?= (int)$orden['factura_compra_id'] ?>">
                            <?= htmlspecialchars(($orden['factura_tipo'] ?? '') !== '' ? $orden['factura_tipo'] . ' ' : '') ?><?= htmlspecialchars($orden['factura_numero'] ?? '') ?>
                        </a>
                        <small class="text-muted d-block">Fecha factura: <?= date('d/m/Y', strtotime($orden['fecha_factura'])) ?></small>
                        <?php $ivaFactura = (float)($orden['factura_iva'] ?? 0); ?>
                        <small class="text-muted d-block">
                            <?php if ($ivaFactura > 0.009): ?>
                                Discriminación: neto $ <?= number_format((float)($orden['factura_base'] ?? 0), 2, ',', '.') ?>
                                + IVA $ <?= number_format($ivaFactura, 2, ',', '.') ?>
                                = $ <?= number_format((float)($orden['factura_total'] ?? 0), 2, ',', '.') ?>
                            <?php else: ?>
                                Sin IVA discriminado (neto $ <?= number_format((float)($orden['factura_base'] ?? (float)($orden['factura_total'] ?? 0)), 2, ',', '.') ?>)
                            <?php endif; ?>
                        </small>
                    </div>
                    <?php if (!empty($orden['orden_compra_id'])): ?>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Orden de Compra</small>
                        <a href="<?= BASE_URL ?>/ordenescompra/show/<?= (int)$orden['orden_compra_id'] ?>">OC #<?= (int)$orden['orden_compra_id'] ?></a>
                    </div>
                    <?php endif; ?>

                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Monto</small>
                        <strong class="fs-5">$ <?= number_format((float)$orden['monto'], 2, ',', '.') ?></strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Medio de pago</small>
                        <strong><?= htmlspecialchars($orden['medio_pago']) ?></strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Fecha de la orden</small>
                        <strong><?= date('d/m/Y', strtotime($orden['fecha'])) ?></strong>
                    </div>

                    <?php if ($esPagada): ?>
                        <div class="col-md-4 mb-3">
                            <small class="text-muted d-block">Pagada el</small>
                            <strong><?= date('d/m/Y', strtotime($orden['fecha_pago'])) ?></strong>
                        </div>
                        <div class="col-md-4 mb-3">
                            <small class="text-muted d-block">Caja / Banco</small>
                            <strong><?= htmlspecialchars($orden['caja_nombre'] ?? '-') ?></strong>
                        </div>
                    <?php endif; ?>

                    <?php if ($esAprobada || $esPagada): ?>
                        <div class="col-md-4 mb-3">
                            <small class="text-muted d-block">Aprobada el</small>
                            <strong><?= !empty($orden['aprobada_at']) ? date('d/m/Y H:i', strtotime($orden['aprobada_at'])) : '-' ?></strong>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($orden['observaciones'])): ?>
                    <div class="col-12 mb-0">
                        <small class="text-muted d-block">Observaciones</small>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($orden['observaciones'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Impacto financiero</h5>
            </div>
            <div class="card-body">
                <?php if ($esBorrador): ?>
                    <p class="mb-0 small">La orden todavía no afecta caja ni contabilidad. Aprobala y luego pagala desde la caja/banco que corresponda.</p>
                <?php elseif ($esAprobada): ?>
                    <p class="mb-0 small">La orden está aprobada y reserva el saldo de la factura, pero <strong>el dinero todavía no salió de caja</strong>. Se debita al marcarla como pagada.</p>
                <?php elseif ($esPagada): ?>
                    <ul class="mb-0 small">
                        <li><strong>Debe:</strong> 2100 Cuentas Corrientes Proveedores</li>
                        <li><strong>Haber:</strong> Caja/Banco elegida</li>
                        <li>Egreso en <?= htmlspecialchars($orden['caja_nombre'] ?? 'la caja') ?> por $ <?= number_format((float)$orden['monto'], 2, ',', '.') ?></li>
                    </ul>
                <?php elseif ($esAnulada): ?>
                    <p class="mb-0 small">Orden anulada. Si estaba pagada, el asiento y el movimiento de caja fueron revertidos.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!$esAnulada): ?>
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-arrow-repeat"></i> Acciones</h5>
            </div>
            <div class="card-body d-grid gap-3">
                <?php if ($esBorrador): ?>
                    <form method="POST" action="<?= BASE_URL ?>/ordenespago/aprobar/<?= (int)$orden['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= Csrf::generate() ?>">
                        <button type="submit" class="btn btn-outline-warning w-100"
                                onclick="return confirm('¿Aprobar la orden de pago? Reserva el saldo de la factura.')">
                            <i class="bi bi-check2-circle"></i> Aprobar
                        </button>
                    </form>
                <?php endif; ?>

                <?php if ($esAprobada): ?>
                    <form method="POST" action="<?= BASE_URL ?>/ordenespago/pagar/<?= (int)$orden['id'] ?>" class="border rounded p-2">
                        <input type="hidden" name="csrf_token" value="<?= Csrf::generate() ?>">
                        <label class="form-label small fw-bold">Caja / Banco (origen) *</label>
                        <select name="caja_banco_id" class="form-select form-select-sm mb-2" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($cajas as $cb): ?>
                                <option value="<?= (int)$cb['id'] ?>">
                                    <?= htmlspecialchars($cb['nombre']) ?>
                                    (Saldo: $ <?= number_format((float)$cb['saldo_actual'], 2, ',', '.') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <label class="form-label small fw-bold">Fecha de pago</label>
                        <input type="date" name="fecha_pago" class="form-control form-control-sm mb-2" value="<?= date('Y-m-d') ?>">

                        <div class="border rounded p-2 mb-2 bg-light">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-bold">Retenciones / percepciones practicadas</span>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnAddRet"><i class="bi bi-plus-lg"></i> Agregar</button>
                            </div>
                            <div id="retRows"></div>
                            <div class="small text-end mt-1">
                                Total retenido: <strong id="retTotal">$ 0,00</strong><br>
                                Neto a pagar: <strong id="retNeto">$ <?= number_format((float)$orden['monto'], 2, ',', '.') ?></strong>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100"
                                onclick="return confirm('¿Registrar el pago? Se generará el egreso en caja y el asiento contable.')">
                            <i class="bi bi-cash-stack"></i> Marcar como pagada
                        </button>
                    </form>
                <?php endif; ?>

<?php if ($esAprobada): ?>
<script>
(function () {
    const regimenes = <?= json_encode($regimenesRetencion, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    const montoOrden = <?= (float)$orden['monto'] ?>;
    const cont = document.getElementById('retRows');
    const btn = document.getElementById('btnAddRet');
    if (!cont || !btn) return;
    let nextIdx = 0;
    const fmt = n => (parseFloat(n) || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function recalcular() {
        let total = 0;
        cont.querySelectorAll('.ret-row').forEach(row => {
            const imp = parseFloat(row.querySelector('.ret-importe').value) || 0;
            total += imp;
        });
        document.getElementById('retTotal').textContent = '$ ' + fmt(total);
        document.getElementById('retNeto').textContent = '$ ' + fmt(Math.max(0, montoOrden - total));
    }

    function agregarRow() {
        const i = nextIdx++;
        const div = document.createElement('div');
        div.className = 'ret-row border-top pt-1 mt-1';
        div.innerHTML = `
            <div class="row g-1 align-items-end">
                <div class="col-12">
                    <select name="retenciones[${i}][regimen_id]" class="form-select form-select-sm ret-regimen">
                        <option value="">Seleccione régimen...</option>
                        ${regimenes.map(r => `<option value="${r.id}" data-alicuota="${r.alicuota}" data-minimo="${r.minimo_no_imponible}" data-tipo="${r.tipo}">${escapeHtml(r.nombre)} (${escapeHtml(r.codigo)})</option>`).join('')}
                    </select>
                </div>
                <div class="col-4">
                    <label class="form-label small mb-0">Base</label>
                    <input type="number" step="0.01" min="0" name="retenciones[${i}][base_imponible]" class="form-control form-control-sm ret-base" value="${montoOrden}">
                </div>
                <div class="col-3">
                    <label class="form-label small mb-0">Alíc. %</label>
                    <input type="number" step="0.01" min="0" max="100" name="retenciones[${i}][alicuota]" class="form-control form-control-sm ret-ali" value="0">
                </div>
                <div class="col-4">
                    <label class="form-label small mb-0">Importe</label>
                    <input type="number" step="0.01" min="0" name="retenciones[${i}][importe]" class="form-control form-control-sm ret-importe" value="0">
                </div>
                <div class="col-1">
                    <button type="button" class="btn btn-sm btn-outline-danger btn-quitar-ret"><i class="bi bi-x"></i></button>
                </div>
            </div>`;
        cont.appendChild(div);
        const sel = div.querySelector('.ret-regimen');
        const base = div.querySelector('.ret-base');
        const ali = div.querySelector('.ret-ali');
        const imp = div.querySelector('.ret-importe');
        const calcular = () => {
            const regSel = sel.selectedOptions[0];
            const min = parseFloat(regSel?.dataset?.minimo || '0') || 0;
            const a = parseFloat(ali.value) || 0;
            const b = Math.max(0, (parseFloat(base.value) || 0) - min);
            const iVal = Math.round(b * a) / 100;
            imp.value = iVal.toFixed(2);
            recalcular();
        };
        sel.addEventListener('change', () => {
            const opt = sel.selectedOptions[0];
            if (opt && opt.dataset && opt.dataset.alicuota !== undefined) {
                ali.value = parseFloat(opt.dataset.alicuota) || 0;
            }
            calcular();
        });
        base.addEventListener('input', calcular);
        ali.addEventListener('input', calcular);
        imp.addEventListener('input', recalcular);
        div.querySelector('.btn-quitar-ret').addEventListener('click', () => { div.remove(); recalcular(); });
        recalcular();
    }
    function escapeHtml(v) {
        return String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
    }
    btn.addEventListener('click', agregarRow);
})();
</script>
<?php endif; ?>

<?php if ($esBorrador || $esAprobada || $esPagada): ?>
                    <form method="POST" action="<?= BASE_URL ?>/ordenespago/anular/<?= (int)$orden['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= Csrf::generate() ?>">
                        <button type="submit" class="btn btn-outline-danger w-100"
                                onclick="return confirm('¿Anular la orden de pago?<?= $esPagada ? ' Se revertirán el asiento y el movimiento de caja.' : '' ?>')">
                            <i class="bi bi-x-circle"></i> Anular
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
