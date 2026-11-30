<?php require_once BASE_PATH . '/app/core/Role.php'; ?>
<div class="d-flex justify-content-between mb-3">
    <h4><?= htmlspecialchars($title) ?></h4>
    <a href="<?= BASE_URL ?>/empresa/users" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
</div>

<form method="POST" class="card p-4 col-md-6 mx-auto shadow">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

    <div class="alert alert-info mb-3">
        <i class="bi bi-building"></i> Este usuario sera asignado automaticamente a: <strong><?= htmlspecialchars($tenant['nombre']) ?></strong>
    </div>

    <div class="mb-3">
        <label class="form-label">Nombre</label>
        <input class="form-control" name="nombre"
               value="<?= htmlspecialchars($user['nombre'] ?? '') ?>" required
               placeholder="Nombre completo">
    </div>

    <div class="mb-3">
        <label class="form-label">Email</label>
        <input class="form-control" name="email" type="email"
               value="<?= htmlspecialchars($user['email'] ?? '') ?>" required
               placeholder="usuario@ejemplo.com">
    </div>

    <div class="mb-3">
        <label class="form-label">Contrasena <?= $user ? '(dejar vacio para no cambiar)' : '' ?></label>
        <input class="form-control" name="password" type="password"
               <?= $user ? '' : 'required' ?>
               minlength="12"
               placeholder="Mínimo 12 caracteres">
    </div>

    <div class="mb-3">
        <label class="form-label">Rol en esta empresa</label>
        <select class="form-select" name="rol_clave" required>
            <?php foreach ($roles as $claveRol => $nombreRol): ?>
                <option value="<?= e($claveRol) ?>" <?= (($rolClave ?? 'USUARIO') === $claveRol) ? 'selected' : '' ?>>
                    <?= e($nombreRol) ?> (<?= e($claveRol) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <div class="form-text">
            El rol <strong>Administrador</strong> solo lo asigna el proveedor desde el panel superadmin.
            Podés crear roles a medida en <a href="<?= BASE_URL ?>/roles">Roles y permisos</a>.
        </div>
    </div>

    <div class="col d-flex justify-content-end">
        <a class="btn btn-secondary me-2" href="<?= BASE_URL ?>/empresa/users">Volver</a>
        <button class="btn btn-success">Crear Usuario</button>
    </div>
</form>
