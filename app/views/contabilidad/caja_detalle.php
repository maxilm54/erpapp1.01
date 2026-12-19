<?php
$cajasActivas = $cajasActivas ?? [];
$cuentasContables = $cuentasContables ?? [];
$cuentaSeleccionadaId = (int)($cuentaSeleccionadaId ?? ($caja['id'] ?? 0));
$volverCajaId = (int)($volverCajaId ?? ($caja['id'] ?? 0));
$cotizacionActual = (float)($cotizacionActual ?? 1);
$monedaCaja = $caja['moneda_codigo'] ?? 'ARS';
?>
<div class="mb-3">
    <a href="<?= BASE_URL ?>/contabilidad/cajas" class="text-decoration-none">
        <i class="bi bi-arrow-left"></i> Volver a Cajas
    </a>
</div>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3><i class="bi bi-bank"></i> <?= e($title) ?></h3>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalMovimientoManual">
            <i class="bi bi-arrow-down-up"></i> Ingreso / Egreso manual
        </button>
        <button type="button" class="btn btn-info text-white btn-sm" data-bs-toggle="modal" data-bs-target="#modalTransferencia">
            <i class="bi bi-arrow-left-right"></i> Transferencia
        </button>
        <span class="badge <?= $caja['tipo'] === 'CAJA' ? 'bg-success' : ($caja['tipo'] === 'BANCO' ? 'bg-primary' : 'bg-info') ?> fs-6">
            Saldo: <?= e($monedaCaja) ?> <?= number_format((float)$caja['saldo_actual'], 2, ',', '.') ?>
        </span>
    </div>
</div>

<!-- Info de la caja -->
<div class="card mb-4">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-2"><strong>Tipo:</strong> <?= e($caja['tipo']) ?></div>
            <div class="col-md-2"><strong>Moneda:</strong> <?= e($monedaCaja) ?></div>
            <div class="col-md-2"><strong>Banco:</strong> <?= e($caja['banco'] ?? '-') ?></div>
            <div class="col-md-2"><strong>N° Cuenta:</strong> <code><?= e($caja['numero_cuenta'] ?? '-') ?></code></div>
            <div class="col-md-2"><strong>CBU:</strong> <code><?= e($caja['cbu'] ?? '-') ?></code></div>
            <div class="col-md-2">
                <strong>Cuenta contable:</strong>
                <?php if (!empty($caja['cuenta_codigo'])): ?>
                    <code><?= e($caja['cuenta_codigo']) ?></code> <?= e($caja['cuenta_nombre'] ?? '') ?>
                <?php else: ?>
                    <span class="text-muted">Sin vincular</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="mt-2 small text-muted">
            Equivalente: ARS <?= number_format((float)($caja['saldo_actual_ars'] ?? 0), 2, ',', '.') ?>
            · USD <?= number_format((float)($caja['saldo_actual_usd'] ?? 0), 2, ',', '.') ?>
            · Cotización última: <?= e(number_format((float)($caja['cotizacion_ultima'] ?? 1), 4, ',', '.')) ?>
        </div>
    </div>
</div>

<!-- Filtros -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="<?= BASE_URL ?>/contabilidad/caja-detalle/<?= (int)$caja['id'] ?>" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label form-label-sm">Desde</label>
                <input type="date" name="fecha_desde" class="form-control form-control-sm"
                       value="<?= e($filters['fecha_desde'] ?? '') ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label form-label-sm">Hasta</label>
                <input type="date" name="fecha_hasta" class="form-control form-control-sm"
                       value="<?= e($filters['fecha_hasta'] ?? '') ?>">
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
                <a href="<?= BASE_URL ?>/contabilidad/caja-detalle/<?= (int)$caja['id'] ?>" class="btn btn-sm btn-outline-secondary">Limpiar</a>
            </div>
        </form>
    </div>
</div>

