<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h3 class="mb-0"><i class="bi bi-shield-check"></i> Auditoría de seguridad</h3>
        <small class="text-muted">Eventos de autenticación, MFA, roles, usuarios, empresas, migraciones y respaldos.</small>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card border-secondary h-100">
            <div class="card-body py-2">
                <div class="small text-muted">Info</div>
                <div class="fs-4 fw-bold"><?= (int)($resumen['info'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-warning h-100">
            <div class="card-body py-2">
                <div class="small text-muted">Warning</div>
                <div class="fs-4 fw-bold text-warning"><?= (int)($resumen['warning'] ?? 0) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-danger h-100">
            <div class="card-body py-2">
                <div class="small text-muted">Critical</div>
                <div class="fs-4 fw-bold text-danger"><?= (int)($resumen['critical'] ?? 0) ?></div>
            </div>
        </div>
    </div>
</div>

<form method="GET" action="<?= BASE_URL ?>/admin/audit" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-2">
            <label class="form-label small mb-0">Severidad</label>
            <select name="severidad" class="form-select form-select-sm">
                <option value="">Todas</option>
                <?php foreach (['info', 'warning', 'critical'] as $sev): ?>
                    <option value="<?= e($sev) ?>" <?= ($filtros['severidad'] ?? '') === $sev ? 'selected' : '' ?>><?= e($sev) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-0">Evento</label>
            <input type="text" name="evento" class="form-control form-control-sm"
                   value="<?= e($filtros['evento'] ?? '') ?>" placeholder="LOGIN, MFA, ROL...">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-0">Empresa ID</label>
            <input type="number" name="tenant_id" class="form-control form-control-sm"
                   value="<?= (int)($filtros['tenant_id'] ?? 0) ?>" min="0">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-0">Desde</label>
            <input type="date" name="desde" class="form-control form-control-sm"
                   value="<?= e($filtros['desde'] ?? '') ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-0">Hasta</label>
            <input type="date" name="hasta" class="form-control form-control-sm"
                   value="<?= e($filtros['hasta'] ?? '') ?>">
        </div>
        <div class="col-md-1">
            <button class="btn btn-primary btn-sm w-100">Filtrar</button>
        </div>
    </div>
</form>

<div class="table-responsive table-scroll">
    <table class="table table-sm table-striped table-hover align-middle">
        <thead class="table-dark">
            <tr>
                <th>Fecha</th>
                <th>Severidad</th>
                <th>Evento</th>
                <th>Usuario</th>
                <th>Empresa</th>
                <th>IP</th>
                <th>Detalle</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($eventos)): ?>
            <tr><td colspan="7" class="text-center text-muted py-4">No hay eventos para el filtro.</td></tr>
        <?php else: ?>
            <?php foreach ($eventos as $ev): ?>
                <?php
                $sev = (string)($ev['severidad'] ?? 'info');
                $badge = ['info' => 'bg-secondary', 'warning' => 'bg-warning text-dark', 'critical' => 'bg-danger'][$sev] ?? 'bg-secondary';
                $detalle = (string)($ev['detalle'] ?? '');
                if (strlen($detalle) > 220) {
                    $detalle = substr($detalle, 0, 220) . '…';
                }
                ?>
                <tr>
                    <td class="text-nowrap small"><?= e(date('d/m/Y H:i:s', strtotime((string)$ev['created_at']))) ?></td>
                    <td><span class="badge <?= e($badge) ?>"><?= e($sev) ?></span></td>
                    <td><code><?= e($ev['evento'] ?? '') ?></code></td>
                    <td><?= (int)($ev['user_id'] ?? 0) ?: '—' ?></td>
                    <td><?= (int)($ev['tenant_id'] ?? 0) ?: '—' ?></td>
                    <td class="small"><?= e($ev['ip'] ?? '—') ?></td>
                    <td class="small"><span title="<?= e($ev['detalle'] ?? '') ?>"><?= e($detalle) ?></span></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<div class="text-muted small">Se muestran hasta 300 eventos, del más nuevo al más viejo.</div>
