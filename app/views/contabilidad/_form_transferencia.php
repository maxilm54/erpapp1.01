<?php
$cajasActivas = $cajasActivas ?? [];
$cuentaSeleccionadaId = (int)($cuentaSeleccionadaId ?? 0);
$volverCajaId = (int)($volverCajaId ?? 0);
$cotizacionActual = (float)($cotizacionActual ?? 1);
if ($cotizacionActual <= 0) { $cotizacionActual = 1; }
?>
<!-- Modal Transferencia entre Cuentas de Tesorería -->
<div class="modal fade" id="modalTransferencia" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content">
    <form method="POST" action="<?= BASE_URL ?>/contabilidad/transferencia-store">
        <input type="hidden" name="csrf_token" value="<?= e($csrf ?? '') ?>">
        <input type="hidden" name="volver_caja_id" value="<?= e($volverCajaId) ?>">

        <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-arrow-left-right"></i> Transferencia entre cuentas</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="tr_origen" class="form-label">Cuenta origen *</label>
                    <select id="tr_origen" name="cuenta_origen_id" class="form-select" required>
                        <?php foreach ($cajasActivas as $ca): ?>
                            <option value="<?= (int)$ca['id'] ?>"
                                    data-moneda="<?= e($ca['moneda_codigo']) ?>"
                                    <?= (int)$ca['id'] === $cuentaSeleccionadaId ? 'selected' : '' ?>>
                                <?= e($ca['nombre']) ?> (<?= e($ca['tipo']) ?> · <?= e($ca['moneda_codigo']) ?>) — <?= e($ca['moneda_codigo']) ?> <?= number_format((float)$ca['saldo_actual'], 2, ',', '.') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="tr_destino" class="form-label">Cuenta destino *</label>
                    <select id="tr_destino" name="cuenta_destino_id" class="form-select" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($cajasActivas as $ca): ?>
                            <option value="<?= (int)$ca['id'] ?>" data-moneda="<?= e($ca['moneda_codigo']) ?>">
                                <?= e($ca['nombre']) ?> (<?= e($ca['tipo']) ?> · <?= e($ca['moneda_codigo']) ?>) — <?= e($ca['moneda_codigo']) ?> <?= number_format((float)$ca['saldo_actual'], 2, ',', '.') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="alert alert-info py-2 small" id="tr_monedas_info">
                Seleccione origen y destino para ver las monedas de la transferencia.
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="tr_fecha" class="form-label">Fecha *</label>
                    <input type="date" id="tr_fecha" name="fecha" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="tr_monto" class="form-label">Monto a transferir (moneda origen) *</label>
                    <input type="number" id="tr_monto" name="monto" class="form-control" step="0.01" min="0.01" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="tr_cotizacion" class="form-label">Cotización ARS/USD</label>
                    <input type="number" id="tr_cotizacion" name="cotizacion" class="form-control" step="0.000001" min="0.000001"
                           value="<?= e(number_format($cotizacionActual, 6, '.', '')) ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="tr_monto_destino" class="form-label">Monto a acreditar en destino</label>
                    <input type="number" id="tr_monto_destino" name="monto_destino" class="form-control" step="0.01" min="0"
                           placeholder="Automático según cotización">
                    <div class="form-text">Solo se usa si las monedas son distintas. Si se deja vacío se calcula con la cotización.</div>
                </div>
                <div class="col-md-8 mb-3">
                    <label for="tr_descripcion" class="form-label">Descripción</label>
                    <input type="text" id="tr_descripcion" name="descripcion" class="form-control" maxlength="255"
                           placeholder="Ej: Transferencia de banco a caja / Pasaje a USD">
                </div>
            </div>
            <div class="alert alert-light border small mb-0">
                La transferencia genera un egreso en la cuenta origen, un ingreso en la cuenta destino y un único asiento contable.
                Si las monedas difieren, la diferencia por cotización se imputa a Diferencia de Cambio (4900/5900).
                Ambas cuentas deben tener cuenta contable asociada.
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Transferir</button>
        </div>
    </form>
</div>
</div>
</div>

<script>
(function () {
    var origen = document.getElementById('tr_origen');
    var destino = document.getElementById('tr_destino');
    var info = document.getElementById('tr_monedas_info');
    var montoDestino = document.getElementById('tr_monto_destino');
    if (!origen || !destino || !info) return;

    function actualizarInfo() {
        var o = origen.options[origen.selectedIndex];
        var d = destino.options[destino.selectedIndex];
        if (!o || !d || !destino.value) {
            info.textContent = 'Seleccione origen y destino para ver las monedas de la transferencia.';
            if (montoDestino) { montoDestino.disabled = false; }
            return;
        }
        var mo = o.getAttribute('data-moneda') || 'ARS';
        var md = d.getAttribute('data-moneda') || 'ARS';
        if (mo === md) {
            info.textContent = 'Transferencia en la misma moneda (' + mo + '): se acredita el mismo monto en destino.';
            if (montoDestino) { montoDestino.value = ''; montoDestino.disabled = true; }
        } else {
            info.textContent = 'Transferencia entre monedas distintas (' + mo + ' → ' + md + '). Use la cotización o indique el monto destino.';
            if (montoDestino) { montoDestino.disabled = false; }
        }
    }

    origen.addEventListener('change', actualizarInfo);
    destino.addEventListener('change', actualizarInfo);
    actualizarInfo();
})();
</script>
