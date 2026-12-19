<?php
$cuentasContables = $cuentasContables ?? [];
$cajasActivas = $cajasActivas ?? [];
$cuentaSeleccionadaId = (int)($cuentaSeleccionadaId ?? 0);
$volverCajaId = (int)($volverCajaId ?? 0);
$cotizacionActual = (float)($cotizacionActual ?? 1);
$chequesResumen = $chequesResumen ?? [];
$disponibleArs = 0;
foreach ($resumen as $r) {
    $disponibleArs += (float)($r['total_ars'] ?? 0);
}
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3><i class="bi bi-bank"></i> <?= e($title) ?></h3>
    <div class="d-flex gap-2 flex-wrap">
        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalMovimientoManual">
            <i class="bi bi-arrow-down-up"></i> Ingreso / Egreso manual
        </button>
        <button type="button" class="btn btn-info text-white" data-bs-toggle="modal" data-bs-target="#modalTransferencia">
            <i class="bi bi-arrow-left-right"></i> Transferencia
        </button>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCaja">
            <i class="bi bi-plus-lg"></i> Nueva Caja/Banco
        </button>
    </div>
</div>

<!-- Resumen de saldos -->
<div class="row mb-4">
    <?php foreach ($resumen as $r): ?>
    <?php
        $tipo = $r['tipo'];
        $cardClass = $tipo === 'CAJA' ? 'bg-success' : ($tipo === 'BANCO' ? 'bg-primary' : 'bg-info');
        $moneda = $r['moneda_codigo'] ?? 'ARS';
    ?>
    <div class="col-md-3 mb-2">
        <div class="card <?= e($cardClass) ?> text-white">
            <div class="card-body text-center">
                <h6><?= e($tipo) ?> · <?= e($moneda) ?></h6>
                <h4><?= e($moneda) ?> <?= number_format((float)$r['total'], 2, ',', '.') ?></h4>
                <small>ARS <?= number_format((float)($r['total_ars'] ?? 0), 2, ',', '.') ?> · <?= (int)$r['cuentas'] ?> cta(s)</small>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <div class="col-md-3 mb-2">
        <div class="card bg-dark text-white">
            <div class="card-body text-center">
                <h6>DISPONIBILIDAD REAL</h6>
                <h4>ARS <?= number_format($disponibleArs, 2, ',', '.') ?></h4>
                <small>Equivalente de cuentas activas</small>
            </div>
        </div>
    </div>
</div>

<div class="alert alert-info d-flex align-items-start gap-2">
    <i class="bi bi-wallet2 fs-5 mt-1"></i>
    <div>
        Los <strong>cheques en cartera no suman a la disponibilidad real</strong>.
        Se acreditan recién cuando se marcan como <em>Cobrado / Acreditado</em>.
        Si se endosan a un proveedor, cancelan deuda sin pasar por banco.
        <a href="<?= BASE_URL ?>/cheques" class="alert-link">Ver cartera de cheques</a>.
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card h-100 border-primary">
            <div class="card-body">
                <small class="text-muted d-block">Cheques en cartera (activo)</small>
                <h5 class="mb-0"><?= (int)($chequesResumen['en_cartera_cant'] ?? 0) ?> cheques</h5>
                <span class="text-primary fw-bold">$ <?= number_format((float)($chequesResumen['en_cartera_monto'] ?? 0), 2, ',', '.') ?></span>
                <small class="text-muted d-block">No disponibles todavía</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 border-info">
            <div class="card-body">
                <small class="text-muted d-block">Depositados en tránsito</small>
                <h5 class="mb-0"><?= (int)($chequesResumen['depositados_cant'] ?? 0) ?> cheques</h5>
                <span class="text-info fw-bold">$ <?= number_format((float)($chequesResumen['depositados_monto'] ?? 0), 2, ',', '.') ?></span>
                <small class="text-muted d-block">Pendientes de acreditación</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 border-dark">
            <div class="card-body">
                <small class="text-muted d-block">Endosados a proveedores</small>
                <h5 class="mb-0"><?= (int)($chequesResumen['endosados_cant'] ?? 0) ?> cheques</h5>
                <span class="text-dark fw-bold">$ <?= number_format((float)($chequesResumen['endosados_monto'] ?? 0), 2, ',', '.') ?></span>
                <small class="text-muted d-block">Cancelaron deuda, sin banco</small>
            </div>
        </div>
    </div>
</div>

