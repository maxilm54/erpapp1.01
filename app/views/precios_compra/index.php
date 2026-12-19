<?php
$productos = $productos ?? [];
$materias = $materias ?? [];
$proveedores = $proveedores ?? [];
$cot = $cotizacionActual ?? ['valor' => '1', 'fuente' => 'Actual'];
$opcionesIva = [21 => '21%', 10.5 => '10,5%', 27 => '27%', 5 => '5%', 2.5 => '2,5%', 0 => '0%'];
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-cash-stack"></i> Precios de compra</h4>
        <small class="text-muted">
            Precio de compra de productos y materias primas, con moneda, IVA y proveedor prioritario opcional.
        </small>
    </div>
    <a href="<?= BASE_URL ?>/ordenescompra/create" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-plus-lg"></i> Nueva OC
    </a>
</div>

<div class="alert alert-light border d-flex flex-wrap gap-3 align-items-center">
    <span><i class="bi bi-currency-dollar"></i> Cotización actual: <strong><?= fx($cot['valor'] ?? 1) ?></strong></span>
    <span class="small text-muted">Fuente: <?= e($cot['fuente'] ?? 'Actual') ?> (<?= e($cot['origen_dato'] ?? 'API') ?>)</span>
</div>

<form method="GET" action="<?= BASE_URL ?>/precioscompra" class="card card-body mb-3">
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

<ul class="nav nav-tabs mb-3" id="tabsPreciosCompra" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="tab-productos" data-bs-toggle="tab" data-bs-target="#pane-productos" type="button" role="tab">
            <i class="bi bi-box-seam"></i> Productos (<?= count($productos) ?>)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-materias" data-bs-toggle="tab" data-bs-target="#pane-materias" type="button" role="tab">
            <i class="bi bi-bricks"></i> Materias primas (<?= count($materias) ?>)
        </button>
    </li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="pane-productos" role="tabpanel">
        <form method="POST" action="<?= BASE_URL ?>/precioscompra/guardar-productos">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <div class="card shadow-sm">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Producto</th>
                                <th>SKU</th>
                                <th class="text-end">Precio actual</th>
                                <th class="text-end">Equiv. ARS</th>
                                <th class="text-end">Equiv. USD</th>
                                <th width="110">Moneda</th>
                                <th width="110">IVA</th>
                                <th width="220">Proveedor prioritario</th>
                                <th width="150">Nuevo precio compra</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($productos)): ?>
                            <tr><td colspan="9" class="text-center text-muted py-3">No hay productos activos.</td></tr>
                        <?php else: ?>
                            <?php foreach ($productos as $p): ?>
                                <?php
                                $id = (int)$p['id'];
                                $moneda = strtoupper((string)($p['moneda_compra'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
                                $ali = (float)($p['alicuota_iva'] ?? 21);
                                $prov = (int)($p['proveedor_prioritario_id'] ?? 0);
                                ?>
                                <tr>
                                    <td><?= e($p['nombre']) ?></td>
                                    <td><code><?= e($p['sku']) ?></code></td>
                                    <td class="text-end"><?= money($p['precio_compra'] ?? 0, $moneda) ?></td>
                                    <td class="text-end"><?= money($p['precio_compra_ars'] ?? 0, 'ARS') ?></td>
                                    <td class="text-end"><?= money($p['precio_compra_usd'] ?? 0, 'USD') ?></td>
                                    <td>
                                        <select name="productos[<?= (int)$id ?>][moneda_codigo]" class="form-select form-select-sm">
                                            <option value="ARS" <?= $moneda !== 'USD' ? 'selected' : '' ?>>$ ARS</option>
                                            <option value="USD" <?= $moneda === 'USD' ? 'selected' : '' ?>>US$ USD</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="productos[<?= (int)$id ?>][alicuota_iva]" class="form-select form-select-sm">
                                            <?php foreach ($opcionesIva as $valor => $label): ?>
                                                <option value="<?= e((string)$valor) ?>" <?= abs($ali - (float)$valor) < 0.001 ? 'selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="productos[<?= (int)$id ?>][proveedor_id]" class="form-select form-select-sm">
                                            <option value="">Sin proveedor prioritario</option>
                                            <?php foreach ($proveedores as $pr): ?>
                                                <option value="<?= (int)$pr['id'] ?>" <?= $prov === (int)$pr['id'] ? 'selected' : '' ?>>
                                                    <?= e($pr['razon_social']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" class="form-control form-control-sm"
                                               name="productos[<?= (int)$id ?>][precio_compra]"
                                               value="<?= e((string)($p['precio_compra'] ?? 0)) ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar precios de productos</button>
            </div>
        </form>
    </div>

    <div class="tab-pane fade" id="pane-materias" role="tabpanel">
        <form method="POST" action="<?= BASE_URL ?>/precioscompra/guardar-materias">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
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
                                <th width="220">Proveedor prioritario</th>
                                <th width="150">Nuevo precio compra</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($materias)): ?>
                            <tr><td colspan="9" class="text-center text-muted py-3">No hay materias primas activas.</td></tr>
                        <?php else: ?>
                            <?php foreach ($materias as $mp): ?>
                                <?php
                                $id = (int)$mp['id'];
                                $moneda = strtoupper((string)($mp['moneda_compra'] ?? 'ARS')) === 'USD' ? 'USD' : 'ARS';
                                $ali = (float)($mp['alicuota_iva'] ?? 21);
                                $prov = (int)($mp['proveedor_prioritario_id'] ?? 0);
                                ?>
                                <tr>
                                    <td><?= e($mp['nombre']) ?></td>
                                    <td><code><?= e($mp['sku']) ?></code></td>
                                    <td class="text-end"><?= money($mp['precio_compra'] ?? 0, $moneda) ?></td>
                                    <td class="text-end"><?= money($mp['precio_actual_ars'] ?? 0, 'ARS') ?></td>
                                    <td class="text-end"><?= money($mp['precio_actual_usd'] ?? 0, 'USD') ?></td>
                                    <td>
                                        <select name="materias[<?= (int)$id ?>][moneda_codigo]" class="form-select form-select-sm">
                                            <option value="ARS" <?= $moneda !== 'USD' ? 'selected' : '' ?>>$ ARS</option>
                                            <option value="USD" <?= $moneda === 'USD' ? 'selected' : '' ?>>US$ USD</option>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="materias[<?= (int)$id ?>][alicuota_iva]" class="form-select form-select-sm">
                                            <?php foreach ($opcionesIva as $valor => $label): ?>
                                                <option value="<?= e((string)$valor) ?>" <?= abs($ali - (float)$valor) < 0.001 ? 'selected' : '' ?>><?= e($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="materias[<?= (int)$id ?>][proveedor_id]" class="form-select form-select-sm">
                                            <option value="">Sin proveedor prioritario</option>
                                            <?php foreach ($proveedores as $pr): ?>
                                                <option value="<?= (int)$pr['id'] ?>" <?= $prov === (int)$pr['id'] ? 'selected' : '' ?>>
                                                    <?= e($pr['razon_social']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="0.001" min="0" class="form-control form-control-sm"
                                               name="materias[<?= (int)$id ?>][precio_compra]"
                                               value="<?= e((string)($mp['precio_compra'] ?? 0)) ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar precios de materias primas</button>
            </div>
        </form>
    </div>
</div>
