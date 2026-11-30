<div class="d-flex justify-content-between align-items-center mb-3">
    <h3><i class="bi bi-shield-lock"></i> Roles y permisos</h3>
    <div>
        <a href="<?= BASE_URL ?>/roles/create" class="btn btn-success">
            <i class="bi bi-plus-lg"></i> Nuevo rol
        </a>
        <a href="<?= BASE_URL ?>/empresa/users" class="btn btn-secondary">
            <i class="bi bi-people"></i> Usuarios
        </a>
    </div>
</div>

<div class="alert alert-info">
    <i class="bi bi-info-circle"></i>
    El rol <strong>Administrador</strong> es inmutable y solo lo asigna el proveedor desde el panel superadmin.
    Los roles de sistema se pueden editar, pero no eliminar.
</div>

<div class="card">
    <div class="card-body">
        <table class="table table-hover align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Nombre</th>
                    <th>Clave</th>
                    <th>Tipo</th>
                    <th>Usuarios</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roles as $rol): ?>
                <tr>
                    <td><?= e($rol['nombre']) ?></td>
                    <td><code><?= e($rol['clave']) ?></code></td>
                    <td>
                        <?php if ((int)$rol['es_sistema'] === 1): ?>
                            <span class="badge bg-secondary">Sistema</span>
                        <?php else: ?>
                            <span class="badge bg-primary">Custom</span>
                        <?php endif; ?>
                    </td>
                    <td><?= (int)($rol['usuarios'] ?? 0) ?></td>
                    <td>
                        <?php if ((int)$rol['activo'] === 1): ?>
                            <span class="badge bg-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="<?= BASE_URL ?>/roles/edit/<?= (int)$rol['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <?php if ((int)$rol['es_sistema'] === 0 && (int)($rol['usuarios'] ?? 0) === 0): ?>
                        <form method="POST" action="<?= BASE_URL ?>/roles/delete/<?= (int)$rol['id'] ?>" class="d-inline"
                              onsubmit="return confirm('¿Eliminar este rol?')">
                            <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Eliminar">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