<!-- Tabla de cajas/bancos -->
<div class="table-responsive">
<table class="table table-striped table-hover">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Tipo</th>
            <th>Banco</th>
            <th>N° Cuenta</th>
            <th>Moneda</th>
            <th class="text-end">Saldo Actual</th>
            <th>Cuenta Contable</th>
            <th>Acciones</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($cajas as $c): ?>
        <?php $monedaCta = $c['moneda_codigo'] ?? 'ARS'; ?>
        <tr>
            <td><?= (int)$c['id'] ?></td>
            <td>
                <strong><?= e($c['nombre']) ?></strong>
                <?php if (empty($c['activa'])): ?>
                    <span class="badge bg-secondary">Inactiva</span>
                <?php endif; ?>
            </td>
            <td>
                <span class="badge <?= $c['tipo'] === 'CAJA' ? 'bg-success' : ($c['tipo'] === 'BANCO' ? 'bg-primary' : 'bg-info') ?>">
                    <?= e($c['tipo']) ?>
                </span>
            </td>
            <td><?= e($c['banco'] ?? '-') ?></td>
            <td><code><?= e($c['numero_cuenta'] ?? '-') ?></code></td>
            <td><?= e($monedaCta) ?></td>
            <td class="text-end fw-bold <?= (float)$c['saldo_actual'] >= 0 ? 'text-success' : 'text-danger' ?>">
                <?= e($monedaCta) ?> <?= number_format((float)$c['saldo_actual'], 2, ',', '.') ?>
                <?php if ($monedaCta === 'USD'): ?>
                    <br><small class="text-muted">≈ ARS <?= number_format((float)($c['saldo_actual_ars'] ?? 0), 2, ',', '.') ?></small>
                <?php else: ?>
                    <br><small class="text-muted">≈ USD <?= number_format((float)($c['saldo_actual_usd'] ?? 0), 2, ',', '.') ?></small>
                <?php endif; ?>
            </td>
            <td>
                <?php if (!empty($c['cuenta_codigo'])): ?>
                    <code><?= e($c['cuenta_codigo']) ?></code> <?= e($c['cuenta_nombre'] ?? '') ?>
                <?php else: ?>
                    <span class="text-muted">-</span>
                <?php endif; ?>
            </td>
            <td>
                <a href="<?= BASE_URL ?>/contabilidad/caja-detalle/<?= (int)$c['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-list-ul"></i> Movimientos
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (empty($cajas)): ?>
        <tr>
            <td colspan="9" class="text-center text-muted py-4">
                No hay cajas, bancos o fondos registrados.
            </td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<!-- Modal Nueva Caja/Banco -->
<div class="modal fade" id="modalCaja" tabindex="-1">
<div class="modal-dialog modal-lg">
<div class="modal-content">
    <form method="POST" action="<?= BASE_URL ?>/contabilidad/caja-save">
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">

        <div class="modal-header">
            <h5 class="modal-title">Nueva Caja / Banco / Fondo</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="nombre" class="form-label">Nombre *</label>
                    <input type="text" id="nombre" name="nombre" class="form-control" required maxlength="100"
                           placeholder="Ej: Banco Nación, Caja Principal, Fondo Maniobra">
                </div>
                <div class="col-md-3 mb-3">
                    <label for="tipo" class="form-label">Tipo *</label>
                    <select id="tipo" name="tipo" class="form-select" required>
                        <option value="CAJA">Caja</option>
                        <option value="BANCO">Banco</option>
                        <option value="FONDO">Fondo</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="moneda" class="form-label">Moneda</label>
                    <select id="moneda" name="moneda" class="form-select">
                        <option value="ARS">ARS - Peso</option>
                        <option value="USD">USD - Dólar</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="banco" class="form-label">Banco</label>
                    <input type="text" id="banco" name="banco" class="form-control" maxlength="100"
                           placeholder="Solo si tipo=Banco">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="numero_cuenta" class="form-label">N° Cuenta</label>
                    <input type="text" id="numero_cuenta" name="numero_cuenta" class="form-control" maxlength="50">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cbu" class="form-label">CBU</label>
                    <input type="text" id="cbu" name="cbu" class="form-control" maxlength="30">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label for="saldo_inicial" class="form-label">Saldo Inicial</label>
                    <input type="number" id="saldo_inicial" name="saldo_inicial" class="form-control"
                           step="0.01" value="0">
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cuenta_contable_id" class="form-label">Cuenta contable de tesorería</label>
                    <select id="cuenta_contable_id" name="cuenta_contable_id" class="form-select">
                        <option value="">Sin vincular</option>
                        <?php foreach ($cuentasContables as $c): ?>
                            <?php if (($c['tipo'] ?? '') === 'ACTIVO'): ?>
                            <option value="<?= (int)$c['id'] ?>">
                                <?= e($c['codigo']) ?> - <?= e($c['nombre']) ?>
                            </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Obligatoria para movimientos y saldo inicial.</div>
                </div>
                <div class="col-md-4 mb-3">
                    <label for="cuenta_apertura_id" class="form-label">Contrapartida saldo inicial</label>
                    <select id="cuenta_apertura_id" name="cuenta_apertura_id" class="form-select">
                        <option value="">Por defecto 3100 - Capital Social</option>
                        <?php foreach ($cuentasContables as $c): ?>
                            <option value="<?= (int)$c['id'] ?>">
                                <?= e($c['codigo']) ?> - <?= e($c['nombre']) ?> (<?= e($c['tipo']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Solo se usa si el saldo inicial no es cero.</div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg"></i> Crear
            </button>
        </div>
    </form>
</div>
</div>
</div>

<?php require BASE_PATH . '/app/views/contabilidad/_form_movimiento_manual.php'; ?>
<?php require BASE_PATH . '/app/views/contabilidad/_form_transferencia.php'; ?>

<script>
function abrirModalCaja() {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCaja')).show();
}
</script>
