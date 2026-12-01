<h3><?= e($title) ?></h3>

<a href="<?= BASE_URL ?>/depositos/create" class="btn btn-primary mb-3">Nuevo Depósito</a>

<table class="table table-bordered">
    <thead class="table-dark">
        <tr>
            <th>#</th>
            <th>Nombre</th>
            <th>Descripción</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($depositos)): ?>
        <tr><td colspan="4" class="text-center">No hay depósitos registrados</td></tr>
        <?php else: ?>
        <?php foreach ($depositos as $d): ?>
        <tr>
            <td><?= e($d['id']) ?></td>
            <td>
                <?= htmlspecialchars($d['nombre']) ?>
                <?php if (!empty($d['es_sobrante'])): ?>
                    <span class="badge bg-info text-dark">MP sobrante</span>
                <?php endif; ?>
                <?php if (!empty($d['es_transito'])): ?>
                    <span class="badge bg-secondary">En tránsito</span>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($d['descripcion'] ?? '') ?></td>
            <td>
                <a href="<?= BASE_URL ?>/depositos/edit/<?= e($d['id']) ?>" class="btn btn-sm btn-warning">Editar</a>
                <form method="POST" action="<?= BASE_URL ?>/depositos/delete/<?= e($d['id']) ?>" class="d-inline"
                      onsubmit="return confirm('¿Desactivar este depósito?')">
                    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                    <button type="submit" class="btn btn-sm btn-danger">Desactivar</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>