<!-- Movimientos -->
<div class="table-responsive">
<table class="table table-striped table-hover align-middle">
    <thead class="table-dark">
        <tr>
            <th>#</th>
            <th>Fecha</th>
            <th>Tipo</th>
            <th>Descripción</th>
            <th class="text-end">Monto</th>
            <th class="text-end">Saldo Anterior</th>
            <th class="text-end">Saldo Posterior</th>
            <th>Registrado por</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($movimientos as $m): ?>
        <?php
            $esManual = ($m['referencia_modulo'] ?? '') === 'TESORERIA' && ($m['referencia_tipo'] ?? '') === 'MANUAL';
            $esTransferencia = !empty($m['transferencia_id']);
            $esReversoMov = !empty($m['reverso_de_id']);
            $estaAnulado = !empty($m['reverso_movimiento_id']);
            $transfAnulada = !empty($m['transferencia_reverso_id']);
        ?>
        <tr>
            <td><?= (int)$m['id'] ?></td>
            <td><?= e(date('d/m/Y', strtotime($m['fecha']))) ?></td>
            <td>
                <span class="badge <?= $m['tipo'] === 'INGRESO' ? 'bg-success' : 'bg-danger' ?>">
                    <?= e($m['tipo']) ?>
                </span>
                <?php if ($esTransferencia && !$esReversoMov): ?>
                    <span class="badge bg-info text-dark">Transferencia</span>
                <?php endif; ?>
                <?php if ($esReversoMov): ?>
                    <span class="badge bg-secondary">Reverso</span>
                <?php endif; ?>
                <?php if ($estaAnulado): ?>
                    <span class="badge bg-dark">Anulado</span>
                <?php endif; ?>
                <?php if ($esTransferencia && !$esReversoMov && $transfAnulada): ?>
                    <span class="badge bg-dark">Transferencia anulada</span>
                <?php endif; ?>
            </td>
            <td>
                <?= e($m['descripcion'] ?? '-') ?>
                <?php if (!empty($m['contraparte_nombre'])): ?>
                    <br><small class="text-muted">
                        <?= $m['tipo'] === 'EGRESO' ? 'Hacia' : 'Desde' ?>: <?= e($m['contraparte_nombre']) ?>
                    </small>
                <?php endif; ?>
            </td>
            <td class="text-end fw-bold <?= $m['tipo'] === 'INGRESO' ? 'text-success' : 'text-danger' ?>">
                <?= $m['tipo'] === 'INGRESO' ? '+' : '-' ?> <?= e($m['moneda_codigo'] ?? $monedaCaja) ?> <?= number_format((float)$m['monto'], 2, ',', '.') ?>
            </td>
            <td class="text-end"><?= number_format((float)$m['saldo_anterior'], 2, ',', '.') ?></td>
            <td class="text-end"><?= number_format((float)$m['saldo_posterior'], 2, ',', '.') ?></td>
            <td><?= e($m['usuario_nombre'] ?? '-') ?></td>
            <td class="text-nowrap">
                <?php if ($esManual && !$esReversoMov && !$estaAnulado): ?>
                    <button type="button" class="btn btn-sm btn-outline-danger js-abrir-anular"
                            data-tipo="movimiento"
                            data-id="<?= (int)$m['id'] ?>"
                            data-label="<?= e('Movimiento #' . (int)$m['id']) ?>">
                        <i class="bi bi-x-circle"></i> Anular
                    </button>
                <?php elseif ($esTransferencia && !$esReversoMov && !$transfAnulada): ?>
                    <button type="button" class="btn btn-sm btn-outline-danger js-abrir-anular"
                            data-tipo="transferencia"
                            data-id="<?= (int)$m['transferencia_id'] ?>"
                            data-label="<?= e('Transferencia #' . (int)$m['transferencia_id']) ?>">
                        <i class="bi bi-x-circle"></i> Anular transf.
                    </button>
                <?php else: ?>
                    <span class="text-muted">-</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($movimientos)): ?>
        <tr>
            <td colspan="9" class="text-center text-muted py-4">
                No hay movimientos registrados.
            </td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<!-- Modal Anular movimiento / transferencia -->
<div class="modal fade" id="modalAnularTesoreria" tabindex="-1">
<div class="modal-dialog">
<div class="modal-content">
    <form method="POST" id="formAnularTesoreria" action="<?= BASE_URL ?>/contabilidad/cajas">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
        <input type="hidden" name="volver_caja_id" value="<?= (int)$caja['id'] ?>">
        <input type="hidden" name="movimiento_id" id="anularMovimientoId" value="">
        <input type="hidden" name="transferencia_id" id="anularTransferenciaId" value="">

        <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-x-circle"></i> Anular en Tesorería</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <p class="mb-2">Se generará el movimiento/asiento inverso de <strong id="anularTesoreriaLabel"></strong>.</p>
            <div class="alert alert-warning small">
                No se borran registros: la anulación queda registrada como reverso y su asiento contable inverso.
            </div>
            <label for="anularMotivo" class="form-label">Motivo de anulación *</label>
            <input type="text" id="anularMotivo" name="motivo" class="form-control" maxlength="255" required
                   placeholder="Ej: Carga duplicada / Error de monto">
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle"></i> Confirmar anulación</button>
        </div>
    </form>
</div>
</div>
</div>

<?php require BASE_PATH . '/app/views/contabilidad/_form_movimiento_manual.php'; ?>
<?php require BASE_PATH . '/app/views/contabilidad/_form_transferencia.php'; ?>

<script>
(function () {
    var base = <?= json_encode(BASE_URL . '/contabilidad/', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var form = document.getElementById('formAnularTesoreria');
    var modalEl = document.getElementById('modalAnularTesoreria');
    if (!form || !modalEl) return;

    document.querySelectorAll('.js-abrir-anular').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var tipo = btn.getAttribute('data-tipo') || 'movimiento';
            var id = btn.getAttribute('data-id') || '';
            var label = btn.getAttribute('data-label') || '';
            var movInput = document.getElementById('anularMovimientoId');
            var transfInput = document.getElementById('anularTransferenciaId');
            var labelEl = document.getElementById('anularTesoreriaLabel');
            var motivoEl = document.getElementById('anularMotivo');

            form.action = base + (tipo === 'transferencia' ? 'transferencia-anular' : 'movimiento-anular');
            if (movInput) { movInput.value = tipo === 'movimiento' ? id : ''; }
            if (transfInput) { transfInput.value = tipo === 'transferencia' ? id : ''; }
            if (labelEl) { labelEl.textContent = label; }
            if (motivoEl) { motivoEl.value = ''; }

            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        });
    });
})();
</script>
