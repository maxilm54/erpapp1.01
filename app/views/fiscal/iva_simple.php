<?php
$periodo = $periodo ?? date('Y-m');
$data = $data ?? [];
$archivos = $data['archivos'] ?? [];
$warnings = $data['warnings'] ?? [];
$resumen = $data['resumen'] ?? [];
$rv = $resumen['ventas'] ?? [];
$rc = $resumen['compras'] ?? [];
$actividad = $actividad ?? '';
$tipoOpVenta = (int)($tipoOpVenta ?? 1);
$conceptoCompra = (int)($conceptoCompra ?? 1);
$csrf = $csrf ?? Csrf::generate();
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h4 class="mb-0"><i class="bi bi-file-earmark-spreadsheet"></i> IVA Simple / F.2051</h4>
        <small class="text-muted">Apertura de otros conceptos para importar en Portal IVA (RG 5705/2025). Período <?= e($periodo) ?>.</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/fiscal/libro-ventas?periodo=<?= e($periodo) ?>" class="btn btn-outline-primary btn-sm">Libro Ventas</a>
        <a href="<?= BASE_URL ?>/fiscal/libro-compras?periodo=<?= e($periodo) ?>" class="btn btn-outline-primary btn-sm">Libro Compras</a>
        <a href="<?= BASE_URL ?>/fiscal" class="btn btn-secondary btn-sm">Volver</a>
    </div>
</div>

<?php if (!empty($warnings)): ?>
    <div class="alert alert-warning">
        <strong>Advertencias:</strong>
        <ul class="mb-0">
            <?php foreach ($warnings as $w): ?><li><?= e($w) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-header"><h6 class="mb-0">Configuración mínima</h6></div>
    <div class="card-body">
        <form method="POST" action="<?= BASE_URL ?>/fiscal/ivaSimpleConfig" class="row g-2 align-items-end">
            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
            <input type="hidden" name="periodo" value="<?= e($periodo) ?>">
            <div class="col-md-3">
                <label class="form-label">Código de actividad ARCA *</label>
                <input type="text" name="actividad" maxlength="6" pattern="\d{0,6}" class="form-control"
                       value="<?= e($actividad) ?>" placeholder="Ej: 620100">
                <div class="form-text">6 dígitos según constancia de inscripción. Obligatorio para ventas.</div>
            </div>
            <div class="col-md-3">
                <label class="form-label">Tipo de operación ventas</label>
                <select name="tipo_op_venta" class="form-select">
                    <option value="1" <?= $tipoOpVenta === 1 ? 'selected' : '' ?>>1 - Cosas muebles, obras, locaciones y servicios</option>
                    <option value="2" <?= $tipoOpVenta === 2 ? 'selected' : '' ?>>2 - Venta de bienes de uso</option>
                    <option value="3" <?= $tipoOpVenta === 3 ? 'selected' : '' ?>>3 - No gravadas o exentas</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Concepto compras</label>
                <select name="concepto_compra" class="form-select">
                    <option value="1" <?= $conceptoCompra === 1 ? 'selected' : '' ?>>1 - Compras de bienes</option>
                    <option value="2" <?= $conceptoCompra === 2 ? 'selected' : '' ?>>2 - Locaciones</option>
                    <option value="3" <?= $conceptoCompra === 3 ? 'selected' : '' ?>>3 - Prestaciones de servicios</option>
                    <option value="4" <?= $conceptoCompra === 4 ? 'selected' : '' ?>>4 - Inversiones en bienes de uso</option>
                </select>
            </div>
            <div class="col-md-2">
                <button class="btn btn-primary w-100"><i class="bi bi-save"></i> Guardar</button>
            </div>
        </form>
    </div>
</div>

<form method="GET" action="<?= BASE_URL ?>/fiscal/iva-simple" class="card card-body mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Período (YYYY-MM) *</label>
            <input type="month" name="periodo" class="form-control" value="<?= e($periodo) ?>" required>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100">Consultar</button>
        </div>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="card card-body h-100">
            <div class="small text-muted">Débito fiscal (libro ventas)</div>
            <div class="fs-5 fw-bold text-primary"><?= money($rv['iva_total'] ?? 0, 'ARS') ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-body h-100">
            <div class="small text-muted">Crédito fiscal (libro compras)</div>
            <div class="fs-5 fw-bold"><?= money($rc['iva_total'] ?? 0, 'ARS') ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-body h-100">
            <div class="small text-muted">Saldo IVA</div>
            <div class="fs-5 fw-bold <?= (float)($resumen['saldo_iva'] ?? 0) >= 0 ? 'text-danger' : 'text-success' ?>"><?= money($resumen['saldo_iva'] ?? 0, 'ARS') ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-body h-100">
            <div class="small text-muted">Comprobantes</div>
            <div class="fs-5 fw-bold"><?= (int)($rv['comprobantes'] ?? 0) + (int)($rc['comprobantes'] ?? 0) ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <?php foreach ($archivos as $key => $a): ?>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong><?= e($a['label']) ?></strong>
                    <span class="badge bg-secondary"><?= count($a['rows']) ?> líneas</span>
                </div>
                <div class="card-body">
                    <?php if (empty($a['rows'])): ?>
                        <p class="text-muted small mb-2">Sin operaciones en el período. No se genera archivo (en Portal IVA informar “Sin movimiento” si corresponde).</p>
                    <?php else: ?>
                        <pre class="small bg-light border rounded p-2 mb-2" style="max-height:140px; overflow:auto;"><?= e(implode("\n", array_slice($a['rows'], 0, 5))) ?><?= count($a['rows']) > 5 ? "\n..." : '' ?></pre>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/fiscal/exportarIvaSimple?periodo=<?= urlencode($periodo) ?>&formato=<?= e($key) ?>"
                       class="btn btn-sm btn-outline-success <?= empty($a['rows']) ? 'disabled' : '' ?>">
                        <i class="bi bi-download"></i> Descargar CSV
                    </a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="alert alert-light border mt-3 small">
    <strong>Formato:</strong> CSV con separador <code>;</code>, decimal <code>,</code>, sin encabezados. Los importes se informan en pesos argentinos y las notas de crédito van en los archivos <em>Restitución</em> (no negativas). El sistema no presenta la DDJJ: genera los archivos para importar en Portal IVA / F.2051 y el contador confirma la declaración.
</div>
