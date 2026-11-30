<div class="d-flex justify-content-between mb-3">
    <h3><i class="bi bi-people"></i> Usuarios de: <?= e($tenant['nombre']) ?></h3>
    <div>
        <a href="<?= BASE_URL ?>/empresa/create-user" class="btn btn-success">
            <i class="bi bi-person-plus"></i> Nuevo Usuario
        </a>
        <a href="<?= BASE_URL ?>/empresa" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <?php if (empty($tenantUsers)): ?>
            <p class="text-muted">No hay usuarios en esta empresa.</p>
        <?php else: ?>
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th class="text-end">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tenantUsers as $u): ?>
                <tr>
                    <td><?= e($u['id']) ?></td>
                    <td><?= e($u['nombre']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td>
                        <?php
                        $claveRol = strtoupper((string)($u['rol_clave'] ?? $u['rol']));
                        $nombreRol = $roles[$claveRol] ?? ucfirst(strtolower($claveRol));
                        ?>
                        <?php if ($claveRol === 'ADMIN'): ?>
                            <span class="badge bg-warning text-dark"><?= e($nombreRol) ?></span>
                        <?php elseif ($claveRol === 'USUARIO'): ?>
                            <span class="badge bg-primary"><?= e($nombreRol) ?></span>
                        <?php elseif ($claveRol === 'GERENTE_FINANCIERO'): ?>
                            <span class="badge bg-info"><?= e($nombreRol) ?></span>
                        <?php elseif ($claveRol === 'VISITOR'): ?>
                            <span class="badge bg-secondary"><?= e($nombreRol) ?></span>
                        <?php else: ?>
                            <span class="badge bg-dark"><?= e($nombreRol) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($u['activo']): ?>
                            <span class="badge bg-success">Activo</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Inactivo</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="<?= BASE_URL ?>/empresa/edit-user/<?= e($u['id']) ?>"
                           class="btn btn-sm btn-outline-primary" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id'] && $claveRol !== 'ADMIN'): ?>
                        <form method="POST" action="<?= BASE_URL ?>/empresa/toggle-user/<?= e($u['id']) ?>" class="d-inline"
                              onsubmit="return confirm('<?= $u['activo'] ? '¿Inactivar este usuario? No va a poder iniciar sesión hasta que lo actives.' : '¿Activar este usuario?' ?>')">
                            <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-<?= $u['activo'] ? 'warning' : 'success' ?>"
                                    title="<?= $u['activo'] ? 'Inactivar' : 'Activar' ?>">
                                <i class="bi bi-<?= $u['activo'] ? 'pause' : 'play' ?>"></i>
                            </button>
                        </form>
                        <form method="POST" action="<?= BASE_URL ?>/empresa/remove-user/<?= e($u['id']) ?>" class="d-inline"
                              onsubmit="return confirm('¿Remover este usuario de la empresa?')">
                            <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Quitar de la empresa">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
