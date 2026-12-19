<?php
$clientes = $clientes ?? [];
$cajas = $cajas ?? [];
?>

<div class="mb-3">
    <a href="<?= BASE_URL ?>/cobros" class="text-decoration-none">
        <i class="bi bi-arrow-left"></i> Volver a Cobros
    </a>
</div>

<h3><i class="bi bi-cash-coin"></i> Nuevo Cobro</h3>

<form method="POST" action="<?= BASE_URL ?>/cobros/store" id="formCobro" class="mt-3">
    <input type="hidden" name="csrf_token" value="<?= Csrf::generate() ?>">

    <!-- Sección: Cliente -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-person"></i> Cliente</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-12">
                    <label for="cliente_id" class="form-label fw-bold">Seleccionar Cliente *</label>
                    <select id="cliente_id" name="cliente_id" class="form-select" required>
                        <option value="">Seleccionar...</option>
                        <?php foreach ($clientes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($c['razon_social']) ?> <?= !empty($c['cuit']) ? '(CUIT: ' . e($c['cuit']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Clientes ocasionales con deuda -->
            <?php if (!empty($ocasionales)): ?>
            <hr>
            <div class="row">
                <div class="col-md-12">
                    <label class="form-label fw-bold">Clientes Ocasionales con Deuda</label>
                    <select id="cliente_occasional" class="form-select">
                        <option value="">Seleccionar cliente ocasional...</option>
                        <?php foreach ($ocasionales as $occ): ?>
                            <option value="<?= htmlspecialchars($occ['cliente_nombre']) ?>"
                                    data-debito="<?= e($occ['total_debito']) ?>"
                                    data-credito="<?= e($occ['total_credito']) ?>"
                                    data-saldo="<?= e($occ['saldo']) ?>">
                                <?= htmlspecialchars($occ['cliente_nombre']) ?> — Saldo: $ <?= number_format((float)$occ['saldo'], 2, ',', '.') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <?php endif; ?>

            <!-- Campo oculto para el nombre del cliente ocasional -->
            <input type="hidden" id="cliente_nombre" name="cliente_nombre" value="">
        </div>
    </div>

    <!-- Sección: Deudas del cliente -->
    <div class="card mb-4" id="cardDeudas" style="display:none;">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Deuda del Cliente</h5>
        </div>
        <div class="card-body">
            <div id="deudasInfo" class="alert alert-warning mb-0">
                <div class="row text-center">
                    <div class="col-md-4">
                        <strong>Debito Total:</strong><br>
                        <span id="deudasDebito" class="fs-5">$ 0,00</span>
                    </div>
                    <div class="col-md-4">
                        <strong>Credito Total:</strong><br>
                        <span id="deudasCredito" class="fs-5">$ 0,00</span>
                    </div>
                    <div class="col-md-4">
                        <strong>Saldo:</strong><br>
                        <span id="deudasSaldo" class="fs-5 fw-bold">$ 0,00</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sección: Datos del cobro -->
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-cash"></i> Datos del Cobro</h5>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="monto" class="form-label fw-bold">Monto *</label>
                    <input type="number" step="0.01" min="0.01" id="monto" name="monto" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label for="medio_pago" class="form-label fw-bold">Medio de Pago *</label>
                    <select id="medio_pago" name="medio_pago" class="form-select" required>
                        <option value="">Seleccionar...</option>
                        <option value="Efectivo">Efectivo</option>
                        <option value="Transferencia">Transferencia</option>
                        <option value="Cheque">Cheque</option>
                        <option value="Tarjeta">Tarjeta</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="caja_banco_id" class="form-label fw-bold">Caja / Banco (destino)</label>
                    <select id="caja_banco_id" name="caja_banco_id" class="form-select">
                        <option value="">Sin asignar</option>
                        <?php foreach ($cajas as $cb): ?>
                            <option value="<?= e($cb['id']) ?>"><?= htmlspecialchars($cb['nombre']) ?> (Saldo: $ <?= number_format((float)$cb['saldo_actual'], 2, ',', '.') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="row mb-3">
                <div class="col-md-4">
                    <label for="moneda_codigo" class="form-label fw-bold">Moneda *</label>
                    <select id="moneda_codigo" name="moneda_codigo" class="form-select" required>
                        <option value="ARS" selected>$ ARS</option>
                        <option value="USD">US$ USD</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="cotizacion" class="form-label fw-bold">Cotizacion (ARS/USD)</label>
                    <input type="number" step="0.000001" min="0.000001" id="cotizacion" name="cotizacion"
                           class="form-control" value="<?= e($cotizacionActual['valor'] ?? '1') ?>">
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <label for="observaciones" class="form-label">Observaciones</label>
                    <textarea id="observaciones" name="observaciones" class="form-control" rows="2"
                              placeholder="Notas del cobro..."></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Sección: Datos del cheque (solo si el medio de pago es Cheque) -->
    <div class="card mb-4" id="chequeFields" style="display:none;">
        <div class="card-header bg-light">
            <h5 class="mb-0"><i class="bi bi-wallet2"></i> Datos del Cheque</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="cheque_tipo" class="form-label fw-bold">Tipo</label>
                    <select id="cheque_tipo" name="cheque_tipo" class="form-select">
                        <option value="FISICO">Cheque físico</option>
                        <option value="ECHEQ">E-cheq</option>
                    </select>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cheque_numero" class="form-label fw-bold">Número *</label>
                    <input type="text" id="cheque_numero" name="cheque_numero" class="form-control" maxlength="50">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cheque_banco" class="form-label fw-bold">Banco *</label>
                    <input type="text" id="cheque_banco" name="cheque_banco" class="form-control" maxlength="100">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cheque_sucursal" class="form-label fw-bold">Sucursal</label>
                    <input type="text" id="cheque_sucursal" name="cheque_sucursal" class="form-control" maxlength="100">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cheque_titular" class="form-label fw-bold">Titular</label>
                    <input type="text" id="cheque_titular" name="cheque_titular" class="form-control" maxlength="150">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cheque_cuit" class="form-label fw-bold">CUIT</label>
                    <input type="text" id="cheque_cuit" name="cheque_cuit" class="form-control" maxlength="20">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cheque_fecha_emision" class="form-label fw-bold">Fecha de emisión</label>
                    <input type="date" id="cheque_fecha_emision" name="cheque_fecha_emision" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cheque_fecha_vencimiento" class="form-label fw-bold">Fecha de vencimiento *</label>
                    <input type="date" id="cheque_fecha_vencimiento" name="cheque_fecha_vencimiento" class="form-control">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cheque_observaciones" class="form-label fw-bold">Observaciones</label>
                    <input type="text" id="cheque_observaciones" name="cheque_observaciones" class="form-control" maxlength="255">
                </div>
            </div>
            <div class="form-text">
                El monto del cheque es el monto del cobro. El cheque queda en <strong>cartera</strong>:
                no suma a caja/banco hasta que se marque como Cobrado / Acreditado.
                Los avisos de vencimiento se envían por email.
            </div>
        </div>
    </div>

    <!-- Botones -->
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-success" id="btnSubmit">
            <i class="bi bi-check-lg"></i> Registrar Cobro
        </button>
        <a href="<?= BASE_URL ?>/cobros" class="btn btn-outline-secondary">Cancelar</a>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectCliente = document.getElementById('cliente_id');
    const selectOcasional = document.getElementById('cliente_occasional');
    const clienteNombreInput = document.getElementById('cliente_nombre');
    const cardDeudas = document.getElementById('cardDeudas');
    const deudasDebito = document.getElementById('deudasDebito');
    const deudasCredito = document.getElementById('deudasCredito');
    const deudasSaldo = document.getElementById('deudasSaldo');
    const montoInput = document.getElementById('monto');
    const form = document.getElementById('formCobro');
    const medioPagoSelect = document.getElementById('medio_pago');
    const chequeFields = document.getElementById('chequeFields');
    const chequeRequeridos = ['cheque_numero', 'cheque_banco', 'cheque_fecha_vencimiento'];

    function toggleChequeFields() {
        const esCheque = (medioPagoSelect.value || '').toUpperCase() === 'CHEQUE';
        chequeFields.style.display = esCheque ? 'block' : 'none';
        chequeRequeridos.forEach(function(id) {
            document.getElementById(id).required = esCheque;
        });
    }

    medioPagoSelect.addEventListener('change', toggleChequeFields);
    toggleChequeFields();

    function formatMoney(val) {
        return '$ ' + val.toLocaleString('es-AR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    }

    function mostrarDeudas(debito, credito, saldo) {
        deudasDebito.textContent = formatMoney(debito);
        deudasCredito.textContent = formatMoney(credito);
        deudasSaldo.textContent = formatMoney(saldo);
        if (saldo > 0) {
            montoInput.value = saldo.toFixed(2);
        }
        cardDeudas.style.display = 'block';
    }

    // Al cambiar cliente registrado
    selectCliente.addEventListener('change', function() {
        const clienteId = this.value;
        if (!clienteId) {
            cardDeudas.style.display = 'none';
            return;
        }
        // Deseleccionar ocasional
        if (selectOcasional) selectOcasional.value = '';
        clienteNombreInput.value = this.value ? '' : '';

        fetch('<?= BASE_URL ?>/cobros/deudas/' + clienteId)
            .then(r => r.json())
            .then(data => {
                if (data && data.length > 0) {
                    const d = data[0];
                    mostrarDeudas(
                        parseFloat(d.Debito) || 0,
                        parseFloat(d.Credito) || 0,
                        parseFloat(d.saldo) || 0
                    );
                } else {
                    cardDeudas.style.display = 'none';
                }
            })
            .catch(() => {
                cardDeudas.style.display = 'none';
            });
    });

    // Al cambiar cliente ocasional
    if (selectOcasional) {
        selectOcasional.addEventListener('change', function() {
            const nombre = this.value;
            if (!nombre) {
                cardDeudas.style.display = 'none';
                selectCliente.value = '';
                clienteNombreInput.value = '';
                return;
            }
            // Setear cliente_id = 9999 (OCASIONAL) en el select de arriba
            selectCliente.value = '9999';
            clienteNombreInput.value = nombre;

            // Usar datos del option
            const debito = parseFloat(this.selectedOptions[0].dataset.debito) || 0;
            const credito = parseFloat(this.selectedOptions[0].dataset.credito) || 0;
            const saldo = parseFloat(this.selectedOptions[0].dataset.saldo) || 0;
            mostrarDeudas(debito, credito, saldo);
        });
    }

    // Validar antes de enviar
    form.addEventListener('submit', function(e) {
        const monto = parseFloat(montoInput.value) || 0;
        if (monto <= 0) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Monto inválido',
                text: 'El monto debe ser mayor a cero.'
            });
            return false;
        }

        e.preventDefault();
        Swal.fire({
            title: '¿Registrar cobro?',
            text: 'Se registrará el cobro y se generará el comprobante.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            confirmButtonText: 'Sí, registrar'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    });
});
</script>
