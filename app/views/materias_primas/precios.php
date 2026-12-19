<?php
$items = $items ?? [];
$cot = $cotizacionActual ?? ['valor' => '1', 'fuente' => 'Actual'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-tags"></i> Precios de Materias Primas</h4>
        <small class="text-muted">Actualizá los precios sin registrar una compra. El equivalente ARS/USD se recalcula al guardar.</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/materiasprimas" class="btn btn-outline-secondary btn-sm">Volver al ABM</a>
    </div>
</div>

<div class="alert alert-light border d-flex flex-wrap gap-3 align-items-center">
    <span><i class="bi bi-currency-dollar"></i> Cotización actual: <strong><?= fx($cot['valor'] ?? 1) ?></strong></span>
    <span class="small text-muted">Fuente: <?= e($cot['fuente'] ?? 'Actual') ?> (<?= e($cot['origen_dato'] ?? 'API') ?>)</span>
</div>

<form method="GET" action="<?= BASE_URL ?>/materiasprimas/precios" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label">Buscar</label>
            <input type="text" name="q" class="form-control" value="<?= e($buscar ?? '') ?>" placeholder="Nombre o SKU">
        </div>
        <div class="col-md-2">
            <button class="btn btn-outline-primary w-100">Buscar</button>
        </div>
    </div>
</form>

<form method="POST" action="<?= BASE_URL ?>/materiasprimas/precios-update">
    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Ajuste masivo (%)</label>
                    <input type="number" step="0.01" name="ajuste_pct" class="form-control" value="0">
                </div>
                <div class="col-md-9">
                    <div class="form-text mb-0">
                        Se aplica sobre el precio que cargues en cada fila. Ejemplo: 10 = +10%, -5 = -5%.
                        Si lo dejás en 0, se guarda el precio tal como está.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Materia prima</th>
                        <th>SKU</th>
                        <th class="text-end">Precio actual</th>
                        <th class="text-end">Equiv. ARS</th>
                        <th class="text-end">Equiv. USD</th>
                        <th width="110">Moneda</th>
                        <th width="110">IVA</th>
                        <th width="170">Nuevo precio</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-3">No hay materias primas activas.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $mp): ?>
                        <?php
                        $id = (int)$mp['id'];
                        $moneda = strtoupper((string)($mp['moneda_precio_codigo'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
                        ?>
                        <tr>
                            <td><?= e($mp['nombre']) ?></td>
                            <td><code><?= e($mp['sku']) ?></code></td>
                            <td class="text-end"><?= money($mp['precio_actual'], $moneda) ?></td>
                            <td class="text-end"><?= money($mp['precio_actual_ars'] ?? 0, 'ARS') ?></td>
                            <td class="text-end"><?= money($mp['precio_actual_usd'] ?? 0, 'USD') ?></td>
                            <td>
                                <select name="precios[<?= (int)$id ?>][moneda]" class="form-select form-select-sm">
                                    <option value="ARS" <?= $moneda !== 'USD' ? 'selected' : '' ?>>$ ARS</option>
                                    <option value="USD" <?= $moneda === 'USD' ? 'selected' : '' ?>>US$ USD</option>
                                </select>
                            </td>
                            <td>
                                <?php $aliMp = (float)($mp['alicuota_iva'] ?? 21); ?>
                                <select name="precios[<?= (int)$id ?>][alicuota_iva]" class="form-select form-select-sm">
                                    <?php foreach ([21 => '21%', 10.5 => '10,5%', 27 => '27%', 5 => '5%', 2.5 => '2,5%', 0 => '0%'] as $ali => $label): ?>
                                        <option value="<?= e((string)$ali) ?>" <?= abs($aliMp - (float)$ali) < 0.001 ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php $tratMp = strtoupper((string)($mp['tratamiento_iva'] ?? 'GRAVADO')); ?>
                                <select name="precios[<?= (int)$id ?>][tratamiento_iva]" class="form-select form-select-sm mt-1" title="Tratamiento IVA">
                                    <?php foreach (['GRAVADO' => 'Gravado', 'EXENTO' => 'Exento', 'NO_GRAVADO' => 'No gravado', 'EXPORTACION' => 'Exportación'] as $clave => $label): ?>
                                        <option value="<?= e($clave) ?>" <?= $tratMp === $clave ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <input type="number" step="0.001" min="0" class="form-control form-control-sm"
                                       name="precios[<?= (int)$id ?>][precio]" value="<?= e((string)$mp['precio_actual']) ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex gap-2 mt-3">
        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar precios</button>
        <a href="<?= BASE_URL ?>/materiasprimas" class="btn btn-secondary">Cancelar</a>
    </div>
</form>