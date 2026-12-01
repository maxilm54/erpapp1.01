<?php
$cobro = $cobro ?? [];
$anulado = !empty($cobro['anulado']);
$cobroExito = $_SESSION['cobro_exito'] ?? null;
unset($_SESSION['cobro_exito']);
?>

<div class="mb-3">
    <a href="<?= BASE_URL ?>/cobros" class="text-decoration-none">
        <i class="bi bi-arrow-left"></i> Volver a Cobros
    </a>
</div>

<h3><i class="bi bi-cash-coin"></i> Cobro #<?= e($cobro['id']) ?></h3>

<?php if ($anulado): ?>
    <span class="badge bg-danger mb-2 fs-6">ANULADO</span>
<?php else: ?>
    <span class="badge bg-success mb-2 fs-6">ACTIVO</span>
<?php endif; ?>

<!-- Datos del cobro -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-info-circle"></i> Datos del Cobro</h5>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <strong>Fecha:</strong><br>
                <?= date('d/m/Y H:i', strtotime($cobro['created_at'])) ?>
            </div>
            <div class="col-md-3">
                <strong>Cliente:</strong><br>
                <?= htmlspecialchars($cobro['nombre_cliente'] ?? 'N/D') ?>
            </div>
            <div class="col-md-3">
                <strong>Monto:</strong><br>
                <span class="fs-4 fw-bold <?= $anulado ? 'text-decoration-line-through text-muted' : 'text-success' ?>">
                    $ <?= number_format((float)$cobro['monto'], 2, ',', '.') ?>
                </span>
            </div>
            <div class="col-md-3">
                <strong>Medio de Pago:</strong><br>
                <?= htmlspecialchars($cobro['medio_pago'] ?? '-') ?>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-md-3">
                <strong>Caja / Banco (destino):</strong><br>
                <?= htmlspecialchars($cobro['caja_nombre'] ?? 'Sin asignar') ?>
            </div>
            <div class="col-md-3">
                <strong>Remito:</strong><br>
                <?php if (!empty($cobro['remito_id'])): ?>
                    <a href="<?= BASE_URL ?>/remitossalida/show/<?= e($cobro['remito_id']) ?>" class="text-decoration-none">
                        #<?= e($cobro['remito_id']) ?> <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                <?php else: ?>
                    -
                <?php endif; ?>
            </div>
            <div class="col-md-3">
                <strong>Usuario:</strong><br>
                <?= htmlspecialchars($cobro['usuario_id'] ?? '-') ?>
            </div>
            <div class="col-md-3">
                <strong>Observaciones:</strong><br>
                <?= nl2br(htmlspecialchars($cobro['observaciones'] ?? '-')) ?>
            </div>
        </div>
    </div>
</div>

<?php
$cheque = $cheque ?? null;
$estadosCheque = [
    'EN_CARTERA' => 'bg-primary',
    'DEPOSITADO' => 'bg-info text-dark',
    'COBRADO'    => 'bg-success',
    'ENDOSADO'   => 'bg-dark',
    'RECHAZADO'  => 'bg-danger',
    'ANULADO'    => 'bg-secondary',
];
?>

