<h1>Stock de Productos</h1>

<form method="GET" action="<?= BASE_URL ?>/stock/productos" class="row g-2 mb-3 align-items-end">
    <div class="col-md-4">
        <label class="form-label mb-1">Buscar</label>
        <input type="search" name="q" class="form-control" value="<?= e($buscar) ?>"
               placeholder="SKU o nombre del producto">
    </div>
    <div class="col-md-3">
        <label class="form-label mb-1">Depósito</label>
        <select name="deposito_id" class="form-select" onchange="this.form.submit()">
            <option value="">Todos los depósitos</option>
            <?php foreach ($depositos as $d): ?>
            <option value="<?= e($d['id']) ?>" <?= ($deposito_id == $d['id']) ? 'selected' : '' ?>>
                <?= e($d['nombre']) ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label mb-1">Mostrar</label>
        <select name="ver_todos" class="form-select" onchange="this.form.submit()">
            <option value="0" <?= !$ver_todos ? 'selected' : '' ?>>Solo con stock</option>
            <option value="1" <?= $ver_todos ? 'selected' : '' ?>>Ver todos</option>
        </select>
    </div>
    <div class="col-md-2">
        <button class="btn btn-primary w-100"><i class="bi bi-search"></i> Filtrar</button>
    </div>
</form>

<div class="table-scroll mt-3">
    <table class="table table-bordered table-hover">
        <thead>
            <tr>
                <th>SKU</th>
                <th>Producto</th>
                <th class="text-center">Stock</th>
                <th class="text-center">Stock Mínimo</th>
                <th class="text-center">Stock Máximo</th>
                <th class="text-center">Estado</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($stock)): ?>
            <tr>
                <td colspan="6" class="text-center text-muted py-4">
                    No hay productos con stock para los filtros seleccionados.
                </td>
            </tr>
            <?php endif; ?>
            <?php foreach ($stock as $p): ?>
            <?php
                $badgeClass = match($p['estado'] ?? 'normal') {
                    'critico' => 'bg-danger',
                    'bajo' => 'bg-warning text-dark',
                    'alto' => 'bg-primary',
                    default => 'bg-success'
                };
            ?>
            <tr>
                <td><?= htmlspecialchars($p['sku']) ?></td>
                <td><?= htmlspecialchars($p['nombre']) ?></td>
                <td class="text-center"><?= number_format($p['stock'], 2, ',', '.') ?></td>
                <td class="text-center"><?= number_format($p['stock_minimo'], 2, ',', '.') ?></td>
                <td class="text-center"><?= number_format($p['stock_maximo'], 2, ',', '.') ?></td>
                <td class="text-center">
                    <span class="badge <?= e($badgeClass) ?>"><?= e(strtoupper($p['estado'] ?? 'NORMAL')) ?></span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<hr>
<a href="<?= BASE_URL ?>ajustesstock" class="btn btn-primary">Volver</a>