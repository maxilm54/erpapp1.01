<?php
$esBase = (int)($lista['es_base'] ?? 0) === 1;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">
        <i class="bi bi-tags"></i> <?= htmlspecialchars($lista['nombre']) ?>
        <?php if ($esBase): ?>
            <span class="badge bg-dark align-middle">Lista Base</span>
        <?php endif; ?>
    </h3>
    <a href="<?= BASE_URL ?>/listasprecios" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
</div>

<?php if ($esBase): ?>
    <div class="alert alert-secondary">
        <i class="bi bi-info-circle"></i>
        Los precios de la <strong>Lista Base</strong> son el <strong>precio de venta del producto</strong>.
        Al guardar cambios acá se actualiza el precio del producto en su ficha.
    </div>
<?php elseif ((float)($lista['ajuste_porcentaje'] ?? 0) != 0): ?>
    <div class="alert alert-info py-2 small">
        <i class="bi bi-percent"></i>
        Ajuste inicial sobre el precio base:
        <strong><?= ((float)$lista['ajuste_porcentaje'] > 0 ? '+' : '') . number_format((float)$lista['ajuste_porcentaje'], 2, ',', '.') ?>%</strong>.
        Los precios actuales ya incluyen ese ajuste y se pueden editar a mano o importar desde Excel.
    </div>
<?php endif; ?>

<div class="card mb-3 border-success">
    <div class="card-header bg-success-subtle py-2">
        <strong><i class="bi bi-file-earmark-excel"></i> Importar / exportar precios</strong>
    </div>
    <div class="card-body py-2">
        <div class="d-flex flex-wrap gap-2 mb-2">
            <a href="<?= BASE_URL ?>/listasprecios/exportar-xlsx/<?= (int)$lista['id'] ?>"
               class="btn btn-sm btn-outline-success">
                <i class="bi bi-file-earmark-excel"></i> Exportar XLSX
            </a>
            <a href="<?= BASE_URL ?>/listasprecios/exportar-pdf/<?= (int)$lista['id'] ?>"
               class="btn btn-sm btn-outline-danger" target="_blank" rel="noopener">
                <i class="bi bi-file-earmark-pdf"></i> Exportar PDF
            </a>
        </div>

        <form method="POST" action="<?= BASE_URL ?>/listasprecios/importar/<?= (int)$lista['id'] ?>"
              enctype="multipart/form-data" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
            <div class="col-md-7">
                <label class="form-label small mb-1">Importar XLSX</label>
                <input type="file" name="archivo" accept=".xlsx" class="form-control form-control-sm" required>
            </div>
            <div class="col-md-3">
                <button class="btn btn-sm btn-success w-100">
                    <i class="bi bi-upload"></i> Importar precios
                </button>
            </div>
        </form>

        <div class="form-text mt-2">
            Exportá el XLSX, editá la columna <strong>Precio</strong> y volvé a importarlo.
            Se actualizan solo los SKU incluidos en el archivo. Los SKU inexistentes o precios inválidos se informan al finalizar.
        </div>
    </div>
</div>

<form method="POST" action="<?= BASE_URL ?>/listasprecios/update/<?= (int)$lista['id'] ?>">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-md-6">
                    <label class="form-label">Nombre de la lista</label>
                    <input type="text" name="nombre" class="form-control" maxlength="100" required
                           value="<?= htmlspecialchars($lista['nombre']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Buscar producto</label>
                    <input type="text" id="filtro_productos" class="form-control"
                           placeholder="Filtrar por nombre o SKU..." autocomplete="off">
                </div>
            </div>
        </div>
    </div>

    <div class="table-scroll table-responsive">
        <table class="table table-bordered table-hover align-middle" id="tabla_precios">
            <thead class="table-dark">
                <tr>
                    <th>Producto</th>
                    <th>SKU</th>
                    <th class="text-end" width="180">Precio del producto</th>
                    <th class="text-end" width="200">Precio en esta lista</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($productos)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted">No hay productos activos.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($productos as $producto): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($producto['nombre']) ?>
                            <?php if (!$esBase && $producto['precio_lista'] === null): ?>
                                <span class="badge bg-warning text-dark" title="Todavía no tiene precio propio en esta lista">
                                    usa el precio del producto
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($producto['sku']) ?></td>
                        <td class="text-end">$ <?= number_format((float)$producto['precio_venta'], 2, ',', '.') ?></td>
                        <td class="text-end">
                            <input type="number" step="0.01" min="0" class="form-control text-end"
                                   name="precios[<?= (int)$producto['id'] ?>]"
                                   value="<?= htmlspecialchars((string)$producto['precio']) ?>">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="mt-3 mb-4">
        <button class="btn btn-success"><i class="bi bi-save"></i> Guardar precios</button>
        <a href="<?= BASE_URL ?>/listasprecios" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php if (!$esBase): ?>
    <form method="POST" action="<?= BASE_URL ?>/listasprecios/delete/<?= (int)$lista['id'] ?>"
          onsubmit="return confirm('¿Dar de baja esta lista de precios? Los presupuestos ya hechos conservan sus precios.');">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
        <button class="btn btn-outline-danger btn-sm">
            <i class="bi bi-trash"></i> Dar de baja la lista
        </button>
    </form>
<?php endif; ?>

<script>
document.getElementById('filtro_productos').addEventListener('input', function () {
    const q = this.value.toLowerCase().trim();
    document.querySelectorAll('#tabla_precios tbody tr').forEach(function (fila) {
        fila.style.display = fila.textContent.toLowerCase().includes(q) ? '' : 'none';
    });
});
</script>
