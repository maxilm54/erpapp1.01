<?php
$c = $cobranza ?? [];
$pagos = $c['pagos'] ?? [];
$aplicaciones = $c['aplicaciones'] ?? [];
$anulada = ($c['estado'] ?? '') === 'ANULADA';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-cash-coin"></i> Cobranza <?= e($c['numero_formateado'] ?? numero_comprobante('COBRANZA', (int)($c['numero'] ?? 0), (int)($c['punto_venta'] ?? 0))) ?></h4>
        <small class="text-muted">
            <?= e($c['cliente'] ?? '') ?> · <?= e(date('d/m/Y', strtotime((string)($c['fecha'] ?? 'now')))) ?>
        </small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/cobranzas/pdf/<?= (int)($c['id'] ?? 0) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-file-pdf"></i> PDF
        </a>
        <a href="<?= BASE_URL ?>/cobranzas" class="btn btn-outline-secondary btn-sm">Volver</a>
        <?php if (!$anulada): ?>
            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalAnular">
                <i class="bi bi-x-circle"></i> Anular
            </button>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Estado</div>
            <span class="badge <?= $anulada ? 'bg-danger' : 'bg-success' ?> fs-6"><?= e($c['estado'] ?? '') ?></span>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Cobrado</div>
            <div class="fw-bold"><?= money($c['total_ars'] ?? 0, 'ARS') ?></div>
            <div class="fw-bold"><?= money($c['total_usd'] ?? 0, 'USD') ?></div>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100"><div class="card-body">
            <div class="text-muted small">Aplicado</div>
            <div class="fw-bold"><?= money($c['total_aplicado_ars'] ?? 0, 'ARS') ?></div>
            <div class="fw-bold"><?= money($c['total_aplicado_usd'] ?? 0, 'USD') ?></div>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card shadow-sm h-100 border-success"><div class="card-body">
            <div class="text-muted small">Saldo a favor</div>
            <div class="fw-bold text-success"><?= money($c['saldo_favor_ars'] ?? 0, 'ARS') ?></div>
            <div class="fw-bold text-success"><?= money($c['saldo_favor_usd'] ?? 0, 'USD') ?></div>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold"><i class="bi bi-wallet2"></i> Pagos y cheques</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th><th>Medio</th><th>Moneda</th><th class="text-end">Monto</th><th>Cheque</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($pagos)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Sin pagos.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pagos as $p): ?>
                            <tr>
                                <td><?= (int)$p['id'] ?></td>
                                <td>
                                    <?= e($p['medio_pago']) ?>
                                    <?php if (!empty($p['anulado'])): ?><span class="badge bg-danger">Anulado</span><?php endif; ?>
                                </td>
                                <td><?= e($p['moneda_codigo'] ?? 'ARS') ?></td>
                                <td class="text-end"><?= money($p['monto'], $p['moneda_codigo'] ?? 'ARS') ?></td>
                                <td>
                                    <?php if (!empty($p['cheque_numero'])): ?>
                                        <div class="small">
                                            <strong><?= e($p['cheque_banco']) ?></strong> Nº <?= e($p['cheque_numero']) ?><br>
                                            Vence: <?= e($p['cheque_vencimiento'] ?? '-') ?><br>
                                            <span class="badge bg-secondary"><?= e($p['cheque_estado'] ?? '') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold"><i class="bi bi-list-check"></i> Aplicacion a deudas</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Tipo</th><th>Remito</th><th>Moneda</th><th class="text-end">Aplicado</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($aplicaciones)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">Sin aplicaciones.</td></tr>
                    <?php else: ?>
                        <?php foreach ($aplicaciones as $a): ?>
                            <tr class="<?= $a['tipo'] === 'SALDO_FAVOR' ? 'table-success' : '' ?>">
                                <td>
                                    <?php if ($a['tipo'] === 'SALDO_FAVOR'): ?>
                                        <span class="badge bg-success">Saldo a favor</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Remito</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= !empty($a['remito_id']) ? '#' . (int)$a['remito_id'] : '-' ?></td>
                                <td><?= e($a['moneda_codigo']) ?></td>
                                <td class="text-end"><?= money($a['monto'], $a['moneda_codigo']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($c['observaciones'])): ?>
    <div class="alert alert-light border mt-3"><strong>Observaciones:</strong> <?= e($c['observaciones']) ?></div>
<?php endif; ?>

<?php if ($anulada): ?>
    <div class="alert alert-danger mt-3">
        Anulada el <?= e($c['anulada_at'] ?? '') ?>. Motivo: <?= e($c['motivo_anulacion'] ?? '') ?>
    </div>
<?php else: ?>
    <div class="modal fade" id="modalAnular" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="<?= BASE_URL ?>/cobranzas/anular/<?= (int)($c['id'] ?? 0) ?>" class="modal-content">
                <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                <div class="modal-header">
                    <h5 class="modal-title">Anular cobranza <?= e($c['numero_formateado'] ?? numero_comprobante('COBRANZA', (int)($c['numero'] ?? 0), (int)($c['punto_venta'] ?? 0))) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-danger">Se revertiran los pagos, cheques, caja/banco y asientos. Indique el motivo.</p>
                    <textarea name="motivo" class="form-control" rows="3" required></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Anular</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>