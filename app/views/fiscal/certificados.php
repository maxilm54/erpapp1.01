<?php
$certificados = $certificados ?? [];
$desde = $desde ?? '';
$hasta = $hasta ?? '';
$estado = $estado ?? '';
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-shield-check"></i> Certificados de retención y percepción</h4>
        <small class="text-muted">Certificados emitidos al pagar órdenes de pago del proveedor.</small>
    </div>
    <a href="<?= BASE_URL ?>/fiscal" class="btn btn-secondary btn-sm">Volver</a>
</div>

<form method="GET" action="<?= BASE_URL ?>/fiscal/certificados" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Desde</label>
            <input type="date" name="desde" class="form-control form-control-sm" value="<?= e($desde) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Hasta</label>
            <input type="date" name="hasta" class="form-control form-control-sm" value="<?= e($hasta) ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Estado</label>
            <select name="estado" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="EMITIDO" <?= $estado === 'EMITIDO' ? 'selected' : '' ?>>Emitidos</option>
                <option value="ANULADO" <?= $estado === 'ANULADO' ? 'selected' : '' ?>>Anulados</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary btn-sm w-100">Filtrar</button>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Certificado</th>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Proveedor</th>
                    <th>Régimen</th>
                    <th>Jurisdicción</th>
                    <th class="text-end">Base</th>
                    <th class="text-end">Alíc.</th>
                    <th class="text-end">Importe</th>
                    <th>Orden de pago</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($certificados)): ?>
                <tr><td colspan="12" class="text-center text-muted py-3">No hay certificados con este filtro.</td></tr>
            <?php else: ?>
                <?php foreach ($certificados as $c): ?>
                    <tr>
                        <td><strong><?= e($c['numero_formateado'] ?? '') ?></strong></td>
                        <td><?= e($c['fecha'] ?? '') ?></td>
                        <td>
                            <span class="badge bg-<?= ($c['tipo'] ?? '') === 'PERCEPCION' ? 'info text-dark' : 'primary' ?>">
                                <?= e(($c['tipo'] ?? '') === 'PERCEPCION' ? 'Percepción' : 'Retención') ?>
                            </span>
                        </td>
                        <td>
                            <?= e($c['proveedor_nombre'] ?? '') ?>
                            <?php if (!empty($c['proveedor_cuit'])): ?><small class="d-block text-muted"><?= e($c['proveedor_cuit']) ?></small><?php endif; ?>
                        </td>
                        <td><?= e($c['regimen_nombre'] ?? '') ?></td>
                        <td><?= e($c['jurisdiccion_nombre'] ?? '-') ?></td>
                        <td class="text-end"><?= number_format((float)($c['base_imponible'] ?? 0), 2, ',', '.') ?></td>
                        <td class="text-end"><?= number_format((float)($c['alicuota'] ?? 0), 2, ',', '.') ?>%</td>
                        <td class="text-end fw-bold"><?= money($c['importe'] ?? 0, $c['moneda_codigo'] ?? 'ARS') ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/ordenespago/show/<?= (int)($c['orden_pago_id'] ?? 0) ?>">
                                <?= e(numero_comprobante('ORDEN_PAGO', (int)($c['orden_numero'] ?? 0))) ?>
                            </a>
                        </td>
                        <td>
                            <span class="badge bg-<?= ($c['estado'] ?? '') === 'ANULADO' ? 'secondary' : 'success' ?>">
                                <?= e($c['estado'] ?? '') ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <a href="<?= BASE_URL ?>/fiscal/certificado-pdf/<?= (int)$c['id'] ?>" target="_blank" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-file-pdf"></i> PDF
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
