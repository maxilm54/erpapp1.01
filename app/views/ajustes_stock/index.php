<?php
$filtros = $filtros ?? [
    'buscar' => '', 'origen' => '', 'tipo' => '',
    'fecha_desde' => '', 'fecha_hasta' => '',
];
$origenes = $origenes ?? [];
$tipos = $tipos ?? [];
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Historial de Movimientos de Stock</h1>
    <span class="badge bg-secondary fs-6"><?= count($ajustes) ?> movimiento(s)</span>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="get" action="<?= BASE_URL ?>/ajustesstock" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label mb-0 small">Buscar</label>
                <input type="text" name="buscar" class="form-control form-control-sm"
                       placeholder="Producto, MP, SKU, serie, lote, referencia, motivo..."
                       value="<?= e($filtros['buscar']) ?>">
            </div>
            <div class="col-auto">
                <label class="form-label mb-0 small">Origen</label>
                <select name="origen" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <?php foreach ($origenes as $origen): ?>
                        <option value="<?= e($origen) ?>" <?= $filtros['origen'] === $origen ? 'selected' : '' ?>>
                            <?= e($origen) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label mb-0 small">Tipo</label>
                <select name="tipo" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    <?php foreach ($tipos as $tipo): ?>
                        <option value="<?= e($tipo) ?>" <?= $filtros['tipo'] === $tipo ? 'selected' : '' ?>>
                            <?= e($tipo) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label mb-0 small">Desde</label>
                <input type="date" name="fecha_desde" class="form-control form-control-sm" value="<?= e($filtros['fecha_desde']) ?>">
            </div>
            <div class="col-auto">
                <label class="form-label mb-0 small">Hasta</label>
                <input type="date" name="fecha_hasta" class="form-control form-control-sm" value="<?= e($filtros['fecha_hasta']) ?>">
            </div>
            <div class="col-auto">
                <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Filtrar</button>
                <a href="<?= BASE_URL ?>/ajustesstock" class="btn btn-secondary btn-sm">Limpiar</a>
            </div>
        </form>
    </div>
</div>

<div class="table-responsive table-scroll mt-3">
    <table class="table table-striped table-bordered table-hover table-sm align-middle">
        <thead class="table-dark">
            <tr>
                <th>Fecha</th>
                <th>Origen</th>
                <th>Tipo</th>
                <th>Referencia</th>
                <th>Item</th>
                <th class="text-end">Cantidad</th>
                <th>Depósito</th>
                <th>Lote</th>
                <th style="min-width: 180px;">Serie</th>
                <th>Vencimiento</th>
                <th>Usuario</th>
                <th>Motivo</th>
                <th>Obs</th>
            </tr>
        </thead>
        <tbody class="table-group-divider">
            <?php if (empty($ajustes)): ?>
                <tr>
                    <td colspan="13" class="text-center text-muted py-4">
                        No hay movimientos que coincidan con los filtros.
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($ajustes as $a): ?>
                    <?php
                        $esProducto = !empty($a['producto']);
                        $itemNombre = $a['producto'] ?? $a['materia_prima'] ?? '—';
                        $descripcionItem = $esProducto ? 'Producto' : (!empty($a['materia_prima']) ? 'M. Prima' : '');
                        $serie = trim((string)($a['series'] ?? ''));
                    ?>
                    <tr>
                        <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($a['created_at'])) ?></td>
                        <td><span class="badge bg-secondary"><?= e($a['origen']) ?></span></td>
                        <td><?= e($a['tipo']) ?></td>
                        <td><?= !empty($a['referencia_id']) ? (int)$a['referencia_id'] : '—' ?></td>
                        <td>
                            <?php if ($descripcionItem !== ''): ?>
                                <span class="badge bg-<?= $esProducto ? 'info text-dark' : 'warning text-dark' ?>"><?= e($descripcionItem) ?></span>
                            <?php endif; ?>
                            <?= e($itemNombre) ?>
                            <?php $skuItem = $a['producto_sku'] ?? $a['materia_prima_sku'] ?? ''; ?>
                            <?php if ($skuItem !== ''): ?>
                                <small class="text-muted">(<?= e($skuItem) ?>)</small>
                            <?php endif; ?>
                        </td>
                        <td class="text-end fw-bold"><?= number_format((float)$a['cantidad'], 3, ',', '.') ?></td>
                        <td><?= !empty($a['deposito']) ? e($a['deposito']) : '—' ?></td>
                        <td><?= !empty($a['codigo_lote']) ? e($a['codigo_lote']) : '—' ?></td>
                        <td>
                            <?php if ($serie !== ''): ?>
                                <span class="small" title="<?= e($serie) ?>"><?= e($serie) ?></span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td><?= !empty($a['fecha_vencimiento']) ? e($a['fecha_vencimiento']) : '—' ?></td>
                        <td><?= e($a['usuario']) ?></td>
                        <td><?= !empty($a['motivo']) ? e($a['motivo']) : '—' ?></td>
                        <td><?= !empty($a['observaciones']) ? e($a['observaciones']) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