<!-- Datos del cheque (si el cobro fue con cheque) -->
<?php if (!empty($cheque)): ?>
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-wallet2"></i> Datos del Cheque</h5>
        <a href="<?= BASE_URL ?>/cheques/show/<?= (int)$cheque['id'] ?>" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-box-arrow-up-right"></i> Ver en cartera
        </a>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3">
                <strong>Banco / Nº:</strong><br>
                <?= htmlspecialchars($cheque['banco'] ?? '-') ?> — <?= htmlspecialchars($cheque['numero'] ?? '-') ?>
            </div>
            <div class="col-md-3">
                <strong>Tipo:</strong><br>
                <?= ($cheque['tipo'] ?? 'FISICO') === 'ECHEQ' ? 'E-cheq' : 'Cheque físico' ?>
            </div>
            <div class="col-md-3">
                <strong>Vencimiento:</strong><br>
                <?= date('d/m/Y', strtotime($cheque['fecha_vencimiento'])) ?>
                <?php $diasCh = (int)($cheque['dias_restantes'] ?? 0); ?>
                <?php if (in_array($cheque['estado'] ?? '', ['EN_CARTERA', 'DEPOSITADO'], true)): ?>
                    <?php if ($diasCh < 0): ?>
                        <span class="badge bg-danger"><?= abs($diasCh) ?> días vencido</span>
                    <?php elseif ($diasCh === 0): ?>
                        <span class="badge bg-danger">Vence hoy</span>
                    <?php else: ?>
                        <span class="badge bg-light text-dark border">En <?= e($diasCh) ?> días</span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <div class="col-md-3">
                <strong>Estado:</strong><br>
                <span class="badge <?= $estadosCheque[$cheque['estado'] ?? ''] ?? 'bg-secondary' ?>">
                    <?= htmlspecialchars(Cheque::ESTADOS[$cheque['estado'] ?? ''] ?? $cheque['estado'] ?? '') ?>
                </span>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-md-3">
                <strong>Titular:</strong><br>
                <?= htmlspecialchars($cheque['titular'] ?? '-') ?>
            </div>
            <div class="col-md-3">
                <strong>CUIT:</strong><br>
                <?= htmlspecialchars($cheque['cuit'] ?? '-') ?>
            </div>
            <div class="col-md-3">
                <strong>Emisión:</strong><br>
                <?= !empty($cheque['fecha_emision']) ? date('d/m/Y', strtotime($cheque['fecha_emision'])) : '-' ?>
            </div>
            <div class="col-md-3">
                <strong>Observaciones:</strong><br>
                <?= nl2br(htmlspecialchars($cheque['observaciones'] ?? '-')) ?>
            </div>
        </div>
        <div class="alert alert-info mt-3 mb-0 py-2 small">
            <?php if (($cheque['estado'] ?? '') === 'EN_CARTERA'): ?>
                El cheque está <strong>en cartera</strong>: el cobro ya impactó en la cuenta corriente del cliente,
                pero el importe <strong>todavía no suma a la disponibilidad de caja/banco</strong>.
            <?php elseif (($cheque['estado'] ?? '') === 'DEPOSITADO'): ?>
                El cheque está <strong>depositado en tránsito</strong>: todavía no fue acreditado,
                así que el importe <strong>no suma a la disponibilidad de caja/banco</strong>.
            <?php elseif (($cheque['estado'] ?? '') === 'COBRADO'): ?>
                El cheque fue <strong>acreditado</strong><?= !empty($cheque['caja_nombre']) ? ' en ' . htmlspecialchars($cheque['caja_nombre']) : '' ?>:
                el importe ya suma a la disponibilidad real.
            <?php elseif (($cheque['estado'] ?? '') === 'ENDOSADO'): ?>
                El cheque fue <strong>endosado a un proveedor</strong>: salió de la cartera y canceló deuda sin pasar por banco.
            <?php elseif (($cheque['estado'] ?? '') === 'RECHAZADO'): ?>
                El cheque fue <strong>rechazado</strong>: el importe volvió a la cuenta corriente del cliente.
            <?php elseif (($cheque['estado'] ?? '') === 'ANULADO'): ?>
                El cobro fue <strong>anulado</strong>: el cheque quedó anulado y se revirtieron sus efectos financieros.
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Comprobante PDF -->
<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-file-pdf"></i> Comprobante de Pago</h5>
    </div>
    <div class="card-body">
        <?php if (!empty($cobro['pdf_path']) && file_exists($cobro['pdf_path'])): ?>
            <a href="<?= BASE_URL ?>/cobros/pdf/<?= e($cobro['id']) ?>" target="_blank" class="btn btn-outline-danger">
                <i class="bi bi-file-pdf"></i> Ver / Descargar PDF
            </a>
            <a href="<?= BASE_URL ?>/cobros/regenerar-pdf/<?= e($cobro['id']) ?>" class="btn btn-outline-warning"
               onclick="return confirm('¿Regenerar el comprobante PDF? Se sobreescribirá el actual.')">
                <i class="bi bi-arrow-clockwise"></i> Regenerar PDF
            </a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/cobros/regenerar-pdf/<?= e($cobro['id']) ?>" class="btn btn-outline-success">
                <i class="bi bi-file-earmark-plus"></i> Generar PDF
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Acciones -->
<div class="d-flex gap-2">
    <a href="<?= BASE_URL ?>/cobros" class="btn btn-secondary">Volver</a>
    <?php if (!$anulado): ?>
        <a href="<?= BASE_URL ?>/cobros/reenviar/<?= e($cobro['id']) ?>" class="btn btn-outline-primary">
            <i class="bi bi-envelope"></i> Enviar por Email
        </a>
        <form method="POST" action="<?= BASE_URL ?>/cobros/anular/<?= e($cobro['id']) ?>" class="d-inline"
              onsubmit="return confirm('¿Está seguro de anular este cobro? Se revertirá el movimiento en ctacte y caja.')">
            <input type="hidden" name="csrf_token" value="<?= Csrf::generate() ?>">
            <button type="submit" class="btn btn-outline-danger">
                <i class="bi bi-x-circle"></i> Anular Cobro
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if ($cobroExito): ?>
<!-- Modal de éxito después del cobro -->
<div class="modal fade" id="modalExitoCobro" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-center py-4">
                <div class="mb-3">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                </div>
                <h4 class="text-success">Cobro Registrado</h4>
                <p class="mb-1">Cobro #<?= e($cobroExito['id']) ?> registrado exitosamente.</p>
                <p class="mb-0"><strong>$ <?= number_format((float)$cobroExito['monto'], 2, ',', '.') ?></strong> — <?= htmlspecialchars($cobroExito['cliente']) ?></p>

                <hr>

                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <?php if (!empty($cobro['pdf_path']) && file_exists($cobro['pdf_path'])): ?>
                    <a href="<?= BASE_URL ?>/cobros/pdf/<?= e($cobroExito['id']) ?>" target="_blank" class="btn btn-outline-danger">
                        <i class="bi bi-file-pdf"></i> Ver PDF
                    </a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/cobros/reenviar/<?= e($cobroExito['id']) ?>" class="btn btn-outline-primary">
                        <i class="bi bi-envelope"></i> Enviar por Email
                    </a>
                    <a href="<?= BASE_URL ?>/cobros/ventas-no-cobradas" class="btn btn-warning">
                        <i class="bi bi-arrow-left"></i> Seguir Cobrando
                    </a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-lg"></i> Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var modal = new bootstrap.Modal(document.getElementById('modalExitoCobro'));
    modal.show();
});
</script>
<?php endif; ?>
