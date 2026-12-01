<h1>Recetas de Producción</h1>

<a href="<?= BASE_URL ?>/recetas/create" class="btn btn-success mb-3">
    Nueva Receta
</a>
<div class="table-scroll mt-3">
    <table class="table table-bordered">
        <thead>
            <tr>
                <th>#</th>
                <th>Producto</th>
                <th>Receta</th>
                <th>Insumos</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recetas as $r): ?>
            <tr>
                <td><?= e($r['id']) ?></td>
                <td>
                    <?= htmlspecialchars($r['producto']) ?>
                    <?php if (empty($r['producto_id'])): ?>
                        <span class="badge bg-info text-dark">Ítem libre</span>
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($r['nombre']) ?></td>
                <td><?= htmlspecialchars($r['mat_prim']) ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/recetas/show/<?= htmlspecialchars($r['id']) ?>"
                    class="btn btn-primary btn-sm">
                    Ver
                    </a>
                    <form method="POST" action="<?= BASE_URL ?>/recetas/inactivar/<?= e($r['id']) ?>" class="d-inline"
                          onsubmit="return confirm('¿Estás seguro de que deseas inactivar esta receta?')">
                        <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                        <button type="submit" class="btn btn-warning btn-sm">Inactivar</button>
                    </form>
                </td>
            </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>