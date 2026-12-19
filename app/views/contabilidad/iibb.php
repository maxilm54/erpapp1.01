<?php
$ventas = $ventas ?? [];
$compras = $compras ?? [];
$totalVentas = 0;
$totalCompras = 0;
foreach ($ventas as $v) { $totalVentas += (float)$v['total_ars']; }
foreach ($compras as $c) { $totalCompras += (float)$c['total_ars']; }
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-geo-alt"></i> IIBB por jurisdicción</h4>
        <small class="text-muted">Ventas fiscales y compras registradas agrupadas por jurisdicción del cliente/proveedor.</small>
    </div>
    <a href="<?= BASE_URL ?>/contabilidad/libro-iva" class="btn btn-outline-secondary btn-sm">Libro IVA</a>
</div>

<form method="GET" action="<?= BASE_URL ?>/contabilidad/iibb" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Desde</label>
            <input type="date" name="desde" class="form-control" value="<?= e($desde) ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Hasta</label>
            <input type="date" name="hasta" class="form-control" value="<?= e($hasta) ?>" required>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100">Filtrar</button>
        </div>
    </div>
</form>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Ventas por jurisdicción</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Jurisdicción</th><th class="text-end">Comprobantes</th><th class="text-end">Total ARS</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($ventas)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">Sin ventas fiscales en el periodo.</td></tr>
                    <?php else: ?>
                        <?php foreach ($ventas as $v): ?>
                            <tr>
                                <td><?= e($v['jurisdiccion']) ?></td>
                                <td class="text-end"><?= (int)$v['cantidad'] ?></td>
                                <td class="text-end"><?= money($v['total_ars'], 'ARS') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td colspan="2" class="text-end">Total</td>
                            <td class="text-end"><?= money($totalVentas, 'ARS') ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Compras por jurisdicción</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Jurisdicción</th><th class="text-end">Facturas</th><th class="text-end">Total ARS</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($compras)): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">Sin compras registradas en el periodo.</td></tr>
                    <?php else: ?>
                        <?php foreach ($compras as $c): ?>
                            <tr>
                                <td><?= e($c['jurisdiccion']) ?></td>
                                <td class="text-end"><?= (int)$c['cantidad'] ?></td>
                                <td class="text-end"><?= money($c['total_ars'], 'ARS') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-light fw-bold">
                            <td colspan="2" class="text-end">Total</td>
                            <td class="text-end"><?= money($totalCompras, 'ARS') ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>