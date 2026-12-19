<?php
$compras = $compras ?? [];
$ventas = $ventas ?? [];
$totalNeto = 0;
$totalIva = 0;
$totalPercep = 0;
$totalVentas = 0;
foreach ($ventas as $v) {
    $totalNeto += (float)($v['neto_ars'] ?? 0);
    $totalIva += (float)($v['iva_ars'] ?? 0);
    $totalPercep += (float)($v['percepciones_ars'] ?? 0);
    $totalVentas += (float)($v['total_ars'] ?? 0);
}
$totalBaseCompras = 0;
$totalIvaCompras = 0;
$totalCompras = 0;
foreach ($compras as $c) {
    $totalBaseCompras += (float)($c['monto_base_ars'] ?? 0);
    $totalIvaCompras += (float)($c['monto_iva_ars'] ?? 0);
    $totalCompras += (float)($c['monto_total_ars'] ?? 0);
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-journal-check"></i> Libro IVA</h4>
        <small class="text-muted">Ventas fiscales emitidas y compras registradas. Importes en ARS.</small>
    </div>
    <a href="<?= BASE_URL ?>/contabilidad/impuestos" class="btn btn-outline-secondary btn-sm">Volver</a>
</div>

<form method="GET" action="<?= BASE_URL ?>/contabilidad/libro-iva" class="card card-body mb-3">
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

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white fw-bold"><i class="bi bi-arrow-down-circle"></i> IVA Ventas</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Fecha</th><th>Comprobante</th><th>Cliente</th><th>Moneda</th>
                    <th class="text-end">Neto</th><th class="text-end">IVA</th>
                    <th class="text-end">Percepciones</th><th class="text-end">Total ARS</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($ventas)): ?>
                <tr><td colspan="8" class="text-center text-muted py-3">Sin comprobantes fiscales de venta emitidos en el periodo.</td></tr>
            <?php else: ?>
                <?php foreach ($ventas as $v): ?>
                    <tr>
                        <td><?= e($v['fecha']) ?></td>
                        <td>
                            <?= e(($v['letra'] ?? '') . ' ' . str_pad((string)($v['punto_venta'] ?? 0), 4, '0', STR_PAD_LEFT) . '-' . str_pad((string)($v['numero'] ?? 0), 8, '0', STR_PAD_LEFT)) ?>
                        </td>
                        <td><?= e($v['cliente'] ?? '-') ?></td>
                        <td><?= e($v['moneda_codigo'] ?? 'ARS') ?></td>
                        <td class="text-end"><?= money($v['neto_ars'] ?? 0, 'ARS') ?></td>
                        <td class="text-end"><?= money($v['iva_ars'] ?? 0, 'ARS') ?></td>
                        <td class="text-end"><?= money($v['percepciones_ars'] ?? 0, 'ARS') ?></td>
                        <td class="text-end fw-bold"><?= money($v['total_ars'] ?? 0, 'ARS') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="4" class="text-end">Totales</td>
                    <td class="text-end"><?= money($totalNeto, 'ARS') ?></td>
                    <td class="text-end"><?= money($totalIva, 'ARS') ?></td>
                    <td class="text-end"><?= money($totalPercep, 'ARS') ?></td>
                    <td class="text-end"><?= money($totalVentas, 'ARS') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white fw-bold"><i class="bi bi-arrow-up-circle"></i> IVA Compras</div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Fecha</th><th>Tipo</th><th>Numero</th><th>Proveedor</th><th>Moneda</th>
                    <th class="text-end">Neto</th><th class="text-end">IVA</th><th class="text-end">Total ARS</th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($compras)): ?>
                <tr><td colspan="8" class="text-center text-muted py-3">Sin facturas de compra registradas en el periodo.</td></tr>
            <?php else: ?>
                <?php foreach ($compras as $c): ?>
                    <tr>
                        <td><?= e($c['fecha_factura']) ?></td>
                        <td><?= e($c['tipo_fiscal'] ?? '-') ?></td>
                        <td><?= e($c['numero']) ?></td>
                        <td><?= e($c['proveedor'] ?? '-') ?></td>
                        <td><?= e($c['moneda_codigo'] ?? 'ARS') ?></td>
                        <td class="text-end"><?= money($c['monto_base_ars'] ?? 0, 'ARS') ?></td>
                        <td class="text-end"><?= money($c['monto_iva_ars'] ?? 0, 'ARS') ?></td>
                        <td class="text-end fw-bold"><?= money($c['monto_total_ars'] ?? 0, 'ARS') ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="table-light fw-bold">
                    <td colspan="5" class="text-end">Totales</td>
                    <td class="text-end"><?= money($totalBaseCompras, 'ARS') ?></td>
                    <td class="text-end"><?= money($totalIvaCompras, 'ARS') ?></td>
                    <td class="text-end"><?= money($totalCompras, 'ARS') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>