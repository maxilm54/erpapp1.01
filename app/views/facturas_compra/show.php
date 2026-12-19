<?php
$factura = $factura ?? [];
$ordenesPago = $ordenesPago ?? [];

$estadoActual = $factura['estado'] ?? 'REGISTRADA';
$esAnulada = $estadoActual === 'ANULADA';
$esRegistrada = $estadoActual === 'REGISTRADA';
$saldo = (float)($factura['saldo'] ?? 0);
$tipoFiscal = ($factura['tipo_fiscal'] ?? '') !== '' ? $factura['tipo_fiscal'] . ' ' : '';
$claseFactura = strtoupper((string)($factura['clase_comprobante'] ?? 'FACTURA'));
$esNotaCompra = $claseFactura !== 'FACTURA';
$claseLabel = $claseFactura === 'NOTA_CREDITO' ? 'Nota de Crédito' : ($claseFactura === 'NOTA_DEBITO' ? 'Nota de Débito' : 'Factura');
$detalle = $detalle ?? [];
$tributos = $tributos ?? [];
?>

<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="<?= BASE_URL ?>/facturascompra" class="text-decoration-none">
        <i class="bi bi-arrow-left"></i> Volver a Facturas de Compra
    </a>
</div>

<div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
    <h3 class="mb-0"><i class="bi bi-receipt"></i> <?= e($claseLabel) ?> <?= htmlspecialchars($tipoFiscal) ?>Nº <?= htmlspecialchars($factura['numero']) ?></h3>
    <span class="badge <?= $esAnulada ? 'bg-secondary' : ($esNotaCompra ? 'bg-warning text-dark' : 'bg-success') ?> fs-6 align-middle">
        <?= htmlspecialchars(FacturaCompra::ESTADOS[$estadoActual] ?? $estadoActual) ?>
    </span>
    <?php if ($esRegistrada && !$esNotaCompra): ?>
        <a href="<?= BASE_URL ?>/facturascompra/create?original=<?= (int)$factura['id'] ?>&clase=NOTA_CREDITO" class="btn btn-sm btn-outline-warning">
            <i class="bi bi-arrow-return-left"></i> Nota de crédito
        </a>
        <a href="<?= BASE_URL ?>/facturascompra/create?original=<?= (int)$factura['id'] ?>&clase=NOTA_DEBITO" class="btn btn-sm btn-outline-info">
            <i class="bi bi-arrow-up-right"></i> Nota de débito
        </a>
    <?php endif; ?>
</div>

<?php if ($esAnulada): ?>
<div class="alert alert-secondary d-flex align-items-center gap-2">
    <i class="bi bi-info-circle-fill fs-5"></i>
    <div>Este comprobante está anulado: su asiento de compra fue revertido y no genera deuda.</div>
</div>
<?php endif; ?>

<?php if (!empty($factura['factura_original_id'])): ?>
<div class="alert alert-light border">
    Imputada a la factura original
    <a href="<?= BASE_URL ?>/facturascompra/show/<?= (int)$factura['factura_original_id'] ?>">
        <?= e(($factura['factura_original_tipo'] ?? '') . ' ' . ($factura['factura_original_numero'] ?? '')) ?>
    </a>
    <?php if (!empty($factura['factura_original_fecha'])): ?>del <?= date('d/m/Y', strtotime($factura['factura_original_fecha'])) ?><?php endif; ?>.
