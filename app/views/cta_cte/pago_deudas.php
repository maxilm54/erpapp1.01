<h1>Deudas de <?= e($cliente['razon_social']) ?></h1>
<hr>
<table class="table table-bordered">
<thead>
<tr>
    <th>Debito</th>
    <th>Credito</th>
    <th>Saldo</th>
</tr>
</thead>
<tbody>
<?php foreach ($cliente_mov as $d): ?>
<tr>
    <td><?= number_format((float)$d['Debito'], 2, ',', '.') ?></td>
    <td><?= number_format((float)$d['Credito'], 2, ',', '.') ?></td>
    <td><span class="badge bg-<?= $d['saldo'] > 0 ? 'danger' : 'success' ?>"><?= number_format((float)$d['saldo'], 2, ',', '.') ?></span></td>
</tr>
<?php endforeach ?>
</tbody>
</table>
<hr>
<div class="table-scroll mt-3">
    <table class="table table-bordered">
    <thead>
    <tr>
        <th>Fecha</th>
        <th>Origen</th>
        <th>Referencia</th>
        <th>Monto</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($deudas as $d): ?>
    <tr>
        <td><?= e($d['fecha']) ?></td>
        <td><?= e($d['origen']) ?></td>
        <td>#<?= (int)$d['referencia_id'] ?></td>
        <td><?= number_format($d['monto'],2) ?></td>
    </tr>
    <?php endforeach ?>
    </tbody>
    </table>
</div>
<hr>

<form method="POST"> <!-- /ctacte/registrarpago -->
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Csrf::generate()) ?>">
    <input type="hidden" name="cliente_id" value="<?= (int)$cliente['id'] ?>">

    <div class="row">
        <div class="col-md-4 mb-3">
            <label class="form-label fw-bold">Monto a pagar *</label>
            <input type="number" step="0.01" name="monto" class="form-control" required>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label fw-bold">Medio de Pago *</label>
            <select name="medio_pago" id="medioPagoCtaCte" class="form-select" required>
                <option value="Efectivo">Efectivo</option>
                <option value="Transferencia">Transferencia</option>
                <option value="Cheque">Cheque</option>
                <option value="Tarjeta">Tarjeta</option>
            </select>
        </div>
        <div class="col-md-4 mb-3">
            <label class="form-label fw-bold">Caja/Banco (destino)</label>
            <select name="caja_banco_id" class="form-select">
                <option value="">Sin especificar</option>
                <?php foreach (($cajasBancos ?? []) as $cb): ?>
                    <option value="<?= e($cb['id']) ?>">
                        <?= htmlspecialchars($cb['nombre']) ?>
                        (Saldo: $ <?= number_format($cb['saldo_actual'], 2, ',', '.') ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">Con cheque, es el destino al acreditarlo. El cheque no impacta en caja hasta entonces.</div>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label">Observaciones</label>
        <textarea name="observaciones" class="form-control" rows="2"></textarea>
    </div>

    <!-- Datos del cheque (solo si el medio de pago es Cheque) -->
    <div id="chequeFieldsCtaCte" class="border rounded p-3 mb-3 bg-light" style="display:none;">
        <h6 class="mb-3"><i class="bi bi-wallet2"></i> Datos del cheque</h6>
        <div class="row">
            <div class="col-md-4 mb-2">
                <label class="form-label small fw-bold">Tipo</label>
                <select name="cheque_tipo" class="form-select form-select-sm">
                    <option value="FISICO">Cheque físico</option>
                    <option value="ECHEQ">E-cheq</option>
                </select>
            </div>
            <div class="col-md-4 mb-2">
                <label class="form-label small fw-bold">Número *</label>
                <input type="text" name="cheque_numero" id="cheque_numero_ctacte" class="form-control form-control-sm" maxlength="50">
            </div>
            <div class="col-md-4 mb-2">
                <label class="form-label small fw-bold">Banco *</label>
                <input type="text" name="cheque_banco" id="cheque_banco_ctacte" class="form-control form-control-sm" maxlength="100">
            </div>
            <div class="col-md-4 mb-2">
                <label class="form-label small fw-bold">Sucursal</label>
                <input type="text" name="cheque_sucursal" class="form-control form-control-sm" maxlength="100">
            </div>
            <div class="col-md-4 mb-2">
                <label class="form-label small fw-bold">Titular</label>
                <input type="text" name="cheque_titular" class="form-control form-control-sm" maxlength="150">
            </div>
            <div class="col-md-4 mb-2">
                <label class="form-label small fw-bold">CUIT</label>
                <input type="text" name="cheque_cuit" class="form-control form-control-sm" maxlength="20">
            </div>
            <div class="col-md-4 mb-2">
                <label class="form-label small fw-bold">Fecha de emisión</label>
                <input type="date" name="cheque_fecha_emision" class="form-control form-control-sm">
            </div>
            <div class="col-md-4 mb-2">
                <label class="form-label small fw-bold">Fecha de vencimiento *</label>
                <input type="date" name="cheque_fecha_vencimiento" id="cheque_vencimiento_ctacte" class="form-control form-control-sm">
            </div>
            <div class="col-md-4 mb-2">
                <label class="form-label small fw-bold">Observaciones</label>
                <input type="text" name="cheque_observaciones" class="form-control form-control-sm" maxlength="255">
            </div>
        </div>
        <div class="form-text">
            El monto del cheque es el monto del pago. Queda en cartera:
            no suma a caja/banco hasta que se acredite.
        </div>
    </div>

    <button class="btn btn-success" onclick="return confirm('¿Confirmar pago? Se generará el asiento contable.')">
        <i class="bi bi-check-circle"></i> Confirmar Pago
    </button>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const medio = document.getElementById('medioPagoCtaCte');
    const bloque = document.getElementById('chequeFieldsCtaCte');
    const requeridos = ['cheque_numero_ctacte', 'cheque_banco_ctacte', 'cheque_vencimiento_ctacte'];

    function toggleCheque() {
        const esCheque = (medio.value || '').toUpperCase() === 'CHEQUE';
        bloque.style.display = esCheque ? 'block' : 'none';
        requeridos.forEach(function (id) {
            document.getElementById(id).required = esCheque;
        });
    }

    medio.addEventListener('change', toggleCheque);
    toggleCheque();
});
</script>