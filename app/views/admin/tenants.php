<div class="d-flex justify-content-between mb-3">
    <h3>Empresas (Tenants)</h3>
    <a href="<?= BASE_URL ?>/admin/create" class="btn btn-primary">
        Nueva Empresa
    </a>
</div>

<div class="table-responsive mt-3">
<table class="table table-striped table-hover">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Base de Datos</th>
            <th>Host</th>
            <th>Estado</th>
            <th>MFA</th>
            <th>Creado</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($tenants as $t): ?>
        <tr>
            <td><?= e($t['id']) ?></td>
            <td><?= htmlspecialchars($t['nombre']) ?></td>
            <td><code><?= htmlspecialchars($t['dbname']) ?></code></td>
            <td><?= htmlspecialchars($t['host']) ?></td>
            <td>
                <?php if ($t['activo']): ?>
                    <span class="badge bg-success">Activo</span>
                <?php else: ?>
                    <span class="badge bg-secondary">Inactivo</span>
                <?php endif; ?>
            </td>
            <td>
                <?php if ((int)($t['mfa_habilitado'] ?? 1) === 1): ?>
                    <span class="badge bg-success"><i class="bi bi-shield-lock"></i> Activo</span>
                <?php else: ?>
                    <span class="badge bg-secondary"><i class="bi bi-shield-slash"></i> Inactivo</span>
                <?php endif; ?>
            </td>
            <td><?= e($t['created_at']) ?></td>
            <td>
                <a class="btn btn-sm btn-outline-secondary"
                   href="<?= BASE_URL ?>/admin/show/<?= e($t['id']) ?>">
                   <i class="bi bi-eye"></i> Ver
                </a>
                <a class="btn btn-sm btn-info"
                   href="<?= BASE_URL ?>/admin/users/<?= e($t['id']) ?>">
                   <i class="bi bi-people"></i>
                </a>
                <a class="btn btn-sm btn-warning"
                   href="<?= BASE_URL ?>/admin/edit/<?= e($t['id']) ?>">
                   <i class="bi bi-pencil"></i>
                </a>
                <form method="POST" action="<?= BASE_URL ?>/admin/toggle-mfa/<?= e($t['id']) ?>" class="d-inline"
                      onsubmit="return confirm('¿Activar o desactivar MFA para esta empresa?')">
                    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                    <input type="hidden" name="volver" value="tenants">
                    <button type="submit" class="btn btn-sm <?= (int)($t['mfa_habilitado'] ?? 1) === 1 ? 'btn-outline-success' : 'btn-outline-secondary' ?>"
                            title="Activar / desactivar MFA">
                        <i class="bi bi-shield-lock"></i>
                    </button>
                </form>
                <form method="POST" action="<?= BASE_URL ?>/admin/delete/<?= e($t['id']) ?>" class="d-inline"
                      onsubmit="return confirm('¿Eliminar este tenant? Se eliminarán también las asociaciones de usuarios.')">
                    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                    <button type="submit" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($tenants)): ?>
        <tr>
            <td colspan="8" class="text-center text-muted">
                No hay empresas (tenants) registradas.
            </td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>
