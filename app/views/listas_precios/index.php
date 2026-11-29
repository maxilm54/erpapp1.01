<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0"><i class="bi bi-tags"></i> <?= htmlspecialchars($title) ?></h3>
    <a href="<?= BASE_URL ?>/listasprecios/create" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> Nueva lista
    </a>
</div>

<?php if (empty($usarListasPrecios)): ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i>
        El uso de listas de precios en presupuestos está <strong>desactivado</strong>.
        Se puede activar desde <a href="<?= BASE_URL ?>/configuraciones" class="alert-link">Configuraciones</a>.
        Las listas se pueden cargar igual y quedan disponibles para cuando se active.
    </div>
<?php endif; ?>

<div class="table-scroll mt-3">
    <table class="table table-hover align-middle">
        <thead class="table-dark">
            <tr>
                <th>Nombre</th>
                <th>Tipo</th>
                <th class="text-end">Ajuste</th>
                <th class="text-end">Productos</th>
                <th>Actualizada</th>
                <th width="180"></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($items)): ?>
                <tr>
                    <td colspan="6" class="text-center text-muted">No hay listas de precios cargadas.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($items as $lista): ?>
                <tr>
                    <td>
                        <a href="<?= BASE_URL ?>/listasprecios/edit/<?= (int)$lista['id'] ?>" class="fw-semibold text-decoration-none">
                            <?= htmlspecialchars($lista['nombre']) ?>
                        </a>
                    </td>
                    <td>
                        <?php if ((int)$lista['es_base'] === 1): ?>
                            <span class="badge bg-dark">Base</span>
                        <?php else: ?>
                            <span class="badge bg-secondary">Lista</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-end">
                        <?php if ((int)$lista['es_base'] === 1): ?>
                            <span class="text-muted">—</span>
                        <?php else: ?>
                            <?php $ajuste = (float)($lista['ajuste_porcentaje'] ?? 0); ?>
                            <?= ($ajuste > 0 ? '+' : '') . number_format($ajuste, 2, ',', '.') ?>%
                        <?php endif; ?>
                    </td>
                    <td class="text-end"><?= (int)$lista['cantidad_items'] ?></td>
                    <td>
                        <?= !empty($lista['updated_at'])
                            ? date('d/m/Y H:i', strtotime($lista['updated_at']))
                            : date('d/m/Y H:i', strtotime($lista['created_at'])) ?>
                    </td>
                    <td class="text-end">
                        <a href="<?= BASE_URL ?>/listasprecios/edit/<?= (int)$lista['id'] ?>" class="btn btn-sm btn-warning">
                            <i class="bi bi-pencil"></i> Editar
                        </a>
                        <?php if ((int)$lista['es_base'] !== 1): ?>
                            <form method="POST" action="<?= BASE_URL ?>/listasprecios/delete/<?= (int)$lista['id'] ?>"
                                  class="d-inline"
                                  onsubmit="return confirm('¿Dar de baja la lista <?= htmlspecialchars($lista['nombre'], ENT_QUOTES) ?>?');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
                                <button class="btn btn-sm btn-outline-danger" title="Dar de baja">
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
