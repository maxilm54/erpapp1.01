<?php
$esAdmin = $rol !== null && strtoupper((string)$rol['clave']) === 'ADMIN';
$editar = $rol !== null;
$accionForm = $editar ? BASE_URL . '/roles/update/' . (int)$rol['id'] : BASE_URL . '/roles/store';
$seleccionados = array_flip($permisos);

$porGrupo = [];
foreach ($catalogo['modulos'] as $clave => $def) {
    $porGrupo[$def['grupo'] ?? 'Otros'][$clave] = $def;
}
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3><i class="bi bi-shield-lock"></i> <?= e($title) ?></h3>
    <a href="<?= BASE_URL ?>/roles" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver
    </a>
</div>

<?php if ($esAdmin): ?>
    <div class="alert alert-warning">
        El rol <strong>Administrador</strong> siempre tiene todos los permisos y no se puede modificar.
        Solo el proveedor puede asignarlo desde el panel superadmin.
    </div>
<?php endif; ?>

<form method="POST" action="<?= e($accionForm) ?>">
    <input type="hidden" name="csrf_token" value="<?= e(Csrf::generate()) ?>">

    <div class="card mb-3">
        <div class="card-body row g-3">
            <div class="col-md-6">
                <label class="form-label">Nombre del rol</label>
                <input type="text" name="nombre" class="form-control" required maxlength="100"
                       value="<?= e($rol['nombre'] ?? '') ?>" <?= $esAdmin ? 'readonly' : '' ?>>
            </div>
            <div class="col-md-6">
                <label class="form-label">Clave</label>
                <input type="text" name="clave" class="form-control" maxlength="50"
                       value="<?= e($rol['clave'] ?? '') ?>" <?= $editar ? 'readonly' : '' ?>
                       placeholder="Ej: VENDEDOR_LIMITADO">
                <div class="form-text">Se usa internamente. No se puede cambiar después de crear el rol.</div>
            </div>

            <?php if (!$editar): ?>
            <div class="col-md-6">
                <label class="form-label">Clonar permisos de</label>
                <select class="form-select" onchange="if(this.value){ location.href='<?= BASE_URL ?>/roles/create?clonar=' + encodeURIComponent(this.value); }">
                    <option value="">Empezar vacío</option>
                    <?php foreach ($roles as $r): ?>
                        <option value="<?= e($r['clave']) ?>"><?= e($r['nombre']) ?> (<?= e($r['clave']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php foreach ($porGrupo as $grupo => $modulos): ?>
        <h5 class="mt-4 mb-2"><?= e($grupo) ?></h5>

        <div class="row g-3">
            <?php foreach ($modulos as $claveModulo => $def): ?>
                <?php if (!empty($def['solo_admin']) && !$esAdmin) { continue; } ?>
                <div class="col-md-6">
                    <div class="card h-100 modulo-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span>
                                <?= e($def['label']) ?>
                                <?php if (!empty($def['solo_admin'])): ?>
                                    <span class="badge bg-dark ms-1">Solo ADMIN</span>
                                <?php endif; ?>
                            </span>
                            <label class="small text-muted mb-0">
                                <input type="checkbox" class="form-check-input modulo-toggle"
                                       <?= $esAdmin ? 'checked disabled' : '' ?>>
                                Todos
                            </label>
                        </div>
                        <div class="card-body">
                            <?php foreach ($def['acciones'] as $accion => $label): ?>
                                <?php $permiso = $claveModulo . '.' . $accion; ?>
                                <label class="form-check form-check-inline">
                                    <input type="checkbox" class="form-check-input"
                                           name="permisos[]" value="<?= e($permiso) ?>"
                                           data-accion="<?= e($accion) ?>"
                                           <?= isset($seleccionados[$permiso]) || $esAdmin ? 'checked' : '' ?>
                                           <?= $esAdmin ? 'disabled' : '' ?>>
                                    <span class="form-check-label"><?= e($label) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>

    <?php if (!$esAdmin): ?>
    <div class="d-flex justify-content-end mt-4">
        <a href="<?= BASE_URL ?>/roles" class="btn btn-secondary me-2">Cancelar</a>
        <button type="submit" class="btn btn-success">
            <i class="bi bi-check-lg"></i> Guardar rol
        </button>
    </div>
    <?php endif; ?>
</form>

<script>
document.querySelectorAll('.modulo-toggle').forEach(function (toggle) {
    toggle.addEventListener('change', function () {
        const card = this.closest('.modulo-card');
        card.querySelectorAll('input[name="permisos[]"]').forEach(function (cb) {
            cb.checked = toggle.checked;
        });
    });
});

document.querySelectorAll('input[name="permisos[]"][data-accion]').forEach(function (cb) {
    if (cb.dataset.accion === 'ver') return;
    cb.addEventListener('change', function () {
        if (!this.checked) return;
        const card = this.closest('.modulo-card');
        const ver = card.querySelector('input[data-accion="ver"]');
        if (ver) ver.checked = true;
    });
});
</script>
