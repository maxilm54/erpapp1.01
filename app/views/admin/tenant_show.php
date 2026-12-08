<div class="d-flex justify-content-between mb-3">
    <h3><?= htmlspecialchars($tenant['nombre']) ?></h3>
    <div>
        <a href="<?= BASE_URL ?>/admin/edit/<?= e($tenant['id']) ?>" class="btn btn-warning">
            <i class="bi bi-pencil"></i> Editar
        </a>
        <a href="<?= BASE_URL ?>/admin/users/<?= e($tenant['id']) ?>" class="btn btn-info">
            <i class="bi bi-people"></i> Gestionar Usuarios
        </a>
        <a href="<?= BASE_URL ?>/admin" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Volver
        </a>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-dark text-white">
                <h5 class="mb-0"><i class="bi bi-building"></i> Datos de la Empresa</h5>
            </div>
            <div class="card-body">
                <table class="table table-borderless mb-0">
                    <tr>
                        <th style="width: 180px;">ID:</th>
                        <td><?= e($tenant['id']) ?></td>
                    </tr>
                    <tr>
                        <th>Nombre:</th>
                        <td><?= htmlspecialchars($tenant['nombre']) ?></td>
                    </tr>
                    <tr>
                        <th>Base de Datos:</th>
                        <td><code><?= htmlspecialchars($tenant['dbname']) ?></code></td>
                    </tr>
                    <tr>
                        <th>Host:</th>
                        <td><?= htmlspecialchars($tenant['host']) ?></td>
                    </tr>
                    <tr>
                        <th>Email:</th>
                        <td><?= htmlspecialchars($tenant['email'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <th>Estado:</th>
                        <td>
                            <?php if ($tenant['activo']): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactivo</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Verificación en dos pasos:</th>
                        <td>
                            <?php if ((int)($tenant['mfa_habilitado'] ?? 1) === 1): ?>
                                <span class="badge bg-success"><i class="bi bi-shield-lock"></i> Activo</span>
                            <?php else: ?>
                                <span class="badge bg-secondary"><i class="bi bi-shield-slash"></i> Inactivo</span>
                            <?php endif; ?>
                            <form method="POST" action="<?= BASE_URL ?>/admin/toggle-mfa/<?= e($tenant['id']) ?>" class="d-inline ms-2"
                                  onsubmit="return confirm('¿Activar o desactivar MFA para esta empresa?')">
                                <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">
                                <input type="hidden" name="volver" value="show">
                                <button type="submit" class="btn btn-sm <?= (int)($tenant['mfa_habilitado'] ?? 1) === 1 ? 'btn-outline-secondary' : 'btn-outline-success' ?>">
                                    <?= (int)($tenant['mfa_habilitado'] ?? 1) === 1 ? 'Desactivar' : 'Activar' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <tr>
                        <th>Creado:</th>
                        <td><?= e($tenant['created_at']) ?></td>
                    </tr>
                    <tr>
                        <th>Última actualización:</th>
                        <td><?= $tenant['updated_at'] ?? 'Nunca' ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-people"></i> Usuarios Asignados (<?= count($tenantUsers) ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (empty($tenantUsers)): ?>
                    <p class="text-muted">No hay usuarios asignados a esta empresa.</p>
                <?php else: ?>
                <table class="table table-sm">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tenantUsers as $u): ?>
                        <tr>
                            <td><?= htmlspecialchars($u['nombre']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td>
                                <?php if (strtoupper($u['rol']) === 'ADMIN'): ?>
                                    <span class="badge bg-danger">Admin</span>
                                <?php else: ?>
                                    <span class="badge bg-primary"><?= htmlspecialchars($u['rol']) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
                <a href="<?= BASE_URL ?>/admin/users/<?= e($tenant['id']) ?>" class="btn btn-sm btn-outline-success mt-2">
                    <i class="bi bi-gear"></i> Gestionar Usuarios
                </a>
            </div>
        </div>
    </div>
</div>
