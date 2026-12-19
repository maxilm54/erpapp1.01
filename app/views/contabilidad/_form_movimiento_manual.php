<?php
$cajasActivas = $cajasActivas ?? [];
$cuentasContables = $cuentasContables ?? [];
$cuentaSeleccionadaId = (int)($cuentaSeleccionadaId ?? 0);
$volverCajaId = (int)($volverCajaId ?? 0);
?>
<!-- Modal Movimiento Manual de Tesorería -->
<div class="modal fade" id="modalMovimientoManual" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content">
    <form method="POST" action="<?= BASE_URL ?>/contabilidad/movimiento-manual-store">
        <input type="hidden" name="csrf_token" value="<?= e($csrf ?? '') ?>">
        <input type="hidden" name="volver_caja_id" value="<?= e($volverCajaId) ?>">

        <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-arrow-left-right"></i> Registrar ingreso / egreso</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="mm_cuenta_id" class="form-label">Caja / Banco *</label>
                    <select id="mm_cuenta_id" name="cuenta_id" class="form-select" required>
                        <?php foreach ($cajasActivas as $ca): ?>
                            <option value="<?= (int)$ca['id'] ?>" <?= (int)$ca['id'] === $cuentaSeleccionadaId ? 'selected' : '' ?>>
                                <?= e($ca['nombre']) ?> (<?= e($ca['tipo']) ?> · <?= e($ca['moneda_codigo']) ?>) — <?= e($ca['moneda_codigo']) ?> <?= number_format((float)$ca['saldo_actual'], 2, ',', '.') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="mm_tipo" class="form-label">Tipo de movimiento *</label>
                    <select id="mm_tipo" name="tipo" class="form-select" required>
                        <option value="INGRESO">INGRESO (entra dinero)</option>
                        <option value="EGRESO">EGRESO (sale dinero)</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="mm_fecha" class="form-label">Fecha *</label>
                    <input type="date" id="mm_fecha" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="mm_monto" class="form-label">Monto *</label>
                    <input type="number" id="mm_monto" name="monto" class="form-control" step="0.01" min="0.01" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="mm_contrapartida" class="form-label">Cuenta contable contrapartida *</label>
                    <select id="mm_contrapartida" name="contrapartida_cuenta_id" class="form-select" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($cuentasContables as $cc): ?>
                            <option value="<?= (int)$cc['id'] ?>">
                                <?= e($cc['codigo']) ?> - <?= e($cc['nombre']) ?> (<?= e($cc['tipo']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mb-2">
                <label for="mm_descripcion" class="form-label">Descripción *</label>
                <input type="text" id="mm_descripcion" name="descripcion" class="form-control" maxlength="255" required
                       placeholder="Ej: Donación recibida / Retiro a banco / Pago de gasto">
            </div>
            <div class="alert alert-light border small mb-0">
                El movimiento genera un asiento contable automático contra la cuenta de contrapartida.
                Para un ingreso (ej. donación) use una cuenta de Ingreso o Patrimonio; para un egreso, una cuenta de Gasto o Pasivo.
                La caja/banco debe tener una cuenta contable asociada.
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Registrar movimiento</button>
        </div>
    </form>
</div>
</div>
</div>
