<?php
require_once BASE_PATH . '/app/helpers/FiscalVenta.php';
$fiscalResumenModulo = $fiscalResumenModulo ?? null;
$fiscalResumenDocId = (int)($fiscalResumenDocId ?? 0);
$fiscalResumenTributos = ($fiscalResumenModulo && $fiscalResumenDocId > 0)
    ? FiscalVenta::tributosDeDocumento($fiscalResumenModulo, $fiscalResumenDocId)
    : [];
if (!empty($fiscalResumenTributos)):
    $fiscalResumenTotalArs = '0';
    $fiscalResumenTotalUsd = '0';
    $fiscalResumenIncluidos = 0;
    foreach ($fiscalResumenTributos as $t) {
        if (strtoupper((string)($t['modo'] ?? 'AGREGAR')) === 'INCLUIDO') {
            $fiscalResumenIncluidos++;
            continue;
        }
        $fiscalResumenTotalArs = bcadd($fiscalResumenTotalArs, (string)($t['importe_ars'] ?? '0'), 2);
        $fiscalResumenTotalUsd = bcadd($fiscalResumenTotalUsd, (string)($t['importe_usd'] ?? '0'), 2);
    }
?>
<div class="card mb-3">
    <div class="card-header">
        <h6 class="mb-0"><i class="bi bi-receipt"></i> Impuestos y tributos del comprobante</h6>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead class="table-light">
                <tr>
                    <th>Impuesto / tributo</th>
                    <th>Tipo</th>
                    <th>Ámbito</th>
                    <th class="text-end">Base imponible ARS</th>
                    <th class="text-end">Alícuota</th>
                    <th>Modo</th>
                    <th class="text-end">Importe ARS</th>
                    <th class="text-end">Importe USD</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($fiscalResumenTributos as $t): ?>
                <?php $modo = strtoupper((string)($t['modo'] ?? 'AGREGAR')); ?>
                <tr class="<?= $modo === 'INCLUIDO' ? 'text-muted' : '' ?>">
                    <td><?= e($t['descripcion'] ?? '') ?></td>
                    <td><span class="badge bg-secondary"><?= e($t['tipo'] ?? '') ?></span></td>
                    <td><?= e($t['ambito'] ?? '') ?></td>
                    <td class="text-end"><?= money($t['base_imponible'] ?? 0, 'ARS') ?></td>
                    <td class="text-end"><?= number_format((float)($t['alicuota'] ?? 0), 2, ',', '.') ?>%</td>
                    <td>
                        <?php if ($modo === 'INCLUIDO'): ?>
                            <span class="badge bg-info text-dark">Incluido en el precio (informativo)</span>
                        <?php else: ?>
                            <span class="badge bg-success">Agregado al total</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end"><?= money($t['importe_ars'] ?? 0, 'ARS') ?></td>
                    <td class="text-end"><?= money($t['importe_usd'] ?? 0, 'USD') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr class="fw-bold">
                    <td colspan="6" class="text-end">Total impuestos agregados</td>
                    <td class="text-end"><?= money($fiscalResumenTotalArs, 'ARS') ?></td>
                    <td class="text-end"><?= money($fiscalResumenTotalUsd, 'USD') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php if ($fiscalResumenIncluidos > 0): ?>
        <div class="card-footer small text-muted">
            Los tributos marcados como incluidos son informativos y no se suman nuevamente al total.
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>
