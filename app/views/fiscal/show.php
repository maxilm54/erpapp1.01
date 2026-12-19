<?php
$c = $comprobante ?? [];
$detalle = $detalle ?? [];
$tributos = $tributos ?? [];
$notas = $notas ?? [];
$csrf = $csrf ?? Csrf::generate();
$saldoNotaCredito = (float)($saldoNotaCredito ?? 0);
$letra = (string)($c['letra'] ?? '');
$totalIva = (float)($c['iva_21'] ?? 0) + (float)($c['iva_105'] ?? 0) + (float)($c['iva_27'] ?? 0) + (float)($c['iva_5'] ?? 0) + (float)($c['iva_25'] ?? 0);
$leyendas = Fiscal::leyendas($letra, (int)($c['condicion_iva_receptor_id'] ?? 0), (int)($c['condicion_iva_emisor_id'] ?? 0));
$estado = (string)($c['estado'] ?? '');
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
    <div>
        <h4 class="mb-0">
            <i class="bi bi-receipt"></i>
            <?= e($c['tipo_nombre'] ?: (($c['clase'] ?? '') . ' ' . $letra)) ?>
            <?= e(str_pad((string)($c['punto_venta'] ?? 0), 4, '0', STR_PAD_LEFT) . '-' . str_pad((string)($c['numero'] ?? 0), 8, '0', STR_PAD_LEFT)) ?>
        </h4>
        <div class="mt-1">
            <?php if ($estado === 'EMITIDO'): ?>
                <span class="badge bg-success">EMITIDO / AUTORIZADO</span>
            <?php elseif ($estado === 'PENDIENTE'): ?>
                <span class="badge bg-warning text-dark">PENDIENTE DE CAE</span>
            <?php elseif ($estado === 'RECHAZADO'): ?>
                <span class="badge bg-danger">RECHAZADO</span>
            <?php else: ?>
                <span class="badge bg-secondary"><?= e($estado) ?></span>
            <?php endif; ?>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= BASE_URL ?>/fiscal/pdf/<?= (int)$c['id'] ?>" target="_blank" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-pdf"></i> PDF</a>
        <?php if ($c['clase'] === 'FACTURA' && $estado === 'EMITIDO'): ?>
            <a href="<?= BASE_URL ?>/fiscal/create?comprobante_asociado_id=<?= (int)$c['id'] ?>&clase=NOTA_CREDITO" class="btn btn-outline-warning btn-sm">
                <i class="bi bi-arrow-return-left"></i> Nota de crédito
            </a>
            <a href="<?= BASE_URL ?>/fiscal/create?comprobante_asociado_id=<?= (int)$c['id'] ?>&clase=NOTA_DEBITO" class="btn btn-outline-info btn-sm">
                <i class="bi bi-arrow-up-right"></i> Nota de débito
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/fiscal" class="btn btn-secondary btn-sm">Volver</a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-3">
            <div class="card-header bg-primary text-white"><h6 class="mb-0">Emisor (snapshot)</h6></div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr><th style="width:150px;">Razón social</th><td><?= e($c['razon_social_emisor'] ?? '') ?></td></tr>
                    <tr><th>CUIT</th><td><?= e($c['cuit_emisor'] ?? '') ?></td></tr>
                    <tr><th>Domicilio</th><td><?= e($c['domicilio_emisor'] ?? '') ?></td></tr>
                    <tr><th>Condición IVA</th><td><?= e(Fiscal::nombreCondicion((int)($c['condicion_iva_emisor_id'] ?? 0))) ?></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card mb-3">
            <div class="card-header bg-secondary text-white"><h6 class="mb-0">Receptor (snapshot)</h6></div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr><th style="width:150px;">Razón social</th><td><?= e($c['razon_social_receptor'] ?? $c['cliente'] ?? '') ?></td></tr>
                    <tr><th><?= e(Fiscal::nombreTipoDocumento((int)($c['doc_tipo_receptor'] ?? 0))) ?></th><td><?= e(($c['doc_numero_receptor'] ?? '') ?: '-') ?></td></tr>
                    <tr><th>Domicilio</th><td><?= e($c['domicilio_receptor'] ?? '') ?></td></tr>
                    <tr><th>Condición IVA</th><td><?= e(Fiscal::nombreCondicion((int)($c['condicion_iva_receptor_id'] ?? 0))) ?></td></tr>
                    <tr><th>Ingresos Brutos</th><td><?= e($c['ingresos_brutos_receptor'] ?? '-') ?></td></tr>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h6 class="mb-0">Datos del comprobante</h6></div>
    <div class="card-body">
        <div class="row g-3 small">
            <div class="col-md-3"><strong>Fecha:</strong> <?= e($c['fecha'] ?? '') ?></div>
            <div class="col-md-3"><strong>Clase / Letra / Código ARCA:</strong> <?= e(($c['clase'] ?? '') . ' ' . $letra . ' / ' . ($c['codigo_afip'] ?? '')) ?></div>
            <div class="col-md-3"><strong>Concepto:</strong> <?= e((string)($c['concepto'] ?? 1)) ?></div>
            <div class="col-md-3"><strong>Moneda:</strong> <?= e($c['moneda_codigo'] ?? 'ARS') ?> (cot. <?= e((string)($c['cotizacion'] ?? 1)) ?>)</div>
            <div class="col-md-3"><strong>CAE / CAEA:</strong> <?= e($c['cae'] ?? '-') ?></div>
            <div class="col-md-3"><strong>Vto. CAE:</strong> <?= e($c['cae_vencimiento'] ?? '-') ?></div>
            <div class="col-md-3"><strong>Origen:</strong> <?= e($c['origen_modulo'] ?? 'Manual') ?><?= !empty($c['origen_id']) ? ' #' . (int)$c['origen_id'] : '' ?></div>
            <div class="col-md-3"><strong>Usuario:</strong> <?= e($c['usuario_nombre'] ?? '-') ?></div>
            <?php if (!empty($c['motivo'])): ?>
                <div class="col-md-12"><strong>Motivo:</strong> <?= e($c['motivo']) ?></div>
            <?php endif; ?>
            <?php if (!empty($c['observaciones'])): ?>
                <div class="col-md-12"><strong>Observaciones:</strong> <?= e($c['observaciones']) ?></div>
            <?php endif; ?>
            <?php if (!empty($c['comprobante_asociado_id'])): ?>
                <div class="col-md-12">
                    <strong>Comprobante asociado:</strong>
                    <a href="<?= BASE_URL ?>/fiscal/show/<?= (int)$c['comprobante_asociado_id'] ?>">
                        <?= e(($c['asociado_letra'] ?? '') . ' ' . str_pad((string)($c['asociado_pv'] ?? 0), 4, '0', STR_PAD_LEFT) . '-' . str_pad((string)($c['asociado_numero'] ?? 0), 8, '0', STR_PAD_LEFT)) ?>
                    </a>
                </div>
            <?php endif; ?>
            <?php foreach ($leyendas as $leyenda): ?>
                <div class="col-md-12 text-muted"><em><?= e($leyenda) ?></em></div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h6 class="mb-0">Detalle</h6></div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Descripción</th>
                    <th class="text-end">Cantidad</th>
                    <th class="text-end">P. Unitario</th>
                    <th>Alíc. IVA</th>
                    <th>Tratamiento</th>
                    <th class="text-end">Neto</th>
                    <th class="text-end">IVA</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($detalle)): ?>
                <tr><td colspan="8" class="text-center text-muted py-3">Sin detalle.</td></tr>
            <?php else: ?>
                <?php foreach ($detalle as $d): ?>
                    <tr>
                        <td><?= e($d['descripcion'] ?? '') ?></td>
                        <td class="text-end"><?= number_format((float)($d['cantidad'] ?? 0), 3, ',', '.') ?></td>
                        <td class="text-end"><?= money($d['precio_unitario'] ?? 0, $c['moneda_codigo'] ?? 'ARS') ?></td>
                        <td><?= number_format((float)($d['alicuota_iva'] ?? 0), 2, ',', '.') ?>%</td>
                        <td><?= e(Fiscal::descripcionTratamiento((string)($d['tratamiento_iva'] ?? 'GRAVADO'))) ?></td>
                        <td class="text-end"><?= money($d['neto_ars'] ?? 0, 'ARS') ?></td>
                        <td class="text-end"><?= money($d['iva_ars'] ?? 0, 'ARS') ?></td>
                        <td class="text-end"><?= money($d['total_ars'] ?? 0, 'ARS') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-3">
            <div class="card-header"><h6 class="mb-0">Resumen impositivo</h6></div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr><td>Neto gravado</td><td class="text-end"><?= money($c['neto_gravado'] ?? 0, $c['moneda_codigo'] ?? 'ARS') ?></td></tr>
                    <tr><td>No gravado</td><td class="text-end"><?= money($c['neto_no_gravado'] ?? 0, $c['moneda_codigo'] ?? 'ARS') ?></td></tr>
                    <tr><td>Exento</td><td class="text-end"><?= money($c['exento'] ?? 0, $c['moneda_codigo'] ?? 'ARS') ?></td></tr>
                    <?php if ((float)($c['iva_21'] ?? 0) != 0): ?><tr><td>IVA 21%</td><td class="text-end"><?= money($c['iva_21'], $c['moneda_codigo'] ?? 'ARS') ?></td></tr><?php endif; ?>
                    <?php if ((float)($c['iva_105'] ?? 0) != 0): ?><tr><td>IVA 10,5%</td><td class="text-end"><?= money($c['iva_105'], $c['moneda_codigo'] ?? 'ARS') ?></td></tr><?php endif; ?>
                    <?php if ((float)($c['iva_27'] ?? 0) != 0): ?><tr><td>IVA 27%</td><td class="text-end"><?= money($c['iva_27'], $c['moneda_codigo'] ?? 'ARS') ?></td></tr><?php endif; ?>
                    <?php if ((float)($c['iva_5'] ?? 0) != 0): ?><tr><td>IVA 5%</td><td class="text-end"><?= money($c['iva_5'], $c['moneda_codigo'] ?? 'ARS') ?></td></tr><?php endif; ?>
                    <?php if ((float)($c['iva_25'] ?? 0) != 0): ?><tr><td>IVA 2,5%</td><td class="text-end"><?= money($c['iva_25'], $c['moneda_codigo'] ?? 'ARS') ?></td></tr><?php endif; ?>
                    <tr><td>Percepciones / otros tributos</td><td class="text-end"><?= money($c['percepciones'] ?? 0, $c['moneda_codigo'] ?? 'ARS') ?></td></tr>
                    <tr class="fw-bold"><td>Total</td><td class="text-end"><?= money($c['total'] ?? 0, $c['moneda_codigo'] ?? 'ARS') ?></td></tr>
                    <tr><td>Total ARS</td><td class="text-end"><?= money($c['total_ars'] ?? 0, 'ARS') ?></td></tr>
                    <?php if (($c['moneda_codigo'] ?? 'ARS') === 'USD'): ?>
                        <tr><td>Total USD</td><td class="text-end"><?= money($c['total_usd'] ?? 0, 'USD') ?></td></tr>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <?php if (!empty($tributos)): ?>
            <div class="card mb-3">
                <div class="card-header"><h6 class="mb-0">Tributos / percepciones</h6></div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Tributo</th><th>Jurisdicción</th><th class="text-end">Base</th><th class="text-end">Alíc.</th><th class="text-end">Importe ARS</th></tr></thead>
                        <tbody>
                        <?php foreach ($tributos as $t): ?>
                            <tr>
                                <td><?= e($t['tributo_nombre'] ?? $t['descripcion'] ?? '') ?></td>
                                <td><?= e($t['jurisdiccion_nombre'] ?? '-') ?></td>
                                <td class="text-end"><?= money($t['base_imponible'] ?? 0, $c['moneda_codigo'] ?? 'ARS') ?></td>
                                <td class="text-end"><?= number_format((float)($t['alicuota'] ?? 0), 2, ',', '.') ?>%</td>
                                <td class="text-end"><?= money($t['importe_ars'] ?? 0, 'ARS') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($estado === 'PENDIENTE' || $estado === 'RECHAZADO'): ?>
            <div class="card mb-3">
                <div class="card-header bg-warning-subtle"><h6 class="mb-0">Obtener CAE</h6></div>
                <div class="card-body">
                    <form method="POST" action="<?= BASE_URL ?>/fiscal/solicitarCae/<?= (int)$c['id'] ?>" class="mb-3">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <button class="btn btn-primary btn-sm"><i class="bi bi-cloud-arrow-up"></i> Solicitar CAE a ARCA (WSFEv1)</button>
                    </form>
                    <hr>
                    <form method="POST" action="<?= BASE_URL ?>/fiscal/registrarCae/<?= (int)$c['id'] ?>" class="row g-2 align-items-end">
                        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                        <div class="col-md-5">
                            <label class="form-label small">CAE / CAEA (14 dígitos)</label>
                            <input type="text" name="cae" class="form-control form-control-sm" maxlength="14" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small">Vencimiento CAE</label>
                            <input type="date" name="cae_vencimiento" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3">
                            <button class="btn btn-outline-success btn-sm w-100"><i class="bi bi-check2"></i> Registrar CAE</button>
                        </div>
                        <div class="col-12 form-text">Use esta opción solo con el CAE/CAEA efectivamente otorgado por ARCA. El comprobante pasa a EMITIDO y entra en el Libro IVA.</div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($c['clase'] === 'FACTURA' && $estado === 'EMITIDO'): ?>
            <div class="alert alert-light border">
                <strong>Saldo disponible para notas de crédito:</strong> <?= money($saldoNotaCredito, 'ARS') ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($notas)): ?>
    <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0">Comprobantes asociados</h6></div>
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Tipo</th><th>Número</th><th>Fecha</th><th class="text-end">Total ARS</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($notas as $n): ?>
                    <tr>
                        <td><?= e($n['tipo_nombre'] ?? '') ?></td>
                        <td><?= e(str_pad((string)$n['punto_venta'], 4, '0', STR_PAD_LEFT) . '-' . str_pad((string)$n['numero'], 8, '0', STR_PAD_LEFT)) ?></td>
                        <td><?= e($n['fecha']) ?></td>
                        <td class="text-end"><?= money($n['total_ars'] ?? 0, 'ARS') ?></td>
                        <td><?= e($n['estado']) ?></td>
                        <td><a href="<?= BASE_URL ?>/fiscal/show/<?= (int)$n['id'] ?>" class="btn btn-sm btn-outline-primary">Ver</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
