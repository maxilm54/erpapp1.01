<?php $cobranzas = $cobranzas ?? []; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-cash-coin"></i> Cobranzas</h4>
        <small class="text-muted">Pagos y cheques aplicados a una o varias deudas. El excedente queda a favor del cliente.</small>
    </div>
    <a href="<?= BASE_URL ?>/cobranzas/create" class="btn btn-success">
        <i class="bi bi-plus-lg"></i> Nueva Cobranza
    </a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th class="text-end">Cobrado ARS</th>
                    <th class="text-end">Cobrado USD</th>
                    <th class="text-end">Aplicado ARS</th>
                    <th class="text-end">Saldo a favor</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($cobranzas)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No hay cobranzas registradas.</td></tr>
            <?php else: ?>
                <?php foreach ($cobranzas as $c): ?>
                    <tr>
                        <td><?= e($c['numero_formateado'] ?? numero_comprobante('COBRANZA', (int)$c['numero'], (int)($c['punto_venta'] ?? 0))) ?></td>
                        <td><?= e(date('d/m/Y', strtotime((string)$c['fecha']))) ?></td>
                        <td><?= e($c['cliente']) ?></td>
                        <td class="text-end"><?= money($c['total_ars'], 'ARS') ?></td>
                        <td class="text-end"><?= money($c['total_usd'], 'USD') ?></td>
                        <td class="text-end"><?= money($c['total_aplicado_ars'], 'ARS') ?></td>
                        <td class="text-end">
                            <?php if ((float)$c['saldo_favor_ars'] > 0 || (float)$c['saldo_favor_usd'] > 0): ?>
                                <?= money_both($c['saldo_favor_ars'], $c['saldo_favor_usd']) ?>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $c['estado'] === 'ANULADA' ? 'bg-danger' : 'bg-success' ?>">
                                <?= e($c['estado']) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="<?= BASE_URL ?>/cobranzas/show/<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary">
                                Ver
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>