</div>
<?php endif; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-file-earmark-text"></i> Datos de la factura</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Proveedor</small>
                        <strong><?= htmlspecialchars($factura['proveedor_nombre'] ?? 'N/D') ?></strong>
                        <?php if (!empty($factura['proveedor_cuit'])): ?>
                            <small class="text-muted d-block">CUIT: <?= htmlspecialchars($factura['proveedor_cuit']) ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Orden(es) de Compra</small>
                        <?php $ocsFactura = $ocs ?? []; ?>
                        <?php if (!empty($ocsFactura)): ?>
                            <?php foreach ($ocsFactura as $ocF): ?>
                                <div>
                                    <a href="<?= BASE_URL ?>/ordenescompra/show/<?= (int)$ocF['oc_id'] ?>">OC #<?= (int)$ocF['oc_id'] ?></a>
                                    <small class="text-muted">(cubre $ <?= number_format((float)$ocF['monto_asignado'], 2, ',', '.') ?>)</small>
                                </div>
                            <?php endforeach; ?>
                        <?php elseif (!empty($factura['oc_id'])): ?>
                            <a href="<?= BASE_URL ?>/ordenescompra/show/<?= (int)$factura['oc_id'] ?>">OC #<?= (int)$factura['oc_id'] ?></a>
                        <?php else: ?>
                            <strong>Sin OC</strong>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Fecha de factura</small>
                        <strong><?= date('d/m/Y', strtotime($factura['fecha_factura'])) ?></strong>
                    </div>

                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Vencimiento</small>
                        <strong><?= !empty($factura['fecha_vencimiento']) ? date('d/m/Y', strtotime($factura['fecha_vencimiento'])) : '-' ?></strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Moneda</small>
                        <strong><?= htmlspecialchars(($factura['moneda_simbolo'] ?? '') . ' ' . ($factura['moneda_nombre'] ?? '')) ?></strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Registrada por</small>
                        <strong><?= e($factura['usuario_nombre'] ?? 'N/D') ?></strong>
                    </div>

                    <div class="col-md-3 mb-3">
                        <small class="text-muted d-block">Condición IVA proveedor</small>
                        <strong><?= e(Fiscal::nombreCondicion((int)($factura['condicion_iva_emisor_id'] ?? 0))) ?></strong>
                    </div>
                    <div class="col-md-3 mb-3">
                        <small class="text-muted d-block">Punto de venta - Número</small>
                        <strong><?= e(str_pad((string)($factura['punto_venta'] ?? 0), 4, '0', STR_PAD_LEFT) . '-' . ($factura['numero_comprobante'] ?? $factura['numero'] ?? '')) ?></strong>
                    </div>
                    <div class="col-md-3 mb-3">
                        <small class="text-muted d-block">CAE / CAEA</small>
                        <strong><?= e($factura['cae'] ?? '-') ?></strong>
                        <?php if (!empty($factura['cae_vencimiento'])): ?><small class="d-block text-muted">Vto: <?= e($factura['cae_vencimiento']) ?></small><?php endif; ?>
                    </div>
                    <div class="col-md-3 mb-3">
                        <small class="text-muted d-block">Código ARCA / clase</small>
                        <strong><?= e(($factura['codigo_afip'] ?? '-') . ' / ' . ($factura['clase_comprobante'] ?? 'FACTURA')) ?></strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Neto / base</small>
                        <strong>$ <?= number_format((float)$factura['monto_base'], 2, ',', '.') ?></strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">IVA</small>
                        <strong>$ <?= number_format((float)$factura['monto_iva'], 2, ',', '.') ?></strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Percepciones</small>
                        <strong>$ <?= number_format((float)($factura['percepcion_iva_ars'] ?? 0) + (float)($factura['percepcion_iibb_ars'] ?? 0), 2, ',', '.') ?></strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Total (<?= e($factura['moneda_codigo'] ?? 'ARS') ?>)</small>
                        <strong class="fs-5">$ <?= number_format((float)$factura['monto_total'], 2, ',', '.') ?></strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Total ARS</small>
                        <strong>$ <?= number_format((float)($factura['monto_total_ars'] ?? $factura['total_ars'] ?? 0), 2, ',', '.') ?></strong>
                    </div>
                    <div class="col-md-4 mb-3">
                        <small class="text-muted d-block">Fecha de registración</small>
                        <strong><?= e($factura['fecha_registracion'] ?? '') ?></strong>
                    </div>

                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block">Pagado (comprometido en órdenes de pago)</small>
                        <strong>$ <?= number_format((float)$factura['pagado_comprometido'], 2, ',', '.') ?></strong>
                    </div>
                    <div class="col-md-6 mb-3">
                        <small class="text-muted d-block">Saldo pendiente de pago</small>
                        <strong class="fs-5 <?= $saldo > 0 && $esRegistrada ? 'text-danger' : 'text-success' ?>">
                            $ <?= number_format($saldo, 2, ',', '.') ?>
                        </strong>
                    </div>

                    <?php if (!empty($factura['observaciones'])): ?>
                    <div class="col-12 mb-0">
                        <small class="text-muted d-block">Observaciones</small>
                        <p class="mb-0"><?= nl2br(htmlspecialchars($factura['observaciones'])) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($detalle)): ?>
        <div class="card mb-4">
            <div class="card-header"><h5 class="mb-0"><i class="bi bi-list-ul"></i> Detalle de conceptos</h5></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Descripción</th><th class="text-end">Cantidad</th><th class="text-end">P. Unitario</th>
                            <th>Alícuota</th><th>Tratamiento</th><th class="text-end">Neto ARS</th>
                            <th class="text-end">IVA ARS</th><th class="text-end">Total ARS</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($detalle as $d): ?>
                        <tr>
                            <td><?= e($d['descripcion'] ?? '') ?></td>
                            <td class="text-end"><?= number_format((float)$d['cantidad'], 3, ',', '.') ?></td>
                            <td class="text-end">$ <?= number_format((float)$d['precio_unitario'], 2, ',', '.') ?></td>
                            <td><?= number_format((float)$d['alicuota_iva'], 2, ',', '.') ?>%</td>
                            <td><?= e(Fiscal::descripcionTratamiento((string)($d['tratamiento_iva'] ?? 'GRAVADO'))) ?></td>
                            <td class="text-end">$ <?= number_format((float)$d['neto_ars'], 2, ',', '.') ?></td>
                            <td class="text-end">$ <?= number_format((float)$d['iva_ars'], 2, ',', '.') ?></td>
                            <td class="text-end">$ <?= number_format((float)$d['total_ars'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($tributos)): ?>
        <div class="card mb-4">
            <div class="card-header"><h5 class="mb-0"><i class="bi bi-percent"></i> Percepciones / tributos</h5></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Tributo</th><th>Base</th><th>Importe</th></tr></thead>
                    <tbody>
                    <?php foreach ($tributos as $t): ?>
                        <tr>
                            <td><?= e($t['tributo_nombre'] ?? $t['descripcion'] ?? '') ?></td>
                            <td>$ <?= number_format((float)$t['base_imponible'], 2, ',', '.') ?></td>
                            <td>$ <?= number_format((float)$t['importe'], 2, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-cash-coin"></i> Órdenes de pago</h5>
                <?php if ($esRegistrada && $saldo > 0): ?>
                    <a href="<?= BASE_URL ?>/ordenespago/create?factura=<?= (int)$factura['id'] ?>" class="btn btn-sm btn-success">
                        <i class="bi bi-plus-lg"></i> Nueva orden de pago
                    </a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (empty($ordenesPago)): ?>
                    <p class="text-muted mb-0">Todavía no hay órdenes de pago para esta factura.</p>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>Número</th>
                                <th>Fecha</th>
                                <th>Monto</th>
                                <th>Medio de pago</th>
                                <th>Estado</th>
                                <th class="text-center">Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($ordenesPago as $op): ?>
                            <?php
                                $badges = ['BORRADOR' => 'bg-secondary', 'APROBADA' => 'bg-warning text-dark', 'PAGADA' => 'bg-success', 'ANULADA' => 'bg-danger'];
                                $badgeOp = $badges[$op['estado']] ?? 'bg-secondary';
                            ?>
                            <tr>
                                <td>OP-<?= str_pad((string)$op['numero'], 6, '0', STR_PAD_LEFT) ?></td>
                                <td><?= date('d/m/Y', strtotime($op['fecha'])) ?></td>
                                <td>$ <?= number_format((float)$op['monto'], 2, ',', '.') ?></td>
                                <td><?= htmlspecialchars($op['medio_pago']) ?></td>
                                <td><span class="badge <?= e($badgeOp) ?>"><?= htmlspecialchars(OrdenPago::ESTADOS[$op['estado']] ?? $op['estado']) ?></span></td>
                                <td class="text-center">
                                    <a href="<?= BASE_URL ?>/ordenespago/show/<?= (int)$op['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Impacto financiero</h5>
            </div>
            <div class="card-body">
                <p class="mb-2">Al registrar la factura se generó el asiento de compra:</p>
                <ul class="mb-2 small">
                    <li><strong>Debe:</strong> Proveedores (gasto de compra)<?= (float)$factura['monto_iva'] > 0 ? ' + IVA' : '' ?></li>
                    <li><strong>Haber:</strong> 2100 Cuentas Corrientes Proveedores</li>
                </ul>
                <p class="mb-0 small text-muted">La caja no se movió: el dinero sale cuando la orden de pago se marca como pagada.</p>
            </div>
        </div>

        <?php if ($esRegistrada): ?>
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-arrow-repeat"></i> Acciones</h5>
            </div>
            <div class="card-body d-grid gap-2">
                <?php if ($saldo > 0): ?>
                    <a href="<?= BASE_URL ?>/ordenespago/create?factura=<?= (int)$factura['id'] ?>" class="btn btn-success">
                        <i class="bi bi-cash-coin"></i> Generar orden de pago
                    </a>
                <?php endif; ?>
                <form method="POST" action="<?= BASE_URL ?>/facturascompra/anular/<?= (int)$factura['id'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= Csrf::generate() ?>">
                    <button type="submit" class="btn btn-outline-danger w-100"
                            onclick="return confirm('¿Anular la factura? Se revertirá su asiento de compra. No debe tener órdenes de pago activas.')">
                        <i class="bi bi-x-circle"></i> Anular factura
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
